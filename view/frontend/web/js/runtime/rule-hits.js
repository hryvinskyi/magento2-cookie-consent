/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Tells the server which of the merchant's own blocking rules held something back in this browser session. A hit is
 * an element still held back when the page is looked at — a script of `type="text/plain"` or an embed whose address
 * waits in `data-consent-src` — that carries the rule's id in `data-consent-rule` and whose category the consent in
 * force does not allow. The server's gate and the script guard both write that id, so a hit counts however the
 * element was held; a contributed rule writes none and is never reported. The page is looked at once it is idle and
 * again a few seconds later: the composition root boots the consent in the same task that makes this part, so an
 * idle moment always finds the consent of the page view in force and the gates already opened what it allows.
 *
 * One hit per rule per session: the sample is drawn on the session's first page view and kept in session storage,
 * with the ids of the rules already reported, and a rule reported once is not sent again on any page of the session.
 * Each hit is `"<rule id> <address>"`: the address the held element would load — `data-consent-src`, or the held
 * script's `src`, empty for an inline script — without its query or fragment, a space or a control character in it
 * percent-encoded, cut to 512 bytes of UTF-8. The request carries at most twenty hits, the page's path and `first`,
 * true on the session's first request only.
 *
 * The session's memory is written before the request leaves, so a reload, a later page or a failed request never
 * sends a rule twice: one attempt with a deadline, no retry. Nothing is sent in test mode, nor when session storage
 * cannot be used, nor for a settings slice that is not exactly `{sample, endpoint}` with a sample from 0 to 1 and an
 * address. Nothing here throws into the page.
 */

/**
 * @typedef {object} RuleHitSettings
 * @property {number} sample the share of sessions that report, from 0 to 1
 * @property {string} endpoint where the hits go
 */
