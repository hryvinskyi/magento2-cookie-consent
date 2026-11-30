/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The members of a window a part sends requests through: `fetch`, whose requests a test answers, fails or leaves
 * hanging; `AbortController`; and a timer whose time passes only when a test says so. A request whose signal is
 * aborted is rejected with the signal's reason, as a browser's is.
 */

/**
 * @typedef {object} FakeRequest
 * @property {string} address
 * @property {Record<string, unknown>} init what `fetch` was given besides the address
 * @property {(status: number, text: string) => void} answer resolves with a response of this status and body text
 * @property {(error: unknown) => void} fail rejects, as a network error does
 */

/**
 * @typedef {object} NetworkOptions
 * @property {(address: string, init: Record<string, unknown>) => void} [onFetch] called when `fetch` is called,
 *     before it answers; a throw is a `fetch` that throws synchronously
 */

/**
 * A response with what a part may read: its status and its body as JSON
 *
 * @param {number} status
 * @param {string} text
 */
function response(status, text) {
    return Object.freeze({
        status: status,
        json: function () {
            return Promise.resolve(text).then(JSON.parse);
        }
    });
}

/**
 * @param {NetworkOptions} [options]
 */
export function fakeNetwork(options = {}) {
    /** @type {FakeRequest[]} */
    const requests = [];
    /** @type {Map<number, {task: () => void, at: number}>} */
    const timers = new Map();
    const clock = { now: 0, ids: 0 };

    const win = {
        AbortController: AbortController,
        /**
         * @param {string} address
         * @param {Record<string, unknown>} init
         * @returns {Promise<unknown>}
         */
        fetch: function (address, init) {
            if (options.onFetch !== undefined) {
                options.onFetch(address, init);
            }

            return new Promise(function (resolve, reject) {
                const signal = init['signal'];
                if (signal instanceof AbortSignal) {
                    signal.addEventListener('abort', function () {
                        reject(signal.reason);
                    });
                }
                requests.push({
                    address: address,
                    init: init,
                    answer: function (status, text) {
                        resolve(response(status, text));
                    },
                    fail: reject
                });
            });
        },
        /**
         * @param {() => void} task
         * @param {number} delay
         * @returns {number}
         */
        setTimeout: function (task, delay) {
            clock.ids++;
            timers.set(clock.ids, { task: task, at: clock.now + delay });

            return clock.ids;
        },
        /**
         * @param {number} id
         * @returns {void}
         */
        clearTimeout: function (id) {
            timers.delete(id);
        }
    };

    return {
        win: win,
        requests: requests,
        timers: timers,
        /**
         * Lets time pass, running every timer that falls due
         *
         * @param {number} milliseconds
         * @returns {void}
         */
        elapse: function (milliseconds) {
            clock.now += milliseconds;
            Array.from(timers.entries()).forEach(function (entry) {
                if (entry[1].at <= clock.now) {
                    timers.delete(entry[0]);
                    entry[1].task();
                }
            });
        }
    };
}
