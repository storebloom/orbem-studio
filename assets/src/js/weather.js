/** Weather: drizzle, rain, snow, wind and lightning over an area. */

import '../sass/weather.scss';

/** How long each kind has its turn under "Always". */
const CYCLE = 10 * 60 * 1000;

/** The most stretches of weather in a day, by frequency. */
const MOST = { often: 4, occasionally: 2, rarely: 1 };

/** The fewest, by frequency: "often" has weather every day. */
const LEAST = { often: 2 };

/** How long a stretch lasts, shortest and longest, as a share of a day. */
const SPELL = [2 / 24, 4 / 24];

/** Clear sky kept either side of a stretch, as a share of its part of the day. */
const MARGIN = 0.125;

/** The layers. */
const LAYERS = {
    rain: [
        { name: 'near', tw: 256, th: 512, count: 26, len: 20, width: 1.3, alpha: 0.55, speed: 1050 },
        { name: 'far', tw: 224, th: 448, count: 34, len: 12, width: 1, alpha: 0.3, speed: 700 },
    ],
    drizzle: [
        { name: 'near', tw: 256, th: 512, count: 18, len: 9, width: 1, alpha: 0.45, speed: 560 },
        { name: 'far', tw: 224, th: 448, count: 22, len: 6, width: 1, alpha: 0.28, speed: 400 },
    ],
    snow: [
        { name: 'near', tw: 512, th: 512, count: 30, radius: [1.6, 3], alpha: 0.9, speed: 55, sway: 3.2 },
        { name: 'far', tw: 416, th: 416, count: 34, radius: [0.8, 1.6], alpha: 0.6, speed: 32, sway: 4.6 },
    ],
    wind: [
        { name: 'gust', tw: 896, th: 448, count: 3, len: 160, alpha: 0.16, speed: 760 },
    ],
};

/** How dark each kind makes the area. */
const DIM = { rain: 0.18, lightning: 0.28 };

/** How long the fade in and out takes (the CSS transition), in ms. */
const FADE = 6000;

/** How long settled snow or rain takes to cover the ground, and to go once it stops, in ms. */
const SETTLE = { rise: 150000, fall: 300000 };

/** The covers others hear about (orbem:weather-cover) when one is crossed. */
const COVER_STEPS = [0.3, 0.6];

const state = {
    root: null,
    layers: [],
    key: '',
    chosen: [],
    kinds: [],
    kindsKey: '',
    swapTimer: 0,
    frequency: 'always',
    seed: 0,
    skew: 0,
    on: false,
    shown: false,
    loop: 0,
    strikeTimer: 0,
    coverKey: '',
};

function container() {
    return document.querySelector('.game-container');
}

/** The game is showing: no start screen, and the player is drawn. */
function playing() {
    return !document.querySelector('.explore-overlay')
        && !!document.querySelector('#map-character .map-character-icon.engage');
}

/** What is falling right now (not everything the builder chose). */
function has(kind) {
    return state.kinds.includes(kind);
}

// When

/** 0–1 from two whole numbers, the same on every page. */
function hash(a, b) {
    let h = Math.imul(a ^ 0x9e3779b9, 0x85ebca6b) ^ Math.imul(b + 0x632be5ab, 0xc2b2ae35);
    h ^= h >>> 15;
    h = Math.imul(h, 0x2c1b3c6d);
    h ^= h >>> 12;

    return (h >>> 0) / 4294967296;
}

/** Days since the area's clock began, and how far into today: the day-night cycle's clock. */
function days(now) {
    const data = container()?.dataset || {};
    const minutes = parseFloat(data.dayNightCycle) || 60;
    const epoch = parseFloat(data.dayNightEpoch) || 0;
    const offset = parseFloat(data.dayNightOffset) || 0;

    return (now - epoch) / (minutes * 60000) + offset;
}

/** Whether the area has weather right now, and whose turn it is. */
function spell() {
    const now = Date.now() + state.skew;

    if (!MOST[state.frequency]) {
        return { wet: true, turn: Math.floor(now / CYCLE) };
    }

    const time = days(now);
    const day = Math.floor(time);
    const into = time - day;
    const current = spells(day).find(({ begins, length }) => into >= begins && into < begins + length);

    return current ? { wet: true, turn: current.turn } : { wet: false, turn: day * 3 };
}

