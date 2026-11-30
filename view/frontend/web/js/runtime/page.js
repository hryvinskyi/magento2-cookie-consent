/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The page as the kernel needs it: the browser's privacy signal, the path of its address, a reload, the moment the
 * page comes back from the back-forward cache or into view, and a moment when the browser is idle.
 *
 * In a test request only, the storefront check's agent may stand in for the browser's signal: the session holding
 * `hryvinskyi-consent-check-signal` counts as the signal. Any other page view ignores that key, so nobody can make a
 * shop's visitors look as if they sent the signal.
 */
parts['page'] = function (deps) {
    'use strict';

    const win = deps.win;
    const doc = deps.doc;

    /** How long a task waits where the browser cannot say when it is idle, in milliseconds */
    const IDLE_FALLBACK = 2000;

    return Object.freeze({
        privacySignal: function () {
            const navigator = win.navigator;

            return ('globalPrivacyControl' in navigator && navigator.globalPrivacyControl === true)
                || (deps.test && win.sessionStorage.getItem('hryvinskyi-consent-check-signal') !== null);
        },
        path: function () {
            const path = win.location.pathname;

            return typeof path === 'string' ? path : '';
        },
        reload: function () {
            win.location.reload();
        },
        onReturn: function (/** @type {() => void} */ listener) {
            win.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    listener();
                }
            });
            doc.addEventListener('visibilitychange', function () {
                if (doc.visibilityState === 'visible') {
                    listener();
                }
            });
        },
        whenIdle: function (/** @type {() => void} */ task) {
            if (typeof win.requestIdleCallback === 'function') {
                win.requestIdleCallback(task);
            } else {
                win.setTimeout(task, IDLE_FALLBACK);
            }
        }
    });
};
