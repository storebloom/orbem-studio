<?php
/**
 * Meta Box
 *
 * @package OrbemStudio
 */

namespace OrbemStudio;

/**
 * Meta Box class.
 *
 * @package OrbemStudio
 */
class Meta_Box {

    /**
     * Plugin instance.
     *
     * @var object
     */
    public object $plugin;

    /**
     * Class constructor.
     *
     * @param object $plugin Plugin class.
     */
    public function __construct(object $plugin) {
        $this->plugin = $plugin;
    }

    /**
     * Adding the explore character date to rest api.
     *
     * @filter rest_prepare_explore-character
     * @param $response
     * @param $post
     * @return mixed
     */
    public function addMetaToRest($response, $post): mixed
    {
        $meta_value = get_post_meta($post->ID, 'explore-voice', true);
        if (!isset($response->data['meta'])) {
            $response->data['meta'] = array();
        }
        $response->data['meta']['explore-voice'] = $meta_value;
        return $response;
    }

    /**
     * Register the new orbem studio metabox.
     *
     * @action add_meta_boxes
     */
    public function exploreMetabox(): void
    {
        // Get all post types available.
        $post_types = ['explore-explainer', 'explore-minigame', 'explore-point', 'explore-area', 'explore-character', 'explore-enemy', 'explore-weapon', 'explore-magic', 'explore-cutscene', 'explore-mission', 'explore-sign', 'explore-wall', 'explore-communicate', 'explore-ingredients', 'explore-shop'];

        // Add the Explore Point meta box to editor pages.
        add_meta_box( 'explore-point', esc_html__( 'Configuration', 'orbem-studio' ), [$this, 'explorePointBox'], $post_types, 'normal', 'high' );
    }

    /**
     * Call back function for the metabox.
     */
    public function explorePointBox($post): void
    {
        $orbem_studio_front_end = is_string($post);
        $post_type = is_string($post) ? $post : $post->post_type;
        $orbem_studio_meta_data = $this->getMetaData($post_type);
        $orbem_studio_values = [];


        if ( false !== $post_type ) {
            foreach ($orbem_studio_meta_data as $meta_info_fields) {
                foreach ($meta_info_fields as $meta_key => $meta_info) {
                    $meta_key = str_replace('-required', '', $meta_key);

                    $orbem_studio_values[$meta_key] = get_post_meta($post->ID, $meta_key, true);

                    // Fields can define a 'default' entry in their config array,
                    // used when no meta value has been saved yet.
                    if (true === empty($orbem_studio_values[$meta_key]) && isset($meta_info['default'])) {
                        $orbem_studio_values[$meta_key] = $meta_info['default'];
                    }
                }
            }
        }

        // Include the meta box template.
        include "{$this->plugin->dir_path}/templates/meta/meta-box.php";
    }

