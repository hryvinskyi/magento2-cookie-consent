/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The placeholder of an embed held back until its category is allowed, a UI module: one ES module file with no
 * relative import, whose default export mounts it on the document it is handed.
 *
 * A held-back embed is an element with `data-consent-src` and `data-consent-category` and no `src`, other than a
 * script. What its placeholder shows comes from the attributes the server wrote on it, read as text:
 * `data-consent-label` (the title), `data-consent-provider` (who provides it; may be absent) and
 * `data-consent-kind` (`video`, `map` or `other`; anything else, or none, is `other`). An embed with
 * `data-consent-placeholder="0"` gets none. Every held-back embed of a category not allowed now gets one placeholder
 * when the module mounts and each time it is asked again; the placeholders of a category that becomes allowed leave
 * (the gates open their embeds), and a category withdrawn later gets its placeholders back.
 *
 * The markup and the wording are the server's: the inert `<template id="hryvinskyi-cookie-consent-embed">` holds
 * the placeholder's layer (`data-cc-layer="embed"`) with an icon per kind, its slots and its two buttons, and one
 * `data-cc-part="category"` per active category with that category's button label and its two sentences, already
 * worded for the category by the store. The module picks the sentence of the embed's kind and, when the provider is
 * known, adds the provider's sentence with the provider in `%1`. An embed whose category the template does not list
 * gets no placeholder.
 *
 * The placeholder takes the embed's own box, so nothing moves when the embed opens. The embed stays where the page
 * put it, sized by its attributes and the page's styles, and is only made invisible (which also takes it out of the
 * accessibility tree and the tab order) while it waits; its address is never touched. The placeholder sits right
 * before it, out of the flow, with the embed's width and height and shifted onto the embed's corner; it is fitted
 * again whenever the embed, its parent or the window changes size. An embed the page does not show leaves its
 * placeholder hidden.
 *
 * "Allow ‹category› cookies" decides through the public API, adding that category to what is allowed with the
 * embed as the source: a decision like any other, recorded as one. "Cookie settings" opens the preferences dialog.
 * When a placeholder leaves while it holds the focus, the focus goes to its embed.
 *
 * The module reaches the consent only through the API it is handed, and the page only through the document it is
 * handed and that document's window.
 */

const TEMPLATE = 'hryvinskyi-cookie-consent-embed';
const CATEGORY = 'data-consent-category';
const HELD = '[data-consent-src][' + CATEGORY + ']:not([src]):not(script)';

/**
 * The kinds of embed a placeholder knows, each with the sentence it takes: watching a video, seeing anything else
 *
 * @typedef {'video' | 'map' | 'other'} EmbedKind
 */

/** @satisfies {Record<EmbedKind, 'watch' | 'see'>} */
const KINDS = Object.freeze({ video: 'watch', map: 'see', other: 'see' });

/** @satisfies {Record<BannerOptions['look'], true>} */
const LOOKS = Object.freeze({ ink: true, contrast: true, paper: true });
/** @satisfies {Record<BannerOptions['layout'], true>} */
const LAYOUTS = Object.freeze({ bar: true, box: true, dialog: true });
/** @satisfies {Record<BannerOptions['barPosition'], true>} */
const BAR_POSITIONS = Object.freeze({ bottom: true, top: true });
/** @satisfies {Record<BannerOptions['corner'], true>} */
const CORNERS = Object.freeze({ end: true, start: true });
/** @satisfies {Record<BannerOptions['scheme'], true>} */
const SCHEMES = Object.freeze({ light: true, dark: true, auto: true });
/** @satisfies {Record<BannerOptions['corners'], true>} */
const CORNER_SHAPES = Object.freeze({ square: true, soft: true, round: true });
/** @satisfies {Record<BannerOptions['buttons'], true>} */
const BUTTON_STYLES = Object.freeze({ ink: true, own: true });
/** @satisfies {Record<BannerOptions['trigger'], true>} */
const TRIGGERS = Object.freeze({ float: true, footer: true });

const MAX_Z_INDEX = 2147483647;

