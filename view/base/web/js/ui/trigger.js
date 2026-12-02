/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The way back to the cookie settings once a visitor has decided, and the message that a choice is saved: a UI
 * module, one ES module file with no relative import, whose default export mounts it on the document it is handed.
 *
 * The markup is the server's: the inert `<template id="hryvinskyi-cookie-consent-trigger">` holds the floating
 * button's layer (`data-cc-layer="trigger"`, its `data-consent-action="preferences"` hook and its fixed label) and
 * the message's (`data-cc-layer="toast"`, a status with one `data-consent-text` slot). The options are parsed and
 * applied exactly as the banner module does, so every consent layer carries the same `data-cc-*` attributes and
 * custom properties for the same options.
 *
 * The button floats only when the store's trigger is the floating one, at the same bottom corner as the box; with the
 * footer style the page's own footer link is the way back and no button is drawn. Whenever the module is asked, the
 * button is there (or not) as the options say. A request for a saved choice also shows the message: above the
 * button, or at the corner with the footer style, read politely and gone after six seconds; a second one replaces
 * it. When focus was left on nothing, it moves to the floating button; with the footer style it stays at the start
 * of the page.
 *
 * The module reaches the page only through the document it is handed and that document's window.
 */

const TEMPLATE = 'hryvinskyi-cookie-consent-trigger';

/** How long a status message waits in the page before its text arrives, so that it is announced */
const ANNOUNCE_DELAY = 100;

/** How long the message that a choice is saved stays */
const SAVED_FOR = 6000;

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

/** @type {Readonly<BannerOptions>} */
const DEFAULTS = Object.freeze({
    look: 'ink',
    layout: 'box',
    barPosition: 'bottom',
    corner: 'end',
    scheme: 'auto',
    corners: 'soft',
    buttons: 'ink',
    accent: '#8c4a2b',
    backgroundColour: '',
    textColour: '',
    buttonTextColour: '',
    trigger: 'float',
    zIndex: 900,
    privacyUrl: '',
    textTitle: '',
    textMessage: '',
    textAccept: '',
    textReject: '',
    textChoose: '',
    textLink: '',
    textRenewalTitle: '',
    textRenewalMessage: '',
    textSignalNotice: '',
    textSaved: ''
});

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
 * @param {Readonly<Record<T, true>>} choices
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
 * @param {unknown} raw
 * @param {TextKey} key
 * @returns {string}
 */
function text(raw, key) {
    const value = field(raw, key);

    return typeof value === 'string' ? value : '';
}

/**
 * A colour option: `#` and six hexadecimal digits, handed on in lower case; anything else is the fallback
 *
 * @param {unknown} raw
 * @param {'accent' | OwnColourKey} key
 * @param {string} fallback
 * @returns {string}
 */
function colour(raw, key, fallback) {
    const value = field(raw, key);

    return typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value) ? value.toLowerCase() : fallback;
}

/**
 * The store's options as this module reads them: a value that is missing or not one the published type allows is
 * the default (an own colour's is empty), and a text that is not a string is empty
 *
 * @param {unknown} raw
 * @returns {Readonly<BannerOptions>}
 */