/** One day's stretches of weather, as shares of the day, and whose turn each is. */
function spells(day) {
    const least = LEAST[state.frequency] || 0;
    const count = least + Math.floor(hash(state.seed, day) * (MOST[state.frequency] - least + 1));
    const out = [];

    for (let i = 0; i < count; i++) {
        const part = 1 / count;
        const margin = part * MARGIN;
        const length = Math.min(SPELL[0] + hash(state.seed + 101 + i, day) * (SPELL[1] - SPELL[0]), part - 2 * margin);
        const begins = i * part + margin + hash(state.seed + 211 + i, day) * (part - 2 * margin - length);

        out.push({ begins, length, turn: day * 3 + i });
    }

    return out;
}

/** What falls now: one of the chosen kinds, their turn by the cycle, with wind now and then on top. */
function plan() {
    const { wet, turn: n } = spell();

    return wet ? turnKinds(n) : [];
}

/** What falls on a turn of the weather. */
function turnKinds(n) {
    const chosen = state.chosen;

    if (!chosen.length) {
        return [];
    }

    const turns = [];

    ['drizzle', 'rain', 'snow'].forEach((kind) => chosen.includes(kind) && turns.push([kind]));

    if (chosen.includes('lightning')) {
        turns.push(['rain', 'lightning']);
    }

    const windy = chosen.includes('wind');

    if (windy) {
        turns.push(['wind']);
    }

    // The area's seed starts each area at a different place in the rotation.
    const turn = turns[(n + state.seed) % turns.length].slice();

    if (windy && !turn.includes('wind') && hash(state.seed + 7919, n) < 0.5) {
        turn.push('wind');
    }

    return turn;
}

// The tiles

/** A small seeded random, so a tile is the same every time it is drawn. */
function random(seed) {
    let a = seed >>> 0;

    return () => {
        a = (a + 0x6d2b79f5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);

        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

function svg(w, h, body) {
    return `url("data:image/svg+xml,${encodeURIComponent(
        `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}">${body}</svg>`
    )}")`;
}

/** One tile of a layer. */
function tile(kind, layer, windy, seed) {
    const rand = random(seed);
    const { tw, th } = layer;
    let body = '';

    if ('rain' === kind || 'drizzle' === kind) {
        // In wind it falls one tile across for every tile down; still, nearly straight.
        const slant = windy ? tw / th : 0;

        for (let i = 0; i < layer.count; i++) {
            const run = slant * layer.len;
            const x = run + 2 + rand() * (tw - run - 4);
            const y = layer.len + 2 + rand() * (th - layer.len - 4);

            body += `<line x1="${x.toFixed(1)}" y1="${y.toFixed(1)}" x2="${(x - run).toFixed(1)}" y2="${(y - layer.len).toFixed(1)}"/>`;
        }

        return svg(tw, th, `<g stroke="rgb(190,210,235)" stroke-opacity="${layer.alpha}" stroke-width="${layer.width}" stroke-linecap="round">${body}</g>`);
    }

    if ('snow' === kind) {
        for (let i = 0; i < layer.count; i++) {
            const r = layer.radius[0] + rand() * (layer.radius[1] - layer.radius[0]);
            const x = r + 1 + rand() * (tw - 2 * r - 2);
            const y = r + 1 + rand() * (th - 2 * r - 2);

            body += `<circle cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="${r.toFixed(2)}"/>`;
        }

        return svg(tw, th, `<g fill="#fff" fill-opacity="${layer.alpha}">${body}</g>`);
    }

    // Wind: a couple of long, faint, slightly bent streaks.
    for (let i = 0; i < layer.count; i++) {
        const x = 8 + rand() * (tw - layer.len - 16);
        const y = 30 + rand() * (th - 60);
        const bend = (rand() - 0.5) * 24;

        body += `<path d="M${x.toFixed(1)} ${y.toFixed(1)} q${(layer.len / 2).toFixed(1)} ${bend.toFixed(1)} ${layer.len} 0"/>`;
    }

    return svg(tw, th, `<g fill="none" stroke="rgb(235,240,245)" stroke-opacity="${layer.alpha}" stroke-width="1.5" stroke-linecap="round">${body}</g>`);
}

