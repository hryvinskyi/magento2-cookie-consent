/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The visit reporter, loaded through the isolating loader over a fake network and timer, a fake session storage,
 * fixed randomness and a fake document whose `ready` event a test dispatches: inside and outside the sample, the
 * draw kept across page views, each kind, one report per session, what the report holds, test mode, a session
 * storage that cannot be used, a slice that does not parse, and a failed request that is not sent again. The last
 * group runs it inside the assembled runtime, where the public API announces the consent as ready.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, it } from 'node:test';
import vm from 'node:vm';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { fixedCrypto } from './fakes/crypto.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { EventDom } from './fakes/events.mjs';
import { consentView } from './fakes/kernel.mjs';
import { fakeNetwork } from './fakes/network.mjs';
import { memoryStorage } from './fakes/storage.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { POLICY } from './fakes/extension.mjs';
import { loadExtension, RUNTIME_DIRECTORY } from './load-part.mjs';
import { load, map, ownNamesIn, plain } from './vectors.mjs';

const ENDPOINT = 'https://shop.example/rest/default/V1/cookie-consent/visits';
const KEY = 'hryvinskyi_cookie_consent_visit';
const READY = 'hryvinskyi-cookie-consent:ready';
const SETTINGS = Object.freeze({ sample: 0.1, endpoint: ENDPOINT });

/** The largest number a 32-bit draw can answer: outside every sample below 1 */
const TOP = 0xFFFFFFFF;

/** A draw inside a sample of 0.1: just below a tenth of the draws */
const INSIDE_TENTH = 429496729;

/** The first draw outside a sample of 0.1 */
const OUTSIDE_TENTH = 429496730;

/** @type {ConsentView} */
const UNDECIDED = consentView(['necessary'], false);

/**
 * A decided view made with the given method
 *
 * @param {DecisionMethod} method
 * @returns {ConsentView}
 */
function decidedBy(method) {
    return Object.freeze({
        decided: /** @type {const} */ (true),
        allowed: Object.freeze(['necessary', 'statistics']),
        id: '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
        method: method,
        decidedAt: 1794531600,
        revision: 7,
        signalApplied: method === 'gpc',
        renewal: false
    });
}

/**
 * A browser session: its session storage and randomness, shared by every page view started in it
 *
 * @param {{draw?: number, failing?: boolean}} [options]
 */
function session(options = {}) {
    return {
        storage: memoryStorage({}, { failing: options.failing === true }),
        crypto: fixedCrypto({ bytes: [options.draw ?? 0] })
    };
}

/**
 * One page view of a session: the part started over a fresh document and network
 *
 * @param {ReturnType<typeof session>} browser
 * @param {{settings?: unknown, view?: ConsentView, test?: boolean, onFetch?: () => void}} [options]
 */
function pageView(browser, options = {}) {
    const onFetch = options.onFetch;
    const network = onFetch === undefined ? fakeNetwork() : fakeNetwork({ onFetch: onFetch });
    const doc = new FakeDocument();
    const logger = recordingLogger();
    const state = { view: options.view ?? UNDECIDED };
    const win = Object.freeze({
        ...network.win,
        sessionStorage: browser.storage,
        crypto: browser.crypto
    });

    /** @type {ExtensionDeps} */
    const deps = Object.freeze({
        settings: 'settings' in options ? options.settings : SETTINGS,
        signals: Object.freeze({
            register: function () {}
        }),
        consent: Object.freeze({
            current: function () {
                return state.view;
            },
            allows: function (/** @type {string} */ code) {
                return state.view.allowed.includes(code);
            },
            subscribe: function () {
                return function () {};
            }
        }),
        policy: POLICY,
        logger: logger,
        win: win,
        doc: doc,
        test: options.test === true
    });
    loadExtension('visits')(deps);

    return {
        network: network,
        doc: doc,
        logger: logger,
        state: state,
        /**
         * The runtime announces the consent of the page view as known
         *
         * @returns {void}
         */
        ready: function () {
            doc.dispatch(READY);
        }
    };
}

