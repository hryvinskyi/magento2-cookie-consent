/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The cookie settings dialog, a UI module: one ES module file with no relative import, whose default export mounts it
 * on the document it is handed.
 *
 * The markup is the server's: the inert `<template id="hryvinskyi-cookie-consent-preferences">` holds the dialog's
 * layer (`data-cc-layer="preferences"`) with one row per category (`data-consent-category`), and beside it the parts
 * a row's list shows while it loads and after it failed (`data-cc-part`). The options are parsed and applied as the
 * banner module does, so every consent layer carries the same `data-cc-*` attributes and custom properties.
 *
 * Mounting prepares; every request to open draws the dialog from the template, modal: focus moves to its title and
 * stays inside, and Escape and Close leave without saving and give focus back to the element that opened it. The
 * switches start as the consent in force allows once the visitor has decided, and all off before that, whatever the
 * store's model grants an undecided visitor: nothing is preselected. Save my choice decides exactly the switched-on
 * categories with the dialog as the source; a refusal keeps the dialog open and says so. Accept all and Reject all
 * are the page's delegated actions. Any change of the consent closes the dialog without touching focus, which the
 * trigger module then places.
 *
 * A row's list is the store's declaration fragment, fetched once, the first time any row is opened, with the page's
 * own same-origin credentials (a store behind HTTP authentication refuses a request without them) and with an
 * eight-second deadline; each row takes its own category's section from the parsed answer,
 * imported into the page without its scripts or event attributes. While it loads the open rows are busy; when it
 * fails they show an alert with a way to try again; the switches, the other rows and saving keep working either way.
 * An answer that arrives after the dialog closed changes nothing.
 *
 * The module reaches the page only through the document it is handed and that document's window, so the same file
 * draws the dialog in a preview frame.
 */

const TEMPLATE = 'hryvinskyi-cookie-consent-preferences';

/** How long the declaration may take before the attempt is abandoned */
const DEADLINE = 8000;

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
 * The option each of the page's delegated actions in the dialog shows, when the options carry one
 *
 * @type {Readonly<Record<string, TextKey>>}
 */
const ACTION_TEXTS = Object.freeze({ 'accept-all': 'textAccept', 'reject-all': 'textReject' });

const STOPS = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';

/** The headings of the declaration's sections, which the rows already show as their names */
const HEADINGS = Object.freeze(new Set(['h1', 'h2', 'h3', 'h4', 'h5', 'h6']));

/** What never enters the page from the declaration's answer */
const INERT = 'script, iframe, object, embed, link, meta, base, style, template';

/** @typedef {'idle' | 'loading' | 'failed'} LoadState */

/**
 * One open dialog
 *
 * @typedef {object} Session
 * @property {HTMLElement} root the layer
 * @property {HTMLElement} panel
 * @property {HTMLElement} title
 * @property {AbortController} controller aborted when the dialog closes
 * @property {HTMLElement | null} opener what had focus when it opened
 * @property {string} address the declaration's absolute address; empty when the layer carries none that is usable
 * @property {LoadState} load how the declaration is coming along in this dialog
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
 * The optional categories whose switches are on when the dialog opens: those the consent allows once the visitor
 * has decided, and none before, so that nothing is preselected whatever an undecided visitor is granted
 *
 * @param {ConsentView} consent
 * @param {readonly string[]} optional the codes of the categories that have a switch, in their order
 * @returns {string[]}
 */
export function switchedOn(consent, optional) {
    if (!consent.decided) {
        return [];
    }

    return optional.filter(function (code) {
        return consent.allowed.includes(code);
    });
}

/**
 * The line that says when the choice in force was made and under which consent id: the phrase with the date in the
 * page's language for `%1` and the id for `%2`; empty before a decision and after a withdrawal
 *
 * @param {string} phrase
 * @param {ConsentView} consent
 * @param {string} locale the page's language tag; empty for the browser's own
 * @returns {string}
 */