// The layers

function build() {
    const root = document.createElement('div');
    root.id = 'orbem-weather';
    root.setAttribute('aria-hidden', 'true');
    root.hidden = true;
    root.innerHTML = '<div class="ow-wx-dim"></div><div class="ow-wx-particles"></div>'
        + '<div class="ow-wx-flash"></div><svg class="ow-wx-bolt" xmlns="http://www.w3.org/2000/svg"><path/></svg>';
    document.body.appendChild(root);

    // A strike's class comes off as soon as it has played.
    root.querySelectorAll('.ow-wx-flash, .ow-wx-bolt').forEach((el) => {
        el.addEventListener('animationend', () => el.classList.remove('is-striking'));
        el.addEventListener('animationcancel', () => el.classList.remove('is-striking'));
    });

    state.root = root;
}

/** Lay out the layers for this area's kinds, from nothing. */
function dress() {
    const particles = state.root.querySelector('.ow-wx-particles');
    const windy = has('wind');

    particles.innerHTML = '';
    state.layers = [];

    state.root.querySelectorAll('.is-striking').forEach((el) => el.classList.remove('is-striking'));

    ['snow', 'drizzle', 'rain', 'wind'].forEach((kind, k) => {
        (has(kind) ? LAYERS[kind] : []).forEach((layer, n) => {
            const gust = 'wind' === kind;
            const dx = gust || windy ? layer.tw : 0;
            const dy = gust ? 0 : layer.th;
            const seconds = (gust ? layer.tw : layer.th) / layer.speed;

            // The anchor is pinned to the map; the fall inside it loops.
            const anchor = document.createElement('div');
            anchor.className = `ow-wx-layer ow-wx-${kind} ow-wx-${layer.name}`;
            anchor.style.setProperty('--tw', `${layer.tw}px`);
            anchor.style.setProperty('--th', `${layer.th}px`);

            // Snow drifts from side to side as it falls.
            const sway = document.createElement('div');
            sway.className = 'ow-wx-sway';

            if (layer.sway && !windy) {
                sway.style.animationDuration = `${layer.sway}s`;
                sway.classList.add('is-swaying');
            }

            const fall = document.createElement('div');
            fall.className = 'ow-wx-fall';
            fall.style.backgroundImage = tile(kind, layer, windy, (state.seed * 31 + k * 7 + n) | 0);
            fall.style.setProperty('--dx', `${dx}px`);
            fall.style.setProperty('--dy', `${dy}px`);
            fall.style.animationDuration = `${seconds.toFixed(3)}s`;

            sway.appendChild(fall);
            anchor.appendChild(sway);
            particles.appendChild(anchor);

            state.layers.push({ el: anchor, tw: layer.tw, th: layer.th });
        });
    });

    const dim = Math.max(has('rain') ? DIM.rain : 0, has('lightning') ? DIM.lightning : 0);

    state.root.style.setProperty('--wx-dim', String(dim));
}

/** Where the area's map is on screen: the weather's ground. */
function mapOrigin() {
    const map = document.querySelector('.game-container img.container-image')
        || document.querySelector('.game-container .default-map');
    const rect = map ? map.getBoundingClientRect() : null;

    return rect ? [rect.left, rect.top] : [0, 0];
}

/** Shift each layer by the map's place on screen, to within one of its tiles. */
function pin() {
    const [x, y] = mapOrigin();

    state.layers.forEach((layer) => {
        const ox = ((x % layer.tw) + layer.tw) % layer.tw - layer.tw;
        const oy = ((y % layer.th) + layer.th) % layer.th - layer.th;

        layer.el.style.transform = `translate3d(${ox.toFixed(1)}px, ${oy.toFixed(1)}px, 0)`;
    });
}

/** Under a night sky the weather is darker too. */
function nightDim() {
    const shade = document.querySelector('.game-world > .day-night-shade');

    state.root.style.setProperty('--wx-night', shade && 'yes' === shade.dataset.dark ? '0.6' : '1');
}

