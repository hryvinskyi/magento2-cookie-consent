/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The consent banner and the privacy-signal notice, a UI module: one ES module file with no relative import, whose
 * default export mounts it on the document it is handed.
 *
 * The markup is the server's: the inert `<template id="hryvinskyi-cookie-consent-banner">` holds the banner's layer
 * (`data-cc-layer="banner"`) and the notice's (`data-cc-layer="notice"`), their roles, action hooks and fixed
 * wording. Everything a store configures comes from the options, parsed here (an unknown value is the default):
 * every text goes into its `data-consent-text` slot as text, the look and the placement become `data-cc-*`
 * attributes on the layer's root, and the stacking level and the colours a look computes from the accent become
 * custom properties set through the style object. Nothing else is written into the markup.
 *
 * Once the store sets a colour of its own (a background, a text colour or a button text colour), the layer paints
 * the store's own palette instead of the look's colours: the root says so with `data-cc-palette="own"` and carries
 * the colours of the light and the dark variant of the colour scheme as `--cc-own-light-*` and `--cc-own-dark-*`
 * properties, from which the stylesheet takes the variant the scheme and the device ask for. Every text pair of the
 * palette reads; an own colour that would not is replaced by black or white, and `ownPalette` says which. The
 * preferences and the trigger modules hold the same rule, so the three layers over the page agree.
 *
 * What shows is decided from the consent in force each time the module is asked: an undecided visitor gets the
 * banner (with the renewal texts when the policy changed since the last choice); a consent just made from the
 * browser's privacy signal gets the notice, only when the request's cause is the signal and once per page view;
 * anything else shows nothing. Once the consent changes the banner leaves, and so does the notice.
 *
 * The bar and the box are the first stop of the page's tab order and never take or hold focus. The centred dialog
 * is modal: it takes focus when it appears, keeps it inside, and Escape does nothing, as a choice is required; a
 * focus that moves into another consent layer is left alone. When a layer leaves with focus inside it, the focus
 * goes back to the start of the page.
 *
 * The module reaches the page only through the document it is handed and that document's window, so the same file
 * draws the banner in a preview frame.
 */

const TEMPLATE = 'hryvinskyi-cookie-consent-banner';

/** How long a status message waits in the page before its text arrives, so that it is announced */
const ANNOUNCE_DELAY = 100;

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

/** @typedef {'banner' | 'renewal' | 'notice' | 'none'} BannerView */

/**
 * What a drawn layer is handed
 *
 * @typedef {object} LayerParts
 * @property {Document} doc
 * @property {Window & typeof globalThis} win
 * @property {HTMLElement} root
 * @property {AbortSignal} signal aborted when the layer leaves
 * @property {() => void} close takes the layer out of the page
 */

/**
 * What a layer does beyond its look and its texts
 *
 * @typedef {object} LayerControl
 * @property {(options: BannerOptions) => void} refresh applies the options that are the layer's own concern
 * @property {() => void} enter runs once the layer is in the page
 */

/**
 * A view's layer, its slots and when it leaves
 *
 * @typedef {object} ViewSpec
 * @property {'banner' | 'notice'} layer the `data-cc-layer` of its root in the template
 * @property {Readonly<Record<string, TextKey>>} slots the option each `data-consent-text` slot shows
 * @property {boolean} live a status message, whose text arrives after it is in the page
 * @property {(parts: LayerParts) => LayerControl} start
 * @property {(consent: ConsentView, shownFor: string | null) => boolean} leaves whether this consent ends it
 */

/**
 * @typedef {object} Shown
 * @property {ViewSpec} spec
 * @property {HTMLElement} root
 * @property {string | null} shownFor the id of the consent it was drawn for
 * @property {AbortController} controller
 * @property {LayerControl} control
 * @property {boolean} filled whether its texts are in
 */

/**
 * Whether the layout is modal
 *
 * @satisfies {Record<BannerOptions['layout'], boolean>}
 */
const MODAL = Object.freeze({ bar: false, box: false, dialog: true });

const STOPS = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';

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
 * What the module shows for this consent, asked for this cause
 *
 * @param {ConsentView} consent
 * @param {UiCause} cause
 * @returns {BannerView}
 */
