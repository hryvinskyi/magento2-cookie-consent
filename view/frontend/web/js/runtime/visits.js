/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Tells the server, once per browser session, that a visit began and of which kind. A visit is a browser session:
 * on its first page view the sample is drawn once and kept in session storage, and inside the sample one report is
 * sent as soon as the consent of that page view is known (the `ready` event), with the kind that consent gives:
 * `asked` when no decision was in force, so the visitor was asked; `signal` when the consent in force came from the
 * browser's privacy signal, applied now or earlier; `returning` when a decision the visitor made was in force. A
 * decision made later in the session changes nothing sent.
 *
 * The report is `{"kind": "<kind>"}` and nothing else: no id, consent id, path or referrer. The session's memory
 * is written before the request, so a reload, a later page or a failed request never sends twice: one attempt with
 * a deadline and no retry. Nothing is sent in test mode, nor when session storage cannot be used, nor for a
 * settings slice that is not exactly `{sample, endpoint}` with a sample from 0 to 1 and an address. Nothing here
 * throws into the page.
 */

/**
 * @typedef {object} VisitSettings
 * @property {number} sample the share of sessions that report, from 0 to 1
 * @property {string} endpoint where the report goes
 */
parts['visits'] = function (deps) {
    'use strict';

    const win = deps.win;
    const logger = deps.logger;

    /** Where the session's draw is kept, in session storage: whether this session is outside the sample or reported */
    const KEY = 'hryvinskyi_cookie_consent_visit';
    const OUTSIDE = '0';
    const REPORTED = '1';

    /** How long the request may take before it is aborted, in milliseconds */
    const DEADLINE = 8000;

    /** The runtime's event once the consent of the page view is known */
    const READY = 'hryvinskyi-cookie-consent:ready';

    /** As many draws as a 32-bit random number has values */
    const DRAWS = 0x100000000;

    /**
     * @param {unknown} value
     * @returns {value is Readonly<Record<string, unknown>>}
     */
    function isRecord(value) {
        return typeof value === 'object' && value !== null && !Array.isArray(value);
    }

    /**
     * The settings, when the slice is exactly their shape; null otherwise
     *
     * @param {unknown} raw
     * @returns {VisitSettings | null}
     */
    function parse(raw) {
        if (!isRecord(raw) || Object.keys(raw).length !== 2) {
            return null;
        }
        const { sample, endpoint } = raw;
        if (typeof sample === 'number' && sample >= 0 && sample <= 1
            && typeof endpoint === 'string' && endpoint !== ''
        ) {
            return Object.freeze({ sample: sample, endpoint: endpoint });
        }

        return null;
    }

    /**
     * The kind of visit the consent in force makes this one
     *
     * @param {ConsentView} view
     * @returns {'asked' | 'signal' | 'returning'}
     */
    function kindOf(view) {
        if (!view.decided) {
            return 'asked';
        }

        return view.method === 'gpc' ? 'signal' : 'returning';
    }

    /**
     * Whether this page view begins a session inside the sample; the draw is made and kept on the session's first
     * page view, and every later page view finds it
     *
     * @param {number} share
     * @returns {boolean}
     */
    function begins(share) {
        const storage = win.sessionStorage;
        if (storage.getItem(KEY) !== null) {
            return false;
        }
        const drawn = win.crypto.getRandomValues(new Uint32Array(1))[0];
        const inside = drawn !== undefined && drawn < share * DRAWS;
        storage.setItem(KEY, inside ? REPORTED : OUTSIDE);

        return inside;
    }

    /**
     * Sends the report, once; the answer is read for its status only
     *
     * @param {string} endpoint
     * @param {string} body
     * @returns {void}
     */
    function post(endpoint, body) {
        const controller = new win.AbortController();
        const timer = win.setTimeout(function () {
            controller.abort();
        }, DEADLINE);
        /** @type {Promise<Response>} a `fetch` that throws at once rejects it */
        const answer = new Promise(function (resolve) {
            resolve(win.fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'omit',
                keepalive: true,
                body: body,
                signal: controller.signal
            }));
        });
        answer.then(function (response) {
            return response.status;
        }, function () {
            return 0;
        }).then(function (status) {
            win.clearTimeout(timer);
            if (status !== 200) {
                logger.warn('The visit was not reported (status ' + status + '); it is not sent again');
            }
        });
    }

    /**
     * Reports the visit when this page view begins one inside the sample
     *
     * @param {VisitSettings} settings
     * @returns {void}
     */
    function report(settings) {
        let inside = false;
        try {
            inside = begins(settings.sample);
        } catch (error) {
            logger.warn('The visit cannot be drawn or remembered in this browser; it is not reported', error);

            return;
        }
        if (inside) {
            post(settings.endpoint, JSON.stringify({ kind: kindOf(deps.consent.current()) }));
        }
    }

    const settings = parse(deps.settings);
    if (settings === null) {
        logger.warn('The visit settings are not a sample from 0 to 1 and an endpoint; no visit is reported');

        return;
    }
    if (deps.test) {
        return;
    }
    deps.doc.addEventListener(READY, function () {
        try {
            report(settings);
        } catch (error) {
            logger.error('The visit could not be reported', error);
        }
    }, { once: true });
};