function follow() {
    state.loop = 0;

    if (!state.shown || document.hidden) {
        return;
    }

    pin();
    state.loop = window.requestAnimationFrame(follow);
}

// Lightning

function boltPath() {
    const w = window.innerWidth;
    const bottom = window.innerHeight * (0.35 + Math.random() * 0.3);
    let x = w * (0.15 + Math.random() * 0.7);
    let y = 0;
    let d = `M${x.toFixed(0)} 0`;

    while (y < bottom) {
        y += 18 + Math.random() * 26;
        x += (Math.random() - 0.5) * 60;
        d += ` L${x.toFixed(0)} ${y.toFixed(0)}`;
    }

    return d;
}

function strike() {
    clearTimeout(state.strikeTimer);

    if (!has('lightning')) {
        return;
    }

    state.strikeTimer = setTimeout(() => {
        if (state.on && state.shown && !document.hidden) {
            const flash = state.root.querySelector('.ow-wx-flash');
            const bolt = state.root.querySelector('.ow-wx-bolt');

            bolt.querySelector('path').setAttribute('d', boltPath());

            // Off and on again restarts a CSS animation.
            [flash, bolt].forEach((el) => {
                el.classList.remove('is-striking');
                void el.getBoundingClientRect();
                el.classList.add('is-striking');
            });

            thunder();

            // And in case neither event comes.
            setTimeout(() => {
                flash.classList.remove('is-striking');
                bolt.classList.remove('is-striking');
            }, 700);
        }

        strike();
    }, 6000 + Math.random() * 12000);
}

// Sounds

/** The weather that loops while it is falling, by its sound on the Sound Effects page. */
const LOOPS = ['drizzle', 'rain', 'snow', 'wind'];

const ambience = {};
let ambienceTimer = 0;

function soundUrl(kind) {
    return window.OrbemOrder?.sounds?.[`explore_sfx_weather_${kind}`] || '';
}

function sfxVolume() {
    return undefined === window.sfxVolume ? 1 : window.sfxVolume;
}

/** Each loop heads for full or silent, fading over as long as the picture does. */
function listen() {
    const audible = state.on && state.shown && !document.hidden;

    LOOPS.forEach((kind) => {
        const url = soundUrl(kind);

        if (!url) {
            return;
        }

        const sound = ambience[kind] || (ambience[kind] = { audio: null, level: 0, target: 0 });

        sound.target = audible && has(kind) ? 1 : 0;

        if (sound.target && !sound.audio) {
            sound.audio = new Audio(url);
            sound.audio.loop = true;
            sound.audio.volume = 0;
        }
    });

    if (!ambienceTimer) {
        ambienceTimer = setInterval(fadeSounds, 100);
    }
}

function fadeSounds() {
    let settled = true;

    Object.values(ambience).forEach((sound) => {
        if (!sound.audio) {
            return;
        }

        const step = 100 / FADE;

        sound.level = sound.target > sound.level
            ? Math.min(sound.target, sound.level + step)
            : Math.max(sound.target, sound.level - step);

        sound.audio.volume = Math.min(1, sound.level * sfxVolume());

        if (sound.level > 0 && sound.audio.paused) {
            sound.audio.play().catch(() => {});
        } else if (0 === sound.level && !sound.audio.paused) {
            sound.audio.pause();
        }

        if (sound.level !== sound.target) {
            settled = false;
        }
    });

    if (settled) {
        clearInterval(ambienceTimer);
        ambienceTimer = 0;
    }
}

/** Thunder, a moment after the flash, as far off as the storm is. */
function thunder() {
    const url = soundUrl('lightning');

    if (!url) {
        return;
    }

    setTimeout(() => {
        if (!state.on || !state.shown || document.hidden) {
            return;
        }

        const clap = new Audio(url);

        clap.volume = sfxVolume();
        clap.play().catch(() => {});
    }, 200 + Math.random() * 1300);
}

// Settling

/**
 * How much snow and how much rain lies on the ground now, 0 to 1: built up
 * through each stretch that brought it and fading after, from the same
 * schedule as the sky, so a page opened mid-snowfall already has it lying.
 */
