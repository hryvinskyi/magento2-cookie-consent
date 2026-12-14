/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * What a test of the storefront check's agent draws on: one browser window that lives across page loads — a cookie
 * jar that keeps a cookie per name, domain and path, the two storages, a check endpoint that answers from a script
 * the test writes — and, per page, its address, its markup in a happy-dom document, the resources it loaded and the
 * public API. Navigation, reloads, closing and every rewrite of the address are recorded, never performed; waiting
 * takes no time and tells the test how long the agent asked to wait.
 */
import { Window } from 'happy-dom';
import { FakeDocument } from './document.mjs';
import { memoryStorage } from './storage.mjs';

/** The agent's module as the platform serves it */
export const CHECK_MODULE = new URL('../../../view/base/web/js/ui/check.js', import.meta.url).href;

/**
 * @typedef {object} Sent
 * @property {string} address
 * @property {Record<string, string>} headers
 * @property {string} credentials
 * @property {string} text the body as sent
 * @property {Record<string, unknown>} body the body parsed
 * @property {AbortSignal} signal
 */

/**
 * @typedef {object} Reply
 * @property {number} status
 * @property {unknown} answer
 */

/**
 * @typedef {object} PageSetup
 * @property {string} address
 * @property {string} [markup] the page's body
 * @property {{name: string, initiatorType: string}[]} [resources]
 * @property {CookieConsentApi} [api]
 */

/**
 * @typedef {object} CheckModule
 * @property {(raw: unknown, origin: string) => unknown} parseSettings
 * @property {(host: object, settings: unknown) => Promise<void>} run
 * @property {(context: object) => Promise<void>} mount
 */

/**
 * The agent's module, imported by its address, every export checked before it is used
 *
 * @returns {Promise<CheckModule>}
 */
export async function checkModule() {
    /** @type {unknown} */
    const module = await import(CHECK_MODULE);

    /**
     * @param {string} name
     * @returns {(...args: unknown[]) => unknown}
     */
    function exported(name) {
        /** @type {unknown} */
        const value = typeof module === 'object' && module !== null ? Reflect.get(module, name) : undefined;
        if (typeof value !== 'function') {
            throw new TypeError('The check module exports no function ' + name);
        }

        return function (...args) {
            /** @type {unknown} */
            const result = Reflect.apply(value, undefined, args);

            return result;
        };
    }

    /**
     * @param {unknown} value
     * @returns {Promise<void>}
     */
    async function settled(value) {
        await value;
    }

    return {
        parseSettings: exported('parseSettings'),
        run: function (host, settings) {
            return settled(exported('run')(host, settings));
        },
        mount: function (context) {
            return settled(exported('default')(context));
        }
    };
}

/**
 * The settings the agent reads in a test request, as the server prints them for the window's store
 *
 * @param {string} [domain] the consent cookie's domain
 * @returns {Record<string, unknown>}
 */
export function testSettings(domain = '') {
    return {
        test: true,
        cookie: { name: 'hryvinskyi_cookie_consent_test', path: '/', domain: domain, secure: true, sameSite: 'Lax' },
        endpoints: { check: 'https://shop.example/cookie-consent/check/report' },
        ui: { check: { step: 'Consent check · step %1 of %2', finished: 'Check finished: you can close this window' } }
    };
}

/**
 * A window that lives across the pages of a run
 *
 * @param {{replies?: (Reply | ((sent: Sent) => Reply))[], hostname?: string, readOnly?: string[]}} [options]
 *     `readOnly` names cookies a script cannot remove, as `HttpOnly` ones
 */
