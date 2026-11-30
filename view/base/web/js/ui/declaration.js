/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The visitor's own part of the cookie declaration widget, a UI module: one ES module file with no relative import,
 * whose default export mounts it on the document it is handed.
 *
 * The markup is the server's and holds nothing about a visitor, so the page stays cacheable: the widget prints the
 * store's categories and trackers, and beside them a card, `[data-consent-ui="declaration"]`, that stays hidden
 * until this module fills it. Every card on the page is filled from the consent in force, and again on each
 * change: one entry per category with an icon and a word (state never rests on colour alone), a line saying when
 * the choice was made or withdrawn and under which consent id, a notice, the wording of the primary button and
 * whether "Withdraw my consent" is offered. The wording is the template's, held in `data-cc-phrase-*` attributes
 * and `data-cc-yes` / `data-cc-no`; this module only picks one. The date is long, in the page's language.
 *
 *  - No choice yet: the notice says only necessary cookies are in use, the primary button says to choose.
 *  - A choice: the line says when, the primary button says to change it, withdrawing is offered.
 *  - A withdrawal: the line says when it was withdrawn; withdrawing is no longer offered. The notice that it is
 *    done shows only for a withdrawal made on this page view, or on the one a withdrawal reloaded: the withdrawal
 *    writes the id of the choice it replaces into the session's storage before it is made, and the next view takes
 *    the marker out as it reads it and shows the notice if the consent in force is a withdrawal of another id.
 *    A browser that refuses its storage shows no notice after a reload and nothing else changes.
 *
 * The primary button is the page's own delegated `preferences` action. "Withdraw my consent" decides through the
 * public API with the card as the source; a refusal leaves the card as it was. A card is shown at once and the text
 * of its notice follows a moment later, so that a screen reader announces it.
 *
 * The module reaches the consent only through the API it is handed, and the page only through the document it is
 * handed and that document's window.
 */

const CARD = '[data-consent-ui="declaration"]';

/** The session storage key that carries a withdrawal across the reload it causes */
const MARKER = 'hryvinskyi-cc-withdrawn';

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
 * What the card shows for a consent
 *
 * @typedef {object} CardState
 * @property {'undecided' | 'withdrawn' | ''} notice which notice shows; none when empty
 * @property {'chosen' | 'withdrawn' | ''} line which line shows; none when empty
 * @property {'choose' | 'change'} primary which wording the primary button takes
 * @property {boolean} canWithdraw whether "Withdraw my consent" is offered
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
 * @param {LookOptions} options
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
 * @param {LookOptions} options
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
 * What the card shows for the consent in force
 *
 * Before a decision the notice says only necessary cookies are in use, which it does only while no optional
 * category is allowed (a store that grants optional ones until they are refused has no such sentence to say). A
 * decision shows the line of when it was made, offers the withdrawal and words the primary button as a change. A
 * withdrawal shows the line of when it was withdrawn, no longer offers it, and shows the notice that it is done
 * only when `justWithdrawn` says the visitor withdrew just now.
 *
 * @param {ConsentView} consent
 * @param {boolean} justWithdrawn
 * @param {readonly string[]} essential the codes of the essential categories
 * @returns {Readonly<CardState>}
 */
export function cardState(consent, justWithdrawn, essential) {
    if (!consent.decided) {
        const optionalAllowed = consent.allowed.some(function (code) {
            return !essential.includes(code);
        });

        return Object.freeze({
            notice: optionalAllowed ? '' : 'undecided',
            line: '',
            primary: 'choose',
            canWithdraw: false
        });
    }
    if (consent.method === 'withdraw') {
        return Object.freeze({
            notice: justWithdrawn ? 'withdrawn' : '',
            line: 'withdrawn',
            primary: 'change',
            canWithdraw: false
        });
    }

    return Object.freeze({ notice: '', line: 'chosen', primary: 'change', canWithdraw: true });
}

/**
 * Whether a consent is the withdrawal of the choice a marker was written for: a withdrawal whose id is not the id
 * of the choice it replaced
 *
 * @param {string | null} marker the id the marker held, or null when there was none
 * @param {ConsentView} consent
 * @returns {boolean}
 */