function covers(now) {
    const out = { snow: 0, rain: 0 };
    const runs = { snow: [], rain: [] };

    const add = (kinds, start, end) => {
        const kind = kinds.includes('snow') ? 'snow' : (kinds.includes('rain') || kinds.includes('drizzle') ? 'rain' : '');
        const last = kind ? runs[kind][runs[kind].length - 1] : null;

        if (!kind || start > now) {
            return;
        }

        if (last && start <= last.end + 1) {
            last.end = Math.max(last.end, end);
        } else {
            runs[kind].push({ start, end });
        }
    };

    const total = () => {
        Object.keys(runs).forEach((kind) => runs[kind].forEach(({ start, end }) => {
            const built = Math.min(1, (Math.min(now, end) - start) / SETTLE.rise);
            const left = now <= end ? built : built * Math.max(0, 1 - (now - end) / SETTLE.fall);

            out[kind] = Math.max(out[kind], left);
        }));

        return out;
    };

    if (!state.chosen.length) {
        return out;
    }

    if (!MOST[state.frequency]) {
        const n = Math.floor(now / CYCLE);

        for (let k = n - 6; k <= n; k++) {
            add(turnKinds(k), k * CYCLE, (k + 1) * CYCLE);
        }

        return total();
    }

    const data = container()?.dataset || {};
    const dayMs = (parseFloat(data.dayNightCycle) || 60) * 60000;
    const time = days(now);
    const day = Math.floor(time);
    const dayStart = now - (time - day) * dayMs;

    for (let d = day - 1; d <= day; d++) {
        spells(d).forEach(({ begins, length, turn }) => {
            const start = dayStart + (d - day + begins) * dayMs;

            add(turnKinds(turn), start, start + length * dayMs);
        });
    }

    return total();
}

/** Patches of snow, where it lies first. */
/** Pictures at seeded spots, none touching another, each with the cover it appears at, so more lie the longer the weather lasts. */
function scatter(seed, salt, kind, pictures, width, height) {
    const rand = random(seed * 13 + salt);
    const w = width || 5000;
    const h = height || 4517;
    const count = Math.max(8, Math.min(200, Math.round((w * h) / 150000)));
    const placed = [];
    let body = '';

    if (!pictures.length) {
        return body;
    }

    for (let i = 0; i < count; i++) {
        const picture = pictures[Math.floor(rand() * pictures.length)];
        const scale = 0.12 + rand() * 0.14;
        const half = { x: (700 * scale) / 2 + 20, y: (400 * scale) / 2 + 20 };
        let spot = null;

        for (let tries = 0; tries < 30 && !spot; tries++) {
            const x = half.x + rand() * (w - 2 * half.x);
            const y = half.y + rand() * (h - 2 * half.y);

            if (!placed.some(other => Math.abs(other.x - x) < other.half.x + half.x && Math.abs(other.y - y) < other.half.y + half.y)) {
                spot = { x, y, half };
            }
        }

        if (!spot) {
            continue;
        }

        placed.push(spot);

        const at = (0.15 + (i / count) * 0.7).toFixed(3);
        const flip = rand() < 0.5 ? -1 : 1;

        body += `<img class="ow-wx-${kind}" src="${encodeURI(picture)}" alt="" draggable="false" style="left:${((spot.x / w) * 100).toFixed(2)}%;top:${((spot.y / h) * 100).toFixed(2)}%;--at:${at};--scale:${scale.toFixed(3)};--flip:${flip}">`;
    }

    return body;
}

/** The ground all white, a little speckled so it is not flat. */
function snowField(seed) {
    const rand = random(seed * 17 + 3);
    let body = '<rect width="256" height="256" fill="#eef3fa"/>';

    for (let i = 0; i < 40; i++) {
        body += `<rect x="${(rand() * 254).toFixed(0)}" y="${(rand() * 254).toFixed(0)}" width="2" height="2" fill="${rand() < 0.5 ? '#dbe4f0' : '#ffffff'}"/>`;
    }

    return svg(256, 256, body);
}