export function viewFor(consent, cause) {
    if (!consent.decided) {
        return consent.renewal ? 'renewal' : 'banner';
    }

    return consent.signalApplied && cause === 'signal' ? 'notice' : 'none';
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
 * The places focus stops at inside an element, in tab order
 *
 * @param {HTMLElement} within
 * @param {Window & typeof globalThis} win
 * @returns {HTMLElement[]}
 */
function stopsIn(within, win) {
    /** @type {HTMLElement[]} */
    const stops = [];
    within.querySelectorAll(STOPS).forEach(function (element) {
        if (element instanceof win.HTMLElement) {
            stops.push(element);
        }
    });

    return stops;
}

/**
 * The banner: the privacy link drawn only for an address, and the dialog layout modal
 *
 * @param {LayerParts} parts
 * @returns {LayerControl}
 */
function startBanner(parts) {
    const win = parts.win;
    const panel = parts.root.querySelector('[data-cc-panel]');
    if (!(panel instanceof win.HTMLElement)) {
        throw new Error('The banner layer has no panel');
    }
    const found = parts.root.querySelector('[data-cc-privacy]');
    const link = found instanceof win.HTMLAnchorElement ? found : null;
    const home = link === null ? null : link.parentNode;
    let modal = false;

    panel.addEventListener('keydown', function (event) {
        if (!modal || event.key !== 'Tab') {
            return;
        }
        const stops = stopsIn(panel, win);
        const first = stops[0];
        const last = stops[stops.length - 1];
        const active = parts.doc.activeElement;
        if (first === undefined || last === undefined) {
            event.preventDefault();

            return;
        }
        if (event.shiftKey && (active === first || active === panel)) {
            event.preventDefault();
            last.focus();

            return;
        }
        if (!event.shiftKey && active === last) {
            event.preventDefault();
            first.focus();
        }
    }, { signal: parts.signal });

    parts.doc.addEventListener('focusin', function (event) {
        const target = event.target;
        if (!modal || !(target instanceof win.Element) || target.closest('[data-cc-layer]') !== null) {
            return;
        }
        panel.focus({ preventScroll: true });
    }, { signal: parts.signal });

    return {
        refresh: function (options) {
            modal = MODAL[options.layout];
            if (modal) {
                panel.setAttribute('aria-modal', 'true');
                panel.setAttribute('tabindex', '-1');
            } else {
                panel.removeAttribute('aria-modal');
                panel.removeAttribute('tabindex');
            }
            if (link === null || home === null) {
                return;
            }
            if (options.privacyUrl === '') {
                link.remove();

                return;
            }
            link.href = options.privacyUrl;
            if (link.parentNode !== home) {
                home.appendChild(link);
            }
        },
        enter: function () {
            if (modal) {
                panel.focus({ preventScroll: true });
            }
        }
    };
}

/**
 * The privacy-signal notice: OK dismisses it; Change is the template's own preferences hook
 *
 * @param {LayerParts} parts
 * @returns {LayerControl}
 */
function startNotice(parts) {
    parts.root.addEventListener('click', function (event) {
        const target = event.target;
        if (target instanceof parts.win.Element && target.closest('[data-cc-dismiss]') !== null) {
            parts.close();
        }
    }, { signal: parts.signal });

    return {
        refresh: function () {},
        enter: function () {}
    };
}

/**
 * @param {ConsentView} consent
 * @returns {boolean}
 */
function decided(consent) {
    return consent.decided;
}

/** @type {Readonly<Record<string, TextKey>>} */
const BANNER_SLOTS = Object.freeze({
    title: 'textTitle',
    message: 'textMessage',
    link: 'textLink',
    accept: 'textAccept',
    reject: 'textReject',
    choose: 'textChoose'
});

/** @satisfies {Record<Exclude<BannerView, 'none'>, ViewSpec>} */
const VIEWS = Object.freeze({
    banner: { layer: 'banner', slots: BANNER_SLOTS, live: false, start: startBanner, leaves: decided },
    renewal: {
        layer: 'banner',
        slots: Object.freeze({ ...BANNER_SLOTS, title: 'textRenewalTitle', message: 'textRenewalMessage' }),
        live: false,
        start: startBanner,
        leaves: decided
    },
    notice: {
        layer: 'notice',
        slots: Object.freeze({ notice: 'textSignalNotice' }),
        live: true,
        start: startNotice,
        leaves: function (consent, shownFor) {
            return consent.id !== shownFor;
        }
    }
});

/**
 * Mounts the banner module on the document of the context
 *
 * @param {UiMountContext} context
 * @returns {UiHandle}
 */
export default function mount(context) {
    const win = context.doc.defaultView;
    if (win === null) {
        throw new Error('The banner needs a document with a window');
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
    /** @type {Shown | null} */
    let shown = null;
    let noticeShown = false;

    /**
     * @param {Shown} layer
     * @returns {void}
     */
    function apply(layer) {
        paintLayer(layer.root, options);
        if (layer.filled) {
            fillTexts(layer.root, layer.spec.slots, options);
        }
        layer.control.refresh(options);
    }

    /**
     * @returns {void}
     */
    function close() {
        if (shown === null) {
            return;
        }
        const active = doc.activeElement;
        if (active instanceof win.HTMLElement && shown.root.contains(active)) {
            active.blur();
        }
        shown.controller.abort();
        shown.root.remove();
        shown = null;
    }

    /**
     * @param {UiCause} cause
     * @returns {void}
     */
    function show(cause) {
        if (shown !== null) {
            return;
        }
        const consent = context.api.get();
        const view = viewFor(consent, cause);
        if (view === 'none' || (view === 'notice' && noticeShown)) {
            return;
        }
        const spec = VIEWS[view];
        const root = cloneLayer(doc, win, spec.layer);
        const controller = new win.AbortController();
        /** @type {Shown} */
        const layer = {
            spec: spec,
            root: root,
            shownFor: consent.id,
            controller: controller,
            control: spec.start({ doc: doc, win: win, root: root, signal: controller.signal, close: close }),
            filled: !spec.live
        };
        apply(layer);
        doc.body.prepend(root);
        shown = layer;
        noticeShown = noticeShown || view === 'notice';
        if (spec.live) {
            const timer = win.setTimeout(function () {
                layer.filled = true;
                fillTexts(root, spec.slots, options);
            }, ANNOUNCE_DELAY);
            controller.signal.addEventListener('abort', function () {
                win.clearTimeout(timer);
            });
        }
        layer.control.enter();
    }

    context.api.onChange(function (consent) {
        if (shown !== null && shown.spec.leaves(consent, shown.shownFor)) {
            close();
        }
    });
    whenParsed(doc, function () {
        show(context.cause ?? 'boot');
    });

    return {
        update: function (next) {
            options = parseOptions(next);
            if (shown !== null) {
                apply(shown);
            }
        },
        request: function (cause) {
            whenParsed(doc, function () {
                show(cause);
            });
        }
    };
}