export function parseOptions(raw) {
    const zIndex = field(raw, 'zIndex');
    const privacyUrl = field(raw, 'privacyUrl');

    return Object.freeze({
        look: choice(raw, 'look', LOOKS, DEFAULTS.look),
        layout: choice(raw, 'layout', LAYOUTS, DEFAULTS.layout),
        barPosition: choice(raw, 'barPosition', BAR_POSITIONS, DEFAULTS.barPosition),
        corner: choice(raw, 'corner', CORNERS, DEFAULTS.corner),
        scheme: choice(raw, 'scheme', SCHEMES, DEFAULTS.scheme),
        corners: choice(raw, 'corners', CORNER_SHAPES, DEFAULTS.corners),
        buttons: choice(raw, 'buttons', BUTTON_STYLES, DEFAULTS.buttons),
        accent: colour(raw, 'accent', DEFAULTS.accent),
        backgroundColour: colour(raw, 'backgroundColour', DEFAULTS.backgroundColour),
        textColour: colour(raw, 'textColour', DEFAULTS.textColour),
        buttonTextColour: colour(raw, 'buttonTextColour', DEFAULTS.buttonTextColour),
        trigger: choice(raw, 'trigger', TRIGGERS, DEFAULTS.trigger),
        zIndex: typeof zIndex === 'number' && Number.isInteger(zIndex) && zIndex >= 0 && zIndex <= MAX_Z_INDEX
            ? zIndex
            : DEFAULTS.zIndex,
        privacyUrl: typeof privacyUrl === 'string' && /^https?:\/\/\S+$/i.test(privacyUrl) ? privacyUrl : '',
        textTitle: text(raw, 'textTitle'),
        textMessage: text(raw, 'textMessage'),
        textAccept: text(raw, 'textAccept'),
        textReject: text(raw, 'textReject'),
        textChoose: text(raw, 'textChoose'),
        textLink: text(raw, 'textLink'),
        textRenewalTitle: text(raw, 'textRenewalTitle'),
        textRenewalMessage: text(raw, 'textRenewalMessage'),
        textSignalNotice: text(raw, 'textSignalNotice'),
        textSaved: text(raw, 'textSaved')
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
 * The text colour on a button of this `#rrggbb` colour: near-black on a light one, white on a dark one
 *
 * @param {string} hex
 * @returns {string}
 */
export function onColour(hex) {
    return luminance(hex) > 0.179 ? '#151515' : '#ffffff';
}

/** The lowest contrast ratio at which a text colour reads on its background */
const READABLE = 4.5;

/** The attribute that tells the stylesheet a layer paints the store's own palette */
const PALETTE_ATTRIBUTE = 'data-cc-palette';

/** The start of the name of every custom property an own palette is painted in */
const PALETTE_PROPERTY = '--cc-own-';

/** @type {readonly PaletteScheme[]} */
const VARIANTS = Object.freeze(['light', 'dark']);
/** @type {readonly PaletteScheme[]} */
const LIGHT_ONLY = Object.freeze(['light']);
/** @type {readonly PaletteScheme[]} */
const DARK_ONLY = Object.freeze(['dark']);

/**
 * The variants of the colour scheme each scheme setting shows, the ones judged for an own colour that gave way
 *
 * @satisfies {Record<BannerOptions['scheme'], readonly PaletteScheme[]>}
 */
const JUDGED = Object.freeze({ light: LIGHT_ONLY, dark: DARK_ONLY, auto: VARIANTS });

/**
 * The background and the text each look paints in each variant, where the store sets no colour of its own
 *
 * @type {Readonly<Record<BannerOptions['look'],
 *     Readonly<Record<PaletteScheme, Pick<PaletteVariant, 'surface' | 'ink'>>>>>}
 */
const BASES = Object.freeze({
    ink: Object.freeze({
        light: Object.freeze({ surface: '#ffffff', ink: '#151515' }),
        dark: Object.freeze({ surface: '#18181a', ink: '#f4f4f4' })
    }),
    contrast: Object.freeze({
        light: Object.freeze({ surface: '#131315', ink: '#ffffff' }),
        dark: Object.freeze({ surface: '#f7f7f4', ink: '#131315' })
    }),
    paper: Object.freeze({
        light: Object.freeze({ surface: '#fdfaf5', ink: '#2a231c' }),
        dark: Object.freeze({ surface: '#1c1e22', ink: '#f2f2f4' })
    })
});

/**
 * The contrast ratio of two `#rrggbb` colours, unrounded
 *
 * @param {string} one
 * @param {string} other
 * @returns {number}
 */
function contrast(one, other) {
    const first = luminance(one);
    const second = luminance(other);

    return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
}

/**
 * The text colour that reads on a `#rrggbb` colour: near-black or white, whichever contrasts more with it (near-black
 * when they are even), and black on the mid-greys on which neither reaches a readable contrast
 *
 * @param {string} hex
 * @returns {string}
 */
function counterpart(hex) {
    const dark = contrast(hex, '#151515');
    const light = contrast(hex, '#ffffff');
    if (Math.max(dark, light) < READABLE) {
        return '#000000';
    }

    return light > dark ? '#ffffff' : '#151515';
}

/**
 * Two `#rrggbb` colours mixed in sRGB, as `color-mix(in srgb, …)` mixes them: this percentage of the first and the
 * rest of the second, each channel rounded
 *
 * @param {string} hex
 * @param {number} percent a whole number from 0 to 100
 * @param {string} into
 * @returns {string}
 */
function mix(hex, percent, into) {
    return '#' + [1, 3, 5].map(function (at) {
        const mixed = parseInt(hex.slice(at, at + 2), 16) * percent
            + parseInt(into.slice(at, at + 2), 16) * (100 - percent);

        return Math.round(mixed / 100).toString(16).padStart(2, '0');
    }).join('');
}

/**
 * The tints of the text colour that text sits on, as the stylesheet lays them on a layer's background, each listed
 * from the bottom layer up: a quiet button (8 %), a row's well (6 %), and a quiet badge in a row's well (8 % over it)
 *
 * @type {readonly (readonly number[])[]}
 */
const TEXT_TINTS = Object.freeze([Object.freeze([8]), Object.freeze([6]), Object.freeze([6, 8])]);

/**
 * The colour the tints under text are mixed from: the text colour while every such tint still reads with the text,
 * otherwise white on a background lighter than the text and black on a darker one, whose tints take the background
 * further from the text
 *
 * @param {string} surface
 * @param {string} ink a text colour that reads on the surface
 * @returns {string}
 */
function tintOf(surface, ink) {
    const reads = TEXT_TINTS.every(function (layers) {
        const ground = layers.reduce(function (under, percent) {
            return mix(ink, percent, under);
        }, surface);

        return contrast(ground, ink) >= READABLE;
    });
    if (reads) {
        return ink;
    }

    return luminance(surface) > luminance(ink) ? '#ffffff' : '#000000';
}

/**
 * Buttons in the text colour with the background for their text, and the primary action the same: Ink's and
 * Contrast's
 *
 * @param {Readonly<{surface: string, ink: string, accent: string}>} ground
 * @returns {Pick<PaletteVariant, 'button' | 'onButton' | 'accent' | 'onAccent'>}
 */
function inkButtons(ground) {
    return { button: ground.ink, onButton: ground.surface, accent: ground.ink, onAccent: ground.surface };
}

/**
 * Buttons in the shop's colour with the text that reads on it, and the primary action the same: Ink with the shop's
 * own button colour
 *
 * @param {Readonly<{surface: string, ink: string, accent: string}>} ground
 * @returns {Pick<PaletteVariant, 'button' | 'onButton' | 'accent' | 'onAccent'>}
 */
function accentButtons(ground) {
    const on = counterpart(ground.accent);

    return { button: ground.accent, onButton: on, accent: ground.accent, onAccent: on };
}

/**
 * Paper's light tints: buttons of 16 % of the shop's colour in the background, with text of 75 % of it in black, and
 * the primary action in the shop's colour with white text
 *
 * @param {Readonly<{surface: string, ink: string, accent: string}>} ground
 * @returns {Pick<PaletteVariant, 'button' | 'onButton' | 'accent' | 'onAccent'>}
 */
function paperLightButtons(ground) {
    return {
        button: mix(ground.accent, 16, ground.surface),
        onButton: mix(ground.accent, 75, '#000000'),
        accent: ground.accent,
        onAccent: '#ffffff'
    };
}

/**
 * Paper's dark tints: buttons of 30 % of the shop's colour in the background, with text of 25 % of it in white, and
 * the primary action of 55 % of it in white with Paper's dark background for its text
 *
 * @param {Readonly<{surface: string, ink: string, accent: string}>} ground
 * @returns {Pick<PaletteVariant, 'button' | 'onButton' | 'accent' | 'onAccent'>}
 */
function paperDarkButtons(ground) {
    return {
        button: mix(ground.accent, 30, ground.surface),
        onButton: mix(ground.accent, 25, '#ffffff'),
        accent: mix(ground.accent, 55, '#ffffff'),
        onAccent: '#1c1e22'
    };
}

const INK_BUTTONS = Object.freeze({ light: inkButtons, dark: inkButtons });
const ACCENT_BUTTONS = Object.freeze({ light: accentButtons, dark: accentButtons });
const PAPER_BUTTONS = Object.freeze({ light: paperLightButtons, dark: paperDarkButtons });

/**
 * How each look draws its buttons in each variant from the readable background and text, by the store's button
 * style, which only Ink reads
 *
 * @satisfies {Record<BannerOptions['look'], Record<BannerOptions['buttons'], Record<PaletteScheme,
 *     (ground: Readonly<{surface: string, ink: string, accent: string}>)
 *     => Pick<PaletteVariant, 'button' | 'onButton' | 'accent' | 'onAccent'>>>>}
 */
const BUTTON_RULES = Object.freeze({
    ink: Object.freeze({ ink: INK_BUTTONS, own: ACCENT_BUTTONS }),
    contrast: Object.freeze({ ink: INK_BUTTONS, own: INK_BUTTONS }),
    paper: Object.freeze({ ink: PAPER_BUTTONS, own: PAPER_BUTTONS })
});

/**
 * A text colour on its background as a layer paints it: kept when the pair reads, otherwise the background's
 * readable counterpart; the colour that gave way is reported under the pair named, and not at all without one
 *
 * @param {string} background
 * @param {string} text
 * @param {PaletteIssue['pair'] | null} reported
 * @returns {{colour: string, gaveWay: readonly Omit<PaletteIssue, 'schemes'>[]}}
 */
function onBackground(background, text, reported) {
    const ratio = contrast(background, text);
    if (ratio >= READABLE) {
        return { colour: text, gaveWay: [] };
    }
    const used = counterpart(background);

    return {
        colour: used,
        gaveWay: reported === null ? [] : [{ pair: reported, ratio: Math.floor(ratio * 10) / 10, used: used }]
    };
}

/**
 * One variant of the own palette, in this order: the background and the text; the text made to read; the buttons
 * drawn from that readable text; the store's button text in place of theirs; then the buttons' and the primary
 * action's text made to read; and the colour the tints under text are mixed from, one that keeps that text readable.
 * Only the store's own colours are reported when they give way, and the primary action only when it is not the
 * buttons' own pair.
 *
 * @param {BannerOptions} options
 * @param {PaletteScheme} variant
 * @returns {{colours: PaletteVariant, gaveWay: readonly Omit<PaletteIssue, 'schemes'>[]}}
 */
function paletteVariant(options, variant) {
    const base = BASES[options.look][variant];
    const surface = options.backgroundColour === '' ? base.surface : options.backgroundColour;
    const lookText = options.backgroundColour === '' ? base.ink : counterpart(options.backgroundColour);
    const text = onBackground(
        surface,
        options.textColour === '' ? lookText : options.textColour,
        options.textColour === '' ? null : 'text'
    );
    const drawn = BUTTON_RULES[options.look][options.buttons][variant]({
        surface: surface,
        ink: text.colour,
        accent: options.accent
    });
    const own = options.buttonTextColour !== '';
    const onButton = own ? options.buttonTextColour : drawn.onButton;
    const onAccent = own ? options.buttonTextColour : drawn.onAccent;
    const onePair = drawn.accent === drawn.button && onAccent === onButton;
    const buttons = onBackground(drawn.button, onButton, own ? 'buttons' : null);
    const primary = onBackground(drawn.accent, onAccent, own && !onePair ? 'primary' : null);

    return {
        colours: Object.freeze({
            surface: surface,
            ink: text.colour,
            button: drawn.button,
            onButton: buttons.colour,
            accent: drawn.accent,
            onAccent: primary.colour,
            tint: tintOf(surface, text.colour)
        }),
        gaveWay: [...text.gaveWay, ...buttons.gaveWay, ...primary.gaveWay]
    };
}

/**
 * The store's own palette for these options, and the own colours that gave way. With no own colour there is none and
 * the layers paint their look. Otherwise each variant of the colour scheme has its colours, and every text pair in it
 * reads. An own colour that does not read on its background is replaced by the background's readable counterpart and
 * reported, in the variants the scheme setting shows only; the same replacement in both is one issue with both.
 *
 * @param {BannerOptions} options
 * @returns {OwnPaletteAnswer}
 */
export function ownPalette(options) {
    if (options.backgroundColour === '' && options.textColour === '' && options.buttonTextColour === '') {
        return Object.freeze({ palette: null, issues: Object.freeze([]) });
    }
    const light = paletteVariant(options, 'light');
    const dark = paletteVariant(options, 'dark');
    /** @type {Readonly<Record<PaletteScheme, readonly Omit<PaletteIssue, 'schemes'>[]>>} */
    const gaveWay = { light: light.gaveWay, dark: dark.gaveWay };
    /** @type {{pair: PaletteIssue['pair'], ratio: number, used: string, schemes: PaletteScheme[]}[]} */
    const issues = [];
    JUDGED[options.scheme].forEach(function (variant) {
        gaveWay[variant].forEach(function (issue) {
            const known = issues.find(function (listed) {
                return listed.pair === issue.pair && listed.ratio === issue.ratio && listed.used === issue.used;
            });
            if (known === undefined) {
                issues.push({ pair: issue.pair, ratio: issue.ratio, used: issue.used, schemes: [variant] });

                return;
            }
            known.schemes.push(variant);
        });
    });

    return Object.freeze({
        palette: Object.freeze({ light: light.colours, dark: dark.colours }),
        issues: Object.freeze(issues.map(function (issue) {
            return Object.freeze({ ...issue, schemes: Object.freeze(issue.schemes) });
        }))
    });
}

/**
 * The custom properties a palette is painted in: each colour of each variant
 *
 * @param {OwnPalette} palette
 * @returns {Record<string, string>}
 */
function paletteProperties(palette) {
    return Object.fromEntries(VARIANTS.flatMap(function (variant) {
        const colours = palette[variant];
        const prefix = PALETTE_PROPERTY + variant + '-';

        return [
            [prefix + 'surface', colours.surface],
            [prefix + 'ink', colours.ink],
            [prefix + 'button', colours.button],
            [prefix + 'on-button', colours.onButton],
            [prefix + 'accent', colours.accent],
            [prefix + 'on-accent', colours.onAccent],
            [prefix + 'tint', colours.tint]
        ];
    }));
}

/**
 * The attributes every consent layer's root carries for these options; a layer with the store's own palette says so
 *
 * @param {BannerOptions} options
 * @returns {Readonly<Record<string, string>>}
 */
export function layerAttributes(options) {
    const look = {
        'data-cc-look': options.look,
        'data-cc-layout': options.layout,
        'data-cc-position': options.barPosition,
        'data-cc-corner': options.corner,
        'data-cc-scheme': options.scheme,
        'data-cc-corners': options.corners,
        'data-cc-buttons': options.buttons,
        'data-cc-trigger': options.trigger
    };

    return Object.freeze(ownPalette(options).palette === null ? look : { ...look, [PALETTE_ATTRIBUTE]: 'own' });
}

/**
 * The custom properties every consent layer's root carries for these options; an empty value is no property. With
 * the store's own palette the layer carries each colour of its light and its dark variant, and none of the button
 * colours below, which would win over the stylesheet's choice of variant. Without one, the ink look with the shop's
 * own button colour takes the accent for its buttons, with the text colour that reads on it.
 *
 * @param {BannerOptions} options
 * @returns {Readonly<Record<string, string>>}
 */
export function layerProperties(options) {
    const palette = ownPalette(options).palette;
    if (palette !== null) {
        return Object.freeze({
            '--cc-z': String(options.zIndex),
            '--cc-shop-accent': options.accent,
            '--cc-button': '',
            '--cc-on-button': '',
            '--cc-accent': '',
            '--cc-on-accent': '',
            ...paletteProperties(palette)
        });
    }
    const own = options.look === 'ink' && options.buttons === 'own';
    const on = own ? onColour(options.accent) : '';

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
 * @param {HTMLElement} root
 * @param {BannerOptions} options
 * @returns {void}
 */
function paintLayer(root, options) {
    const attributes = layerAttributes(options);
    const properties = layerProperties(options);
    if (!Object.hasOwn(attributes, PALETTE_ATTRIBUTE)) {
        root.removeAttribute(PALETTE_ATTRIBUTE);
    }
    Object.entries(attributes).forEach(function ([name, value]) {
        root.setAttribute(name, value);
    });
    Array.from({ length: root.style.length }, function (_, at) {
        return root.style.item(at);
    }).filter(function (name) {
        return name.startsWith(PALETTE_PROPERTY) && !Object.hasOwn(properties, name);
    }).forEach(function (name) {
        root.style.removeProperty(name);
    });
    Object.entries(properties).forEach(function ([name, value]) {
        if (value === '') {
            root.style.removeProperty(name);

            return;
        }
        root.style.setProperty(name, value);
    });
}

/**
 * Writes each slot's option into it as text
 *
 * @param {HTMLElement} root
 * @param {Readonly<Record<string, TextKey>>} slots
 * @param {BannerOptions} options
 * @returns {void}
 */
function fillTexts(root, slots, options) {
    root.querySelectorAll('[data-consent-text]').forEach(function (slot) {
        const name = slot.getAttribute('data-consent-text');
        const key = name !== null && Object.hasOwn(slots, name) ? slots[name] : undefined;
        if (key !== undefined) {
            slot.textContent = options[key];
        }
    });
}

/**
 * A copy of one layer of the server's template, in this document
 *
 * @param {Document} doc
 * @param {Window & typeof globalThis} win
 * @param {string} name
 * @returns {HTMLElement}
 */
function cloneLayer(doc, win, name) {
    const template = doc.getElementById(TEMPLATE);
    if (!(template instanceof win.HTMLTemplateElement)) {
        throw new Error('The page has no template ' + TEMPLATE);
    }
    const root = doc.importNode(template.content, true).querySelector('[data-cc-layer="' + name + '"]');
    if (!(root instanceof win.HTMLElement)) {
        throw new Error('The template ' + TEMPLATE + ' has no ' + name + ' layer');
    }

    return root;
}

/**
 * Runs the function once the document is parsed, so that the templates printed at the end of the page are there
 *
 * @param {Document} doc
 * @param {() => void} run
 * @returns {void}
 */
function whenParsed(doc, run) {
    if (doc.readyState !== 'loading') {
        run();

        return;
    }
    doc.addEventListener('DOMContentLoaded', run, { once: true });
}

/**
 * Whether the trigger style draws the floating button
 *
 * @satisfies {Record<BannerOptions['trigger'], boolean>}
 */
const FLOATS = Object.freeze({ float: true, footer: false });

/** @type {Readonly<Record<string, TextKey>>} */
const TOAST_SLOTS = Object.freeze({ saved: 'textSaved' });

/**
 * @typedef {object} Toast
 * @property {HTMLElement} root
 * @property {AbortController} controller
 * @property {boolean} filled whether its text is in
 */

/**
 * Mounts the trigger module on the document of the context
 *
 * @param {UiMountContext} context
 * @returns {UiHandle}
 */
export default function mount(context) {
    const win = context.doc.defaultView;
    if (win === null) {
        throw new Error('The trigger needs a document with a window');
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
    let asked = false;
    /** @type {HTMLElement | null} */
    let button = null;
    /** @type {Toast | null} */
    let toast = null;

    /**
     * Draws the floating button, repaints it, or takes it away, as the options say
     *
     * @returns {void}
     */
    function placeButton() {
        if (!FLOATS[options.trigger]) {
            button?.remove();
            button = null;

            return;
        }
        if (button !== null) {
            paintLayer(button, options);

            return;
        }
        button = cloneLayer(doc, win, 'trigger');
        paintLayer(button, options);
        doc.body.append(button);
    }

    /**
     * @returns {void}
     */
    function removeToast() {
        if (toast === null) {
            return;
        }
        toast.controller.abort();
        toast.root.remove();
        toast = null;
    }

    /**
     * @returns {void}
     */
    function showToast() {
        removeToast();
        const root = cloneLayer(doc, win, 'toast');
        const controller = new win.AbortController();
        /** @type {Toast} */
        const shown = { root: root, controller: controller, filled: false };
        paintLayer(root, options);
        doc.body.append(root);
        toast = shown;
        const fill = win.setTimeout(function () {
            shown.filled = true;
            fillTexts(root, TOAST_SLOTS, options);
        }, ANNOUNCE_DELAY);
        const leave = win.setTimeout(removeToast, SAVED_FOR);
        controller.signal.addEventListener('abort', function () {
            win.clearTimeout(fill);
            win.clearTimeout(leave);
        });
    }

    /**
     * Gives focus that was left on nothing to the floating button
     *
     * @returns {void}
     */
    function restoreFocus() {
        const active = doc.activeElement;
        if (active !== null && active !== doc.body) {
            return;
        }
        const target = button === null ? null : button.querySelector('[data-consent-action]');
        if (target instanceof win.HTMLElement) {
            target.focus({ preventScroll: true });
        }
    }

    /** @satisfies {Record<UiCause, () => void>} */
    const ANSWERS = Object.freeze({
        boot: placeButton,
        signal: placeButton,
        open: placeButton,
        embeds: placeButton,
        saved: function () {
            placeButton();
            showToast();
            restoreFocus();
        }
    });

    /**
     * @param {UiCause} cause
     * @returns {void}
     */
    function answer(cause) {
        whenParsed(doc, function () {
            asked = true;
            ANSWERS[cause]();
        });
    }

    answer(context.cause ?? 'boot');

    return {
        update: function (next) {
            options = parseOptions(next);
            if (asked) {
                placeButton();
            }
            if (toast !== null) {
                paintLayer(toast.root, options);
            }
            if (toast !== null && toast.filled) {
                fillTexts(toast.root, TOAST_SLOTS, options);
            }
        },
        request: answer
    };
}