/** Puddles, where rain gathers. */
function puddleField(seed) {
    const rand = random(seed * 19 + 11);
    let body = '';

    for (let i = 0; i < 6; i++) {
        const cx = 100 + rand() * 1000;
        const cy = 100 + rand() * 1000;
        const rx = 30 + rand() * 70;
        const ry = rx * (0.35 + rand() * 0.2);

        body += `<ellipse cx="${cx.toFixed(0)}" cy="${cy.toFixed(0)}" rx="${rx.toFixed(0)}" ry="${ry.toFixed(0)}" fill="rgb(52 70 98 / 0.5)"/>`
            + `<ellipse cx="${(cx - rx * 0.25).toFixed(0)}" cy="${(cy - ry * 0.3).toFixed(0)}" rx="${(rx * 0.45).toFixed(0)}" ry="${(ry * 0.3).toFixed(0)}" fill="rgb(190 210 235 / 0.35)"/>`;
    }

    return svg(1200, 1200, body);
}

function groundKey() {
    const data = container()?.dataset || {};

    return [state.seed, data.weatherSnowFloor || '', data.weatherPiles || '', data.weatherPuddles || ''].join('|');
}

function groundLayer() {
    const layer = document.createElement('div');

    layer.className = 'ow-wx-ground';
    layer.setAttribute('aria-hidden', 'true');
    layer.dataset.seed = String(state.seed);
    layer.dataset.key = groundKey();
    layer.innerHTML = '<div class="ow-wx-snow"></div><div class="ow-wx-puddles"></div><div class="ow-wx-piles"></div>';

    const floor = container()?.dataset.weatherSnowFloor || '';
    const snow = layer.querySelector('.ow-wx-snow');

    if (floor) {
        snow.style.backgroundImage = `url("${floor.replace(/"/g, '%22')}")`;
        snow.classList.add('is-picture');
    } else {
        snow.style.backgroundImage = snowField(state.seed);
    }

    const map = container()?.querySelector('.container-image');
    const pictures = (container()?.dataset.weatherPiles || '').split(' ').filter(Boolean);

    const puddles = (container()?.dataset.weatherPuddles || '').split(' ').filter(Boolean);
    const wet = layer.querySelector('.ow-wx-puddles');

    layer.querySelector('.ow-wx-piles').innerHTML = scatter(state.seed, 5, 'pile', pictures, map?.offsetWidth || 0, map?.offsetHeight || 0);

    if (puddles.length) {
        wet.classList.add('is-pictures');
        wet.innerHTML = scatter(state.seed, 29, 'puddle', puddles, map?.offsetWidth || 0, map?.offsetHeight || 0);
    } else {
        wet.style.backgroundImage = puddleField(state.seed);
    }

    return layer;
}

/** Tell whoever listens when a cover crosses one of COVER_STEPS, or the area changes. */
function publish(cover) {
    const box = container();
    const level = value => COVER_STEPS.filter(step => value >= step).length;
    const key = [state.seed, level(cover.snow), level(cover.rain)].join('|');

    if (box) {
        box.dataset.snowCover = cover.snow.toFixed(2);
        box.dataset.rainCover = cover.rain.toFixed(2);
    }

    if (key !== state.coverKey) {
        state.coverKey = key;
        document.dispatchEvent(new CustomEvent('orbem:weather-cover', { detail: { snow: cover.snow, rain: cover.rain } }));
    }
}

/** Snow lying and puddles standing on the ground, in areas whose weather settles. */
function settle() {
    const box = container();

    if (!box) {
        return;
    }

    let layer = box.querySelector('.ow-wx-ground');

    if ('yes' !== box.dataset.weatherSettles || !state.chosen.length) {
        layer?.remove();
        box.style.removeProperty('--wx-damp');
        publish({ snow: 0, rain: 0 });
        return;
    }

    if (layer && layer.dataset.key !== groundKey()) {
        layer.remove();
        layer = null;
    }

    if (!layer) {
        layer = groundLayer();
    }

    const map = box.querySelector('.container-image');

    if (map && map.nextElementSibling !== layer) {
        map.after(layer);
    } else if (!map && layer.parentElement !== box) {
        box.prepend(layer);
    }

    const cover = covers(Date.now() + state.skew);

    layer.style.setProperty('--wx-snow', cover.snow.toFixed(3));
    layer.style.setProperty('--wx-rain', cover.rain.toFixed(3));
    box.style.setProperty('--wx-damp', cover.rain.toFixed(3));
    publish(cover);
}