export function chosenLine(phrase, consent, locale) {
    if (!consent.decided || consent.method === 'withdraw') {
        return '';
    }
    const date = longDate(consent.decidedAt, locale);
    const id = consent.id;

    return phrase.replace(/%([12])/g, function (_placeholder, number) {
        return number === '1' ? date : id;
    });
}

/**
 * A moment in Unix seconds as a long date in the language given, or in the browser's own when that is no language
 * tag the browser knows
 *
 * @param {number} seconds
 * @param {string} locale
 * @returns {string}
 */
function longDate(seconds, locale) {
    const at = new Date(seconds * 1000);
    const known = locale === '' ? [] : supported(locale);

    return new Intl.DateTimeFormat(known, { dateStyle: 'long' }).format(at);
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
 * Writes the store's labels into the delegated actions that have one in the options
 *
 * @param {HTMLElement} root
 * @param {BannerOptions} options
 * @returns {void}
 */
function fillActions(root, options) {
    root.querySelectorAll('[data-consent-action]').forEach(function (button) {
        const action = button.getAttribute('data-consent-action');
        const key = action !== null && Object.hasOwn(ACTION_TEXTS, action) ? ACTION_TEXTS[action] : undefined;
        if (key !== undefined && options[key] !== '') {
            button.textContent = options[key];
        }
    });
}

/**
 * The server's template
 *
 * @param {Document} doc
 * @param {Window & typeof globalThis} win
 * @returns {HTMLTemplateElement}
 */
function template(doc, win) {
    const found = doc.getElementById(TEMPLATE);
    if (!(found instanceof win.HTMLTemplateElement)) {
        throw new Error('The page has no template ' + TEMPLATE);
    }

    return found;
}

/**
 * A copy, in this document, of the element at the top of the template that carries the attribute with this value
 *
 * @param {Document} doc
 * @param {Window & typeof globalThis} win
 * @param {string} attribute
 * @param {string} value
 * @returns {HTMLElement}
 */
function copy(doc, win, attribute, value) {
    const original = Array.from(template(doc, win).content.children).find(function (child) {
        return child.getAttribute(attribute) === value;
    });
    if (original === undefined) {
        throw new Error('The template ' + TEMPLATE + ' has nothing with ' + attribute + '="' + value + '"');
    }
    const element = doc.importNode(original, true);
    if (!(element instanceof win.HTMLElement)) {
        throw new Error('The template ' + TEMPLATE + ' holds no element with ' + attribute + '="' + value + '"');
    }

    return element;
}

/**
 * The element inside the layer that carries the hook
 *
 * @param {HTMLElement} root
 * @param {Window & typeof globalThis} win
 * @param {string} hook
 * @returns {HTMLElement}
 */
function inside(root, win, hook) {
    const found = root.querySelector('[' + hook + ']');
    if (!(found instanceof win.HTMLElement)) {
        throw new Error('The preferences layer has no ' + hook);
    }

    return found;
}

/**
 * The declaration's address as the layer carries it, made absolute against the document; empty unless it is a web
 * address
 *
 * @param {HTMLElement} root
 * @param {Document} doc
 * @param {Window & typeof globalThis} win
 * @returns {string}
 */
function declarationAddress(root, doc, win) {
    const raw = root.getAttribute('data-cc-declaration') ?? '';
    if (raw === '') {
        return '';
    }
    try {
        const address = new win.URL(raw, doc.baseURI);

        return address.protocol === 'https:' || address.protocol === 'http:' ? address.href : '';
    } catch (error) {
        // The window may be a frame's, whose errors are not this realm's: the name tells a malformed address.
        if (typeof error === 'object' && error !== null && Reflect.get(error, 'name') === 'TypeError') {
            return '';
        }
        throw error;
    }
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
 * The places focus stops at inside an element, in tab order, leaving out what is hidden
 *
 * @param {HTMLElement} within
 * @param {Window & typeof globalThis} win
 * @returns {HTMLElement[]}
 */
function stopsIn(within, win) {
    /** @type {HTMLElement[]} */
    const stops = [];
    within.querySelectorAll(STOPS).forEach(function (element) {
        if (element instanceof win.HTMLElement && element.closest('[hidden]') === null) {
            stops.push(element);
        }
    });

    return stops;
}

/**
 * Takes out of imported markup what could run or load anything: script-like elements and event attributes
 *
 * @param {Element} element
 * @returns {Element}
 */
function inert(element) {
    element.querySelectorAll(INERT).forEach(function (unwanted) {
        unwanted.remove();
    });
    [element, ...Array.from(element.querySelectorAll('*'))].forEach(function (each) {
        Array.from(each.attributes).forEach(function (attribute) {
            if (attribute.name.toLowerCase().startsWith('on')) {
                each.removeAttribute(attribute.name);
            }
        });
    });

    return element;
}

/**
 * Mounts the preferences module on the document of the context
 *
 * @param {UiMountContext} context
 * @returns {UiHandle}
 */
export default function mount(context) {
    const win = context.doc.defaultView;
    if (win === null) {
        throw new Error('The preferences dialog needs a document with a window');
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
    /** @type {Session | null} */
    let shown = null;
    /**
     * The declaration once it was fetched and parsed; kept for the page view
     *
     * @type {Document | null}
     */
    let fragment = null;
    let following = false;

    /**
     * @param {Session} session
     * @returns {HTMLElement[]}
     */
    function rows(session) {
        /** @type {HTMLElement[]} */
        const found = [];
        session.root.querySelectorAll('[data-consent-category]').forEach(function (row) {
            if (row instanceof win.HTMLElement) {
                found.push(row);
            }
        });

        return found;
    }

    /**
     * The open lists of the dialog that do not show the declaration yet
     *
     * @param {Session} session
     * @returns {HTMLElement[]}
     */
    function waiting(session) {
        return rows(session).map(function (row) {
            return inside(row, win, 'data-cc-list');
        }).filter(function (list) {
            return !list.hidden && !list.hasAttribute('data-cc-filled');
        });
    }

    /**
     * Shows the loading or the failure part in a list
     *
     * @param {HTMLElement} list
     * @param {'loading' | 'failed'} name
     * @returns {void}
     */
    function showPart(list, name) {
        list.replaceChildren(copy(doc, win, 'data-cc-part', name));
        if (name === 'loading') {
            list.setAttribute('aria-busy', 'true');

            return;
        }
        list.removeAttribute('aria-busy');
    }

    /**
     * Puts the row's own section of the declaration into its list
     *
     * @param {HTMLElement} list
     * @param {Document} parsed
     * @returns {void}
     */
    function fill(list, parsed) {
        const row = list.closest('[data-consent-category]');
        const code = row === null ? null : row.getAttribute('data-consent-category');
        const section = Array.from(parsed.querySelectorAll('section[data-consent-category]')).find(function (each) {
            return each.getAttribute('data-consent-category') === code;
        });
        const nodes = section === undefined ? [] : Array.from(section.children).filter(function (child) {
            return !HEADINGS.has(child.localName) && !child.matches(INERT);
        }).map(function (child) {
            return inert(doc.importNode(child, true));
        });
        list.replaceChildren(...nodes);
        list.removeAttribute('aria-busy');
        list.setAttribute('data-cc-filled', '');
    }

    /**
     * The declaration's answer, parsed without running anything in it
     *
     * @param {string} address
     * @param {AbortSignal} signal
     * @returns {Promise<Document>}
     */
    function fetchDeclaration(address, signal) {
        return win.fetch(address, { credentials: 'same-origin', signal: signal, headers: { Accept: 'text/html' } })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('The declaration answered ' + response.status);
                }

                return response.text();
            })
            .then(function (body) {
                return new win.DOMParser().parseFromString(body, 'text/html');
            });
    }

    /**
     * Fetches the declaration for the open lists of the dialog; an answer for a dialog that is no longer open is
     * dropped
     *
     * @param {Session} session
     * @returns {void}
     */
    function load(session) {
        session.load = 'loading';
        waiting(session).forEach(function (list) {
            showPart(list, 'loading');
        });
        const attempt = new win.AbortController();

        function abandon() {
            attempt.abort();
        }

        const deadline = win.setTimeout(abandon, DEADLINE);
        session.controller.signal.addEventListener('abort', abandon, { once: true });

        function settle() {
            win.clearTimeout(deadline);
            session.controller.signal.removeEventListener('abort', abandon);
        }

        const answer = session.address === ''
            ? Promise.reject(new Error('The page names no declaration address'))
            : fetchDeclaration(session.address, attempt.signal);

        answer.then(function (parsed) {
            settle();
            if (shown !== session) {
                return;
            }
            fragment = parsed;
            session.load = 'idle';
            waiting(session).forEach(function (list) {
                fill(list, parsed);
            });
        }, function () {
            settle();
            if (shown !== session) {
                return;
            }
            session.load = 'failed';
            waiting(session).forEach(function (list) {
                showPart(list, 'failed');
            });
        });
    }

    /**
     * Opens or closes a row's list; the first opening of a list fills it
     *
     * @param {Session} session
     * @param {HTMLElement} button
     * @returns {void}
     */
    function disclose(session, button) {
        const row = button.closest('[data-consent-category]');
        if (!(row instanceof win.HTMLElement)) {
            return;
        }
        const list = inside(row, win, 'data-cc-list');
        const open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        list.hidden = !open;
        if (!open || list.hasAttribute('data-cc-filled')) {
            return;
        }
        if (fragment !== null) {
            fill(list, fragment);

            return;
        }
        if (session.load === 'loading') {
            showPart(list, 'loading');

            return;
        }
        load(session);
    }

    /**
     * @param {HTMLElement} button
     * @returns {void}
     */
    function toggle(button) {
        button.setAttribute('aria-checked', button.getAttribute('aria-checked') === 'true' ? 'false' : 'true');
    }

    /**
     * Decides exactly the switched-on categories; a refusal is said in the status line and the dialog stays
     *
     * @param {Session} session
     * @returns {void}
     */
    function save(session) {
        const status = inside(session.root, win, 'data-cc-status');
        status.textContent = '';
        const codes = rows(session).filter(function (row) {
            const button = row.querySelector('[data-cc-switch]');

            return button !== null && button.getAttribute('aria-checked') === 'true';
        }).map(function (row) {
            return row.getAttribute('data-consent-category') ?? '';
        });
        const result = context.api.choose(codes, { source: 'preferences' });
        if (!result.ok) {
            status.textContent = status.getAttribute('data-cc-phrase') ?? '';

            return;
        }
        close(false);
    }

    /**
     * What a click on each of the dialog's own hooks does, the closest hook deciding
     *
     * @type {ReadonlyArray<[string, (target: HTMLElement, session: Session) => void]>}
     */
    const CLICKS = Object.freeze([
        ['[data-cc-close]', function () {
            close(true);
        }],
        ['[data-cc-switch]', toggle],
        ['[data-cc-disclosure]', function (/** @type {HTMLElement} */ target, /** @type {Session} */ session) {
            disclose(session, target);
        }],
        ['[data-cc-retry]', function (/** @type {HTMLElement} */ _target, /** @type {Session} */ session) {
            if (session.load !== 'loading') {
                load(session);
            }
        }],
        ['[data-cc-save]', function (/** @type {HTMLElement} */ _target, /** @type {Session} */ session) {
            save(session);
        }]
    ]);

    /**
     * What each key does inside the dialog
     *
     * @type {Readonly<Record<string, (event: KeyboardEvent, session: Session) => void>>}
     */
    const KEYS = Object.freeze({
        Escape: function (event) {
            event.preventDefault();
            close(true);
        },
        Tab: function (event, session) {
            const stops = stopsIn(session.panel, win);
            const first = stops[0];
            const last = stops[stops.length - 1];
            const active = doc.activeElement;
            if (first === undefined || last === undefined) {
                event.preventDefault();

                return;
            }
            if (event.shiftKey && (active === first || active === session.title || active === session.panel)) {
                event.preventDefault();
                last.focus();

                return;
            }
            if (!event.shiftKey && active === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    /**
     * @param {Session} session
     * @returns {void}
     */
    function listen(session) {
        const signal = session.controller.signal;
        session.root.addEventListener('click', function (event) {
            const target = event.target;
            if (!(target instanceof win.Element)) {
                return;
            }
            for (const [hook, run] of CLICKS) {
                const found = target.closest(hook);
                if (found instanceof win.HTMLElement && session.root.contains(found)) {
                    run(found, session);

                    return;
                }
            }
        }, { signal: signal });
        session.panel.addEventListener('keydown', function (event) {
            if (Object.hasOwn(KEYS, event.key)) {
                const run = KEYS[event.key];
                if (run !== undefined) {
                    run(event, session);
                }
            }
        }, { signal: signal });
        doc.addEventListener('focusin', function (event) {
            const target = event.target;
            if (target instanceof win.Node && !session.root.contains(target)) {
                session.title.focus({ preventScroll: true });
            }
        }, { signal: signal });
    }

    /**
     * Sets the switches and the chosen-on line from the consent in force
     *
     * @param {Session} session
     * @returns {void}
     */
    function reflect(session) {
        const consent = context.api.get();
        /** @type {Map<string, Element>} */
        const switches = new Map();
        rows(session).forEach(function (row) {
            const button = row.querySelector('[data-cc-switch]');
            const code = row.getAttribute('data-consent-category');
            if (button !== null && code !== null) {
                switches.set(code, button);
            }
        });
        const on = switchedOn(consent, Array.from(switches.keys()));
        switches.forEach(function (button, code) {
            button.setAttribute('aria-checked', on.includes(code) ? 'true' : 'false');
        });
        const chosen = inside(session.root, win, 'data-cc-chosen');
        const line = chosenLine(chosen.getAttribute('data-cc-phrase') ?? '', consent, doc.documentElement.lang);
        chosen.textContent = line;
        chosen.hidden = line === '';
    }

    /**
     * @returns {void}
     */
    function open() {
        if (shown !== null) {
            shown.title.focus({ preventScroll: true });

            return;
        }
        const root = copy(doc, win, 'data-cc-layer', 'preferences');
        const active = doc.activeElement;
        /** @type {Session} */
        const session = {
            root: root,
            panel: inside(root, win, 'data-cc-panel'),
            title: inside(root, win, 'data-cc-title'),
            controller: new win.AbortController(),
            opener: active instanceof win.HTMLElement && active !== doc.body ? active : null,
            address: declarationAddress(root, doc, win),
            load: 'idle'
        };
        paintLayer(root, options);
        fillActions(root, options);
        reflect(session);
        listen(session);
        doc.body.append(root);
        shown = session;
        session.title.focus({ preventScroll: true });
    }

    /**
     * Takes the dialog out of the page; with `restore`, focus goes back to what opened it
     *
     * @param {boolean} restore
     * @returns {void}
     */
    function close(restore) {
        const session = shown;
        if (session === null) {
            return;
        }
        shown = null;
        const active = doc.activeElement;
        if (active instanceof win.HTMLElement && session.root.contains(active)) {
            active.blur();
        }
        session.controller.abort();
        session.root.remove();
        if (restore && session.opener !== null && session.opener.isConnected) {
            session.opener.focus({ preventScroll: true });
        }
    }

    function nothing() {}

    /** @satisfies {Record<UiCause, () => void>} */
    const ANSWERS = Object.freeze({
        boot: nothing,
        signal: nothing,
        open: open,
        saved: function () {
            close(false);
        },
        embeds: nothing
    });

    /**
     * @param {UiCause} cause
     * @returns {void}
     */
    function answer(cause) {
        if (!Object.hasOwn(ANSWERS, cause)) {
            return;
        }
        whenParsed(doc, function () {
            ANSWERS[cause]();
        });
    }

    context.api.onChange(function () {
        if (following) {
            close(false);
        }
    });
    following = true;
    answer(context.cause ?? 'boot');

    return {
        update: function (next) {
            options = parseOptions(next);
            if (shown !== null) {
                paintLayer(shown.root, options);
                fillActions(shown.root, options);
            }
        },
        request: answer
    };
}