/**
 * Lets the promises queued so far settle
 *
 * @returns {Promise<void>}
 */
function settled() {
    return new Promise(function (resolve) {
        setImmediate(resolve);
    });
}

/**
 * The report a request carries, parsed
 *
 * @param {ReturnType<typeof pageView>} page
 * @param {number} [index]
 * @returns {unknown}
 */
function bodyOf(page, index = 0) {
    return JSON.parse(String(page.network.requests[index]?.init['body']));
}

describe('visits part', function () {
    it('compiles on its own as a classic script', function () {
        const file = join(RUNTIME_DIRECTORY, 'visits.js');

        assert.doesNotThrow(function () {
            return new vm.Script(readFileSync(file, 'utf8'), { filename: file });
        });
    });

    it('reports a visit inside the sample once the consent is ready, and not before', function () {
        const browser = session({ draw: INSIDE_TENTH });
        const page = pageView(browser);

        assert.equal(page.network.requests.length, 0);
        assert.equal(browser.storage.calls, 0, 'Nothing is read before the consent is known.');
        page.ready();

        assert.equal(page.network.requests.length, 1);
        const request = page.network.requests[0];
        assert.equal(request?.address, ENDPOINT);
        assert.equal(request?.init['method'], 'POST');
        assert.equal(request?.init['credentials'], 'omit');
        assert.equal(request?.init['keepalive'], true);
        assert.deepEqual(plain(request?.init['headers']), { 'Content-Type': 'application/json' });
        assert.deepEqual(bodyOf(page), { kind: 'asked' });
        assert.equal(browser.storage.items.get(KEY), '1');
        assert.deepEqual(page.logger.lines, []);
    });

    it('sends nothing for a session outside the sample and keeps it outside', function () {
        const browser = session({ draw: OUTSIDE_TENTH });
        const page = pageView(browser);
        page.ready();

        assert.equal(page.network.requests.length, 0);
        assert.equal(browser.storage.items.get(KEY), '0');
        assert.deepEqual(page.logger.lines, []);
    });

    it('reports every session at a sample of 1 and none at a sample of 0', function () {
        const all = session({ draw: TOP });
        const everyone = pageView(all, { settings: { sample: 1, endpoint: ENDPOINT } });
        everyone.ready();
        const none = session({ draw: 0 });
        const nobody = pageView(none, { settings: { sample: 0, endpoint: ENDPOINT } });
        nobody.ready();

        assert.equal(everyone.network.requests.length, 1);
        assert.equal(nobody.network.requests.length, 0);
        assert.equal(none.storage.items.get(KEY), '0');
    });

    it('draws on the first page view of the session only, and keeps the draw for every later one', function () {
        const browser = session({ draw: OUTSIDE_TENTH });
        pageView(browser).ready();
        const drawn = browser.crypto.filled;
        const later = pageView(browser);
        later.ready();

        assert.equal(drawn, 1);
        assert.equal(browser.crypto.filled, 1, 'A later page view does not draw again.');
        assert.equal(later.network.requests.length, 0);
        assert.equal(browser.storage.items.get(KEY), '0');
    });

    it('sends one report per session across later page views and reloads', function () {
        const browser = session({ draw: 0 });
        const first = pageView(browser);
        first.ready();
        const reload = pageView(browser);
        reload.ready();
        const next = pageView(browser, { view: decidedBy('accept_all') });
        next.ready();

        assert.equal(first.network.requests.length, 1);
        assert.equal(reload.network.requests.length, 0);
        assert.equal(next.network.requests.length, 0);
        assert.equal(browser.crypto.filled, 1);
    });

    /** @type {[string, ConsentView, string][]} */
    const KINDS = [
        ['no decision is in force', UNDECIDED, 'asked'],
        ['the privacy signal was applied', decidedBy('gpc'), 'signal'],
        ['the visitor accepted everything', decidedBy('accept_all'), 'returning'],
        ['the visitor refused everything', decidedBy('reject_all'), 'returning'],
        ['the visitor chose', decidedBy('custom'), 'returning'],
        ['the visitor withdrew', decidedBy('withdraw'), 'returning']
    ];
    KINDS.forEach(function (entry) {
        it('reports the kind ' + entry[2] + ' when ' + entry[0], function () {
            const page = pageView(session(), { view: entry[1] });
            page.ready();

            assert.deepEqual(bodyOf(page), { kind: entry[2] });
        });
    });

    it('takes the kind from the consent of the first page view, whatever is decided later', function () {
        const browser = session();
        const page = pageView(browser);
        page.ready();
        page.state.view = decidedBy('accept_all');
        page.ready();
        const later = pageView(browser, { view: decidedBy('accept_all') });
        later.ready();

        assert.equal(page.network.requests.length, 1);
        assert.deepEqual(bodyOf(page), { kind: 'asked' });
        assert.equal(later.network.requests.length, 0);
    });

    it('sends the kind and nothing else, to the endpoint as given', function () {
        const page = pageView(session(), { view: decidedBy('custom') });
        page.ready();

        const body = bodyOf(page);
        assert.deepEqual(Object.keys(Object(body)), ['kind']);
        assert.equal(page.network.requests[0]?.address, ENDPOINT);
    });

    it('remembers the session before the request leaves', function () {
        const browser = session();
        /** @type {(string | null)[]} */
        const seen = [];
        const page = pageView(browser, {
            onFetch: function () {
                seen.push(browser.storage.items.get(KEY) ?? null);
            }
        });
        page.ready();

        assert.deepEqual(seen, ['1']);
    });

    it('keeps its memory under the one session key the module declares for it', function () {
        const browser = session();
        pageView(browser).ready();

        assert.deepEqual(Array.from(browser.storage.items.keys()), [KEY]);
        assert.equal(ownNamesIn('session_storage', true).includes(KEY), true);
    });

    it('sends nothing in test mode and does not touch the session storage', function () {
        const browser = session();
        const page = pageView(browser, { test: true });
        page.ready();

        assert.equal(page.network.requests.length, 0);
        assert.equal(browser.storage.calls, 0);
        assert.equal(browser.crypto.filled, 0);
        assert.equal(page.doc.listeners.size, 0, 'Nothing waits for the consent.');
        assert.deepEqual(page.logger.lines, []);
    });

    it('sends nothing on a page whose session storage cannot be used, and says so once', function () {
        const browser = session({ failing: true });
        const page = pageView(browser);
        page.ready();

        assert.equal(page.network.requests.length, 0);
        assert.deepEqual(page.logger.lines.map(function (line) {
            return [line[0], line[1]];
        }), [['warn', 'The visit cannot be drawn or remembered in this browser; it is not reported']]);
    });

    /** @type {[string, unknown][]} */
    const BAD_SLICES = [
        ['no slice', undefined],
        ['null', null],
        ['a list', [0.1, ENDPOINT]],
        ['a sample alone', { sample: 0.1 }],
        ['an extra key', { sample: 0.1, endpoint: ENDPOINT, weight: 10 }],
        ['a sample above 1', { sample: 1.5, endpoint: ENDPOINT }],
        ['a negative sample', { sample: -0.1, endpoint: ENDPOINT }],
        ['a sample that is not a number', { sample: '0.1', endpoint: ENDPOINT }],
        ['a sample that is not a number at all', { sample: Number.NaN, endpoint: ENDPOINT }],
        ['an empty endpoint', { sample: 0.1, endpoint: '' }],
        ['an endpoint that is not text', { sample: 0.1, endpoint: 42 }]
    ];
    BAD_SLICES.forEach(function (entry) {
        it('warns once and does nothing else for a slice with ' + entry[0], function () {
            const browser = session();
            const page = pageView(browser, { settings: entry[1] });
            page.ready();

            assert.equal(page.network.requests.length, 0);
            assert.equal(browser.storage.calls, 0);
            assert.equal(page.doc.listeners.size, 0);
            assert.deepEqual(page.logger.lines, [[
                'warn',
                'The visit settings are not a sample from 0 to 1 and an endpoint; no visit is reported',
                undefined
            ]]);
        });
    });

    it('does not send a failed report again, on this page view or a later one', async function () {
        const browser = session();
        const page = pageView(browser);
        page.ready();
        page.network.requests[0]?.fail(new Error('offline'));
        await settled();
        const later = pageView(browser);
        later.ready();
        await settled();

        assert.equal(page.network.requests.length, 1);
        assert.equal(later.network.requests.length, 0);
        assert.deepEqual(page.logger.lines.map(function (line) {
            return line[1];
        }), ['The visit was not reported (status 0); it is not sent again']);
    });

    it('does not send a refused report again', async function () {
        const browser = session();
        const page = pageView(browser);
        page.ready();
        page.network.requests[0]?.answer(429, '{"message":"Too many"}');
        await settled();
        pageView(browser).ready();

        assert.equal(page.network.requests.length, 1);
        assert.deepEqual(page.logger.lines.map(function (line) {
            return line[1];
        }), ['The visit was not reported (status 429); it is not sent again']);
    });

    it('aborts a report that takes longer than its deadline, and logs nothing for one that is taken', async function () {
        const slow = pageView(session());
        slow.ready();
        slow.network.elapse(8000);
        await settled();
        const taken = pageView(session());
        taken.ready();
        taken.network.requests[0]?.answer(200, 'true');
        await settled();

        assert.deepEqual(slow.logger.lines.map(function (line) {
            return line[1];
        }), ['The visit was not reported (status 0); it is not sent again']);
        assert.deepEqual(taken.logger.lines, []);
        assert.equal(taken.network.timers.size, 0, 'The deadline is cleared once answered.');
    });
});