/**
 * What this module reads of the store's options: the look, never the wording
 *
 * @typedef {Omit<BannerOptions, Extract<keyof BannerOptions, `text${string}` | 'privacyUrl'>>} LookOptions
 */

/** @type {Readonly<LookOptions>} */
const DEFAULTS = Object.freeze({
    look: 'ink',
    layout: 'box',
    barPosition: 'bottom',
    corner: 'end',
    scheme: 'auto',
    corners: 'soft',
    buttons: 'ink',
    accent: '#8c4a2b',
    trigger: 'float',
    zIndex: 900
});

/**
 * The wording the template holds for one category: its button label and its two sentences
 *
 * @typedef {object} CategoryPhrases
 * @property {string} allow
 * @property {string} watch
 * @property {string} see
 */

/**
 * The wording a placeholder's sentence is made of
 *
 * @typedef {object} SentencePhrases
 * @property {string} watch what allowing the category gives for a video
 * @property {string} see what allowing the category gives for anything else
 * @property {string} provider what the provider may then do, with the provider in `%1`
 */

/**
 * A box on the screen, as the browser measures it
 *
 * @typedef {object} ScreenBox
 * @property {number} left
 * @property {number} top
 * @property {number} width
 * @property {number} height
 */

/**
 * Where a placeholder goes: its size, and the shift from where the page's flow puts it
 *
 * @typedef {object} Cover
 * @property {number} width
 * @property {number} height
 * @property {number} x
 * @property {number} y
 */

/**
 * @param {unknown} raw
 * @param {string} key
 * @returns {unknown}
 */
function field(raw, key) {
    if (typeof raw !== 'object' || raw === null || !Object.hasOwn(raw, key)) {
        return undefined;
    }

    return Reflect.get(raw, key);
}

/**
 * @template {string} T
 * @param {Readonly<Record<T, unknown>>} choices
 * @param {unknown} value
 * @returns {value is T}
 */
function isChoice(choices, value) {
    return typeof value === 'string' && Object.hasOwn(choices, value);
}

/**
 * @template {string} T
 * @param {unknown} raw
 * @param {string} key
 * @param {Readonly<Record<T, true>>} choices
 * @param {T} fallback
 * @returns {T}
 */
function choice(raw, key, choices, fallback) {
    const value = field(raw, key);

    return isChoice(choices, value) ? value : fallback;
}

/**
 * The store's options as this module reads them: a value that is missing or not one the published type allows is
 * the default
 *
 * @param {unknown} raw
 * @returns {Readonly<LookOptions>}
 */
export function parseOptions(raw) {
    const accent = field(raw, 'accent');
    const zIndex = field(raw, 'zIndex');

    return Object.freeze({
        look: choice(raw, 'look', LOOKS, DEFAULTS.look),
        layout: choice(raw, 'layout', LAYOUTS, DEFAULTS.layout),
        barPosition: choice(raw, 'barPosition', BAR_POSITIONS, DEFAULTS.barPosition),
        corner: choice(raw, 'corner', CORNERS, DEFAULTS.corner),
        scheme: choice(raw, 'scheme', SCHEMES, DEFAULTS.scheme),
        corners: choice(raw, 'corners', CORNER_SHAPES, DEFAULTS.corners),
        buttons: choice(raw, 'buttons', BUTTON_STYLES, DEFAULTS.buttons),
        accent: typeof accent === 'string' && /^#[0-9a-f]{6}$/i.test(accent) ? accent.toLowerCase() : DEFAULTS.accent,
        trigger: choice(raw, 'trigger', TRIGGERS, DEFAULTS.trigger),
        zIndex: typeof zIndex === 'number' && Number.isInteger(zIndex) && zIndex >= 0 && zIndex <= MAX_Z_INDEX
            ? zIndex
            : DEFAULTS.zIndex
    });
}

/**
 * The relative luminance of a `#rrggbb` colour
 *
 * @param {string} hex
 * @returns {number}
 */