/**
 * The stretch of weather falling now, or else the next one: what it brings,
 * how long until it starts and ends (ms), and where it starts and ends on
 * the day's clock (0–1, midnight to midnight). Null when the area has no
 * weather, or has it always.
 */
function forecast() {
    if (!state.chosen.length || !MOST[state.frequency]) {
        return null;
    }

    const now = Date.now() + state.skew;
    const data = container()?.dataset || {};
    const dayMs = (parseFloat(data.dayNightCycle) || 60) * 60000;
    const time = days(now);
    const day = Math.floor(time);
    const dayStart = now - (time - day) * dayMs;

    for (let d = day; d <= day + 2; d++) {
        const found = spells(d).find(({ begins, length }) => dayStart + (d - day + begins + length) * dayMs > now);

        if (found) {
            const start = dayStart + (d - day + found.begins) * dayMs;
            const end = start + found.length * dayMs;

            return {
                kinds: turnKinds(found.turn),
                on: start <= now,
                startsIn: Math.max(0, start - now),
                endsIn: end - now,
                begins: found.begins,
                ends: (found.begins + found.length) % 1,
                dayMs,
            };
        }
    }

    return null;
}

window.orbemWeatherForecast = forecast;
window.orbemWeatherCover = () => covers(Date.now() + state.skew);
window.orbemWeatherNow = () => plan();

// Keeping up with the area

/** Read the area's weather off the game container. */
function read() {
    const box = container();
    const data = box ? box.dataset : {};
    const key = [data.weather || '', data.weatherFrequency || '', data.weatherSeed || ''].join('|');

    if (data.weatherNow) {
        state.skew = parseFloat(data.weatherNow) - Date.now();
        data.weatherNow = '';
    }

    if (key === state.key) {
        return false;
    }

    state.key = key;
    state.chosen = (data.weather || '').split(' ').filter(Boolean);
    state.frequency = data.weatherFrequency || 'always';
    state.seed = parseInt(data.weatherSeed, 10) || 0;

    return true;
}

/** Lay out what falls now and fade it in (or, with instant, just show it). */
function begin(kinds, instant) {
    const root = state.root;

    state.kinds = kinds;
    state.kindsKey = kinds.join(' ');
    state.on = kinds.length > 0;

    root.classList.add('is-instant');
    root.classList.remove('is-on');
    dress();
    strike();
    void root.getBoundingClientRect();

    if (!instant) {
        root.classList.remove('is-instant');
    }

    root.classList.toggle('is-on', state.on);

    if (instant) {
        void root.getBoundingClientRect();
        root.classList.remove('is-instant');
    }
}

function check() {
    const root = state.root;
    const next = plan();
    const nextKey = next.join(' ');

    if (read()) {
        // A new area: its weather is already there, not arriving.
        clearTimeout(state.swapTimer);
        state.swapTimer = 0;
        begin(plan(), true);
    } else if (nextKey !== state.kindsKey && !state.swapTimer) {
        if (state.on) {
            // Fade the old weather out, then bring the new in.
            state.on = false;
            root.classList.remove('is-on');
            state.swapTimer = setTimeout(() => {
                state.swapTimer = 0;
                begin(plan(), false);
            }, FADE);
        } else {
            begin(next, false);
        }
    }

    settle();

    const show = state.chosen.length > 0 && playing();

    if (show !== state.shown) {
        state.shown = show;
        root.hidden = !show;
    }

    if (show) {
        nightDim();

        if (!state.loop) {
            follow();
        }
    }

    listen();
}

function start() {
    if (document.getElementById('orbem-weather')) {
        return;
    }

    build();
    check();

    // Area changes, spells and the start screen going away, once a second.
    setInterval(check, 1000);
    document.addEventListener('visibilitychange', check);
}

if ('loading' === document.readyState) {
    document.addEventListener('DOMContentLoaded', start);
} else {
    start();
}