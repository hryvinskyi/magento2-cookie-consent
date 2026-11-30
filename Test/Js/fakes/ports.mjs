/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Fakes of every port the kernel is given. Each call that changes something is written into one journal, in the
 * order it happened, as `port.method` with plain copies of its arguments; reads (the clock, the id, the cookie's
 * value, the privacy signal, whether a category ran) are answered without being journaled. A port named in
 * `throwing` throws instead of answering.
 */
import { recordingLogger } from './console.mjs';

/**
 * @param {unknown} value
 * @returns {unknown}
 */
function plain(value) {
    return value === undefined ? undefined : JSON.parse(JSON.stringify(value));
}

/**
 * @typedef {object} PortOptions
 * @property {number} [now] unix seconds the clock answers
 * @property {string[]} [ids] the ids handed out, in order
 * @property {boolean} [privacySignal] whether the browser raises the privacy signal
 * @property {string[]} [ran] the categories whose gated scripts already ran
 * @property {boolean} [refuseCookie] whether the browser drops the cookie the kernel writes
 * @property {string[]} [throwing] `port.method` names that throw
 * @property {string | null} [cookie] the consent cookie's value as the page starts
 * @property {string} [path] the path of the page's address
 */

/**
 * @param {PortOptions} [options]
 */
export function fakePorts(options = {}) {
    /** @type {[string, unknown][]} */
    const journal = [];
    const throwing = new Set(options.throwing ?? []);
    const ids = (options.ids ?? [
        '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
        '1b2c3d4e-5f6a-4b7c-9d8e-9f0a1b2c3d4e',
        '2c3d4e5f-6a7b-4c8d-ae9f-0a1b2c3d4e5f'
    ]).slice();
    const state = {
        now: options.now ?? 1794531600,
        cookie: options.cookie ?? null,
        ran: new Set(options.ran ?? []),
        /** @type {(() => void) | null} */
        returned: null,
        /** @type {(() => void) | null} */
        idle: null
    };
    const logger = recordingLogger();

    /**
     * Journals a change, or throws when the test asked this one to
     *
     * @param {string} name
     * @param {unknown} [argument]
     * @returns {void}
     */
    function record(name, argument) {
        if (throwing.has(name)) {
            journal.push([name + ' threw', plain(argument)]);
            throw new Error(name + ' is broken');
        }
        journal.push([name, plain(argument)]);
    }

    /**
     * Answers a read, or throws when the test asked this one to
     *
     * @template T
     * @param {string} name
     * @param {T} value
     * @returns {T}
     */
    function answer(name, value) {
        if (throwing.has(name)) {
            throw new Error(name + ' is broken');
        }

        return value;
    }

    /** @type {CookieJar & {written: {name: string, value: string, expiresAt: number}[]}} */
    const cookieJar = {
        written: [],
        read: function () {
            return answer('cookieJar.read', state.cookie);
        },
        write: function (name, value, expiresAt) {
            record('cookieJar.write', { name: name, value: value, expiresAt: expiresAt });
            cookieJar.written.push({ name: name, value: value, expiresAt: expiresAt });
            if (options.refuseCookie !== true) {
                state.cookie = value;
            }

            return options.refuseCookie !== true;
        },
        names: function () {
            return [];
        },
        remove: function (name) {
            record('cookieJar.remove', name);
        }
    };

    return {
        journal: journal,
        throwing: throwing,
        logger: logger,
        state: state,
        cookieJar: cookieJar,
        /** @type {Clock} */
        clock: {
            now: function () {
                return answer('clock.now', state.now);
            }
        },
        /** @type {IdGenerator} */
        ids: {
            uuid: function () {
                return answer('ids.uuid', ids.shift() ?? '');
            }
        },
        /** @type {Page} */
        page: {
            privacySignal: function () {
                return answer('page.privacySignal', options.privacySignal === true);
            },
            path: function () {
                return answer('page.path', options.path ?? '/checkout/cart/');
            },
            reload: function () {
                record('page.reload');
            },
            onReturn: function (listener) {
                record('page.onReturn');
                state.returned = listener;
            },
            whenIdle: function (task) {
                record('page.whenIdle');
                state.idle = task;
            }
        },
        /** @type {SignalRegistry} */
        signals: {
            register: function (signal) {
                record('signals.register', signal.code);
            },
            tellDefault: function (consent) {
                record('signals.tellDefault', consent);
            },
            tellUpdate: function (consent) {
                record('signals.tellUpdate', consent);
            }
        },
        /** @type {GateController} */
        gates: {
            apply: function (consent) {
                record('gates.apply', consent);
            },
            hasRun: function (code) {
                return answer('gates.hasRun', state.ran.has(code));
            }
        },
        /** @type {Sweeper} */
        sweeper: {
            sweep: function (codes) {
                record('sweeper.sweep', codes);
            }
        },
        /** @type {Publisher} */
        publisher: {
            ready: function (consent) {
                record('publisher.ready', consent);
            },
            changed: function (consent) {
                record('publisher.changed', consent);
            }
        },
        /** @type {Outbox} */
        outbox: {
            enqueue: function (receipt) {
                record('outbox.enqueue', receipt);
            },
            sync: function () {
                record('outbox.sync');
            }
        },
        /** @type {UiRequests} */
        ui: {
            banner: function (cause) {
                record('ui.banner', cause);
            },
            trigger: function (cause) {
                record('ui.trigger', cause);
            },
            check: function (cause) {
                record('ui.check', cause);
            }
        }
    };
}