export function withdrawnSince(marker, consent) {
    return marker !== null && consent.decided && consent.method === 'withdraw' && consent.id !== marker;
}

/**
 * The language tag as the browser supports it; none when it is malformed or unknown
 *
 * @param {string} locale
 * @returns {string[]}
 */
function supported(locale) {
    try {
        return Intl.DateTimeFormat.supportedLocalesOf([locale]);
    } catch (error) {
        if (error instanceof RangeError) {
            return [];
        }
        throw error;
    }
}

/**
 * The phrase with the date the choice in force was made for `%1` and its consent id for `%2`, the date long and in
 * the language given, or in the browser's own when that is no language tag the browser knows; empty before a
 * decision
 *
 * @param {string} phrase
 * @param {ConsentView} consent
 * @param {string} locale the page's language tag; empty for the browser's own
 * @returns {string}
 */
export function momentLine(phrase, consent, locale) {
    if (!consent.decided) {
        return '';
    }
    const known = locale === '' ? [] : supported(locale);
    const date = new Intl.DateTimeFormat(known, { dateStyle: 'long' }).format(new Date(consent.decidedAt * 1000));
    const id = consent.id;

    return phrase.replace(/%([12])/g, function (_placeholder, number) {
        return number === '1' ? date : id;
    });
}

/**
 * The element of the card that carries the hook
 *
 * @param {HTMLElement} card
 * @param {Window & typeof globalThis} win
 * @param {string} hook
 * @returns {HTMLElement}
 */
function inside(card, win, hook) {
    const found = card.querySelector('[' + hook + ']');
    if (!(found instanceof win.HTMLElement)) {
        throw new Error('The declaration card has no ' + hook);
    }

    return found;
}

/**
 * @param {HTMLElement} element
 * @param {string} attribute
 * @returns {string}
 */
function phrase(element, attribute) {
    return element.getAttribute(attribute) ?? '';
}

/**
 * Runs the function once the document is parsed, so that the widget printed in the page is there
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
 * Runs a storage call, answering what it returns, or the fallback when the browser refuses its storage
 *
 * @template T
 * @param {Window & typeof globalThis} win
 * @param {(storage: Storage) => T} use
 * @param {T} refused
 * @returns {T}
 */
function withStorage(win, use, refused) {
    try {
        return use(win.sessionStorage);
    } catch (error) {
        if (error instanceof win.DOMException) {
            return refused;
        }
        throw error;
    }
}

/**
 * The id the session storage holds as the marker of a withdrawal, taken out as it is read; null when there is none
 * or the browser refuses its storage
 *
 * @param {Window & typeof globalThis} win
 * @returns {string | null}
 */
function takeMarker(win) {
    return withStorage(win, function (storage) {
        const found = storage.getItem(MARKER);
        storage.removeItem(MARKER);

        return found;
    }, null);
}

/**
 * Sets the look's attributes and custom properties on the layer that holds the card, or on the card itself when
 * no layer holds it
 *
 * @param {HTMLElement} card
 * @param {Window & typeof globalThis} win
 * @param {LookOptions} options
 * @returns {void}
 */
