/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import { recordingConsole } from './console.mjs';
import { fixedCrypto } from './crypto.mjs';
import { memoryStorage } from './storage.mjs';

/**
 * A window with what the runtime touches: the navigator's privacy signal, a location that counts reloads,
 * listeners, the idle callback when asked for, a timer that records, two storages, randomness and a recording
 * console. `events` is free for a test part to write what it saw into.
 *
 * @param {{privacySignal?: boolean, idle?: boolean, origin?: string, pathname?: string}} [options]
 */
export function fakeWindow(options = {}) {
    /** @type {Map<string, ((event: {persisted: boolean}) => void)[]>} */
    const listeners = new Map();
    const location = {
        origin: options.origin ?? 'https://shop.example',
        pathname: options.pathname ?? '/',
        reloads: 0,
        reload: function () {
            location.reloads++;
        }
    };
    /** @type {(() => void)[]} */
    const idle = [];
    /** @type {[() => void, number][]} */
    const timers = [];

    const win = {
        navigator: options.privacySignal === undefined ? {} : { globalPrivacyControl: options.privacySignal },
        location: location,
        console: recordingConsole(),
        crypto: fixedCrypto({ uuid: '6f1c2b3a-4d5e-4f60-8a7b-9c0d1e2f3a4b' }),
        localStorage: memoryStorage(),
        sessionStorage: memoryStorage(),
        /** @type {unknown[]} */
        events: [],
        idle: idle,
        timers: timers,
        listeners: listeners,
        /**
         * @param {'pageshow'} type
         * @param {(event: {persisted: boolean}) => void} listener
         * @returns {void}
         */
        addEventListener: function (type, listener) {
            listeners.set(type, (listeners.get(type) ?? []).concat([listener]));
        },
        /**
         * @param {string} type
         * @param {{persisted: boolean}} event
         * @returns {void}
         */
        dispatch: function (type, event) {
            (listeners.get(type) ?? []).forEach(function (listener) {
                listener(event);
            });
        },
        /**
         * @param {() => void} task
         * @param {number} delay
         * @returns {number}
         */
        setTimeout: function (task, delay) {
            timers.push([task, delay]);

            return timers.length;
        }
    };
    if (options.idle === true) {
        return Object.assign(win, {
            /**
             * @param {() => void} task
             * @returns {number}
             */
            requestIdleCallback: function (task) {
                idle.push(task);

                return idle.length;
            }
        });
    }

    return win;
}