function luminance(hex) {
    /**
     * @param {number} at
     * @returns {number}
     */
    function channel(at) {
        const value = parseInt(hex.slice(at, at + 2), 16) / 255;

        return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
    }

    return 0.2126 * channel(1) + 0.7152 * channel(3) + 0.0722 * channel(5);
}

/**
 * The attributes every consent layer's root carries for these options
 *
 * @param {LookOptions} options
 * @returns {Readonly<Record<string, string>>}
 */
function layerAttributes(options) {
    return Object.freeze({
        'data-cc-look': options.look,
        'data-cc-layout': options.layout,
        'data-cc-position': options.barPosition,
        'data-cc-corner': options.corner,
        'data-cc-scheme': options.scheme,
        'data-cc-corners': options.corners,
        'data-cc-buttons': options.buttons,
        'data-cc-trigger': options.trigger
    });
}

/**
 * The custom properties every consent layer's root carries for these options; an empty value is no property. The
 * ink look with the shop's own button colour takes the accent for its buttons, with the text colour that reads on it.
 *
 * @param {LookOptions} options
 * @returns {Readonly<Record<string, string>>}
 */
function layerProperties(options) {
    const own = options.look === 'ink' && options.buttons === 'own';
    const on = own ? (luminance(options.accent) > 0.179 ? '#151515' : '#ffffff') : '';

    return Object.freeze({
        '--cc-z': String(options.zIndex),
        '--cc-shop-accent': options.accent,
        '--cc-button': own ? options.accent : '',
        '--cc-on-button': on,
        '--cc-accent': own ? options.accent : '',
        '--cc-on-accent': on
    });
}

/**
 * Whether an element waits for a placeholder now: a held-back embed whose category is not allowed and whose rule
 * did not switch its placeholder off. Whether it has one already is the caller's to know.
 *
 * @param {Pick<Element, 'matches' | 'getAttribute'>} element
 * @param {readonly string[]} allowed the category codes allowed now
 * @returns {boolean}
 */
export function needsPlaceholder(element, allowed) {
    return element.matches(HELD)
        && element.getAttribute('data-consent-placeholder') !== '0'
        && !allowed.includes(element.getAttribute(CATEGORY) ?? '');
}

/**
 * The kind of embed the attribute names; `other` for none or one the placeholder does not know
 *
 * @param {string | null} value
 * @returns {EmbedKind}
 */
export function kindOf(value) {
    return isChoice(KINDS, value) ? value : 'other';
}

/**
 * The placeholder's sentence: what allowing the category gives for an embed of this kind, then, when the provider
 * is known, what the provider may do, with the provider as written in `%1`
 *
 * @param {EmbedKind} kind
 * @param {string} provider empty when it is not known
 * @param {SentencePhrases} phrases
 * @returns {string}
 */
export function sentenceFor(kind, provider, phrases) {
    const lead = phrases[KINDS[kind]];
    if (provider === '') {
        return lead;
    }

    return lead + ' ' + phrases.provider.replace(/%1/g, function () {
        return provider;
    });
}

/**
 * Where a placeholder goes to cover its embed exactly: the embed's size, and the shift that moves the placeholder's
 * corner onto the embed's, from where both are on the screen now and the shift the placeholder has now
 *
 * @param {ScreenBox} embed
 * @param {Pick<ScreenBox, 'left' | 'top'>} placeholder measured once it has the embed's size
 * @param {{x: number, y: number}} shift
 * @returns {Readonly<Cover>}
 */
export function cover(embed, placeholder, shift) {
    return Object.freeze({
        width: embed.width,
        height: embed.height,
        x: shift.x + embed.left - placeholder.left,
        y: shift.y + embed.top - placeholder.top
    });
}

/**
 * The value of an attribute without the space around it; empty when there is none
 *
 * @param {Element} element
 * @param {string} name
 * @returns {string}
 */
function text(element, name) {
    return (element.getAttribute(name) ?? '').trim();
}

/**
 * The element of the layer that carries the hook
 *
 * @param {HTMLElement} layer
 * @param {Window & typeof globalThis} win
 * @param {string} hook
 * @returns {HTMLElement}
 */