describe('visits part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const canonical = map(load('config')['document'], 'document');
    const codes = REQUIRED_PARTS.concat(['ui-loader', 'api', 'visits']);

    /**
     * A page with the store's settings, the runtime with the UI loader, the API and the visit reporter
     *
     * @param {Record<string, unknown>} document what the settings document holds besides the canonical one
     * @param {ReturnType<typeof session>} browser
     */
    function page(document, browser) {
        const dom = new EventDom({
            now: Date.now(),
            elements: { [SETTINGS_ID]: { textContent: JSON.stringify({ ...canonical, active: codes, ...document }) } }
        });
        const network = fakeNetwork();
        const win = Object.assign(fakeWindow(), dom.eventWindow(), network.win, {
            sessionStorage: browser.storage,
            crypto: browser.crypto
        });
        runAssembled(assemble(codes), { window: win, document: dom });

        return { network: network, win: win };
    }

    it('reports the visit once the runtime announces the consent as ready, and once per session', function () {
        const browser = session();
        const first = page({ privacySignal: false, parts: { visits: { sample: 1, endpoint: ENDPOINT } } }, browser);
        const second = page({ privacySignal: false, parts: { visits: { sample: 1, endpoint: ENDPOINT } } }, browser);

        assert.equal(first.network.requests.length, 1);
        assert.equal(first.network.requests[0]?.address, ENDPOINT);
        assert.deepEqual(JSON.parse(String(first.network.requests[0]?.init['body'])), { kind: 'asked' });
        assert.equal(second.network.requests.length, 0);
        assert.deepEqual(first.win.console.lines, []);
    });

    it('sends nothing on a test page view', function () {
        const browser = session();
        const made = page({
            test: true,
            privacySignal: false,
            parts: { visits: { sample: 1, endpoint: ENDPOINT } }
        }, browser);

        assert.equal(made.network.requests.length, 0);
        assert.equal(browser.storage.calls, 0);
    });
});