parts['rule-hits'] = function (deps) {
    'use strict';

    const win = deps.win;
    const doc = deps.doc;
    const logger = deps.logger;

    /** Where the session's draw and the rules it reported are kept, in session storage */
    const KEY = 'hryvinskyi_cookie_consent_rule_hits';

    /** What the key holds for a session outside the sample; inside it holds the list of reported rule ids */
    const OUTSIDE = '0';
    const BATCH = 20;

    /** How long a request may take before it is aborted, in milliseconds */
    const DEADLINE = 8000;

    /** How long after the first look the page is looked at again, in milliseconds: scripts keep creating elements */
    const AGAIN = 5000;

    /** How long a look waits where the browser cannot say when it is idle, in milliseconds */
    const IDLE_FALLBACK = 2000;
    const MAX_PATH = 255;
    const MAX_ADDRESS_BYTES = 512;

    /** As many draws as a 32-bit random number has values */
    const DRAWS = 0x100000000;

    /** The gate's attributes, spelled as the gates part reads them */
    const CATEGORY = 'data-consent-category';
    const SOURCE = 'data-consent-src';
    const RULE = 'data-consent-rule';

    /** Held-back markup that names a rule, found as the gates part finds held-back markup */
    const HELD = 'script[type="text/plain"][' + CATEGORY + '][' + RULE + '],['
        + SOURCE + '][' + CATEGORY + '][' + RULE + ']:not([src]):not(script)';

    /** A stored rule's id as the server writes it: a positive decimal number of at most 32 bits */
    const ID = /^[1-9][0-9]{0,9}$/;
    const MAX_ID = 4294967295;

    /** What an address the server keeps holds nowhere: whitespace and control characters */
    const UNSAFE = /[\s\x00-\x1f\x7f-\x9f]/;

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
     * @returns {RuleHitSettings | null}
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
     * The address a held element would load as a hit names it: without its query or fragment and trimmed, a space
     * or a control character inside it percent-encoded and a lone surrogate written as the replacement character's
     * encoding, so the server reads it as one address of valid UTF-8; then cut, a character never split, to the
     * bytes the server keeps
     *
     * @param {string} raw
     * @returns {string}
     */
    function addressOf(raw) {
        const end = raw.search(/[?#]/);
        let address = '';
        let used = 0;
        for (const character of (end === -1 ? raw : raw.slice(0, end)).trim()) {
            const point = character.codePointAt(0) ?? 0;
            const lone = point >= 0xD800 && point <= 0xDFFF;
            const kept = lone ? '%EF%BF%BD' : (UNSAFE.test(character) ? encodeURIComponent(character) : character);
            used += kept !== character || point < 0x80 ? kept.length : (point < 0x800 ? 2 : (point < 0x10000 ? 3 : 4));
            if (used > MAX_ADDRESS_BYTES) {
                break;
            }
            address += kept;
        }

        return address;
    }

    /**
     * The rule id and the address of a held element, or null when it is no hit: no stored rule's id, or a category
     * the consent allows
     *
     * @param {Element} element
     * @param {(code: string) => boolean} allows
     * @returns {readonly [string, string] | null}
     */
    function hitOf(element, allows) {
        const id = element.getAttribute(RULE) ?? '';
        if (!ID.test(id) || Number(id) > MAX_ID || allows(element.getAttribute(CATEGORY) ?? '')) {
            return null;
        }

        return [id, addressOf(element.getAttribute(SOURCE) ?? element.getAttribute('src') ?? '')];
    }

    /**
     * The rule ids this session reported, or null when it is outside the sample; the sample is drawn on the first
     * page view of the session and kept. Throws when the memory cannot be read, written or understood.
     *
     * @param {number} share
     * @returns {Set<string> | null}
     */
    function remembered(share) {
        const storage = win.sessionStorage;
        let text = storage.getItem(KEY);
        if (text === null) {
            const drawn = win.crypto.getRandomValues(new Uint32Array(1))[0];
            text = drawn !== undefined && drawn < share * DRAWS ? '[]' : OUTSIDE;
            storage.setItem(KEY, text);
        }
        if (text === OUTSIDE) {
            return null;
        }
        /** @type {unknown} */
        const value = JSON.parse(text);
        /** @type {readonly unknown[]} */
        const items = Array.isArray(value) ? value : [null];
        /** @type {Set<string>} */
        const sent = new Set();
        items.forEach(function (item) {
            if (typeof item !== 'string' || !ID.test(item)) {
                throw new Error('The reported rules are not a list of rule ids');
            }
            sent.add(item);
        });

        return sent;
    }

    /**
     * Sends one request, once; the answer is read for its status only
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
                logger.warn('Rule hits were not reported (status ' + status + '); they are not sent again');
            }
        });
    }

    const settings = parse(deps.settings);
    if (settings === null) {
        logger.warn('The rule hit settings are not a sample from 0 to 1 and an endpoint; no rule hit is reported');

        return;
    }
    if (deps.test) {
        return;
    }
    const endpoint = settings.endpoint;
    const share = settings.sample;
    let on = true;

    /**
     * Looks at the page and reports the rules that hold something back on it, less those this session reported
     *
     * @returns {void}
     */
    function look() {
        /** @type {Set<string> | null} */
        let sent = null;
        try {
            sent = remembered(share);
        } catch (error) {
            on = false;
            logger.warn('Rule hits cannot be drawn or remembered in this browser; none is reported', error);

            return;
        }
        if (sent === null) {
            on = false;

            return;
        }
        const first = sent.size === 0;
        /** @type {string[]} */
        const hits = [];
        const reported = sent;
        Array.from(doc.querySelectorAll(HELD)).forEach(function (element) {
            const hit = hitOf(element, deps.consent.allows);
            if (hit !== null && !reported.has(hit[0])) {
                reported.add(hit[0]);
                hits.push(hit[0] + ' ' + hit[1]);
            }
        });
        if (hits.length === 0) {
            return;
        }
        try {
            win.sessionStorage.setItem(KEY, JSON.stringify(Array.from(reported)));
        } catch (error) {
            on = false;
            logger.warn('Rule hits cannot be remembered in this browser; none is reported', error);

            return;
        }
        const pathname = win.location.pathname;
        const path = pathname.length <= MAX_PATH ? pathname : '';
        for (let at = 0; at < hits.length; at += BATCH) {
            post(endpoint, JSON.stringify({ hits: hits.slice(at, at + BATCH), path: path, first: first && at === 0 }));
        }
    }

    /**
     * Runs a look when the browser is idle; a failure is logged, never thrown into the page
     *
     * @param {() => void} task
     * @returns {void}
     */
    function whenIdle(task) {
        /** @type {() => void} */
        const guarded = function () {
            try {
                if (on) {
                    task();
                }
            } catch (error) {
                logger.error('Rule hits could not be reported', error);
            }
        };
        if (typeof win.requestIdleCallback === 'function') {
            win.requestIdleCallback(guarded);
        } else {
            win.setTimeout(guarded, IDLE_FALLBACK);
        }
    }

    whenIdle(function () {
        look();
        win.setTimeout(function () {
            whenIdle(look);
        }, AGAIN);
    });
};