    /**
     * Save meta
     *
     * @action save_post, 1
     */
    public function saveMeta($post_id): void
    {
        // Verify nonce
        if (!isset($_POST['orbem_meta_box_nonce']) ||
                !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['orbem_meta_box_nonce'])), 'orbem_meta_box_save')
        ) {
            return;
        }

        // Check if revision.
        if (true === wp_is_post_revision($post_id)) {
            return;
        }

        // Capability check
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Check if the request came from the WordPress save post process
        if (wp_is_post_autosave($post_id)) {
            return;
        }

        $post_type = get_post_type($post_id);
        $meta_data = $this->getMetaData($post_type);

        if (false === in_array($post_type, ['post', 'page'], true)) {
            // Compile meta data.
            foreach ($meta_data as $group_key => $array_value) {
                foreach ($array_value as $key => $value) {
                    $type = is_array($value[0]) ? key($value[0]) : $value[0];
                    $key = str_replace('-required', '', $key);
                    $raw_value = $_POST[$key] ?? null;
                    $raw_value = wp_unslash($raw_value);

                    // An area's entry trigger can never appear inside the area itself (it would loop).
                    if ('explore-area' === $post_type && 'explore-area' === $key && is_array($raw_value)) {
                        unset($raw_value[get_post_field('post_name', $post_id)]);
                    }

                    if (
                            is_array($raw_value)
                            && !in_array($type, ['radio', 'select'], true)
                    ) {
                        $sanitized = $this->sanitizeRecursive($raw_value);

                        update_post_meta($post_id, $key, $sanitized);
                    } else {
                        $raw_value = wp_unslash(filter_input(INPUT_POST, $key, FILTER_UNSAFE_RAW));

                        update_post_meta($post_id, $key, sanitize_text_field($raw_value) ?? '');
                    }
                }
            }
        }
    }

    /**
     * Recursively sanitize array values.
     *
     * @param mixed $value
     * @return mixed
     */
    public function sanitizeRecursive(mixed $value): mixed
    {
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $k => $v) {
                $clean[sanitize_key($k)] = $this->sanitizeRecursive($v);
            }
            return $clean;
        }

        if (is_string($value)) {
            return sanitize_text_field($value);
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return (bool) $value;
        }

        return null;
    }

    public function getMetaData($post_type = '')
    {
        $explore_item_array = $this->plugin->util->getOrbemArray('explore-point');
        $explore_focus_array = $this->plugin->util->getOrbemArray('explore-sign');
        $explore_area_array = $this->plugin->util->getOrbemArray('explore-area');
        $explore_shop_array = $this->plugin->util->getOrbemArray('explore-shop');
        $explore_communicate_array = $this->plugin->util->getOrbemArray('explore-communication-type', true);
        $explore_character_array = $this->plugin->util->getOrbemArray('explore-character');
        $explore_enemy_array = $this->plugin->util->getOrbemArray('explore-enemy');
        $explore_weapon_array = $this->plugin->util->getOrbemArray('explore-weapon');
        $explore_mission_array = $this->plugin->util->getOrbemArray('explore-mission');
        $explore_minigame_array = $this->plugin->util->getOrbemArray('explore-minigame');
        $explore_cutscene_array = $this->plugin->util->getOrbemArray('explore-cutscene');
        $explore_explainer_array = $this->plugin->util->getOrbemArray('explore-explainer');
        $explore_hazard_array = $this->plugin->util->getOrbemArray('explore-point', false, 'explore-interaction-type', 'hazard');
        $default_weapon = get_option('explore_default_weapon', false);
        $explore_value_array = [
                'Point' => 'point',
                'Mana' => 'mana',
                'Health' => 'health',
                'Money' => 'money'
        ];
        $character_images = [
                'static-required' => 'upload',
                'static-up' => 'upload',
                'static-left' => 'upload',
                'static-right' => 'upload',
                'static-down' => 'upload',
                'static-up-drag' => 'upload',
                'static-left-drag' => 'upload',
                'static-right-drag' => 'upload',
                'up' => 'upload',
                'down' => 'upload',
                'left' => 'upload',
                'right' => 'upload',
                'up-punch' => 'upload',
                'up-punch-heavy' => 'upload',
                'up-punch-charged' => 'upload',
                'down-punch' => 'upload',
                'down-punch-heavy' => 'upload',
                'down-punch-charged' => 'upload',
                'left-punch' => 'upload',
                'left-punch-heavy' => 'upload',
                'left-punch-charged' => 'upload',
                'right-punch' => 'upload',
                'right-punch-heavy' => 'upload',
                'right-punch-charged' => 'upload',
                'up-drag' => 'upload',
                'left-drag' => 'upload',
                'right-drag' => 'upload',
                'up-hurt' => 'upload',
                'down-hurt' => 'upload',
                'left-hurt' => 'upload',
                'right-hurt' => 'upload',
                'dead' => 'upload',
                // In the air, in a gravity room: going up, and coming down.
                'left-jump' => 'upload',
                'right-jump' => 'upload',
                'left-fall' => 'upload',
                'right-fall' => 'upload',
        ];
        $weapon_images = [];

        foreach ($explore_weapon_array as $explore_weapon) {
            if ($default_weapon !== $explore_weapon) {
                foreach ($character_images as $character_image_key => $character_image) {
                    $weapon_images[str_replace('-required', '', $character_image_key) . '-' . $explore_weapon] = 'upload';
                }
            }
        }

        $post_type_specific = [
                'explore-ingredients' => [
                        'Ingredient' => [
                                'explore-rarity' => [
                                        [
                                                'select' => [
                                                        'Common' => 'common',
                                                        'Rare'   => 'rare',
                                                ]
                                        ],
                                        'Common ingredients are sold in shops and won from games. Rare ones are for special things, and come from rarer wins.'
                                ],
                        ],
                        'Crafting' => [
                                'explore-recipe' => [
                                        [
                                                'repeater' => [
                                                        'explore-ingredient' => 'ingredient',
                                                        'explore-amount'     => 'number',
                                                ]
                                        ],
                                        'What it takes to make this ingredient out of others at a crafting table. Leave empty for one that is only found or bought.'
                                ],
                        ],
                ],

                'explore-shop' => [

                        'Stock' => [
                                'explore-shop-items' => [
                                        [
                                                'repeater' => [
                                                        'explore-item'    => 'shopitem',
                                                        'explore-price'   => 'number',
                                                        'explore-stock'   => 'shopstock',
                                                        'explore-count'   => 'number',
                                                        'explore-restock' => 'number',
                                                ]
                                        ],
                                        'What this shop sells. Price is in the same money the player carries. Count is how many one player may buy before it runs out — ignored when stock is unlimited. Restock is the number of minutes after it runs out before it fills up again; leave it empty and it stays sold out.'
                                ],
                        ],

                        'Shop Appearance' => [
                                'explore-shop-greeting' => [
                                        'text',
                                        'A line the shopkeeper says when the shop opens. Optional.'
                                ],
                        ],
                ],

                'explore-area' => [

                        'Area Media' => [
                                'explore-map-required' => [
                                        'upload',
                                        'The background image for this area. All characters, items, and triggers will be placed on top of this image. Max size is 5000 × 4517 pixels.'
                                ],
                                'explore-music' => [
                                        'upload',
                                        'Background music that will play while the player is in this area.'
                                ],
                                'explore-start-top' => [
                                        'number',
                                        'The vertical (top) position where the player character will appear when entering this area.'
                                ],
                                'explore-start-left' => [
                                        'number',
                                        'The horizontal (left) position where the player character will appear when entering this area.'
                                ],
                                'explore-area-height' => [
                                        'number',
                                        'The height of the area image (leave empty for full size 4517px)'
                                ],
                                'explore-area-width' => [
                                        'number',
                                        'The width of the area image (leave empty for full size 5000px)'
                                ],
                                'explore-area-scale' => [
                                        'number',
                                        'Zoom for this area as a percentage (e.g. 160 = 160%). Enlarges the whole world, great for small pixel art, while keeping the player centered. Leave empty or 100 for no zoom.'
                                ],
                                'explore-minimap' => [
                                        [
                                                'select' => [
                                                        (Explore::minimap(0) ? 'Default (shown)' : 'Default (hidden)') => '',
                                                        'Show' => 'yes',
                                                        'Hide' => 'no',
                                                ]
                                        ],
                                        'A small map of this area in the corner of the screen: its walls, doorways and the things in it, the people and enemies moving about, and the player as an arrow. Players click it to make it bigger.'
                                ],
                                'explore-pvp' => [
                                        [
                                                'radio' => [
                                                        'no',
                                                        'yes'
                                                ]
                                        ],
                                        'Whether players can fight each other here. Only does anything when Multiplayer is on for the game. Off unless you say otherwise, so a town is somewhere to stand around and an arena is a decision.'
                                ],
                        ],

                        'Walking Through' => [
                                'explore-partial-pass' => [
                                        [
                                                'radio' => [
                                                        'no',
                                                        'yes'
                                                ]
                                        ],
                                        'Part of it can be walked through: from one side, as far in as you say, so a player can walk behind the top of a building and only reach its door at the bottom. Drawn in front of the player while they are behind it, at its Layer, and behind them once they are in front.'
                                ],
                                'explore-pass-side' => [
                                        [
                                                'select' => [
                                                        'Top'    => 'top',
                                                        'Bottom' => 'bottom',
                                                        'Left'   => 'left',
                                                        'Right'  => 'right',
                                                ]
                                        ],
                                        'Which side can be walked into. Top, for something standing up out of the ground.'
                                ],
                                'explore-pass-depth' => [
                                        'number',
                                        'How many pixels in from that side can be walked through. The rest is solid: a 300px tall post walked through from the top by 280 is solid only in its bottom 20. Leave empty for 90% of its height (or width, from the left or right).'
                                ],
                        ],

                        'Time of Day' => [
                                'explore-day-night' => [
                                        [
                                                'select' => [
                                                        'Always day'         => 'day',
                                                        'Day and night cycle' => 'cycle',
                                                        'Always dusk'        => 'dusk',
                                                        'Always night'       => 'night',
                                                        'Off'                => 'off',
                                                ]
                                        ],
                                        'How this area is lit. A cycle runs from day to night and back again on one clock for everybody; the others keep it at that time for good. Always day unless set. Turn it off indoors.',
                                        'default' => 'day'
                                ],
                                'explore-day-night-cycle' => [
                                        'number',
                                        'How long one whole day lasts in the cycle, in minutes: 60 is an hour from one noon to the next. Leave empty for 60.'
                                ],
                        ],

                        'Weather' => [
                                'explore-weather' => [
                                        [
                                                'multiselect' => [
                                                        'Drizzle'   => 'drizzle',
                                                        'Rain'      => 'rain',
                                                        'Snow'      => 'snow',
                                                        'Wind'      => 'wind',
                                                        'Lightning' => 'lightning',
                                                ]
                                        ],
                                        'The weather in this area. Pick several and they take turns: rain one time, snow the next. Wind can blow on its own or join any of the others. Drizzle is light rain that leaves the area as bright as it was; rain darkens it. Lightning is a storm, rain with lightning. Leave empty for clear skies, and indoors.'
                                ],
                                'explore-frequency' => [
                                        [
                                                'select' => [
                                                        'Always'       => 'always',
                                                        'Often'        => 'often',
                                                        'Occasionally' => 'occasionally',
                                                        'Rarely'       => 'rarely',
                                                ]
                                        ],
                                        'How often that weather comes. Always never clears. The others come for a few hours of the day at a time: Often two to four times every day, Occasionally at most twice a day and some days not at all, Rarely at most once a day and some days not at all. A day is one turn of the day-night cycle. Everybody in the area sees the same weather at the same time.'
                                ],
                                'explore-weather-settles' => [
                                        [
                                                'select' => [
                                                        'Default (no)' => '',
                                                        'Yes'          => 'yes',
                                                        'No'           => 'no',
                                                ]
                                        ],
                                        'Whether snow settles on the ground while it falls and rain leaves puddles, both fading once the weather has passed. Things that have a snowy or rainy picture can switch to it while the ground is covered.'
                                ],
                        ],

                        'Area Entry Trigger' => [
                                'explore-trigger-image' => [
                                        'upload',
                                        'The picture of this area\'s entrance on the map: a door, a building, a cave mouth. Drawn at the trigger\'s width and height. Leave empty for an invisible trigger.'
                                ],
                                'explore-area' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this area trigger will appear.'
                                ],
                                'explore-top' => [
                                        'number',
                                        'The vertical (top) position of this area\'s trigger on the map.'
                                ],
                                'explore-left' => [
                                        'number',
                                        'The horizontal (left) position of this area\'s trigger on the map.'
                                ],
                                'explore-height' => [
                                        'number',
                                        'The height of the trigger area.'
                                ],
                                'explore-width' => [
                                        'number',
                                        'The width of the trigger area.'
                                ],
                                'explore-shadow' => [
                                        'number',
                                        'How far below this entrance\'s picture its shadow on the ground sits, as a percent of the shadow\'s height: 0 is tucked fully behind it, 10 just shows, 100 is all below it. Empty uses the Item shadow game option.'
                                ],
                                'explore-entry-side' => [
                                        [
                                                'select' => [
                                                        'Top'      => 'top',
                                                        'Left'     => 'left',
                                                        'Right'    => 'right',
                                                        'Bottom'   => 'bottom',
                                                        'Any side' => 'any',
                                                ]
                                        ],
                                        'Which side of the trigger the player can walk in through. The other three do nothing, so a building can have a front. "Any side" behaves as it always has.'
                                ],
                                'explore-interact-to-enter' => [
                                        [
                                                'radio' => [
                                                        'no',
                                                        'yes'
                                                ]
                                        ],
                                        'The player presses the action key (Space) at the trigger to go in, instead of going in the moment they walk into it. Stops buildings and doors being entered by accident. Where this trigger is the way back out of somewhere (it has a landing spot there), it is still walked through.'
                                ],
                        ],

                        'Area Flow & Behavior' => [
                                'explore-physics' => [
                                        [
                                                'select' => [
                                                        'Standard' => 'standard',
                                                        'Gravity' => 'gravity',
                                                ]
                                        ],
                                        'Should the game have gravity or be normal non-jumping movement.'
                                ],
                                'explore-start-direction' => [
                                        [
                                                'select' => [
                                                        'Up' => 'up',
                                                        'Down' => 'down',
                                                        'Left' => 'left',
                                                        'Right' => 'right'
                                                ]
                                        ],
                                        'The direction the character will be facing when they enter this area.'
                                ],
                                'explore-is-cutscene' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Set this to "yes" to make this area a cutscene. Cutscene areas are not walkable and are used only for scripted scenes.'
                                ],
                        ],
                        'Communication Context' => [
                                'explore-communicate-type' => [
                                        [
                                                'select' => $explore_communicate_array,
                                        ],
                                        'Select which communication device or dialogue system is used in this area.'
                                ],
                        ],

                ],
                'explore-sign' => [

                        'Trigger Area' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this focus view will appear.'
                                ],

                                'explore-top-required' => [
                                        'number',
                                        'The top position of the focus view trigger within the area. This trigger opens the content in a close-up view.'
                                ],
                                'explore-left-required' => [
                                        'number',
                                        'The left position of the focus view trigger within the area. This trigger opens the content in a close-up view.'
                                ],
                                'explore-height-required' => [
                                        'number',
                                        'The height of the focus view trigger area that activates the close-up view.'
                                ],
                                'explore-width-required' => [
                                        'number',
                                        'The width of the focus view trigger area that activates the close-up view.'
                                ],
                        ],
                ],
                'explore-wall' => [
                        'Wall Position & Size' => [
                                'explore-top-required' => [
                                        'number',
                                        'The top position of this wall within the area.'
                                ],
                                'explore-left-required' => [
                                        'number',
                                        'The left position of this wall within the area.'
                                ],
                                'explore-height-required' => [
                                        'number',
                                        'The height of this wall.'
                                ],
                                'explore-width-required' => [
                                        'number',
                                        'The width of this wall.'
                                ],
                        ],
                        'Wall Area' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this wall will exist.'
                                ],
                        ],
                        'Wall Texture' => [
                                'explore-texture' => [
                                        [
                                                'select' => [
                                                        'Invisible' => 'invisible',
                                                        'Custom (uploaded below)' => 'custom',
                                                        'Grass' => 'grass',
                                                        'Leaves' => 'leaves',
                                                        'Dirt' => 'dirt',
                                                        'Mud' => 'mud',
                                                        'Rock' => 'rock',
                                                        'Sand' => 'sand',
                                                        'Water' => 'water',
                                                        'Wood' => 'wood',
                                                        'Cobblestone' => 'cobblestone',
                                                        'Cloud' => 'cloud',
                                                        'Fire' => 'fire',
                                                        'Snow' => 'snow',
                                                        'Ice' => 'ice',
                                                        'Lava' => 'lava',
                                                        'Carpet' => 'carpet',
                                                ]
                                        ],
                                        'The texture tiled across this wall as its background. Choose Invisible to keep the wall as an invisible collision block (default).',
                                        'default' => 'invisible'
                                ],
                                'explore-texture-scale' => [
                                        'number',
                                        'The size in pixels of the repeated texture tile. Larger values make the pattern bigger. Leave empty for the default (64).'
                                ],
                                'explore-wall-border-radius' => [
                                        'number',
                                        'Rounds the wall\'s corners by this many pixels. Leave empty or 0 for square corners.'
                                ],
                                'explore-custom-texture' => [
                                        'upload',
                                        'Upload your own image to tile across the wall. Only used when the texture above is set to "Custom".'
                                ],
                        ],
                ],
                'explore-mission' => [
                        'Mission Area' => [
                                'explore-value' => [
                                        'number',
                                        'The amount of points or currency awarded when this mission is completed.'
                                ],
                                'explore-value-type' => [
                                        [
                                                'select' => $explore_value_array
                                        ],
                                        'Select the type of reward given for completing this mission.'
                                ],
                        ],

                        'Mission Rewards' => [
                                'explore-ability' => [
                                        [
                                                'select' => [
                                                        'Transportation' => 'transportation'
                                                ]
                                        ],
                                        'Select the ability rewarded for completing this mission.'
                                ],
                        ],

                        'Mission Progression' => [
                                'explore-next-mission' => [
                                        [
                                                'multiselect' => $explore_mission_array
                                        ],
                                        'Select one or more missions that will become active after this mission is completed.'
                                ],
                        ],

                        'Mission Timer' => [
                                'explore-mission-timer' => [
                                        'number',
                                        'Seconds the player has to complete this mission, counted from when it appears. A mission that follows another starts counting when that one is completed. Completing it in time stops the timer. Leave empty for no time limit.'
                                ],
                                'explore-mission-timer-start-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'A cutscene that plays before the timer starts. The timer waits until it ends. The cutscene must be set to the same area as the mission; if it is not there, the timer starts straight away.'
                                ],
                                'explore-mission-timer-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'The cutscene that plays when time runs out.'
                                ],
                                'explore-mission-timer-explainer' => [
                                        [
                                                'select' => $explore_explainer_array
                                        ],
                                        'The explainer that shows when time runs out. If a cutscene is also chosen, the cutscene plays and this shows after it.'
                                ],
                        ],

                        'Mission Completion Triggers' => [
                                'explore-mission-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'height' => 'number',
                                                'width' => 'number',
                                        ],
                                        'Define the trigger area that completes this mission when the player interacts with it.'
                                ],
                                'explore-trigger-item' => [
                                        [
                                                'multiselect' => $explore_item_array
                                        ],
                                        'Select item(s) required to complete this mission. If multiple items are selected, all must be interacted with.'
                                ],
                                'explore-trigger-focus' => [
                                        [
                                                'multiselect' => $explore_focus_array
                                        ],
                                        'Select focus view(s) required to complete this mission. If multiple focus views are selected, all must be interacted with.'
                                ],
                                'explore-trigger-enemy' => [
                                        [
                                                'multiselect' => $explore_enemy_array
                                        ],
                                        'Select an enemy(ies) that completes this mission when defeated.'
                                ],
                        ],

                        'Mission Blockade' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this blockade will appear.'
                                ],
                                'explore-top' => [
                                        'number',
                                        'The top position of the mission blockade. The blockade is removed when the mission is completed.'
                                ],
                                'explore-left' => [
                                        'number',
                                        'The left position of the mission blockade. The blockade is removed when the mission is completed.'
                                ],
                                'explore-height' => [
                                        'number',
                                        'The height of the mission blockade. The blockade is removed when the mission is completed.'
                                ],
                                'explore-width' => [
                                        'number',
                                        'The width of the mission blockade. The blockade is removed when the mission is completed.'
                                ],
                                'explore-hazard-remove' => [
                                        [
                                                'select' => $explore_hazard_array
                                        ],
                                        'Select a hazard that will be removed when this mission is completed.'
                                ],
                        ],

                ],
                'explore-cutscene' => [
                        'Cutscene Character & Type' => [
                                'explore-character' => [
                                        [
                                                'select' => $explore_character_array
                                        ],
                                        'Select the character involved in this cutscene.'
                                ],
                                'explore-trigger-type' => [
                                        [
                                                'radio' => [
                                                        'auto',
                                                        'engagement',
                                                        'none'
                                                ]
                                        ],
                                        'Choose how the cutscene is triggered. "Auto" starts when the player enters the trigger. "Engagement" starts when the action key is pressed. "None" never starts from a trigger or from touching its character — only when the game plays it (a story moment, a tutorial).'
                                ],
                                'explore-the-end' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'The End: when Yes, the game restarts after this cutscene ends (wipes saved progress and returns to the start). Where the game is one building in a larger world, it walks the player back out of the building instead.'
                                ],
                        ],
                        'Cutscene Repeats' => [
                                'explore-cutscene-repeat' => [
                                        [
                                                'radio' => [
                                                        'no',
                                                        'yes'
                                                ]
                                        ],
                                        'Whether this can happen more than once. A story beat happens once; talking to somebody is something you can do again, and should be.'
                                ],
                        ],

                        'Cutscene Repeats' => [
                                'explore-cutscene-repeat' => [
                                        [
                                                'radio' => [
                                                        'no',
                                                        'yes'
                                                ]
                                        ],
                                        'Whether this can happen more than once. A story beat happens once; talking to somebody is something you can do again, and should be.'
                                ],
                        ],

                        'Cutscene Area & Trigger' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this cutscene trigger will appear.'
                                ],
                                'explore-cutscene-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'height' => 'number',
                                                'width' => 'number',
                                        ],
                                        'Define the trigger area that starts this cutscene.'
                                ],
                        ],

                        'Cutscene Music & Audio' => [
                                'explore-cutscene-music' => [
                                        'upload',
                                        'Music that will play while this cutscene is active.'
                                ],
                                'explore-mute-music' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether the current area music should be muted during this cutscene.'
                                ],
                                'explore-engage-communicate' => [
                                        [
                                                'select' => $explore_communicate_array
                                        ],
                                        'Select a communication item that will be sent to the player after this cutscene.'
                                ],
                        ],

                        'Cutscene Availability & Materialization' => [
                                'explore-materialize-item-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Define a trigger that makes this cutscene available. Until activated, the cutscene trigger will remain hidden.'
                                ],
                                'explore-remove-after-cutscene' => [
                                        [
                                                'multiselect' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will remove this item after it finishes.'
                                ],
                                'explore-materialize-after-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will reveal this cutscene trigger after it is completed.'
                                ],
                                'explore-materialize-after-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will reveal this cutscene trigger after it is completed.'
                                ],
                                'explore-remove-after-focus' => [
                                        [
                                                'select' => $explore_focus_array
                                        ],
                                        'Select a focus view that, once completed, will remove this cutscene trigger.'
                                ],
                                'explore-materialize-after-item' => [
                                        [
                                                'select' => $explore_item_array
                                        ],
                                        'Select an item that, once completed, will review this cutscene trigger.'
                                ],
                                'explore-remove-after-item' => [
                                        [
                                                'select' => $explore_item_array
                                        ],
                                        'Select an item that, once completed, will remove this cutscene trigger.'
                                ],
                                'explore-materialize-after-focus' => [
                                        [
                                                'select' => $explore_focus_array
                                        ],
                                        'Select a focus view that will reveal this cutscene trigger after it is closed.'
                                ],
                                'explore-materialize-after-explainer' => [
                                        [
                                                'select' => $explore_explainer_array
                                        ],
                                        'Select an explainer that will reveal this cutscene trigger after it is closed.'
                                ],
                        ],

                        'Character & NPC Configuration' => [
                                'explore-cutscene-character-position' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                        ],
                                        'Set the position your character moves to before or after the cutscene.'
                                ],
                                'explore-cutscene-move-npc' => [
                                        [
                                                'trigger' => [
                                                        'radio' => [
                                                                'before',
                                                                'after'
                                                        ]
                                                ]
                                        ],
                                        'Choose whether the Main Character of NPC begins moving before or after the cutscene.'
                                ],
                                'explore-npc-face-me' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether the character should face the player during the cutscene.'
                                ],
                                'explore-path-after-cutscene' => [
                                        [
                                                'repeater' => [
                                                        'top' => 'number',
                                                        'left' => 'number'
                                                ]
                                        ],
                                        'Define the path the character will walk after the cutscene ends.'
                                ],
                                'explore-speed' => [
                                        'number',
                                        'Set how fast the character moves along the post-cutscene path.'
                                ],
                                'explore-time-between' => [
                                        'number',
                                        'Set the pause duration between each movement point in the character path.'
                                ],
                        ],

                        'Mission & Cutscene Integration' => [
                                'explore-mission-cutscene' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will trigger this cutscene upon completion.'
                                ],
                                'explore-mission-complete-cutscene' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will be marked complete after this cutscene finishes.'
                                ],
                        ],

                        'Cutscene Rewards & Progression' => [
                                'explore-value' => [
                                        'number',
                                        'The amount of reward granted for completing this cutscene. This is separate from mission rewards.'
                                ],
                                'explore-value-type' => [
                                        [
                                                'select' => $explore_value_array
                                        ],
                                        'Select the type of reward granted for completing this cutscene.'
                                ],
                                'explore-next-area' => [
                                        [
                                                'select' => $explore_area_array
                                        ],
                                        'Select the area the player will be sent to after this cutscene ends.'
                                ],
                                'explore-cutscene-next-area-position' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                        ],
                                        'Set the starting position for the character if the cutscene sends them to another area.'
                                ],
                                'explore-cutscene-boss' => [
                                        [
                                                'select' => $explore_enemy_array
                                        ],
                                        'Select the boss that will begin combat after this cutscene completes.'
                                ],
                        ],
                ],
                'explore-weapon' => [

                        'Crafting' => [
                                'explore-recipe' => [
                                        [
                                                'repeater' => [
                                                        'explore-ingredient' => 'ingredient',
                                                        'explore-amount'     => 'number',
                                                ]
                                        ],
                                        'What it takes to craft this at a crafting table: each ingredient, and how many of it. Leave empty for something that cannot be crafted.'
                                ],
                        ],

                        'Weapon Placement & Position' => [
                                'explore-top' => [
                                        'number',
                                        'The top position of this weapon within the area when it is placed for collection.'
                                ],
                                'explore-left' => [
                                        'number',
                                        'The left position of this weapon within the area when it is placed for collection.'
                                ],
                                'explore-height' => [
                                        'number',
                                        'The height of the weapon’s interaction area on the map.'
                                ],
                                'explore-width' => [
                                        'number',
                                        'The width of the weapon’s interaction area on the map.'
                                ],
                                'explore-shadow' => [
                                        'number',
                                        'While this weapon lies on the map, how far below it its shadow on the ground sits, as a percent of the shadow\'s height: 0 is tucked fully behind it, 10 just shows, 100 is all below it. Empty uses the Item shadow game option.'
                                ],
                                'explore-rotation' => [
                                        'number',
                                        'The visual rotation of this weapon on the map.'
                                ],
                                'explore-layer' => [
                                        'number',
                                        'Controls how this weapon is layered visually. Higher numbers appear in front of lower numbers.'
                                ],
                                'explore-weapon-held-width' => [
                                        'number',
                                        'Width (in pixels) of the weapon image when held/shown on the character. Leave empty to fall back to the weapon’s placement width.'
                                ],
                                'explore-weapon-held-height' => [
                                        'number',
                                        'Height (in pixels) of the weapon image when held/shown on the character. Leave empty to keep the image’s natural aspect ratio.'
                                ],
                                'explore-weapon-light' => [
                                        [
                                                'radio' => [
                                                        'no',
                                                        'yes'
                                                ]
                                        ],
                                        'A light source: while it is equipped, the ground around and in front of the player stays lit at night. A torch, a lantern. Only does anything in an area with Time of Day on.'
                                ],
                                'explore-weapon-light-radius' => [
                                        'number',
                                        'How far its light reaches, in pixels. Leave empty for 220.'
                                ],
                        ],

                        'Weapon Stats & Type' => [
                                'explore-use-level' => [
                                        'number',
                                        'The level a player must reach before they can equip this weapon. They can still pick it up and keep it. Empty or 0: any level.'
                                ],
                                'explore-attack-required' => [
                                        [
                                                'normal' => 'number',
                                                'heavy' => 'number',
                                                'charged' => 'number',
                                        ],
                                        'Define the damage values for each attack type of this weapon.'
                                ],
                                'explore-projectile' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether this weapon fires a projectile instead of performing a melee attack.'
                                ],
                                'explore-weapon-projectile' => [
                                        [
                                                'image-url' => 'upload',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Optional projectile image fired from the weapon (used with the "Shoot" motion, or whenever Projectile is set to "yes"). If left empty, the weapon image itself is thrown as the projectile.'
                                ],
                                'explore-weapon-projectile-facing' => [
                                        [
                                                'select' => [
                                                        'Up' => 'up',
                                                        'Down' => 'down',
                                                        'Left' => 'left',
                                                        'Right' => 'right',
                                                        'Top Right' => 'top-right',
                                                        'Top Left' => 'top-left',
                                                        'Bottom Right' => 'bottom-right',
                                                        'Bottom Left' => 'bottom-left',
                                                ]
                                        ],
                                        'The direction the projectile image points in its source art. The projectile is rotated so it points the way it is fired. Leave as None to fire the image without rotation.'
                                ],
                                'explore-weapon-ammo-cost' => [
                                        'number',
                                        'How much mana/ammo each shot costs (only used when the game has a mana bar). Leave empty for 1 per shot.'
                                ],
                                'explore-value-type-required' => [
                                        [
                                                'select' => ['Weapons' => 'weapons']
                                        ],
                                        'Defines the item category for this object.',
                                        'default' => 'weapons'
                                ],
                                'explore-weapon-sound' => [
                                        'upload',
                                        'The sound the weapon makes when used.'
                                ],
                                'explore-weapon-held-image' => [
                                        'upload',
                                        'Optional image shown in the character\'s hand when this weapon is equipped. Leave empty to use this weapon\'s featured image.'
                                ],
                                'explore-weapon-visibility' => [
                                        [
                                                'radio' => [
                                                        'always',
                                                        'attack'
                                                ]
                                        ],
                                        'When the weapon image appears on the character. "Always" keeps it held while idle and walking; "Attack" shows it only during an attack.',
                                        'default' => 'attack'
                                ],
                                'explore-weapon-motion' => [
                                        [
                                                'select' => [
                                                        'Swing' => 'swing',
                                                        'Thrust' => 'thrust',
                                                        'Shoot' => 'shoot',
                                                ]
                                        ],
                                        'How the weapon image animates on attack. Swing rotates it in an arc, Thrust pushes it forward and back, Shoot recoils and fires the weapon image as a projectile.',
                                        'default' => 'swing'
                                ],
                                'explore-weapon-facing' => [
                                        [
                                                'select' => [
                                                        'Up' => 'up',
                                                        'Down' => 'down',
                                                        'Left' => 'left',
                                                        'Right' => 'right',
                                                        'Top Right' => 'top-right',
                                                        'Top Left' => 'top-left',
                                                        'Bottom Right' => 'bottom-right',
                                                        'Bottom Left' => 'bottom-left',
                                                ]
                                        ],
                                        'The direction the weapon points in its source image. Used to rotate/flip the held image so it faces the way the character is facing. Use the diagonal options when the weapon runs corner-to-corner in the artwork. Leave as None to show the image without any rotation.'
                                ],
                                'explore-weapon-range' => [
                                        'number',
                                        'How far (in pixels) the weapon extends out from the player’s center in the direction they are facing. e.g. 20 makes it swing 20px out in front. Leave empty for 0 (centered).'
                                ],
                                'explore-weapon-vertical-offset' => [
                                        'number',
                                        'Moves the held weapon up or down on the character (in pixels). Negative moves it up, positive moves it down. Pairs with Range, which offsets it in the facing direction.'
                                ],
                                'explore-weapon-resting-position' => [
                                        [
                                                'select' => [
                                                        'In Hand' => 'in-hand',
                                                        'On Back' => 'on-back',
                                                        'On Hip' => 'on-hip',
                                                ]
                                        ],
                                        'Where the weapon sits when the character is not attacking (only applies when Visibility is "always"). In Hand keeps it pointed the way the character faces; On Back centers it on the character pointing down; On Hip is the same but dropped to hip level.',
                                        'default' => 'in-hand'
                                ]
                        ],

                        'Weapon Materialization & Visibility' => [
                                'explore-area' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area where this weapon can be found.'
                                ],
                                'explore-materialize-item-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Define a trigger that causes this weapon to appear. If set, the weapon remains hidden until triggered.'
                                ],
                                'explore-remove-after-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will remove this weapon after it finishes.'
                                ],
                                'explore-materialize-after-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will reveal this weapon after it finishes.'
                                ],
                                'explore-materialize-after-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will reveal this weapon after it is completed.'
                                ],
                        ],

                ],
                'explore-character' => [
                        'Character Placement & Position' => [
                                'explore-top' => [
                                        'number',
                                        'The top position of this character within the area.'
                                ],
                                'explore-left' => [
                                        'number',
                                        'The left position of this character within the area.'
                                ],
                                'explore-height-required' => [
                                        'number',
                                        'The height of this character’s interaction area.'
                                ],
                                'explore-width-required' => [
                                        'number',
                                        'The width of this character’s interaction area.'
                                ],
                                'explore-shadow' => [
                                        'number',
                                        'How far below this character its shadow on the ground sits, as a percent of the shadow\'s height: 0 is tucked fully behind them, 10 just shows, 100 is all below them. Empty uses the Character shadow game option.'
                                ],
                                'explore-character-images' => [
                                        $character_images,
                                        'The default images used for this character when no weapons or gear are equipped.'
                                ],
                        ],

                        'Character Identity & Visuals' => [
                                'explore-rotation' => [
                                        'number',
                                        'The visual rotation of this character.'
                                ],
                                'explore-layer' => [
                                        'number',
                                        'Controls how this character is layered visually. Higher numbers appear in front of lower numbers.'
                                ],
                                'explore-passable' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether this character can be walked over.'
                                ],
                                'explore-hitbox-inset' => [
                                        'number',
                                        'How many pixels smaller should the character\'s hitbox be. Affects all sides.'
                                ],
                                'explore-character-name' => [
                                        'text',
                                        'Optional display name that overrides the character’s default name.'
                                ],
                                'explore-character-hurt-sound' => [
                                        'upload',
                                        'The sound that plays when character is hurt.'
                                ],
                                'explore-ability' => [
                                        [
                                                'select' => [
                                                        'Speed' => 'speed',
                                                        'Strength' => 'strength',
                                                        'Defense' => 'defense',
                                                        'Hazard' => 'hazard',
                                                        'Programming' => 'programming',
                                                ]
                                        ],
                                        'Select the special ability this playable character has.'
                                ],
                                'explore-voice' => [
                                        [
                                                'select' => $this->getVoices()
                                        ],
                                        'Select the voice used for this character’s dialogue. Requires a Google Text-to-Speech API key.'
                                ],
                                'explore-crew-mate' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether this character can be collected and used as an additional playable character.'
                                ],
                                'explore-charge-glow-color' => [
                                        'color',
                                        'The color of the pulsating glow shown during a charged attack.'
                                ],
                                'explore-charge-glow-target' => [
                                        [
                                                'select' => [
                                                        'Character' => 'character',
                                                        'Weapon' => 'weapon',
                                                        'All' => 'all',
                                                ]
                                        ],
                                        'What the charged-attack glow emanates from: the character, the weapon, or both.',
                                        'default' => 'character'
                                ],
                                'explore-normal-attack-display-time' => [
                                        'number',
                                        'How long (in milliseconds) the normal attack image stays on screen. Increase this so animated (GIF) attack sprites have time to finish. Leave empty for the default.'
                                ],
                                'explore-heavy-attack-display-time' => [
                                        'number',
                                        'How long (in milliseconds) the heavy attack image stays on screen. Leave empty for the default.'
                                ],
                                'explore-charged-attack-display-time' => [
                                        'number',
                                        'How long (in milliseconds) the charged attack image stays on screen. Leave empty for the default.'
                                ],
                                'explore-damage-time' => [
                                        [
                                                'radio' => [
                                                        'start',
                                                        'end'
                                                ]
                                        ],
                                        'When during the attack animation damage is dealt: at the start of the attack, or at the end once the attack display time has elapsed. Defaults to start.'
                                ],
                        ],

                        'Weapon & Gear Configuration' => [
                                'explore-weapon-images' => [
                                        $weapon_images,
                                        'Character images that are shown when specific weapons are equipped.'
                                ],
                                'explore-weapon-choice' => [
                                        [
                                                'select' => $explore_weapon_array
                                        ],
                                        'Select the default weapon assigned to this playable character.'
                                ],
                        ],

                        'Defending' => [
                                'explore-npc-health' => [
                                        'number',
                                        'Give this character health and enemies will go for them as well as the player, choosing whichever is closer. At 0 they are defeated. Leave empty for a character enemies ignore.'
                                ],
                        ],

                        'Movement & Pathing' => [
                                'explore-speed' => [
                                        'number',
                                        'How fast this character moves, used both when they are the main character and when they walk as an NPC. Lower numbers move faster. Leave empty for the default of 16.'
                                ],
                                'explore-jump' => [
                                    'number',
                                    'The height of the character\'s jump. (requires gravity area)'
                                ],
                                'explore-double-jump' => [
                                        'number',
                                        'If set, the amount of jump height the double jump with give.'
                                ],
                                'explore-jump-sound' => [
                                    'upload',
                                    'The sound that plays when character jumps.'
                                ],
                                'explore-wanderer' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Enable wandering behavior. Wanderers move intelligently through available areas and ignore predefined paths.'
                                ],
                                'explore-path' => [
                                        [
                                                'repeater' => [
                                                        'top' => 'number',
                                                        'left' => 'number'
                                                ]
                                        ],
                                        'Define a fixed walking path for this character.'
                                ],
                                'explore-shop' => [
                                        [
                                                'select' => $explore_shop_array
                                        ],
                                        'Give this character a shop to keep. Talking to them opens it.'
                                ],
                                'explore-repeat' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether the defined walking path should loop when it reaches the end.'
                                ],
                                'explore-time-between' => [
                                        'number',
                                        'The pause duration between each movement point in the walking path.'
                                ],
                                'explore-path-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'height' => 'number',
                                                'width' => 'number',
                                                'cutscene' => [
                                                        'select' => $explore_cutscene_array
                                                ],
                                                'item' => [
                                                        'select' => $explore_item_array
                                                ],
                                        ],
                                        'Define triggers that cause this character to start moving.'
                                ],
                        ],

                        'Materialization & Visibility' => [
                                'explore-area' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this character will appear.'
                                ],
                                'explore-materialize-item-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Define a trigger that causes this character to appear. If set, the character remains hidden until triggered.'
                                ],
                                'explore-remove-after-cutscene' => [
                                        [
                                                'multiselect' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will remove this character after it finishes.'
                                ],
                                'explore-materialize-after-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will reveal this character after it finishes.'
                                ],
                                'explore-materialize-after-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will reveal this character after it is completed.'
                                ],
                        ],

                ],
                'explore-enemy' => [

                        'Enemy Placement & Position' => [
                                'explore-top-required' => [
                                        'number',
                                        'The top position of this enemy within the area.'
                                ],
                                'explore-left-required' => [
                                        'number',
                                        'The left position of this enemy within the area.'
                                ],
                                'explore-height-required' => [
                                        'number',
                                        'The height of this enemy’s interaction area.'
                                ],
                                'explore-width-required' => [
                                        'number',
                                        'The width of this enemy’s interaction area.'
                                ],
                                'explore-shadow' => [
                                        'number',
                                        'How far below this enemy its shadow on the ground sits, as a percent of the shadow\'s height: 0 is tucked fully behind it, 10 just shows, 100 is all below it. Empty uses the Enemy shadow game option.'
                                ],
                                'explore-enemy-type-required' => [
                                        [
                                                'select' => [
                                                        'Blocker' => 'blocker',
                                                        'Shooter' => 'shooter',
                                                        'Runner' => 'runner',
                                                        'Boss' => 'boss'
                                                ]
                                        ],
                                        'Select the enemy behavior type: Blocker (stationary), Shooter (fires projectiles), Runner (charges the player), or Boss (uses multi-phase attacks).'
                                ],
                                'explore-character-images' => [
                                        $character_images,
                                        'The images used to visually represent this enemy.'
                                ]
                        ],

                        'Enemy Identity & Visuals' => [
                                'explore-rotation' => [
                                        'number',
                                        'The visual rotation of this enemy.'
                                ],
                                'explore-layer' => [
                                        'number',
                                        'Controls how this enemy is layered visually. Higher numbers appear in front of lower numbers.'
                                ],
                                'explore-character-name' => [
                                        'text',
                                        'Optional display name that overrides the enemy’s default name.'
                                ],
                                'explore-enemy-sound' => [
                                        'upload',
                                        'The sound the enemy makes when walking used.'
                                ],
                                'explore-enemy-hurt-sound' => [
                                        'upload',
                                        'The sound the enemy makes when hurt.'
                                ],
                                'explore-value' => [
                                        'number',
                                        'The amount of damage this enemy deals to the player.'
                                ],
                                'explore-health-required' => [
                                        'number',
                                        'The total health points of this enemy.'
                                ],
                                'explore-voice' => [
                                        [
                                                'select' => $this->getVoices()
                                        ],
                                        'Select the voice used for this enemy’s dialogue or sounds.'
                                ],
                                'explore-reward-value' => [
                                        'number',
                                        'The reward or effect value applied when this enemy is killed.'
                                ],
                                'explore-value-type' => [
                                        [
                                                'select' => $explore_value_array
                                        ],
                                        'Select the type of reward granted when this enemy is killed.'
                                ],
                        ],

                        'Movement & Pathing' => [
                                'explore-speed' => [
                                        'number',
                                        'The movement speed of this enemy.'
                                ],
                                'explore-wanderer' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Enable wandering behavior so this enemy moves freely through available areas.'
                                ],
                                'explore-path' => [
                                        [
                                                'repeater' => [
                                                        'top'  => 'number',
                                                        'left' => 'number'
                                                ]
                                        ],
                                        'Define a fixed movement path for this enemy.'
                                ],
                                'explore-repeat' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether the movement path should repeat when it ends.'
                                ],
                                'explore-time-between' => [
                                        'number',
                                        'The pause duration between each movement point in the path.'
                                ],
                                'explore-path-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'height' => 'number',
                                                'width' => 'number',
                                                'cutscene' => [
                                                        'select' => $explore_cutscene_array
                                                ],
                                                'item' => [
                                                        'select' => $explore_item_array
                                                ],
                                        ],
                                        'Define triggers that cause this enemy to begin moving.'
                                ],
                        ],

                        'Spawning' => [
                                'explore-spawner' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Turn this enemy into a spawner. It is not on the map itself: copies of it appear at its position, one at a time.'
                                ],
                                'explore-spawn-amount' => [
                                        'number',
                                        'How many copies it sends. 0 keeps sending them for as long as the area is open.'
                                ],
                                'explore-spawn-interval' => [
                                        'number',
                                        'Seconds between copies. Defaults to 2.'
                                ],
                                'explore-spawn-alive' => [
                                        'number',
                                        'The most of its copies that can be on the map at once. Defaults to 8.'
                                ],
                        ],

                        'Materialization & Visibility' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this enemy will appear.'
                                ],
                                'explore-materialize-item-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Define a trigger that causes this enemy to appear. If set, the enemy remains hidden until triggered.'
                                ],
                                'explore-remove-after-cutscene' => [
                                        [
                                                'multiselect' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will remove this enemy after it finishes.'
                                ],
                                'explore-materialize-after-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will reveal this enemy after it finishes.'
                                ],
                                'explore-materialize-after-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will reveal this enemy after it is completed.'
                                ],
                        ],

                        'Projectile & Attack Configuration' => [
                                'explore-projectile' => [
                                        [
                                                'image-url' => 'upload',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Configure the projectile used by this enemy. Applies only to shooter and boss types.'
                                ],
                                'explore-projectile-facing' => [
                                        [
                                                'select' => [
                                                        'Up' => 'up',
                                                        'Down' => 'down',
                                                        'Left' => 'left',
                                                        'Right' => 'right',
                                                        'Top Right' => 'top-right',
                                                        'Top Left' => 'top-left',
                                                        'Bottom Right' => 'bottom-right',
                                                        'Bottom Left' => 'bottom-left',
                                                ]
                                        ],
                                        'The direction the projectile image points in its source art. The projectile is rotated to point the way it travels toward the player. Leave as None to fire the image without rotation.'
                                ],
                                'explore-enemy-speed' => [
                                        'number',
                                        'The speed at which this enemy’s projectiles move.'
                                ],
                                'explore-projectile-rate' => [
                                     'number',
                                     'The rate the projectiles will fire (1000 = 1 second)'
                                ],
                                'explore-projectile-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'height' => 'number',
                                                'width' => 'number',
                                        ],
                                        'Define the trigger area that causes this enemy to fire projectiles or start running.'
                                ],
                                'explore-attack-display-time' => [
                                        'number',
                                        'How long (in milliseconds) the enemy’s attack image stays on screen. Increase this so animated (GIF) attack sprites have time to finish. Leave empty for the default.'
                                ],
                                'explore-damage-time' => [
                                        [
                                                'radio' => [
                                                        'start',
                                                        'end'
                                                ]
                                        ],
                                        'When during the attack animation damage is dealt: at the start of the attack, or at the end once the attack display time has elapsed. Defaults to start.'
                                ],
                                'explore-chase-duration' => [
                                        'number',
                                        'Runner enemies with a movement path only. How long (in milliseconds) the enemy leaves its path to chase the player once they come in range. If it lands no hit in that time it returns to its path. Defaults to 4000.'
                                ],
                        ],

                        'Weakness & Boss Patterns' => [
                                'explore-weapon-weakness' => [
                                        [
                                                'select' => $explore_weapon_array
                                        ],
                                        'Select the weapon required to damage this enemy.'
                                ],
                                'explore-boss-waves' => [
                                        [
                                                'multiselect' => [
                                                        'Projectile' => 'projectile',
                                                        'Pulse Wave' => 'pulse-wave',
                                                        'Rush'       => 'rush',
                                                        'Auto Shoot' => 'auto-shoot',
                                                ]
                                        ],
                                        'Select the attack patterns this boss can use during combat. It moves to the next as its health drops past three quarters, half and a quarter. Rush charges at the player and hurts like a hazard on contact; Auto Shoot sprays shots in a line while turning a full circle.'
                                ],
                                'explore-boss-sequence' => [
                                        [
                                                'repeater' => [
                                                        'wave'    => 'bosswave',
                                                        'seconds' => 'number',
                                                ]
                                        ],
                                        'Optional. Waves in the order this boss uses them, each for its number of seconds, starting again from the top for as long as the fight lasts. A wave can appear more than once. When set, this replaces switching on health.'
                                ],
                                'explore-boss-difficulty' => [
                                        'number',
                                        'From 1 (gentle) to 10 (hardest). How fast Rush charges and how little warning it gives, and how fast Auto Shoot sprays. Leave empty for 5. Health, projectile rate and projectile speed are set in their own fields.'
                                ],
                                'explore-boss-bar' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Show this boss\'s name and health in a bar across the top of the screen during the fight, instead of the small bar over its head.'
                                ],
                        ],

                ],
                'explore-minigame' => [

                        'Minigame Placement & Access' => [
                                'explore-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select the mission that will be completed when this minigame is successfully finished.'
                                ],
                        ],

                        'Minigame Configuration' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this minigame will appear.'
                                ],
                                'explore-minigame-type-required' => [
                                        [
                                                'select' => ['Draggable' => 'draggable']
                                        ],
                                        'Select the type of minigame to use.'
                                ],
                                'explore-draggable-items' => [
                                        [
                                                'repeater' => [
                                                        'draggable-item' => 'upload',
                                                        'width'          => 'number',
                                                        'height'         => 'number',
                                                ]
                                        ],
                                        'Define the draggable objects required to complete the minigame. The featured image is used as the background.'
                                ],
                                'explore-translate-binary-word' => [
                                        'text',
                                        'Optional word the player must translate into binary to finish the minigame. Leave empty to disable this step.'
                                ],
                        ],

                        'Minigame Audio' => [
                                'explore-minigame-music' => [
                                        'upload',
                                        'Background music that plays while the minigame is active.'
                                ],
                        ],

                ],
                'explore-communicate' => [

                        'Communication Trigger Placement' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this communication trigger will appear.'
                                ],
                                'explore-top-required' => [
                                        'number',
                                        'The top position of the communication trigger within the area.'
                                ],
                                'explore-left-required' => [
                                        'number',
                                        'The left position of the communication trigger within the area.'
                                ],
                                'explore-height-required' => [
                                        'number',
                                        'The height of the communication trigger area.'
                                ],
                                'explore-width-required' => [
                                        'number',
                                        'The width of the communication trigger area.'
                                ],
                        ],

                        'Communication Type' => [
                                'explore-communicate-type-required' => [
                                        [
                                                'radio' => [
                                                        'text',
                                                        'voicemail'
                                                ]
                                        ],
                                        'Choose whether this communication is delivered as text or a voicemail.'
                                ],
                        ],

                        'Visibility' => [
                                'explore-materialize-item-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Define a trigger that causes this communication to appear. If set, it remains hidden until triggered.'
                                ],
                                'explore-remove-after-cutscene' => [
                                        [
                                                'multiselect' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will remove this communication after it finishes.'
                                ],
                                'explore-materialize-after-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will reveal this communication after it finishes.'
                                ],
                                'explore-materialize-after-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will reveal this communication after it is completed.'
                                ],
                        ],

                ],
                'explore-explainer' => [

                        'Explainer Placement' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => array_merge(['Lose Message' => 'lose-message'], $explore_area_array)
                                        ],
                                        'Select the area(s) where this explainer trigger will appear.'
                                ],
                                'explore-top' => [
                                        'number',
                                        'number',
                                        'The top position of the explainer. Used for map and menu types; ignored for fullscreen.'
                                ],
                                'explore-left' => [
                                        'number',
                                        'The left position of the explainer. Used for map and menu types; ignored for fullscreen.'
                                ],
                                'explore-height-required' => [
                                        'number',
                                        'The height of the explainer popup.'
                                ],
                                'explore-width-required' => [
                                        'number',
                                        'The width of the explainer popup. Acts as max width when using fullscreen.'
                                ],
                                'explore-explainer-type-required' => [
                                        [
                                                'radio' => [
                                                        'map',
                                                        'menu',
                                                        'fullscreen'
                                                ]
                                        ],
                                        'Choose how the explainer is displayed: Map (fixed in the map), Menu (floating in the HUD), or Fullscreen (centered overlay).'
                                ],
                                'explore-explainer-trigger-required' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Define the trigger area that causes this explainer to appear.'
                                ],
                        ],

                        'Explainer Type & Display' => [
                                'explore-explainer-arrow' => [
                                        [
                                                'orientation' => [
                                                        'radio' => [
                                                                'top',
                                                                'bottom'
                                                        ]
                                                ],
                                                'side' => [
                                                        'radio' => [
                                                                'left',
                                                                'right'
                                                        ]
                                                ],
                                                'rotate' => 'number',
                                        ],
                                        'Configure the arrow that visually points to the element being explained.'
                                ],
                                'explore-sound-byte' => [
                                        'upload',
                                        'Audio that plays when the explainer appears, typically voice narration.'
                                ],
                                'explore-mute-music' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether the current area music should be muted during this explainer popup.'
                                ],
                        ],

                        'Trigger & Visibility' => [
                                'explore-click-close' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Allow clicking on the explainer to close it?'
                                ],
                                'explore-the-end' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'The End: when Yes, closing this explainer restarts the game (wipes saved progress and returns to the start). Where the game is one building in a larger world, it walks the player back out of the building instead.'
                                ],
                                'explore-auto-close' => [
                                        'number',
                                        'Auto-close this explainer after this many milliseconds. Leave empty or 0 to keep it open until the player closes it.'
                                ],
                                'explore-materialize-item-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Define a trigger that causes this explainer to appear. If set, it remains hidden until triggered.'
                                ],
                                'explore-remove-after-cutscene' => [
                                        [
                                                'multiselect' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will remove this item after it finishes.'
                                ],
                                'explore-materialize-after-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will reveal this explainer after it finishes.'
                                ],
                                'explore-materialize-after-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will reveal this explainer after it is completed.'
                                ],
                        ],

                ],
                'explore-point' => [
                        'Crafting' => [
                                'explore-recipe' => [
                                        [
                                                'repeater' => [
                                                        'explore-ingredient' => 'ingredient',
                                                        'explore-amount'     => 'number',
                                                ]
                                        ],
                                        'What it takes to craft this at a crafting table: each ingredient, and how many of it. Leave empty for something that cannot be crafted.'
                                ],
                        ],

                        'Placement & Size' => [
                                'explore-top-required' => [
                                        'number',
                                        'The top position of this item within the area.'
                                ],
                                'explore-left-required' => [
                                        'number',
                                        'The left position of this item within the area.'
                                ],
                                'explore-height-required' => [
                                        'number',
                                        'The height of this item’s interaction area.'
                                ],
                                'explore-width-required' => [
                                        'number',
                                        'The width of this item’s interaction area.'
                                ],
                                'explore-shadow' => [
                                        'number',
                                        'How far below this item its shadow on the ground sits, as a percent of the shadow\'s height: 0 is tucked fully behind it, 10 just shows, 100 is all below it. Empty uses the Item shadow game option.'
                                ],
                        ],

                        'Extras, Interaction & Behavior' => [
                                'explore-interaction-type' => [
                                        [
                                                'select' => [
                                                        'Collectable' => 'collectable',
                                                        'Breakable' => 'breakable',
                                                        'Draggable' => 'draggable',
                                                        'Hazard' => 'hazard',
                                                        'Clickable' => 'clickable',
                                                        'Crafting' => 'crafting',
                                                        'Action key (for plugins)' => 'interact',
                                                        'Lock' => 'lock',
                                                        'Key' => 'key',
                                                ]
                                        ],
                                        'Define how the player interacts with this item. Crafting makes it a crafting table: walking up to it and pressing the action key opens the crafting menu. A Key is picked up into Items; with it equipped, touching its Lock opens the lock and uses the key up.'
                                ],
                                'explore-counterpart' => [
                                        [
                                                'select' => $explore_item_array
                                        ],
                                        'For a Lock or a Key: the item it goes with. Set it on either one. An opened lock disappears, or shows its Interacted image when Disappear is no.'
                                ],
                                'explore-rotation' => [
                                        'number',
                                        'The visual rotation of this item.'
                                ],
                                'explore-layer' => [
                                        'number',
                                        'Controls visual stacking order. Higher numbers appear in front of lower numbers.'
                                ],
                                'explore-video-override' => [
                                        'upload',
                                        'Optional video that replaces the featured image when this item is displayed.'
                                ],
                                'explore-value' => [
                                        'number',
                                        'The reward or effect value applied when this item is interacted with.'
                                ],
                                'explore-value-type' => [
                                        [
                                                'select' => $explore_value_array
                                        ],
                                        'Select the type of reward granted when this item is collected or broken.'
                                ],
                                'explore-use-level' => [
                                        'number',
                                        'For gear: the level a player must reach before they can equip it. They can still pick it up and keep it. Empty or 0: any level.'
                                ],
                                'explore-interacted' => [
                                        'upload',
                                        'Image shown after the item has been interacted with, if it does not disappear.'
                                ],
                                'explore-interaction-sound' => [
                                        'upload',
                                        'Sound that plays when the player interacts with this item, in whatever way its interaction type works: picking it up, breaking it, grabbing it to drag, being hurt by it, clicking it, opening the lock, or using the action key on it.'
                                ],
                                'explore-interacted-every' => [
                                        'number',
                                        'Swap to the interacted image on its own, every this many milliseconds, then back to the normal image. Needs an interacted image. Empty or 0: off.'
                                ],
                                'explore-interacted-hold' => [
                                        'number',
                                        'How long the interacted image stays before changing back, in milliseconds. Empty or 0: the same as the swap time above.'
                                ],
                                'explore-passable' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether the player can walk over this item after interacting with it.'
                                ],
                                'explore-illuminate' => [
                                        [
                                                'radio' => [
                                                        'no',
                                                        'yes'
                                                ]
                                        ],
                                        'Lights up at night: the item and a circle around it stay as bright as day while the rest of the area is dark. A street light, a lamp, a campfire. Only does anything in an area with Time of Day on.'
                                ],
                                'explore-illuminate-radius' => [
                                        'number',
                                        'How far its light reaches, in pixels from the middle of the item. Leave empty for 250.'
                                ],
                                'explore-partial-pass' => [
                                        [
                                                'radio' => [
                                                        'no',
                                                        'yes'
                                                ]
                                        ],
                                        'Part of it can be walked through: from one side, as far in as you say, so a player can walk behind a lamp post or a tree and only bump into its base. Drawn in front of the player while they are behind it, at its Layer, and behind them once they are in front.'
                                ],
                                'explore-pass-side' => [
                                        [
                                                'select' => [
                                                        'Top'    => 'top',
                                                        'Bottom' => 'bottom',
                                                        'Left'   => 'left',
                                                        'Right'  => 'right',
                                                ]
                                        ],
                                        'Which side can be walked into. Top, for something standing up out of the ground.'
                                ],
                                'explore-pass-depth' => [
                                        'number',
                                        'How many pixels in from that side can be walked through. The rest is solid: a 300px tall post walked through from the top by 280 is solid only in its bottom 20. Leave empty for 90% of its height (or width, from the left or right).'
                                ],
                                'explore-disappear' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether this item should be removed from the map after interaction.'
                                ],
                                'explore-gravity' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Choose whether this item should respect gravity in gravity physics enabled areas.'
                                ],
                                'explore-is-strong' => [
                                        [
                                                'radio' => [
                                                        'yes',
                                                        'no'
                                                ]
                                        ],
                                        'Require the Strength ability in order to interact with this item.'
                                ],
                                'explore-redirect-path' => [
                                        'url',
                                        'The url that the user will be sent to after interacting with this item.'
                                ]
                        ],

                        'Triggers & Visibility' => [
                                'explore-area-required' => [
                                        [
                                                'multiselect' => $explore_area_array
                                        ],
                                        'Select the area(s) where this item will appear.'
                                ],
                                'explore-materialize-item-trigger' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                        ],
                                        'Define a trigger that causes this item to appear. If set, it remains hidden until triggered.'
                                ],
                                'explore-remove-after-cutscene' => [
                                        [
                                                'multiselect' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will remove this item after it finishes.'
                                ],
                                'explore-remove-after-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will remove this item after its complete.'
                                ],
                                'explore-materialize-after-cutscene' => [
                                        [
                                                'select' => $explore_cutscene_array
                                        ],
                                        'Select a cutscene that will reveal this item after it finishes.'
                                ],
                                'explore-materialize-after-mission' => [
                                        [
                                                'select' => $explore_mission_array
                                        ],
                                        'Select a mission that will reveal this item after it is completed.'
                                ],
                                'explore-materialize-after-item' => [
                                        [
                                                'select' => $explore_item_array
                                        ],
                                        'Select an item that will reveal this item after it is interacted with.'
                                ],
                        ],

                        'Draggable & Timer Config' => [
                                'explore-drag-dest' => [
                                        [
                                                'top' => 'number',
                                                'left' => 'number',
                                                'width' => 'number',
                                                'height' => 'number',
                                                'image' => 'upload',
                                                'mission' => [
                                                        'select' => $explore_mission_array
                                                ],
                                                'remove-after' => [
                                                        'radio' => [
                                                                'yes',
                                                                'no'
                                                        ]
                                                ],
                                                'offset' => 'number',
                                                'materialize-after-cutscene' => [
                                                        'select' => $explore_cutscene_array
                                                ],
                                        ],
                                        'Define a destination and outcome for draggable items.'
                                ],
                                'explore-timer' => [
                                        [
                                                'time' => 'number',
                                                'trigger' => [
                                                        'select' => $explore_item_array
                                                ],
                                        ],
                                        'Configure this item as part of a timed sequence. Multiple timer items must reference each other with the same duration.'
                                ],
                        ],

                        'Minigame Association' => [
                                'explore-minigame' => [
                                        [
                                                'select' => $explore_minigame_array
                                        ],
                                        'Select a minigame that will start when this item is interacted with.'
                                ],
                        ],

                ],
        ];

        return $post_type_specific[$post_type] ?? [];
    }

    public function getVoices(): array
    {
        return [
                ['name' => 'af-ZA-Standard-A', 'language' => 'af-ZA', 'gender' => 'FEMALE'],
                ['name' => 'am-ET-Standard-A', 'language' => 'am-ET', 'gender' => 'FEMALE'],
                ['name' => 'am-ET-Standard-B', 'language' => 'am-ET', 'gender' => 'MALE'],
                ['name' => 'am-ET-Wavenet-A', 'language' => 'am-ET', 'gender' => 'FEMALE'],
                ['name' => 'am-ET-Wavenet-B', 'language' => 'am-ET', 'gender' => 'MALE'],
                ['name' => 'ar-XA-Standard-A', 'language' => 'ar-XA', 'gender' => 'FEMALE'],
                ['name' => 'ar-XA-Standard-B', 'language' => 'ar-XA', 'gender' => 'MALE'],
                ['name' => 'ar-XA-Standard-C', 'language' => 'ar-XA', 'gender' => 'MALE'],
                ['name' => 'ar-XA-Standard-D', 'language' => 'ar-XA', 'gender' => 'FEMALE'],
                ['name' => 'ar-XA-Wavenet-A', 'language' => 'ar-XA', 'gender' => 'FEMALE'],
                ['name' => 'ar-XA-Wavenet-B', 'language' => 'ar-XA', 'gender' => 'MALE'],
                ['name' => 'ar-XA-Wavenet-C', 'language' => 'ar-XA', 'gender' => 'MALE'],
                ['name' => 'ar-XA-Wavenet-D', 'language' => 'ar-XA', 'gender' => 'FEMALE'],
                ['name' => 'bg-BG-Standard-A', 'language' => 'bg-BG', 'gender' => 'FEMALE'],
                ['name' => 'bg-BG-Standard-B', 'language' => 'bg-BG', 'gender' => 'FEMALE'],
                ['name' => 'bn-IN-Standard-A', 'language' => 'bn-IN', 'gender' => 'FEMALE'],
                ['name' => 'bn-IN-Standard-B', 'language' => 'bn-IN', 'gender' => 'MALE'],
                ['name' => 'bn-IN-Standard-C', 'language' => 'bn-IN', 'gender' => 'FEMALE'],
                ['name' => 'bn-IN-Standard-D', 'language' => 'bn-IN', 'gender' => 'MALE'],
                ['name' => 'bn-IN-Wavenet-A', 'language' => 'bn-IN', 'gender' => 'FEMALE'],
                ['name' => 'bn-IN-Wavenet-B', 'language' => 'bn-IN', 'gender' => 'MALE'],
                ['name' => 'bn-IN-Wavenet-C', 'language' => 'bn-IN', 'gender' => 'FEMALE'],
                ['name' => 'bn-IN-Wavenet-D', 'language' => 'bn-IN', 'gender' => 'MALE'],
                ['name' => 'ca-ES-Standard-A', 'language' => 'ca-ES', 'gender' => 'FEMALE'],
                ['name' => 'ca-ES-Standard-B', 'language' => 'ca-ES', 'gender' => 'FEMALE'],
                ['name' => 'cmn-CN-Standard-A', 'language' => 'cmn-CN', 'gender' => 'FEMALE'],
                ['name' => 'cmn-CN-Standard-B', 'language' => 'cmn-CN', 'gender' => 'MALE'],
                ['name' => 'cmn-CN-Standard-C', 'language' => 'cmn-CN', 'gender' => 'MALE'],
                ['name' => 'cmn-CN-Standard-D', 'language' => 'cmn-CN', 'gender' => 'FEMALE'],
                ['name' => 'cmn-CN-Wavenet-A', 'language' => 'cmn-CN', 'gender' => 'FEMALE'],
                ['name' => 'cmn-CN-Wavenet-B', 'language' => 'cmn-CN', 'gender' => 'MALE'],
                ['name' => 'cmn-CN-Wavenet-C', 'language' => 'cmn-CN', 'gender' => 'MALE'],
                ['name' => 'cmn-CN-Wavenet-D', 'language' => 'cmn-CN', 'gender' => 'FEMALE'],
                ['name' => 'cmn-TW-Standard-A', 'language' => 'cmn-TW', 'gender' => 'FEMALE'],
                ['name' => 'cmn-TW-Standard-B', 'language' => 'cmn-TW', 'gender' => 'MALE'],
                ['name' => 'cmn-TW-Standard-C', 'language' => 'cmn-TW', 'gender' => 'MALE'],
                ['name' => 'cmn-TW-Wavenet-A', 'language' => 'cmn-TW', 'gender' => 'FEMALE'],
                ['name' => 'cmn-TW-Wavenet-B', 'language' => 'cmn-TW', 'gender' => 'MALE'],
                ['name' => 'cmn-TW-Wavenet-C', 'language' => 'cmn-TW', 'gender' => 'MALE'],
                ['name' => 'cs-CZ-Standard-A', 'language' => 'cs-CZ', 'gender' => 'FEMALE'],
                ['name' => 'cs-CZ-Standard-B', 'language' => 'cs-CZ', 'gender' => 'FEMALE'],
                ['name' => 'cs-CZ-Wavenet-A', 'language' => 'cs-CZ', 'gender' => 'FEMALE'],
                ['name' => 'cs-CZ-Wavenet-B', 'language' => 'cs-CZ', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Neural2-D', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Neural2-F', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Standard-A', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Standard-C', 'language' => 'da-DK', 'gender' => 'MALE'],
                ['name' => 'da-DK-Standard-D', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Standard-E', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Standard-F', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Standard-G', 'language' => 'da-DK', 'gender' => 'MALE'],
                ['name' => 'da-DK-Wavenet-A', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Wavenet-C', 'language' => 'da-DK', 'gender' => 'MALE'],
                ['name' => 'da-DK-Wavenet-D', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Wavenet-E', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Wavenet-F', 'language' => 'da-DK', 'gender' => 'FEMALE'],
                ['name' => 'da-DK-Wavenet-G', 'language' => 'da-DK', 'gender' => 'MALE'],
                ['name' => 'de-DE-Journey-D', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Journey-F', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Journey-O', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Neural2-A', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Neural2-B', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Neural2-C', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Neural2-D', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Neural2-F', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Neural2-G', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Neural2-H', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Polyglot-1', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Standard-A', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Standard-B', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Standard-C', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Standard-D', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Standard-E', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Standard-F', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Standard-G', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Standard-H', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Studio-B', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Studio-C', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Wavenet-A', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Wavenet-B', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Wavenet-C', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Wavenet-D', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Wavenet-E', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'de-DE-Wavenet-F', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Wavenet-G', 'language' => 'de-DE', 'gender' => 'FEMALE'],
                ['name' => 'de-DE-Wavenet-H', 'language' => 'de-DE', 'gender' => 'MALE'],
                ['name' => 'el-GR-Standard-A', 'language' => 'el-GR', 'gender' => 'FEMALE'],
                ['name' => 'el-GR-Standard-B', 'language' => 'el-GR', 'gender' => 'FEMALE'],
                ['name' => 'el-GR-Wavenet-A', 'language' => 'el-GR', 'gender' => 'FEMALE'],
                ['name' => 'el-GR-Wavenet-B', 'language' => 'el-GR', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Journey-D', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-AU-Journey-F', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Journey-O', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Neural2-A', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Neural2-B', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-AU-Neural2-C', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Neural2-D', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-AU-News-E', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-News-F', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-News-G', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-AU-Polyglot-1', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-AU-Standard-A', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Standard-B', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-AU-Standard-C', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Standard-D', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-AU-Wavenet-A', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Wavenet-B', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-AU-Wavenet-C', 'language' => 'en-AU', 'gender' => 'FEMALE'],
                ['name' => 'en-AU-Wavenet-D', 'language' => 'en-AU', 'gender' => 'MALE'],
                ['name' => 'en-GB-Journey-D', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Journey-F', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Journey-O', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Neural2-A', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Neural2-B', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Neural2-C', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Neural2-D', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Neural2-F', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Neural2-N', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Neural2-O', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-News-G', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-News-H', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-News-I', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-News-J', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-News-K', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-News-L', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-News-M', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Standard-A', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Standard-B', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Standard-C', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Standard-D', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Standard-F', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Standard-N', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Standard-O', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Studio-B', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Studio-C', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Wavenet-A', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Wavenet-B', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Wavenet-C', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Wavenet-D', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-GB-Wavenet-F', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Wavenet-N', 'language' => 'en-GB', 'gender' => 'FEMALE'],
                ['name' => 'en-GB-Wavenet-O', 'language' => 'en-GB', 'gender' => 'MALE'],
                ['name' => 'en-IN-Journey-D', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-IN-Journey-F', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Journey-O', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Neural2-A', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Neural2-B', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-IN-Neural2-C', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-IN-Neural2-D', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Standard-A', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Standard-B', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-IN-Standard-C', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-IN-Standard-D', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Standard-E', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Standard-F', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-IN-Wavenet-A', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Wavenet-B', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-IN-Wavenet-C', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-IN-Wavenet-D', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Wavenet-E', 'language' => 'en-IN', 'gender' => 'FEMALE'],
                ['name' => 'en-IN-Wavenet-F', 'language' => 'en-IN', 'gender' => 'MALE'],
                ['name' => 'en-US-Casual-K', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Journey-D', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Journey-F', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Journey-O', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Neural2-A', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Neural2-C', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Neural2-D', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Neural2-E', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Neural2-F', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Neural2-G', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Neural2-H', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Neural2-I', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Neural2-J', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-News-K', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-News-L', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-News-N', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Polyglot-1', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Standard-A', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Standard-B', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Standard-C', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Standard-D', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Standard-E', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Standard-F', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Standard-G', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Standard-H', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Standard-I', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Standard-J', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Studio-O', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Studio-Q', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Wavenet-A', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Wavenet-B', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Wavenet-C', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Wavenet-D', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Wavenet-E', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Wavenet-F', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Wavenet-G', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Wavenet-H', 'language' => 'en-US', 'gender' => 'FEMALE'],
                ['name' => 'en-US-Wavenet-I', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'en-US-Wavenet-J', 'language' => 'en-US', 'gender' => 'MALE'],
                ['name' => 'es-ES-Journey-D', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Journey-F', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Journey-O', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Neural2-A', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Neural2-B', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Neural2-C', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Neural2-D', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Neural2-E', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Neural2-F', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Neural2-G', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Neural2-H', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Polyglot-1', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Standard-A', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Standard-B', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Standard-C', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Standard-D', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Standard-E', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Standard-F', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Standard-G', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Standard-H', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Studio-C', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Studio-F', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Wavenet-B', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Wavenet-C', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Wavenet-D', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Wavenet-E', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Wavenet-F', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-ES-Wavenet-G', 'language' => 'es-ES', 'gender' => 'MALE'],
                ['name' => 'es-ES-Wavenet-H', 'language' => 'es-ES', 'gender' => 'FEMALE'],
                ['name' => 'es-US-Journey-D', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-Journey-F', 'language' => 'es-US', 'gender' => 'FEMALE'],
                ['name' => 'es-US-Journey-O', 'language' => 'es-US', 'gender' => 'FEMALE'],
                ['name' => 'es-US-Neural2-A', 'language' => 'es-US', 'gender' => 'FEMALE'],
                ['name' => 'es-US-Neural2-B', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-Neural2-C', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-News-D', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-News-E', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-News-F', 'language' => 'es-US', 'gender' => 'FEMALE'],
                ['name' => 'es-US-News-G', 'language' => 'es-US', 'gender' => 'FEMALE'],
                ['name' => 'es-US-Polyglot-1', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-Standard-A', 'language' => 'es-US', 'gender' => 'FEMALE'],
                ['name' => 'es-US-Standard-B', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-Standard-C', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-Studio-B', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-Wavenet-A', 'language' => 'es-US', 'gender' => 'FEMALE'],
                ['name' => 'es-US-Wavenet-B', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'es-US-Wavenet-C', 'language' => 'es-US', 'gender' => 'MALE'],
                ['name' => 'et-EE-Standard-A', 'language' => 'et-EE', 'gender' => 'MALE'],
                ['name' => 'eu-ES-Standard-A', 'language' => 'eu-ES', 'gender' => 'FEMALE'],
                ['name' => 'eu-ES-Standard-B', 'language' => 'eu-ES', 'gender' => 'FEMALE'],
                ['name' => 'fi-FI-Standard-A', 'language' => 'fi-FI', 'gender' => 'FEMALE'],
                ['name' => 'fi-FI-Standard-B', 'language' => 'fi-FI', 'gender' => 'FEMALE'],
                ['name' => 'fi-FI-Wavenet-A', 'language' => 'fi-FI', 'gender' => 'FEMALE'],
                ['name' => 'fi-FI-Wavenet-B', 'language' => 'fi-FI', 'gender' => 'FEMALE'],
                ['name' => 'fil-PH-Standard-A', 'language' => 'fil-PH', 'gender' => 'FEMALE'],
                ['name' => 'fil-PH-Standard-B', 'language' => 'fil-PH', 'gender' => 'FEMALE'],
                ['name' => 'fil-PH-Standard-C', 'language' => 'fil-PH', 'gender' => 'MALE'],
                ['name' => 'fil-PH-Standard-D', 'language' => 'fil-PH', 'gender' => 'MALE'],
                ['name' => 'fil-PH-Wavenet-A', 'language' => 'fil-PH', 'gender' => 'FEMALE'],
                ['name' => 'fil-PH-Wavenet-B', 'language' => 'fil-PH', 'gender' => 'FEMALE'],
                ['name' => 'fil-PH-Wavenet-C', 'language' => 'fil-PH', 'gender' => 'MALE'],
                ['name' => 'fil-PH-Wavenet-D', 'language' => 'fil-PH', 'gender' => 'MALE'],
                ['name' => 'fil-ph-Neural2-A', 'language' => 'fil-PH', 'gender' => 'FEMALE'],
                ['name' => 'fil-ph-Neural2-D', 'language' => 'fil-PH', 'gender' => 'MALE'],
                ['name' => 'fr-CA-Journey-D', 'language' => 'fr-CA', 'gender' => 'MALE'],
                ['name' => 'fr-CA-Journey-F', 'language' => 'fr-CA', 'gender' => 'FEMALE'],
                ['name' => 'fr-CA-Journey-O', 'language' => 'fr-CA', 'gender' => 'FEMALE'],
                ['name' => 'fr-CA-Neural2-A', 'language' => 'fr-CA', 'gender' => 'FEMALE'],
                ['name' => 'fr-CA-Neural2-B', 'language' => 'fr-CA', 'gender' => 'MALE'],
                ['name' => 'fr-CA-Neural2-C', 'language' => 'fr-CA', 'gender' => 'FEMALE'],
                ['name' => 'fr-CA-Neural2-D', 'language' => 'fr-CA', 'gender' => 'MALE'],
                ['name' => 'fr-CA-Standard-A', 'language' => 'fr-CA', 'gender' => 'FEMALE'],
                ['name' => 'fr-CA-Standard-B', 'language' => 'fr-CA', 'gender' => 'MALE'],
                ['name' => 'fr-CA-Standard-C', 'language' => 'fr-CA', 'gender' => 'FEMALE'],
                ['name' => 'fr-CA-Standard-D', 'language' => 'fr-CA', 'gender' => 'MALE'],
                ['name' => 'fr-CA-Wavenet-A', 'language' => 'fr-CA', 'gender' => 'FEMALE'],
                ['name' => 'fr-CA-Wavenet-B', 'language' => 'fr-CA', 'gender' => 'MALE'],
                ['name' => 'fr-CA-Wavenet-C', 'language' => 'fr-CA', 'gender' => 'FEMALE'],
                ['name' => 'fr-CA-Wavenet-D', 'language' => 'fr-CA', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Journey-D', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Journey-F', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Journey-O', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Neural2-A', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Neural2-B', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Neural2-C', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Neural2-D', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Neural2-E', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Neural2-F', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Neural2-G', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Polyglot-1', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Standard-A', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Standard-B', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Standard-C', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Standard-D', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Standard-E', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Standard-F', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Standard-G', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Studio-A', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Studio-D', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Wavenet-A', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Wavenet-B', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Wavenet-C', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Wavenet-D', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'fr-FR-Wavenet-E', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Wavenet-F', 'language' => 'fr-FR', 'gender' => 'FEMALE'],
                ['name' => 'fr-FR-Wavenet-G', 'language' => 'fr-FR', 'gender' => 'MALE'],
                ['name' => 'gl-ES-Standard-A', 'language' => 'gl-ES', 'gender' => 'FEMALE'],
                ['name' => 'gl-ES-Standard-B', 'language' => 'gl-ES', 'gender' => 'FEMALE'],
                ['name' => 'gu-IN-Standard-A', 'language' => 'gu-IN', 'gender' => 'FEMALE'],
                ['name' => 'gu-IN-Standard-B', 'language' => 'gu-IN', 'gender' => 'MALE'],
                ['name' => 'gu-IN-Standard-C', 'language' => 'gu-IN', 'gender' => 'FEMALE'],
                ['name' => 'gu-IN-Standard-D', 'language' => 'gu-IN', 'gender' => 'MALE'],
                ['name' => 'gu-IN-Wavenet-A', 'language' => 'gu-IN', 'gender' => 'FEMALE'],
                ['name' => 'gu-IN-Wavenet-B', 'language' => 'gu-IN', 'gender' => 'MALE'],
                ['name' => 'gu-IN-Wavenet-C', 'language' => 'gu-IN', 'gender' => 'FEMALE'],
                ['name' => 'gu-IN-Wavenet-D', 'language' => 'gu-IN', 'gender' => 'MALE'],
                ['name' => 'he-IL-Standard-A', 'language' => 'he-IL', 'gender' => 'FEMALE'],
                ['name' => 'he-IL-Standard-B', 'language' => 'he-IL', 'gender' => 'MALE'],
                ['name' => 'he-IL-Standard-C', 'language' => 'he-IL', 'gender' => 'FEMALE'],
                ['name' => 'he-IL-Standard-D', 'language' => 'he-IL', 'gender' => 'MALE'],
                ['name' => 'he-IL-Wavenet-A', 'language' => 'he-IL', 'gender' => 'FEMALE'],
                ['name' => 'he-IL-Wavenet-B', 'language' => 'he-IL', 'gender' => 'MALE'],
                ['name' => 'he-IL-Wavenet-C', 'language' => 'he-IL', 'gender' => 'FEMALE'],
                ['name' => 'he-IL-Wavenet-D', 'language' => 'he-IL', 'gender' => 'MALE'],
                ['name' => 'hi-IN-Neural2-A', 'language' => 'hi-IN', 'gender' => 'FEMALE'],
                ['name' => 'hi-IN-Neural2-B', 'language' => 'hi-IN', 'gender' => 'MALE'],
                ['name' => 'hi-IN-Neural2-C', 'language' => 'hi-IN', 'gender' => 'MALE'],
                ['name' => 'hi-IN-Neural2-D', 'language' => 'hi-IN', 'gender' => 'FEMALE'],
                ['name' => 'hi-IN-Standard-A', 'language' => 'hi-IN', 'gender' => 'FEMALE'],
                ['name' => 'hi-IN-Standard-B', 'language' => 'hi-IN', 'gender' => 'MALE'],
                ['name' => 'hi-IN-Standard-C', 'language' => 'hi-IN', 'gender' => 'MALE'],
                ['name' => 'hi-IN-Standard-D', 'language' => 'hi-IN', 'gender' => 'FEMALE'],
                ['name' => 'hi-IN-Standard-E', 'language' => 'hi-IN', 'gender' => 'FEMALE'],
                ['name' => 'hi-IN-Standard-F', 'language' => 'hi-IN', 'gender' => 'MALE'],
                ['name' => 'hi-IN-Wavenet-A', 'language' => 'hi-IN', 'gender' => 'FEMALE'],
                ['name' => 'hi-IN-Wavenet-B', 'language' => 'hi-IN', 'gender' => 'MALE'],
                ['name' => 'hi-IN-Wavenet-C', 'language' => 'hi-IN', 'gender' => 'MALE'],
                ['name' => 'hi-IN-Wavenet-D', 'language' => 'hi-IN', 'gender' => 'FEMALE'],
                ['name' => 'hi-IN-Wavenet-E', 'language' => 'hi-IN', 'gender' => 'FEMALE'],
                ['name' => 'hi-IN-Wavenet-F', 'language' => 'hi-IN', 'gender' => 'MALE'],
                ['name' => 'hu-HU-Standard-A', 'language' => 'hu-HU', 'gender' => 'FEMALE'],
                ['name' => 'hu-HU-Standard-B', 'language' => 'hu-HU', 'gender' => 'FEMALE'],
                ['name' => 'hu-HU-Wavenet-A', 'language' => 'hu-HU', 'gender' => 'FEMALE'],
                ['name' => 'id-ID-Standard-A', 'language' => 'id-ID', 'gender' => 'FEMALE'],
                ['name' => 'id-ID-Standard-B', 'language' => 'id-ID', 'gender' => 'MALE'],
                ['name' => 'id-ID-Standard-C', 'language' => 'id-ID', 'gender' => 'MALE'],
                ['name' => 'id-ID-Standard-D', 'language' => 'id-ID', 'gender' => 'FEMALE'],
                ['name' => 'id-ID-Wavenet-A', 'language' => 'id-ID', 'gender' => 'FEMALE'],
                ['name' => 'id-ID-Wavenet-B', 'language' => 'id-ID', 'gender' => 'MALE'],
                ['name' => 'id-ID-Wavenet-C', 'language' => 'id-ID', 'gender' => 'MALE'],
                ['name' => 'id-ID-Wavenet-D', 'language' => 'id-ID', 'gender' => 'FEMALE'],
                ['name' => 'is-IS-Standard-A', 'language' => 'is-IS', 'gender' => 'FEMALE'],
                ['name' => 'is-IS-Standard-B', 'language' => 'is-IS', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Journey-D', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'it-IT-Journey-F', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Journey-O', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Neural2-A', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Neural2-C', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'it-IT-Neural2-F', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'it-IT-Standard-A', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Standard-B', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Standard-C', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'it-IT-Standard-D', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'it-IT-Standard-E', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Standard-F', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'it-IT-Wavenet-A', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Wavenet-B', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Wavenet-C', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'it-IT-Wavenet-D', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'it-IT-Wavenet-E', 'language' => 'it-IT', 'gender' => 'FEMALE'],
                ['name' => 'it-IT-Wavenet-F', 'language' => 'it-IT', 'gender' => 'MALE'],
                ['name' => 'ja-JP-Neural2-B', 'language' => 'ja-JP', 'gender' => 'FEMALE'],
                ['name' => 'ja-JP-Neural2-C', 'language' => 'ja-JP', 'gender' => 'MALE'],
                ['name' => 'ja-JP-Neural2-D', 'language' => 'ja-JP', 'gender' => 'MALE'],
                ['name' => 'ja-JP-Standard-A', 'language' => 'ja-JP', 'gender' => 'FEMALE'],
                ['name' => 'ja-JP-Standard-B', 'language' => 'ja-JP', 'gender' => 'FEMALE'],
                ['name' => 'ja-JP-Standard-C', 'language' => 'ja-JP', 'gender' => 'MALE'],
                ['name' => 'ja-JP-Standard-D', 'language' => 'ja-JP', 'gender' => 'MALE'],
                ['name' => 'ja-JP-Wavenet-A', 'language' => 'ja-JP', 'gender' => 'FEMALE'],
                ['name' => 'ja-JP-Wavenet-B', 'language' => 'ja-JP', 'gender' => 'FEMALE'],
                ['name' => 'ja-JP-Wavenet-C', 'language' => 'ja-JP', 'gender' => 'MALE'],
                ['name' => 'ja-JP-Wavenet-D', 'language' => 'ja-JP', 'gender' => 'MALE'],
                ['name' => 'kn-IN-Standard-A', 'language' => 'kn-IN', 'gender' => 'FEMALE'],
                ['name' => 'kn-IN-Standard-B', 'language' => 'kn-IN', 'gender' => 'MALE'],
                ['name' => 'kn-IN-Standard-C', 'language' => 'kn-IN', 'gender' => 'FEMALE'],
                ['name' => 'kn-IN-Standard-D', 'language' => 'kn-IN', 'gender' => 'MALE'],
                ['name' => 'kn-IN-Wavenet-A', 'language' => 'kn-IN', 'gender' => 'FEMALE'],
                ['name' => 'kn-IN-Wavenet-B', 'language' => 'kn-IN', 'gender' => 'MALE'],
                ['name' => 'kn-IN-Wavenet-C', 'language' => 'kn-IN', 'gender' => 'FEMALE'],
                ['name' => 'kn-IN-Wavenet-D', 'language' => 'kn-IN', 'gender' => 'MALE'],
                ['name' => 'ko-KR-Neural2-A', 'language' => 'ko-KR', 'gender' => 'FEMALE'],
                ['name' => 'ko-KR-Neural2-B', 'language' => 'ko-KR', 'gender' => 'FEMALE'],
                ['name' => 'ko-KR-Neural2-C', 'language' => 'ko-KR', 'gender' => 'MALE'],
                ['name' => 'ko-KR-Standard-A', 'language' => 'ko-KR', 'gender' => 'FEMALE'],
                ['name' => 'ko-KR-Standard-B', 'language' => 'ko-KR', 'gender' => 'FEMALE'],
                ['name' => 'ko-KR-Standard-C', 'language' => 'ko-KR', 'gender' => 'MALE'],
                ['name' => 'ko-KR-Standard-D', 'language' => 'ko-KR', 'gender' => 'MALE'],
                ['name' => 'ko-KR-Wavenet-A', 'language' => 'ko-KR', 'gender' => 'FEMALE'],
                ['name' => 'ko-KR-Wavenet-B', 'language' => 'ko-KR', 'gender' => 'FEMALE'],
                ['name' => 'ko-KR-Wavenet-C', 'language' => 'ko-KR', 'gender' => 'MALE'],
                ['name' => 'ko-KR-Wavenet-D', 'language' => 'ko-KR', 'gender' => 'MALE'],
                ['name' => 'lt-LT-Standard-A', 'language' => 'lt-LT', 'gender' => 'MALE'],
                ['name' => 'lt-LT-Standard-B', 'language' => 'lt-LT', 'gender' => 'MALE'],
                ['name' => 'lv-LV-Standard-A', 'language' => 'lv-LV', 'gender' => 'MALE'],
                ['name' => 'lv-LV-Standard-B', 'language' => 'lv-LV', 'gender' => 'MALE'],
                ['name' => 'ml-IN-Standard-A', 'language' => 'ml-IN', 'gender' => 'FEMALE'],
                ['name' => 'ml-IN-Standard-B', 'language' => 'ml-IN', 'gender' => 'MALE'],
                ['name' => 'ml-IN-Standard-C', 'language' => 'ml-IN', 'gender' => 'FEMALE'],
                ['name' => 'ml-IN-Standard-D', 'language' => 'ml-IN', 'gender' => 'MALE'],
                ['name' => 'ml-IN-Wavenet-A', 'language' => 'ml-IN', 'gender' => 'FEMALE'],
                ['name' => 'ml-IN-Wavenet-B', 'language' => 'ml-IN', 'gender' => 'MALE'],
                ['name' => 'ml-IN-Wavenet-C', 'language' => 'ml-IN', 'gender' => 'FEMALE'],
                ['name' => 'ml-IN-Wavenet-D', 'language' => 'ml-IN', 'gender' => 'MALE'],
                ['name' => 'mr-IN-Standard-A', 'language' => 'mr-IN', 'gender' => 'FEMALE'],
                ['name' => 'mr-IN-Standard-B', 'language' => 'mr-IN', 'gender' => 'MALE'],
                ['name' => 'mr-IN-Standard-C', 'language' => 'mr-IN', 'gender' => 'FEMALE'],
                ['name' => 'mr-IN-Wavenet-A', 'language' => 'mr-IN', 'gender' => 'FEMALE'],
                ['name' => 'mr-IN-Wavenet-B', 'language' => 'mr-IN', 'gender' => 'MALE'],
                ['name' => 'mr-IN-Wavenet-C', 'language' => 'mr-IN', 'gender' => 'FEMALE'],
                ['name' => 'ms-MY-Standard-A', 'language' => 'ms-MY', 'gender' => 'FEMALE'],
                ['name' => 'ms-MY-Standard-B', 'language' => 'ms-MY', 'gender' => 'MALE'],
                ['name' => 'ms-MY-Standard-C', 'language' => 'ms-MY', 'gender' => 'FEMALE'],
                ['name' => 'ms-MY-Standard-D', 'language' => 'ms-MY', 'gender' => 'MALE'],
                ['name' => 'ms-MY-Wavenet-A', 'language' => 'ms-MY', 'gender' => 'FEMALE'],
                ['name' => 'ms-MY-Wavenet-B', 'language' => 'ms-MY', 'gender' => 'MALE'],
                ['name' => 'ms-MY-Wavenet-C', 'language' => 'ms-MY', 'gender' => 'FEMALE'],
                ['name' => 'ms-MY-Wavenet-D', 'language' => 'ms-MY', 'gender' => 'MALE'],
                ['name' => 'nb-NO-Standard-A', 'language' => 'nb-NO', 'gender' => 'FEMALE'],
                ['name' => 'nb-NO-Standard-B', 'language' => 'nb-NO', 'gender' => 'MALE'],
                ['name' => 'nb-NO-Standard-C', 'language' => 'nb-NO', 'gender' => 'FEMALE'],
                ['name' => 'nb-NO-Standard-D', 'language' => 'nb-NO', 'gender' => 'MALE'],
                ['name' => 'nb-NO-Standard-E', 'language' => 'nb-NO', 'gender' => 'FEMALE'],
                ['name' => 'nb-NO-Standard-F', 'language' => 'nb-NO', 'gender' => 'FEMALE'],
                ['name' => 'nb-NO-Standard-G', 'language' => 'nb-NO', 'gender' => 'MALE'],
                ['name' => 'nb-NO-Wavenet-A', 'language' => 'nb-NO', 'gender' => 'FEMALE'],
                ['name' => 'nb-NO-Wavenet-B', 'language' => 'nb-NO', 'gender' => 'MALE'],
                ['name' => 'nb-NO-Wavenet-C', 'language' => 'nb-NO', 'gender' => 'FEMALE'],
                ['name' => 'nb-NO-Wavenet-D', 'language' => 'nb-NO', 'gender' => 'MALE'],
                ['name' => 'nb-NO-Wavenet-E', 'language' => 'nb-NO', 'gender' => 'FEMALE'],
                ['name' => 'nb-NO-Wavenet-F', 'language' => 'nb-NO', 'gender' => 'FEMALE'],
                ['name' => 'nb-NO-Wavenet-G', 'language' => 'nb-NO', 'gender' => 'MALE'],
                ['name' => 'nl-BE-Standard-A', 'language' => 'nl-BE', 'gender' => 'FEMALE'],
                ['name' => 'nl-BE-Standard-B', 'language' => 'nl-BE', 'gender' => 'MALE'],
                ['name' => 'nl-BE-Standard-C', 'language' => 'nl-BE', 'gender' => 'FEMALE'],
                ['name' => 'nl-BE-Standard-D', 'language' => 'nl-BE', 'gender' => 'MALE'],
                ['name' => 'nl-BE-Wavenet-A', 'language' => 'nl-BE', 'gender' => 'FEMALE'],
                ['name' => 'nl-BE-Wavenet-B', 'language' => 'nl-BE', 'gender' => 'MALE'],
                ['name' => 'nl-BE-Wavenet-C', 'language' => 'nl-BE', 'gender' => 'FEMALE'],
                ['name' => 'nl-BE-Wavenet-D', 'language' => 'nl-BE', 'gender' => 'MALE'],
                ['name' => 'nl-NL-Standard-A', 'language' => 'nl-NL', 'gender' => 'FEMALE'],
                ['name' => 'nl-NL-Standard-B', 'language' => 'nl-NL', 'gender' => 'MALE'],
                ['name' => 'nl-NL-Standard-C', 'language' => 'nl-NL', 'gender' => 'MALE'],
                ['name' => 'nl-NL-Standard-D', 'language' => 'nl-NL', 'gender' => 'FEMALE'],
                ['name' => 'nl-NL-Standard-E', 'language' => 'nl-NL', 'gender' => 'FEMALE'],
                ['name' => 'nl-NL-Standard-F', 'language' => 'nl-NL', 'gender' => 'FEMALE'],
                ['name' => 'nl-NL-Standard-G', 'language' => 'nl-NL', 'gender' => 'MALE'],
                ['name' => 'nl-NL-Wavenet-A', 'language' => 'nl-NL', 'gender' => 'FEMALE'],
                ['name' => 'nl-NL-Wavenet-B', 'language' => 'nl-NL', 'gender' => 'MALE'],
                ['name' => 'nl-NL-Wavenet-C', 'language' => 'nl-NL', 'gender' => 'MALE'],
                ['name' => 'nl-NL-Wavenet-D', 'language' => 'nl-NL', 'gender' => 'FEMALE'],
                ['name' => 'nl-NL-Wavenet-E', 'language' => 'nl-NL', 'gender' => 'FEMALE'],
                ['name' => 'nl-NL-Wavenet-F', 'language' => 'nl-NL', 'gender' => 'FEMALE'],
                ['name' => 'nl-NL-Wavenet-G', 'language' => 'nl-NL', 'gender' => 'MALE'],
                ['name' => 'pa-IN-Standard-A', 'language' => 'pa-IN', 'gender' => 'FEMALE'],
                ['name' => 'pa-IN-Standard-B', 'language' => 'pa-IN', 'gender' => 'MALE'],
                ['name' => 'pa-IN-Standard-C', 'language' => 'pa-IN', 'gender' => 'FEMALE'],
                ['name' => 'pa-IN-Standard-D', 'language' => 'pa-IN', 'gender' => 'MALE'],
                ['name' => 'pa-IN-Wavenet-A', 'language' => 'pa-IN', 'gender' => 'FEMALE'],
                ['name' => 'pa-IN-Wavenet-B', 'language' => 'pa-IN', 'gender' => 'MALE'],
                ['name' => 'pa-IN-Wavenet-C', 'language' => 'pa-IN', 'gender' => 'FEMALE'],
                ['name' => 'pa-IN-Wavenet-D', 'language' => 'pa-IN', 'gender' => 'MALE'],
                ['name' => 'pl-PL-Standard-A', 'language' => 'pl-PL', 'gender' => 'FEMALE'],
                ['name' => 'pl-PL-Standard-B', 'language' => 'pl-PL', 'gender' => 'MALE'],
                ['name' => 'pl-PL-Standard-C', 'language' => 'pl-PL', 'gender' => 'MALE'],
                ['name' => 'pl-PL-Standard-D', 'language' => 'pl-PL', 'gender' => 'FEMALE'],
                ['name' => 'pl-PL-Standard-E', 'language' => 'pl-PL', 'gender' => 'FEMALE'],
                ['name' => 'pl-PL-Standard-F', 'language' => 'pl-PL', 'gender' => 'FEMALE'],
                ['name' => 'pl-PL-Standard-G', 'language' => 'pl-PL', 'gender' => 'MALE'],
                ['name' => 'pl-PL-Wavenet-A', 'language' => 'pl-PL', 'gender' => 'FEMALE'],
                ['name' => 'pl-PL-Wavenet-B', 'language' => 'pl-PL', 'gender' => 'MALE'],
                ['name' => 'pl-PL-Wavenet-C', 'language' => 'pl-PL', 'gender' => 'MALE'],
                ['name' => 'pl-PL-Wavenet-D', 'language' => 'pl-PL', 'gender' => 'FEMALE'],
                ['name' => 'pl-PL-Wavenet-E', 'language' => 'pl-PL', 'gender' => 'FEMALE'],
                ['name' => 'pl-PL-Wavenet-F', 'language' => 'pl-PL', 'gender' => 'FEMALE'],
                ['name' => 'pl-PL-Wavenet-G', 'language' => 'pl-PL', 'gender' => 'MALE'],
                ['name' => 'pt-BR-Neural2-A', 'language' => 'pt-BR', 'gender' => 'FEMALE'],
                ['name' => 'pt-BR-Neural2-B', 'language' => 'pt-BR', 'gender' => 'MALE'],
                ['name' => 'pt-BR-Neural2-C', 'language' => 'pt-BR', 'gender' => 'FEMALE'],
                ['name' => 'pt-BR-Standard-A', 'language' => 'pt-BR', 'gender' => 'FEMALE'],
                ['name' => 'pt-BR-Standard-B', 'language' => 'pt-BR', 'gender' => 'MALE'],
                ['name' => 'pt-BR-Standard-C', 'language' => 'pt-BR', 'gender' => 'FEMALE'],
                ['name' => 'pt-BR-Standard-D', 'language' => 'pt-BR', 'gender' => 'FEMALE'],
                ['name' => 'pt-BR-Standard-E', 'language' => 'pt-BR', 'gender' => 'MALE'],
                ['name' => 'pt-BR-Wavenet-A', 'language' => 'pt-BR', 'gender' => 'FEMALE'],
                ['name' => 'pt-BR-Wavenet-B', 'language' => 'pt-BR', 'gender' => 'MALE'],
                ['name' => 'pt-BR-Wavenet-C', 'language' => 'pt-BR', 'gender' => 'FEMALE'],
                ['name' => 'pt-BR-Wavenet-D', 'language' => 'pt-BR', 'gender' => 'FEMALE'],
                ['name' => 'pt-BR-Wavenet-E', 'language' => 'pt-BR', 'gender' => 'MALE'],
                ['name' => 'pt-PT-Standard-A', 'language' => 'pt-PT', 'gender' => 'FEMALE'],
                ['name' => 'pt-PT-Standard-B', 'language' => 'pt-PT', 'gender' => 'MALE'],
                ['name' => 'pt-PT-Standard-C', 'language' => 'pt-PT', 'gender' => 'MALE'],
                ['name' => 'pt-PT-Standard-D', 'language' => 'pt-PT', 'gender' => 'FEMALE'],
                ['name' => 'pt-PT-Standard-E', 'language' => 'pt-PT', 'gender' => 'FEMALE'],
                ['name' => 'pt-PT-Standard-F', 'language' => 'pt-PT', 'gender' => 'MALE'],
                ['name' => 'pt-PT-Wavenet-A', 'language' => 'pt-PT', 'gender' => 'FEMALE'],
                ['name' => 'pt-PT-Wavenet-B', 'language' => 'pt-PT', 'gender' => 'MALE'],
                ['name' => 'pt-PT-Wavenet-C', 'language' => 'pt-PT', 'gender' => 'MALE'],
                ['name' => 'pt-PT-Wavenet-D', 'language' => 'pt-PT', 'gender' => 'FEMALE'],
                ['name' => 'pt-PT-Wavenet-E', 'language' => 'pt-PT', 'gender' => 'FEMALE'],
                ['name' => 'pt-PT-Wavenet-F', 'language' => 'pt-PT', 'gender' => 'MALE'],
                ['name' => 'ro-RO-Standard-A', 'language' => 'ro-RO', 'gender' => 'FEMALE'],
                ['name' => 'ro-RO-Standard-B', 'language' => 'ro-RO', 'gender' => 'FEMALE'],
                ['name' => 'ro-RO-Wavenet-A', 'language' => 'ro-RO', 'gender' => 'FEMALE'],
                ['name' => 'ro-RO-Wavenet-B', 'language' => 'ro-RO', 'gender' => 'FEMALE'],
                ['name' => 'ru-RU-Standard-A', 'language' => 'ru-RU', 'gender' => 'FEMALE'],
                ['name' => 'ru-RU-Standard-B', 'language' => 'ru-RU', 'gender' => 'MALE'],
                ['name' => 'ru-RU-Standard-C', 'language' => 'ru-RU', 'gender' => 'FEMALE'],
                ['name' => 'ru-RU-Standard-D', 'language' => 'ru-RU', 'gender' => 'MALE'],
                ['name' => 'ru-RU-Standard-E', 'language' => 'ru-RU', 'gender' => 'FEMALE'],
                ['name' => 'ru-RU-Wavenet-A', 'language' => 'ru-RU', 'gender' => 'FEMALE'],
                ['name' => 'ru-RU-Wavenet-B', 'language' => 'ru-RU', 'gender' => 'MALE'],
                ['name' => 'ru-RU-Wavenet-C', 'language' => 'ru-RU', 'gender' => 'FEMALE'],
                ['name' => 'ru-RU-Wavenet-D', 'language' => 'ru-RU', 'gender' => 'MALE'],
                ['name' => 'ru-RU-Wavenet-E', 'language' => 'ru-RU', 'gender' => 'FEMALE'],
                ['name' => 'sk-SK-Standard-A', 'language' => 'sk-SK', 'gender' => 'FEMALE'],
                ['name' => 'sk-SK-Standard-B', 'language' => 'sk-SK', 'gender' => 'FEMALE'],
                ['name' => 'sk-SK-Wavenet-A', 'language' => 'sk-SK', 'gender' => 'FEMALE'],
                ['name' => 'sk-SK-Wavenet-B', 'language' => 'sk-SK', 'gender' => 'FEMALE'],
                ['name' => 'sr-RS-Standard-A', 'language' => 'sr-RS', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Standard-A', 'language' => 'sv-SE', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Standard-B', 'language' => 'sv-SE', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Standard-C', 'language' => 'sv-SE', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Standard-D', 'language' => 'sv-SE', 'gender' => 'MALE'],
                ['name' => 'sv-SE-Standard-E', 'language' => 'sv-SE', 'gender' => 'MALE'],
                ['name' => 'sv-SE-Standard-F', 'language' => 'sv-SE', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Standard-G', 'language' => 'sv-SE', 'gender' => 'MALE'],
                ['name' => 'sv-SE-Wavenet-A', 'language' => 'sv-SE', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Wavenet-B', 'language' => 'sv-SE', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Wavenet-C', 'language' => 'sv-SE', 'gender' => 'MALE'],
                ['name' => 'sv-SE-Wavenet-D', 'language' => 'sv-SE', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Wavenet-E', 'language' => 'sv-SE', 'gender' => 'MALE'],
                ['name' => 'sv-SE-Wavenet-F', 'language' => 'sv-SE', 'gender' => 'FEMALE'],
                ['name' => 'sv-SE-Wavenet-G', 'language' => 'sv-SE', 'gender' => 'MALE'],
                ['name' => 'ta-IN-Standard-A', 'language' => 'ta-IN', 'gender' => 'FEMALE'],
                ['name' => 'ta-IN-Standard-B', 'language' => 'ta-IN', 'gender' => 'MALE'],
                ['name' => 'ta-IN-Standard-C', 'language' => 'ta-IN', 'gender' => 'FEMALE'],
                ['name' => 'ta-IN-Standard-D', 'language' => 'ta-IN', 'gender' => 'MALE'],
                ['name' => 'ta-IN-Wavenet-A', 'language' => 'ta-IN', 'gender' => 'FEMALE'],
                ['name' => 'ta-IN-Wavenet-B', 'language' => 'ta-IN', 'gender' => 'MALE'],
                ['name' => 'ta-IN-Wavenet-C', 'language' => 'ta-IN', 'gender' => 'FEMALE'],
                ['name' => 'ta-IN-Wavenet-D', 'language' => 'ta-IN', 'gender' => 'MALE'],
                ['name' => 'te-IN-Standard-A', 'language' => 'te-IN', 'gender' => 'FEMALE'],
                ['name' => 'te-IN-Standard-B', 'language' => 'te-IN', 'gender' => 'MALE'],
                ['name' => 'te-IN-Standard-C', 'language' => 'te-IN', 'gender' => 'FEMALE'],
                ['name' => 'te-IN-Standard-D', 'language' => 'te-IN', 'gender' => 'MALE'],
                ['name' => 'th-TH-Neural2-C', 'language' => 'th-TH', 'gender' => 'FEMALE'],
                ['name' => 'th-TH-Standard-A', 'language' => 'th-TH', 'gender' => 'FEMALE'],
                ['name' => 'tr-TR-Standard-A', 'language' => 'tr-TR', 'gender' => 'FEMALE'],
                ['name' => 'tr-TR-Standard-B', 'language' => 'tr-TR', 'gender' => 'MALE'],
                ['name' => 'tr-TR-Standard-C', 'language' => 'tr-TR', 'gender' => 'FEMALE'],
                ['name' => 'tr-TR-Standard-D', 'language' => 'tr-TR', 'gender' => 'FEMALE'],
                ['name' => 'tr-TR-Standard-E', 'language' => 'tr-TR', 'gender' => 'MALE'],
                ['name' => 'tr-TR-Wavenet-A', 'language' => 'tr-TR', 'gender' => 'FEMALE'],
                ['name' => 'tr-TR-Wavenet-B', 'language' => 'tr-TR', 'gender' => 'MALE'],
                ['name' => 'tr-TR-Wavenet-C', 'language' => 'tr-TR', 'gender' => 'FEMALE'],
                ['name' => 'tr-TR-Wavenet-D', 'language' => 'tr-TR', 'gender' => 'FEMALE'],
                ['name' => 'tr-TR-Wavenet-E', 'language' => 'tr-TR', 'gender' => 'MALE'],
                ['name' => 'uk-UA-Standard-A', 'language' => 'uk-UA', 'gender' => 'FEMALE'],
                ['name' => 'uk-UA-Wavenet-A', 'language' => 'uk-UA', 'gender' => 'FEMALE'],
                ['name' => 'ur-IN-Standard-A', 'language' => 'ur-IN', 'gender' => 'FEMALE'],
                ['name' => 'ur-IN-Standard-B', 'language' => 'ur-IN', 'gender' => 'MALE'],
                ['name' => 'ur-IN-Wavenet-A', 'language' => 'ur-IN', 'gender' => 'FEMALE'],
                ['name' => 'ur-IN-Wavenet-B', 'language' => 'ur-IN', 'gender' => 'MALE'],
                ['name' => 'vi-VN-Neural2-A', 'language' => 'vi-VN', 'gender' => 'FEMALE'],
                ['name' => 'vi-VN-Neural2-D', 'language' => 'vi-VN', 'gender' => 'MALE'],
                ['name' => 'vi-VN-Standard-A', 'language' => 'vi-VN', 'gender' => 'FEMALE'],
                ['name' => 'vi-VN-Standard-B', 'language' => 'vi-VN', 'gender' => 'MALE'],
                ['name' => 'vi-VN-Standard-C', 'language' => 'vi-VN', 'gender' => 'FEMALE'],
                ['name' => 'vi-VN-Standard-D', 'language' => 'vi-VN', 'gender' => 'MALE'],
                ['name' => 'vi-VN-Wavenet-A', 'language' => 'vi-VN', 'gender' => 'FEMALE'],
                ['name' => 'vi-VN-Wavenet-B', 'language' => 'vi-VN', 'gender' => 'MALE'],
                ['name' => 'vi-VN-Wavenet-C', 'language' => 'vi-VN', 'gender' => 'FEMALE'],
                ['name' => 'vi-VN-Wavenet-D', 'language' => 'vi-VN', 'gender' => 'MALE'],
                ['name' => 'yue-HK-Standard-A', 'language' => 'yue-HK', 'gender' => 'FEMALE'],
                ['name' => 'yue-HK-Standard-B', 'language' => 'yue-HK', 'gender' => 'MALE'],
                ['name' => 'yue-HK-Standard-C', 'language' => 'yue-HK', 'gender' => 'FEMALE'],
                ['name' => 'yue-HK-Standard-D', 'language' => 'yue-HK', 'gender' => 'MALE'],
        ];
    }

    /**
     * Get meta html.
     * @param $orbem_studio_key
     * @param $value
     * @param $orbem_studio_meta_values
     * @param bool|string $orbem_studio_main_key
     * @param bool|string|array $orbem_studio_sub_value
     * @param bool|int $orbem_studio_repeat_index
     * @param bool $orbem_studio_required
     * @return false|string
     */
    public static function getMetaHtml($orbem_studio_key, $value, $orbem_studio_meta_values, bool|string $orbem_studio_main_key = false, bool|string|array $orbem_studio_sub_value = false, bool|int $orbem_studio_repeat_index = false, bool $orbem_studio_required = false): false|string
    {
        ob_start();
        if ( false === is_array($value)) {
            include plugin_dir_path(__FILE__) . "../templates/meta/fields/$value.php";
        }

        return ob_get_clean();
    }

    /**
     * Util to add image upload html for fields
     * @param $name
     * @param $slug
     * @param $values
     * @param bool $required
     * @return bool|string
     */
    public static function imageUploadHTML($name, $slug, $values, bool $required = false): bool|string
    {
        ob_start();
        ?>
        <div class="explore-image-field">
            <p>
            <h3>
                <?php
                $is_required = $required || str_contains($name, 'required');
                $name        = str_replace(' required', '', $name); // Remove required flag.

                if (false === empty($name)) {
                    echo esc_html($name) . ($is_required ? '<sup>*</sup>' : '');
                }
                ?>
            </h3>
            <?php if (false === empty($values) && false === str_contains($values, '.webm') && false === str_contains($values, '.mp4') && false === str_contains($values, '.mp3') && false === str_contains($values, '.wav')) : ?>
                <img src="<?php echo esc_url($values); ?>" width="80" />
                <br>
            <?php endif; ?>
            <input type="text" id="<?php echo esc_attr($slug); ?>" name="<?php echo esc_attr($slug); ?>" value="<?php echo esc_attr($values); ?>" class="widefat explore-upload-field" readonly<?php echo $is_required ? ' required ' : ''; ?> />
            </p>
            <p>
                <button type="button" class="upload_image_button button"><?php esc_html_e('Select', 'orbem-studio'); ?></button>
                <button type="button" class="remove_image_button button"><?php esc_html_e('Remove', 'orbem-studio'); ?></button>
            </p>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * @action explore-communication-type_edit_form_fields
     * @param $term
     * @return void
     */
    public function addTaxonomyImageUpload($term): void
    {
        $orbem_studio_meta_values           = get_term_meta($term->term_id, 'explore-background', true);
        $orbem_studio_allowed_tags          = wp_kses_allowed_html( 'post' );
        $orbem_studio_allowed_tags['input'] = [
                'value' => true,
                'type'  => true,
                'id'    => true,
                'class' => true,
        ];

        echo '<h2>Communicator Background</h2>';
        echo '<h4>Insert the background image that will show as the communicator device. Text and voice messages will show on top of it like a cell phone.</h4>';
        echo wp_kses(self::imageUploadHTML('',  'explore-background', $orbem_studio_meta_values), $orbem_studio_allowed_tags);
    }

    /**
     * Save communication type term meta
     * @action edited_explore-communication-type
     */
    public function saveCommunicationTypeMeta($term_id): void
    {
        $background_url = filter_input(INPUT_POST, 'explore-background', FILTER_SANITIZE_URL);

        if (true === isset($background_url)) {
            update_term_meta($term_id, 'explore-background', $background_url);
        }
    }
}
