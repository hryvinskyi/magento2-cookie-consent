/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Tells the server which storage names in the page no declared tracker matches: the names of the page's cookies
 * and the keys of its local and session storage, looked at once the page is idle and again a few seconds later,
 * and the names another part hands over through `report` with the host of the script that wrote them. Only names
 * leave the page, with its pathname: a value is never read, kept or sent, nor the query string or the fragment.
 *
 * As little as possible: only a sample of sessions report, drawn once per session; a name is sent at most once per
 * session per storage kind, and remembered in session storage before it is sent; at most fifty names a request,
 * one request per storage kind and initiator, one attempt each with a deadline and no retry — what is lost is seen
 * again on another visit. When that memory cannot be read or written nothing is sent at all, rather than every
 * name on every page. `report` only queues: the work happens when the page is idle. A name the server could not
 * keep (outside the tracker pattern alphabet, a wildcard, over 128 characters) is not sent, nor an initiator that
 * is not a host. Nothing here throws into the page or into a caller of `report`.
 *
 * Each request also says when its names were set, from the consent in force when the page was looked at: `before`
 * no decision, `refused` a decision allowing nothing but the essential category, `allowed` any other decision; the
 * field is left out while the consent is not known. `first` is true on the first request of the session only:
 * the memory of sent names is empty before it, and is written before it is sent, so a lost one is not repeated.
 */