function inside(layer, win, hook) {
    const found = layer.querySelector('[' + hook + ']');
    if (!(found instanceof win.HTMLElement)) {
        throw new Error('The embed placeholder has no ' + hook);
    }

    return found;
}

/**
 * Mounts the embed module on the document of the context
 *
 * @param {UiMountContext} context
 * @returns {UiHandle}
 */
export default function mount(context) {
    const win = context.doc.defaultView;
    if (win === null) {
        throw new Error('The embed module needs a document with a window');
    }

    return mountIn(context, context.doc, win);
}

/**
 * @param {UiMountContext} context
 * @param {Document} doc
 * @param {Window & typeof globalThis} win the document's window
 * @returns {UiHandle}
 */
function mountIn(context, doc, win) {
    let options = parseOptions(context.options);

    /**
     * A held-back embed and the placeholder drawn for it
     *
     * @typedef {object} Placed
     * @property {HTMLElement} embed
     * @property {HTMLElement} layer
     * @property {string} code
     * @property {{x: number, y: number}} shift
     * @property {boolean} hadStyle whether the embed carried a style attribute before
     * @property {string} visibility the embed's own inline visibility before
     * @property {string} priority the priority of that inline visibility
     */

    /** @type {Map<HTMLElement, Placed>} */
    const placed = new Map();

    /** @type {HTMLTemplateElement | null} */
    let template = null;

    /** @type {Map<string, CategoryPhrases>} */
    let phrases = new Map();

    /** @type {readonly string[]} */
    let allowed = [];
    let waiting = false;
    let drawn = 0;

    /** @type {ResizeObserver | null} */
    const sizes = typeof win.ResizeObserver === 'function' ? new win.ResizeObserver(fitAll) : null;

    /**
     * The template once the page holds it, with the wording of its categories read once
     *
     * @returns {HTMLTemplateElement | null}
     */
    function theTemplate() {
        if (template !== null) {
            return template;
        }
        const found = doc.getElementById(TEMPLATE);
        if (!(found instanceof win.HTMLTemplateElement)) {
            return null;
        }
        template = found;
        phrases = new Map();
        found.content.querySelectorAll('[data-cc-part="category"]').forEach(function (part) {
            phrases.set(text(part, 'data-cc-category'), Object.freeze({
                allow: text(part, 'data-cc-phrase-allow'),
                watch: text(part, 'data-cc-phrase-watch'),
                see: text(part, 'data-cc-phrase-see')
            }));
        });

        return found;
    }

    /**
     * Sets the look's attributes and custom properties on a placeholder's layer
     *
     * @param {HTMLElement} layer
     * @returns {void}
     */
    function paint(layer) {
        Object.entries(layerAttributes(options)).forEach(function ([name, value]) {
            layer.setAttribute(name, value);
        });
        Object.entries(layerProperties(options)).forEach(function ([name, value]) {
            if (value === '') {
                layer.style.removeProperty(name);

                return;
            }
            layer.style.setProperty(name, value);
        });
    }

    /**
     * Gives the placeholder its embed's size and moves it onto the embed; hides it while the page shows no embed
     *
     * @param {Placed} entry
     * @returns {void}
     */
    function fit(entry) {
        const box = entry.embed.getBoundingClientRect();
        if (box.width === 0 || box.height === 0) {
            entry.layer.hidden = true;

            return;
        }
        entry.layer.hidden = false;
        entry.layer.style.width = box.width + 'px';
        entry.layer.style.height = box.height + 'px';
        const next = cover(box, entry.layer.getBoundingClientRect(), entry.shift);
        entry.shift = { x: next.x, y: next.y };
        entry.layer.style.transform = 'translate(' + next.x + 'px, ' + next.y + 'px)';
    }

    /**
     * @returns {void}
     */
    function fitAll() {
        placed.forEach(fit);
    }

    /**
     * Draws the placeholder of an embed from the template; none when the template holds no wording for its category
     *
     * @param {HTMLTemplateElement} source
     * @param {HTMLElement} embed
     * @returns {void}
     */
    function draw(source, embed) {
        const code = embed.getAttribute(CATEGORY) ?? '';
        const wording = phrases.get(code);
        const copy = source.content.querySelector('[data-cc-layer="embed"]')?.cloneNode(true);
        if (wording === undefined || !(copy instanceof win.HTMLElement)) {
            return;
        }
        const layer = copy;
        const kind = kindOf(embed.getAttribute('data-consent-kind'));
        const name = inside(layer, win, 'data-cc-name');
        const sentence = inside(layer, win, 'data-cc-text');
        const label = text(embed, 'data-consent-label');
        name.textContent = label;
        name.hidden = label === '';
        if (label !== '') {
            drawn += 1;
            name.id = TEMPLATE + '-' + drawn;
            layer.setAttribute('aria-labelledby', name.id);
        }
        sentence.textContent = sentenceFor(kind, text(embed, 'data-consent-provider'), {
            watch: wording.watch,
            see: wording.see,
            provider: sentence.getAttribute('data-cc-phrase-provider') ?? ''
        });
        inside(layer, win, 'data-cc-allow').textContent = wording.allow;
        layer.setAttribute('data-cc-kind', kind);
        layer.style.position = 'absolute';
        layer.style.margin = '0';
        paint(layer);
        layer.addEventListener('click', function (event) {
            const target = event.target;
            if (!(target instanceof win.Element)) {
                return;
            }
            if (target.closest('[data-cc-allow]') !== null) {
                context.api.allow(code, { source: 'embed' });

                return;
            }
            if (target.closest('[data-cc-settings]') !== null) {
                context.api.openPreferences();
            }
        });

        /** @type {Placed} */
        const entry = {
            embed: embed,
            layer: layer,
            code: code,
            shift: { x: 0, y: 0 },
            hadStyle: embed.hasAttribute('style'),
            visibility: embed.style.getPropertyValue('visibility'),
            priority: embed.style.getPropertyPriority('visibility')
        };
        embed.style.setProperty('visibility', 'hidden', 'important');
        embed.before(layer);
        placed.set(embed, entry);
        sizes?.observe(embed);
        if (embed.parentElement !== null) {
            sizes?.observe(embed.parentElement);
        }
        fit(entry);
    }

    /**
     * Takes a placeholder away and gives its embed back its own visibility; the focus it held goes to the embed
     *
     * @param {Placed} entry
     * @returns {void}
     */
    function remove(entry) {
        const focused = entry.layer.contains(doc.activeElement);
        placed.delete(entry.embed);
        sizes?.unobserve(entry.embed);
        entry.layer.remove();
        if (entry.visibility === '') {
            entry.embed.style.removeProperty('visibility');
        } else {
            entry.embed.style.setProperty('visibility', entry.visibility, entry.priority);
        }
        if (!entry.hadStyle && entry.embed.style.length === 0) {
            entry.embed.removeAttribute('style');
        }
        if (focused && entry.embed.isConnected) {
            entry.embed.focus({ preventScroll: true });
        }
    }

    /**
     * Gives a placeholder to every embed that waits for one and has none; until the page holds the template, waits
     * for the document to be parsed
     *
     * @returns {void}
     */
    function scan() {
        const source = theTemplate();
        if (source === null) {
            if (doc.readyState === 'loading' && !waiting) {
                waiting = true;
                doc.addEventListener('DOMContentLoaded', scan, { once: true });
            }

            return;
        }
        doc.querySelectorAll(HELD).forEach(function (element) {
            if (element instanceof win.HTMLElement && !placed.has(element) && needsPlaceholder(element, allowed)) {
                draw(source, element);
            }
        });
    }

    context.api.onChange(function (consent) {
        allowed = consent.allowed;
        placed.forEach(function (entry) {
            if (!entry.embed.isConnected || !needsPlaceholder(entry.embed, allowed)) {
                remove(entry);
            }
        });
        scan();
    });
    win.addEventListener('resize', fitAll, { passive: true });

    return {
        update: function (next) {
            options = parseOptions(next);
            placed.forEach(function (entry) {
                paint(entry.layer);
            });
        },
        request: function () {
            scan();
        }
    };
}
