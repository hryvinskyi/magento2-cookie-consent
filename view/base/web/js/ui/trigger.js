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

/** @typedef {Extract<keyof BannerOptions, `text${string}`>} TextKey */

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
 * The store's options as this module reads them: a value that is missing or not one the published type allows is
 * the default, and a text that is not a string is empty
 *
 * @param {unknown} raw
 * @returns {Readonly<BannerOptions>}
 */
export function parseOptions(raw) {
    const accent = field(raw, 'accent');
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
        accent: typeof accent === 'string' && /^#[0-9a-f]{6}$/i.test(accent) ? accent.toLowerCase() : DEFAULTS.accent,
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

/**
 * The attributes every consent layer's root carries for these options
 *
 * @param {BannerOptions} options
 * @returns {Readonly<Record<string, string>>}
 */
export function layerAttributes(options) {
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
 * @param {BannerOptions} options
 * @returns {Readonly<Record<string, string>>}
 */
export function layerProperties(options) {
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
    Object.entries(layerAttributes(options)).forEach(function ([name, value]) {
        root.setAttribute(name, value);
    });
    Object.entries(layerProperties(options)).forEach(function ([name, value]) {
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