export function checkWindow(options = {}) {
    const readOnly = new Set(options.readOnly ?? []);
    const jar = new FakeDocument({ hostname: options.hostname ?? 'shop.example' });
    const session = memoryStorage();
    const local = memoryStorage();
    const replies = (options.replies ?? []).slice();
    /** @type {Sent[]} */
    const sent = [];
    /** @type {string[]} */
    const went = [];
    /** @type {string[]} */
    const replaced = [];
    /** @type {number[]} */
    const waits = [];
    /** @type {Window[]} */
    const windows = [];
    const counts = { reloads: 0, closes: 0 };

    /** @type {() => void} what runs after each wait, such as the server acknowledging a receipt */
    let afterWait = function () {};

    /**
     * The host of one page
     *
     * @param {PageSetup} setup
     */
    function page(setup) {
        const win = new Window({ url: setup.address });
        windows.push(win);
        win.document.body.innerHTML = setup.markup ?? '';
        let address = setup.address;
        const doc = win.document;
        const api = setup.api ?? consentApi(local).api;

        return {
            doc: doc,
            host: {
                doc: doc,
                api: api,
                address: function () {
                    return address;
                },
                replaceAddress: function (/** @type {string} */ next) {
                    replaced.push(next);
                    address = next;
                },
                go: function (/** @type {string} */ next) {
                    went.push(next);
                },
                reload: function () {
                    counts.reloads++;
                },
                close: function () {
                    counts.closes++;
                },
                cookies: {
                    read: function () {
                        return jar.cookie;
                    },
                    write: function (/** @type {string} */ text) {
                        const name = text.slice(0, text.indexOf('='));
                        if (!readOnly.has(name)) {
                            jar.cookie = text;
                        } else {
                            jar.writes.push(text);
                        }
                    }
                },
                session: function () {
                    return session;
                },
                local: function () {
                    return local;
                },
                fetch: async function (/** @type {string} */ to, /** @type {Record<string, unknown>} */ request) {
                    const text = String(request['body']);
                    /** @type {unknown} */
                    const body = JSON.parse(text);
                    /** @type {unknown} */
                    const headers = request['headers'];
                    /** @type {unknown} */
                    const signal = request['signal'];
                    /** @type {Sent} */
                    const entry = {
                        address: to,
                        headers: typeof headers === 'object' && headers !== null ? Object.fromEntries(
                            Object.entries(headers).map(function ([key, value]) {
                                return [key, String(value)];
                            })
                        ) : {},
                        credentials: String(request['credentials']),
                        text: text,
                        body: typeof body === 'object' && body !== null ? Object.fromEntries(Object.entries(body)) : {},
                        signal: signal instanceof AbortSignal ? signal : AbortSignal.abort()
                    };
                    sent.push(entry);
                    const next = replies.shift();
                    if (next === undefined) {
                        throw new Error('The test has no answer for this report');
                    }
                    const reply = typeof next === 'function' ? next(entry) : next;

                    return {
                        status: reply.status,
                        json: function () {
                            return Promise.resolve(reply.answer);
                        }
                    };
                },
                deadline: function (/** @type {number} */ milliseconds) {
                    return AbortSignal.timeout(milliseconds);
                },
                resources: function () {
                    return setup.resources ?? [];
                },
                wait: function (/** @type {number} */ milliseconds) {
                    waits.push(milliseconds);
                    afterWait();

                    return Promise.resolve();
                },
                loaded: function () {
                    return Promise.resolve();
                }
            }
        };
    }

    return {
        jar: jar,
        session: session,
        local: local,
        sent: sent,
        went: went,
        replaced: replaced,
        waits: waits,
        counts: counts,
        page: page,
        /**
         * @param {() => void} task
         * @returns {void}
         */
        afterEachWait: function (task) {
            afterWait = task;
        },
        close: async function () {
            await Promise.all(windows.map(function (win) {
                return win.happyDOM.close();
            }));
        }
    };
}

/**
 * The public API of a page whose decisions keep their receipt pending in local storage, as the runtime does, and
 * run what the test asks for once decided
 *
 * @param {KeyStorage} local
 * @param {{consent?: ConsentView, decided?: (method: DecisionMethod) => ConsentView}} [options]
 */
export function consentApi(local, options = {}) {
    /** @type {ConsentView} */
    let current = options.consent ?? Object.freeze({
        decided: false,
        allowed: Object.freeze(['necessary']),
        id: null,
        method: null,
        decidedAt: null,
        revision: 1,
        signalApplied: false,
        renewal: false
    });
    /** @type {DecisionMethod[]} */
    const decisions = [];
    /** @type {ConsentActionResult} */
    const done = Object.freeze({ ok: true });

    /**
     * @param {DecisionMethod} method
     * @returns {ConsentActionResult}
     */
    function decide(method) {
        decisions.push(method);
        if (options.decided !== undefined) {
            current = options.decided(method);
            local.setItem('hryvinskyi_cookie_consent_pending', JSON.stringify([{ consentId: current.id }]));
        }

        return done;
    }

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
            return [];
        },
        onChange: function () {
            return function () {};
        },
        acceptAll: function () {
            return decide('accept_all');
        },
        rejectAll: function () {
            return decide('reject_all');
        },
        withdraw: function () {
            return decide('withdraw');
        },
        choose: function () {
            return done;
        },
        allow: function () {
            return done;
        },
        openPreferences: function () {}
    });

    return { api: api, decisions: decisions };
}
