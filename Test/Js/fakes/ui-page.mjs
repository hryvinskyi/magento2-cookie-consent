/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * What a UI module test draws on: a storefront page in its own happy-dom window holding the server's templates as
 * the store prints them (the markup the templates' own test checks against the shared contract vector), timers the
 * test moves by hand, a public API whose consent the test sets, and a UI module loaded as the browser loads it, by
 * its address, with every export reached as a value that is checked before it is called.
 */
import { Window } from 'happy-dom';

const COOKIE = '<svg class="hcc-icon" viewBox="0 0 24 24" focusable="false"><path d="M20.8 12.6a8.8 8.8 0 1 1-9.4-9.4 '
    + '3 3 0 0 0 3.3 3.4 3 3 0 0 0 3.3 3.3 2.6 2.6 0 0 0 2.8 2.7Z"/><circle class="hcc-icon__dot" cx="8.6" cy="9.4" '
    + 'r="1.2"/></svg>';

/** The banner's template with the wording of an English store view */
export const BANNER_TEMPLATE = '<template id="hryvinskyi-cookie-consent-banner">'
    + '<div class="hryvinskyi-cc hryvinskyi-cc-banner" data-cc-layer="banner" data-consent-source="banner">'
    + '<div class="hcc-banner__backdrop"></div>'
    + '<div class="hcc-banner__panel" data-cc-panel role="dialog" aria-labelledby="hryvinskyi-cookie-consent-banner-title"'
    + ' aria-describedby="hryvinskyi-cookie-consent-banner-message">'
    + '<span class="hcc-mark hcc-mark--row" aria-hidden="true">' + COOKIE + '</span>'
    + '<div class="hcc-banner__text">'
    + '<h2 class="hcc-banner__title" id="hryvinskyi-cookie-consent-banner-title">'
    + '<span class="hcc-mark hcc-mark--title" aria-hidden="true">' + COOKIE + '</span>'
    + '<span data-consent-text="title"></span></h2>'
    + '<p class="hcc-banner__message" id="hryvinskyi-cookie-consent-banner-message">'
    + '<span data-consent-text="message"></span> '
    + '<a class="hcc-banner__link" data-cc-privacy data-consent-text="link"></a></p>'
    + '</div>'
    + '<div class="hcc-banner__actions">'
    + '<button type="button" class="hcc-button hcc-button--decide" data-consent-action="accept-all"'
    + ' data-consent-text="accept"></button>'
    + '<button type="button" class="hcc-button hcc-button--decide" data-consent-action="reject-all"'
    + ' data-consent-text="reject"></button>'
    + '<button type="button" class="hcc-button hcc-button--quiet" data-consent-action="preferences"'
    + ' data-consent-text="choose"></button>'
    + '</div></div></div>'
    + '<div class="hryvinskyi-cc hryvinskyi-cc-notice" data-cc-layer="notice" data-consent-source="banner"'
    + ' role="status">'
    + '<p class="hcc-notice__text" data-consent-text="notice"></p>'
    + '<div class="hcc-notice__actions">'
    + '<button type="button" class="hcc-button hcc-button--quiet" data-consent-action="preferences">Change</button>'
    + '<button type="button" class="hcc-button hcc-button--decide hcc-notice__dismiss" data-cc-dismiss>OK</button>'
    + '</div></div>'
    + '</template>';

/** The trigger's template with the wording of an English store view */
export const TRIGGER_TEMPLATE = '<template id="hryvinskyi-cookie-consent-trigger">'
    + '<div class="hryvinskyi-cc hryvinskyi-cc-trigger" data-cc-layer="trigger">'
    + '<button type="button" class="hcc-trigger__button" data-consent-action="preferences"'
    + ' aria-label="Cookie settings">' + COOKIE + '<span class="hcc-trigger__label">Cookie settings</span></button>'
    + '</div>'
    + '<div class="hryvinskyi-cc hryvinskyi-cc-toast" data-cc-layer="toast" role="status">'
    + '<svg class="hcc-icon" viewBox="0 0 24 24" focusable="false" aria-hidden="true"><circle cx="12" cy="12" r="8.8"/>'
    + '<path d="m8.2 12.4 2.6 2.6 5-5.2"/></svg><p class="hcc-toast__text" data-consent-text="saved"></p>'
    + '</div>'
    + '</template>';

/** Where the preferences template sends the dialog for the declaration */
export const DECLARATION_ADDRESS = 'https://shop.example/cookie-consent/ui/declaration';

/**
 * One row of the preferences template, as the server prints it for a category
 *
 * @param {string} code
 * @param {string} name
 * @param {string} count the list button's label
 * @param {boolean} essential
 * @returns {string}
 */
function preferencesRow(code, name, count, essential) {
    const list = 'hryvinskyi-cookie-consent-preferences-list-' + code;
    const control = essential
        ? '<span class="hcc-prefs__lock"><svg class="hcc-icon" viewBox="0 0 24 24" focusable="false" aria-hidden="true">'
            + '<rect x="5.5" y="10.5" width="13" height="9.5" rx="2"/></svg>Always on</span>'
        : '<button type="button" class="hcc-switch" role="switch" aria-checked="false" aria-label="' + name + '"'
            + ' data-cc-switch><span class="hcc-switch__track" aria-hidden="true"><span class="hcc-switch__knob">'
            + '<svg class="hcc-icon hcc-switch__check" viewBox="0 0 24 24" focusable="false"><path d="m5.5 12.5 4 4 9-9"/>'
            + '</svg></span></span></button>';

    return '<div class="hcc-prefs__row" data-consent-category="' + code + '">'
        + '<div class="hcc-prefs__line"><div class="hcc-prefs__summary">'
        + '<h3 class="hcc-prefs__name">' + name + '</h3>'
        + '<button type="button" class="hcc-prefs__disclosure" data-cc-disclosure aria-expanded="false"'
        + ' aria-controls="' + list + '"><span>' + count + '</span></button>'
        + '</div>' + control + '</div>'
        + '<p class="hcc-prefs__description">The ' + name + ' cookies.</p>'
        + '<div class="hcc-prefs__list" id="' + list + '" data-cc-list hidden></div>'
        + '</div>';
}

/** The preferences dialog's template with the categories and wording of an English store view */
export const PREFERENCES_TEMPLATE = '<template id="hryvinskyi-cookie-consent-preferences">'
    + '<div class="hryvinskyi-cc hryvinskyi-cc-preferences" data-cc-layer="preferences" data-consent-source="preferences"'
    + ' data-cc-declaration="' + DECLARATION_ADDRESS + '">'
    + '<div class="hcc-prefs__backdrop"></div>'
    + '<div class="hcc-prefs__panel" data-cc-panel role="dialog" aria-modal="true"'
    + ' aria-labelledby="hryvinskyi-cookie-consent-preferences-title"'
    + ' aria-describedby="hryvinskyi-cookie-consent-preferences-intro">'
    + '<div class="hcc-prefs__head"><div class="hcc-prefs__heading">'
    + '<span class="hcc-mark" aria-hidden="true">' + COOKIE + '</span>'
    + '<div class="hcc-prefs__text">'
    + '<h2 class="hcc-prefs__title" id="hryvinskyi-cookie-consent-preferences-title" tabindex="-1" data-cc-title>'
    + 'Cookie settings</h2>'
    + '<p class="hcc-prefs__intro" id="hryvinskyi-cookie-consent-preferences-intro">Choose which cookies the shop may'
    + ' use.</p>'
    + '</div></div>'
    + '<button type="button" class="hcc-prefs__close" data-cc-close aria-label="Close"><svg class="hcc-icon"'
    + ' viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/></svg>'
    + '</button></div>'
    + '<div class="hcc-prefs__body">'
    + preferencesRow('necessary', 'Necessary', '5 cookies', true)
    + preferencesRow('preferences', 'Preferences', '2 cookies', false)
    + preferencesRow('statistics', 'Statistics', '1 cookie', false)
    + preferencesRow('marketing', 'Marketing', '0 cookies', false)
    + '<p class="hcc-prefs__chosen" data-cc-chosen data-cc-phrase="Chosen on %1 · Consent ID %2" hidden></p>'
    + '</div>'
    + '<p class="hcc-prefs__status" role="status" data-cc-status'
    + ' data-cc-phrase="Your choice could not be saved. Please try again."></p>'
    + '<div class="hcc-prefs__actions">'
    + '<button type="button" class="hcc-button hcc-button--second" data-consent-action="accept-all">Accept all</button>'
    + '<button type="button" class="hcc-button hcc-button--second" data-consent-action="reject-all">Reject all</button>'
    + '<span class="hcc-prefs__spacer"></span>'
    + '<button type="button" class="hcc-button hcc-button--first" data-cc-save>Save my choice</button>'
    + '</div></div></div>'
    + '<div class="hcc-prefs__loading" data-cc-part="loading"><p class="hcc-prefs__state">Loading the list…</p>'
    + '<span class="hcc-prefs__bar" aria-hidden="true"></span><span class="hcc-prefs__bar" aria-hidden="true"></span>'
    + '<span class="hcc-prefs__bar" aria-hidden="true"></span></div>'
    + '<div class="hcc-prefs__failed" data-cc-part="failed" role="alert"><p class="hcc-prefs__state">'
    + '<span>The list could not be loaded. Your choice still works.</span></p>'
    + '<button type="button" class="hcc-button hcc-button--second" data-cc-retry>Try again</button></div>'
    + '</template>';

/**
 * A section of the declaration fragment, as the server prints it for a category with one tracker
 *
 * @param {string} code
 * @param {string} name
 * @param {string} tracker
 * @returns {string}
 */
function declarationSection(code, name, tracker) {
    return '<section data-consent-category="' + code + '"><h3>' + name + '</h3>'
        + '<table class="hcc-declaration__table"><thead><tr><th scope="col">Name</th><th scope="col">Provider</th>'
        + '<th scope="col">Purpose</th><th scope="col">Kept for</th><th scope="col">Kind</th></tr></thead><tbody><tr>'
        + '<td class="hcc-declaration__name">' + tracker + '</td>'
        + '<td class="hcc-declaration__provider">This shop</td>'
        + '<td class="hcc-declaration__purpose">Keeps the ' + name + ' working.</td>'
        + '<td class="hcc-declaration__kept"><span class="hcc-declaration__wide">1 year</span>'
        + '<span class="hcc-declaration__narrow">Kept for: 1 year</span></td>'
        + '<td class="hcc-declaration__kind">Cookie</td></tr></tbody></table></section>';
}

/** The declaration fragment the store answers for the categories of the preferences template */
export const DECLARATION_FRAGMENT = declarationSection('necessary', 'Necessary', 'form_key')
    + declarationSection('preferences', 'Preferences', 'store')
    + declarationSection('statistics', 'Statistics', '_ga')
    + '<section data-consent-category="marketing"><h3>Marketing</h3>'
    + '<p class="hcc-declaration__empty">This category uses no cookies or other trackers.</p></section>';

/**
 * One entry of the declaration widget's card, as the server prints it for a category
 *
 * @param {string} code
 * @param {string} name
 * @returns {string}
 */
function declarationState(code, name) {
    return '<li class="hcc-decl__state" data-consent-category="' + code + '">'
        + '<span class="hcc-decl__state-name">' + name + '</span><span class="hcc-decl__state-value">'
        + '<svg class="hcc-icon hcc-decl__icon hcc-decl__icon--allowed" viewBox="0 0 24 24" focusable="false"'
        + ' aria-hidden="true"><circle cx="12" cy="12" r="8.8"/></svg>'
        + '<svg class="hcc-icon hcc-decl__icon hcc-decl__icon--denied" viewBox="0 0 24 24" focusable="false"'
        + ' aria-hidden="true"><circle cx="12" cy="12" r="8.8"/></svg>'
        + '<span data-cc-word data-cc-yes="Allowed" data-cc-no="Not allowed"></span></span></li>';
}

/** The cookie declaration widget with the card, the categories and the wording of an English store view */
export const DECLARATION_WIDGET = '<div class="hryvinskyi-cc hryvinskyi-cc-declaration">'
    + '<h2 class="hcc-decl__title">Cookies in this shop</h2>'
    + '<div class="hcc-decl__card" data-consent-ui="declaration" data-consent-source="declaration" hidden>'
    + '<h3 class="hcc-decl__card-title">Your current choice</h3>'
    + '<div class="hcc-decl__status" role="status"><p class="hcc-decl__notice" data-cc-notice'
    + ' data-cc-phrase-undecided="You have not made a choice yet. Only necessary cookies are in use."'
    + ' data-cc-phrase-withdrawn="Your consent is withdrawn. Only necessary cookies are in use from now on." hidden>'
    + '<svg class="hcc-icon hcc-decl__icon hcc-decl__icon--undecided" viewBox="0 0 24 24" focusable="false"'
    + ' aria-hidden="true"><circle cx="12" cy="12" r="8.8"/></svg>'
    + '<svg class="hcc-icon hcc-decl__icon hcc-decl__icon--withdrawn" viewBox="0 0 24 24" focusable="false"'
    + ' aria-hidden="true"><circle cx="12" cy="12" r="8.8"/></svg>'
    + '<span data-cc-notice-text></span></p></div>'
    + '<ul class="hcc-decl__states" data-cc-states>'
    + declarationState('necessary', 'Necessary')
    + declarationState('preferences', 'Preferences')
    + declarationState('statistics', 'Statistics')
    + declarationState('marketing', 'Marketing')
    + '</ul>'
    + '<p class="hcc-decl__line" data-cc-line data-cc-phrase-chosen="Chosen on %1 · Consent ID %2"'
    + ' data-cc-phrase-withdrawn="Withdrawn on %1 · Consent ID %2" hidden></p>'
    + '<div class="hcc-decl__actions">'
    + '<button type="button" class="hcc-button hcc-button--first" data-consent-action="preferences" data-cc-primary'
    + ' data-cc-phrase-choose="Choose cookies" data-cc-phrase-change="Change my choice">Choose cookies</button>'
    + '<button type="button" class="hcc-button hcc-button--second" data-cc-withdraw hidden>Withdraw my consent</button>'
    + '</div></div>'
    + '<div class="hcc-decl__categories">' + DECLARATION_FRAGMENT + '</div></div>';

/**
 * One category's wording in the embed placeholder's template, as the server prints it
 *
 * @param {string} code
 * @param {string} name
 * @returns {string}
 */
function embedCategory(code, name) {
    return '<span data-cc-part="category" data-cc-category="' + code + '"'
        + ' data-cc-phrase-allow="Allow ' + name + ' cookies"'
        + ' data-cc-phrase-watch="To watch it, allow ' + name + ' cookies."'
        + ' data-cc-phrase-see="To see it, allow ' + name + ' cookies."></span>';
}

/** The embed placeholder's template with the categories and wording of an English store view */
export const EMBED_TEMPLATE = '<template id="hryvinskyi-cookie-consent-embed">'
    + '<div class="hryvinskyi-cc hryvinskyi-cc-embed" data-cc-layer="embed" role="group">'
    + '<div class="hcc-embed__body"><div class="hcc-embed__content">'
    + '<span class="hcc-embed__icon" aria-hidden="true">'
    + '<svg class="hcc-icon" data-cc-icon="video" viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12"'
    + ' r="8.8"/></svg>'
    + '<svg class="hcc-icon" data-cc-icon="map" viewBox="0 0 24 24" focusable="false"><path d="M9 4.6v12.9"/></svg>'
    + '<svg class="hcc-icon" data-cc-icon="other" viewBox="0 0 24 24" focusable="false"><path d="M3.6 9h16.8"/></svg>'
    + '</span>'
    + '<p class="hcc-embed__name" data-cc-name></p>'
    + '<p class="hcc-embed__text" data-cc-text'
    + ' data-cc-phrase-provider="%1 may then set cookies and receive data about your visit."></p>'
    + '<div class="hcc-embed__actions">'
    + '<button type="button" class="hcc-button" data-cc-allow></button>'
    + '<button type="button" class="hcc-button hcc-button--quiet" data-cc-settings>Cookie settings</button>'
    + '</div></div></div></div>'
    + embedCategory('necessary', 'Necessary')
    + embedCategory('preferences', 'Preferences')
    + embedCategory('statistics', 'Statistics')
    + embedCategory('marketing', 'Marketing')
    + '</template>';

/** A shop page's own content, with a link to tab to */
export const SHOP = '<header><a href="/" id="home">Sample shop</a></header><main><p>Made to be carried</p></main>';

/**
 * A storefront page in its own window: the shop's content, then the markup printed at the end of the page
 *
 * @param {string} [end] what the page prints at its end
 * @returns {Window}
 */
export function page(end) {
    const win = new Window({ url: 'https://shop.example/', width: 1120, height: 700 });
    win.document.body.innerHTML = SHOP + (end ?? BANNER_TEMPLATE + TRIGGER_TEMPLATE);

    return win;
}

/**
 * @typedef {object} Timers
 * @property {(ms: number) => void} advance runs what falls due within this many milliseconds, in order
 * @property {() => number} pending how many are waiting
 */

/**
 * Replaces the window's `setTimeout` and `clearTimeout` with timers the test moves
 *
 * @param {Window} win
 * @returns {Timers}
 */
export function handTimers(win) {
    let now = 0;
    let next = 1;
    /** @type {Map<number, {at: number, run: () => void}>} */
    const waiting = new Map();

    Reflect.set(win, 'setTimeout', function (/** @type {unknown} */ callback, /** @type {unknown} */ delay) {
        const id = next++;
        if (typeof callback === 'function') {
            waiting.set(id, {
                at: now + (typeof delay === 'number' ? delay : 0),
                run: function () {
                    Reflect.apply(callback, undefined, []);
                }
            });
        }

        return id;
    });
    Reflect.set(win, 'clearTimeout', function (/** @type {unknown} */ id) {
        if (typeof id === 'number') {
            waiting.delete(id);
        }
    });

    return {
        advance: function (ms) {
            const until = now + ms;
            for (;;) {
                const due = Array.from(waiting.entries())
                    .filter(function ([, timer]) {
                        return timer.at <= until;
                    })
                    .sort(function ([, a], [, b]) {
                        return a.at - b.at;
                    })[0];
                if (due === undefined) {
                    break;
                }
                waiting.delete(due[0]);
                now = due[1].at;
                due[1].run();
            }
            now = until;
        },
        pending: function () {
            return waiting.size;
        }
    };
}

/**
 * @param {boolean} [renewal]
 * @returns {ConsentView}
 */
export function undecided(renewal) {
    return Object.freeze({
        decided: false,
        allowed: Object.freeze(['necessary']),
        id: null,
        method: null,
        decidedAt: null,
        revision: 7,
        signalApplied: false,
        renewal: renewal === true
    });
}

/**
 * @param {string} id
 * @param {DecisionMethod} method
 * @returns {ConsentView}
 */
export function decided(id, method) {
    return Object.freeze({
        decided: true,
        allowed: Object.freeze(method === 'accept_all' ? ['necessary', 'statistics'] : ['necessary']),
        id: id,
        method: method,
        decidedAt: 1794528000,
        revision: 7,
        signalApplied: method === 'gpc',
        renewal: false
    });
}

/**
 * @typedef {object} FakeApi
 * @property {CookieConsentApi} api
 * @property {(consent: ConsentView) => void} change puts a consent in force and tells the listeners
 * @property {() => number} listeners how many listen
 */

/**
 * A public API holding the consent a test sets; deciding through it is not what these tests look at
 *
 * @param {ConsentView} initial
 * @param {readonly string[]} [granted] the codes the store grants before a choice
 * @returns {FakeApi}
 */
export function fakeApi(initial, granted = []) {
    let current = initial;
    /** @type {Set<(consent: ConsentView) => void>} */
    const listening = new Set();
    /** @type {ConsentActionResult} */
    const done = Object.freeze({ ok: true });
    /** @type {CookieConsentApi} */
    const api = Object.freeze({
        version: '1',
        get: function () {
            return current;
        },
        allows: function () {
            return false;
        },
        categories: function () {
            return [];
        },
        grantedBeforeDecision: function () {
            return granted;
        },
        onChange: function (/** @type {(consent: ConsentView) => void} */ listener) {
            listening.add(listener);
            listener(current);

            return function () {
                listening.delete(listener);
            };
        },
        acceptAll: function () {
            return done;
        },
        rejectAll: function () {
            return done;
        },
        withdraw: function () {
            return done;
        },
        choose: function () {
            return done;
        },
        allow: function () {
            return done;
        },
        openPreferences: function () {}
    });

    return {
        api: api,
        change: function (consent) {
            current = consent;
            listening.forEach(function (listener) {
                listener(consent);
            });
        },
        listeners: function () {
            return listening.size;
        }
    };
}

/**
 * @typedef {object} UiHandleOf
 * @property {(options: unknown) => void} update
 * @property {(cause: UiCause) => void} request
 */

/**
 * @typedef {object} UiModule
 * @property {(context: object) => UiHandleOf} mount calls the default export and reads the handle it answers
 * @property {(name: string) => (...args: unknown[]) => unknown} exported a named export that is a function
 */

/**
 * The handle a mount answered, its members checked when called
 *
 * @param {unknown} handle
 * @returns {UiHandleOf}
 */
function handleOf(handle) {
    /**
     * @param {string} member
     * @returns {(argument: unknown) => void}
     */
    function call(member) {
        return function (argument) {
            /** @type {unknown} */
            const method = typeof handle === 'object' && handle !== null ? Reflect.get(handle, member) : undefined;
            if (typeof method !== 'function') {
                throw new TypeError('The handle has no ' + member);
            }
            Reflect.apply(method, handle, [argument]);
        };
    }

    return { update: call('update'), request: call('request') };
}

/**
 * A UI module, imported by its address as the platform serves it
 *
 * @param {'banner' | 'trigger' | 'preferences' | 'declaration' | 'embed'} name
 * @returns {Promise<UiModule>}
 */
export async function uiModule(name) {
    const address = new URL('../../../view/base/web/js/ui/' + name + '.js', import.meta.url).href;
    /** @type {unknown} */
    const module = await import(address);
    if (typeof module !== 'object' || module === null) {
        throw new TypeError('The ' + name + ' module is no module');
    }
    const loaded = module;

    /**
     * @param {string} member
     * @returns {(...args: unknown[]) => unknown}
     */
    function exported(member) {
        /** @type {unknown} */
        const value = Reflect.get(loaded, member);
        if (typeof value !== 'function') {
            throw new TypeError('The ' + name + ' module exports no function ' + member);
        }

        return function (...args) {
            /** @type {unknown} */
            const result = Reflect.apply(value, undefined, args);

            return result;
        };
    }

    return {
        mount: function (context) {
            return handleOf(exported('default')(context));
        },
        exported: exported
    };
}

/**
 * Runs the test with a second window standing in for the global `window` and `document`, and answers whether
 * anything was drawn into that window or listened to on it
 *
 * @param {() => void} run
 * @returns {Promise<boolean>} whether the stand-in was touched
 */
export async function withStandIn(run) {
    const standIn = new Window({ url: 'https://elsewhere.example/' });
    let listened = false;
    const listen = standIn.document.addEventListener.bind(standIn.document);
    Reflect.set(standIn.document, 'addEventListener', function (/** @type {unknown[]} */ ...args) {
        listened = true;
        Reflect.apply(listen, standIn.document, args);
    });
    Reflect.set(globalThis, 'window', standIn);
    Reflect.set(globalThis, 'document', standIn.document);
    try {
        run();
    } finally {
        Reflect.deleteProperty(globalThis, 'window');
        Reflect.deleteProperty(globalThis, 'document');
    }
    const touched = listened || standIn.document.body.childNodes.length > 0;
    await standIn.happyDOM.close();

    return touched;
}