parts['observer'] = function (deps) {
    'use strict';

    const win = deps.win;
    const logger = deps.logger;

    /**
     * Where the session's sample draw and the names it sent are kept, in session storage; the store declares it
     * with the module's other names, so it goes the way of every declared name
     */
    const KEY = 'hryvinskyi_cookie_consent_observed';

    /** What the key holds for a session outside the sample; inside it holds the list of sent `kind name` entries */
    const OUTSIDE = '0';
    const BATCH = 50;

    /** How long a request may take before it is aborted, in milliseconds */
    const DEADLINE = 8000;

    /** How long after the first look the page is looked at again, in milliseconds: scripts keep writing */
    const AGAIN = 5000;
    const MAX_PATH = 255;
    const MAX_HOST = 253;

    /** 1 to 128 characters of the tracker pattern alphabet, without its wildcard */
    const NAME = /^[\x21-\x29\x2B\x2D-\x3A\x3C\x3E-\x7E]{1,128}$/;

    /** A host as a blocking rule spells it: lower-case labels of letters, digits and hyphens */
    const HOST = /^[a-z0-9-]+(?:\.[a-z0-9-]+)*$/;
    const PORT = /:[0-9]*$/;

    /**
     * The names each storage kind holds, read without a value; reading the cookie text splits off each name and
     * keeps nothing else
     *
     * @type {readonly (readonly [BrowserKind, () => readonly string[]])[]}
     */
    const STORES = Object.freeze([
        Object.freeze(/** @type {const} */ (['cookie', function () {
            return deps.doc.cookie.split(';').map(function (pair) {
                const at = pair.indexOf('=');

                return at === -1 ? '' : pair.slice(0, at).trim();
            });
        }])),
        Object.freeze(/** @type {const} */ (['local_storage', function () {
            return keys(win.localStorage);
        }])),
        Object.freeze(/** @type {const} */ (['session_storage', function () {
            return keys(win.sessionStorage);
        }]))
    ]);

    /** @type {unknown} */
    const slice = deps.slice;
    const sample = typeof slice === 'object' && slice !== null && 'sample' in slice ? slice.sample : null;

    /**
     * When names seen now were set, by the consent in force: every view allows the essential category, so a
     * decision allowing a single code allows nothing else; while the consent is not known, undefined, which
     * leaves the field out of the request body
     *
     * @param {ConsentView | null} view
     * @returns {ObservedState | undefined}
     */
    function stateOf(view) {
        if (view === null) {
            return undefined;
        }

        return view.decided ? (view.allowed.length > 1 ? 'allowed' : 'refused') : 'before';
    }

    /** @type {Map<string, {readonly kind: StorageKind, readonly initiator: string, readonly names: Set<string>}>} */
    const queue = new Map();
    let on = true;
    let waiting = false;

    if (typeof sample !== 'number' || !(sample >= 0 && sample <= 1)) {
        logger.warn('The observer settings are not a sample from 0 to 1; no storage name is reported');

        return Object.freeze({ report: function () {} });
    }
    const share = sample;

    /**
     * @param {KeyStorage} storage
     * @returns {string[]}
     */
    function keys(storage) {
        /** @type {string[]} */
        const found = [];
        for (let index = 0; index < storage.length; index++) {
            const key = storage.key(index);
            if (key !== null) {
                found.push(key);
            }
        }

        return found;
    }

    /**
     * Queues names under their storage kind and initiator; a name queued twice is queued once
     *
     * @param {readonly string[]} names
     * @param {StorageKind} kind
     * @param {string} initiator
     * @returns {void}
     */
    function add(names, kind, initiator) {
        const key = kind + ' ' + initiator;
        const group = queue.get(key);
        if (group === undefined) {
            queue.set(key, { kind: kind, initiator: initiator, names: new Set(names) });
        } else {
            names.forEach(function (name) {
                group.names.add(name);
            });
        }
    }

    /**
     * Turns reporting off for this page view: the session's memory cannot be used
     *
     * @param {unknown} error
     * @returns {void}
     */
    function refuse(error) {
        on = false;
        logger.warn('Storage names cannot be remembered in this browser; none is reported', error);
    }

    /**
     * The entries this session has sent, or null when it is outside the sample or its memory cannot be used; the
     * sample is drawn on the first page view of the session and kept
     *
     * @returns {Set<string> | null}
     */
    function remembered() {
        try {
            const storage = win.sessionStorage;
            let text = storage.getItem(KEY);
            if (text === null) {
                const drawn = win.crypto.getRandomValues(new Uint32Array(1))[0];
                text = drawn !== undefined && drawn < share * 0x100000000 ? '[]' : OUTSIDE;
                storage.setItem(KEY, text);
            }
            if (text === OUTSIDE) {
                on = false;

                return null;
            }
            /** @type {unknown} */
            const value = JSON.parse(text);
            /** @type {readonly unknown[]} */
            const items = Array.isArray(value) ? value : [null];
            /** @type {Set<string>} */
            const sent = new Set();
            items.forEach(function (item) {
                if (typeof item !== 'string') {
                    throw new Error('The remembered names are not a list of names');
                }
                sent.add(item);
            });

            return sent;
        } catch (error) {
            refuse(error);

            return null;
        }
    }

    /**
     * Sends one batch, once; the answer is read for its status only
     *
     * @param {string} body
     * @returns {void}
     */
    function post(body) {
        const controller = new win.AbortController();
        const timer = win.setTimeout(function () {
            controller.abort();
        }, DEADLINE);
        /** @type {Promise<Response>} a `fetch` that throws at once rejects it */
        const answer = new Promise(function (resolve) {
            resolve(win.fetch(deps.endpoint, {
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
                logger.warn('Storage names were not reported (status ' + status + '); they are not sent again');
            }
        });
    }

    /**
     * Sends what is queued and, when asked, the names the page holds now, less what this session already sent
     *
     * @param {boolean} scan
     * @returns {void}
     */
    function send(scan) {
        waiting = false;
        const sent = on ? remembered() : null;
        if (sent === null) {
            queue.clear();

            return;
        }
        const state = stateOf(deps.consent());
        const first = sent.size === 0;
        if (scan) {
            STORES.forEach(function (store) {
                try {
                    add(store[1](), store[0], '');
                } catch (error) {
                    logger.warn('Could not read the names of ' + store[0], error);
                }
            });
        }
        const pathname = win.location.pathname;
        const path = pathname.length <= MAX_PATH ? pathname : '';
        /** @type {string[]} */
        const bodies = [];
        queue.forEach(function (group) {
            const fresh = Array.from(group.names).filter(function (name) {
                const entry = group.kind + ' ' + name;
                const unknown = NAME.test(name) && !sent.has(entry)
                    && deps.declared.match(name, group.kind) === null;
                if (unknown) {
                    sent.add(entry);
                }

                return unknown;
            });
            for (let at = 0; at < fresh.length; at += BATCH) {
                bodies.push(JSON.stringify({
                    names: fresh.slice(at, at + BATCH),
                    storage: group.kind,
                    path: path,
                    initiator: group.initiator,
                    state: state,
                    first: first && bodies.length === 0
                }));
            }
        });
        queue.clear();
        if (bodies.length === 0) {
            return;
        }
        try {
            win.sessionStorage.setItem(KEY, JSON.stringify(Array.from(sent)));
        } catch (error) {
            refuse(error);

            return;
        }
        bodies.forEach(post);
    }

    /**
     * A task for an idle moment; a failure is logged, never thrown into the page
     *
     * @param {boolean} scan
     * @returns {() => void}
     */
    function later(scan) {
        return function () {
            try {
                send(scan);
            } catch (error) {
                logger.error('Storage names could not be reported', error);
            }
        };
    }

    deps.page.whenIdle(function () {
        later(true)();
        win.setTimeout(function () {
            deps.page.whenIdle(later(true));
        }, AGAIN);
    });

    return Object.freeze({
        report: function (/** @type {readonly string[]} */ names, /** @type {StorageKind} */ kind,
            /** @type {string} */ initiator) {
            if (!on) {
                return;
            }
            try {
                const bare = initiator.replace(PORT, '');
                add(names, kind, bare.length <= MAX_HOST && HOST.test(bare) ? bare : '');
                if (!waiting) {
                    deps.page.whenIdle(later(false));
                    waiting = true;
                }
            } catch (error) {
                logger.error('Storage names could not be queued', error);
            }
        }
    });
};