function paintLayer(card, win, options) {
    const found = card.closest('.hryvinskyi-cc');
    const layer = found instanceof win.HTMLElement ? found : card;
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
 * The cards of the document
 *
 * @param {Document} doc
 * @param {Window & typeof globalThis} win
 * @returns {HTMLElement[]}
 */
function cardsIn(doc, win) {
    /** @type {HTMLElement[]} */
    const found = [];
    doc.querySelectorAll(CARD).forEach(function (card) {
        if (card instanceof win.HTMLElement) {
            found.push(card);
        }
    });

    return found;
}

/**
 * Mounts the declaration module on the document of the context
 *
 * @param {UiMountContext} context
 * @returns {UiHandle}
 */
export default function mount(context) {
    const win = context.doc.defaultView;
    if (win === null) {
        throw new Error('The declaration module needs a document with a window');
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
    const marker = takeMarker(win);
    /** @type {HTMLElement[]} */
    let cards = [];
    /** @type {ConsentView | null} */
    let latest = null;
    let following = false;
    let withdrawing = false;
    let justWithdrawn = false;

    /**
     * @returns {Readonly<CardState> | null}
     */
    function stateNow() {
        if (latest === null) {
            return null;
        }
        const essential = context.api.categories().filter(function (category) {
            return category.essential;
        }).map(function (category) {
            return category.code;
        });

        return cardState(latest, justWithdrawn, essential);
    }

    /**
     * Writes the card's notice
     *
     * @param {HTMLElement} card
     * @param {Readonly<CardState>} state
     * @returns {void}
     */
    function fillNotice(card, state) {
        const notice = inside(card, win, 'data-cc-notice');
        const slot = inside(notice, win, 'data-cc-notice-text');
        slot.textContent = state.notice === '' ? '' : phrase(notice, 'data-cc-phrase-' + state.notice);
        notice.setAttribute('data-cc-kind', state.notice);
        notice.hidden = state.notice === '';
    }

    /**
     * Fills a card from the consent: the entries, the line, the primary button and the withdrawal. The notice is
     * written at once when the card was already showing, and a moment after it is revealed otherwise.
     *
     * @param {HTMLElement} card
     * @param {ConsentView} consent
     * @param {Readonly<CardState>} state
     * @returns {void}
     */
    function fill(card, consent, state) {
        card.querySelectorAll('[data-cc-states] [data-consent-category]').forEach(function (entry) {
            const code = entry.getAttribute('data-consent-category') ?? '';
            const word = entry.querySelector('[data-cc-word]');
            const allowed = consent.allowed.includes(code);
            entry.setAttribute('data-cc-state', allowed ? 'allowed' : 'denied');
            if (word instanceof win.HTMLElement) {
                word.textContent = phrase(word, allowed ? 'data-cc-yes' : 'data-cc-no');
            }
        });
        const line = inside(card, win, 'data-cc-line');
        line.textContent = state.line === ''
            ? ''
            : momentLine(phrase(line, 'data-cc-phrase-' + state.line), consent, doc.documentElement.lang);
        line.hidden = state.line === '';
        const primary = inside(card, win, 'data-cc-primary');
        primary.textContent = phrase(primary, 'data-cc-phrase-' + state.primary);
        const withdraw = inside(card, win, 'data-cc-withdraw');
        const hadFocus = doc.activeElement === withdraw;
        withdraw.hidden = !state.canWithdraw;
        if (hadFocus && !state.canWithdraw) {
            primary.focus({ preventScroll: true });
        }
        if (!card.hidden) {
            fillNotice(card, state);

            return;
        }
        card.hidden = false;
        win.setTimeout(function () {
            const now = stateNow();
            if (now !== null) {
                fillNotice(card, now);
            }
        }, ANNOUNCE_DELAY);
    }

    /**
     * @returns {void}
     */
    function draw() {
        const consent = latest;
        const state = stateNow();
        if (consent === null || state === null) {
            return;
        }
        cards.forEach(function (card) {
            fill(card, consent, state);
        });
    }

    /**
     * Withdraws through the API with the card as the source. The marker is written first, so that a withdrawal
     * that reloads the page leaves the next view a way to say it was just made; a refusal takes it out again and
     * changes nothing.
     *
     * @returns {void}
     */
    function withdraw() {
        const before = latest;
        if (before === null || !before.decided) {
            return;
        }
        withStorage(win, function (storage) {
            storage.setItem(MARKER, before.id);
        }, undefined);
        withdrawing = true;
        let done = false;
        try {
            done = context.api.withdraw({ source: 'declaration' }).ok;
        } finally {
            withdrawing = false;
            if (!done) {
                withStorage(win, function (storage) {
                    storage.removeItem(MARKER);
                }, undefined);
            }
        }
    }

    context.api.onChange(function (consent) {
        justWithdrawn = following
            ? withdrawing && consent.decided && consent.method === 'withdraw'
            : withdrawnSince(marker, consent);
        latest = consent;
        draw();
    });
    following = true;

    whenParsed(doc, function () {
        cards = cardsIn(doc, win);
        cards.forEach(function (card) {
            paintLayer(card, win, options);
            inside(card, win, 'data-cc-withdraw').addEventListener('click', withdraw);
        });
        draw();
    });

    return {
        update: function (next) {
            options = parseOptions(next);
            cards.forEach(function (card) {
                paintLayer(card, win, options);
            });
        }
    };
}
