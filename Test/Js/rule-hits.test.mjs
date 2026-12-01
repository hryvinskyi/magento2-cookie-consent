/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The rule hit reporter, loaded through the isolating loader over a fake element tree, a fake network and timer, a
 * fake session storage and fixed randomness: which held-back elements are hits, what a request holds, one hit per
 * rule per session across page views and looks, inside and outside the sample, batches of twenty, test mode, a
 * session storage that cannot be used, a slice that does not parse and a failed request that is not sent again. One
 * group runs it beside the real script guard, and the last inside the assembled runtime with the gates and the guard.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { describe, it } from 'node:test';
import vm from 'node:vm';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { fixedCrypto } from './fakes/crypto.mjs';
import { FakeDom } from './fakes/dom.mjs';
import { POLICY } from './fakes/extension.mjs';
import { consentView, fakeKernel } from './fakes/kernel.mjs';
import { fakeNetwork } from './fakes/network.mjs';
import { memoryStorage } from './fakes/storage.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadExtension, loadPart, RUNTIME_DIRECTORY } from './load-part.mjs';
import { load, map, ownNamesIn, plain } from './vectors.mjs';

const ENDPOINT = 'https://shop.example/rest/default/V1/cookie-consent/rule-hits';
const KEY = 'hryvinskyi_cookie_consent_rule_hits';
const SETTINGS = Object.freeze({ sample: 0.1, endpoint: ENDPOINT });
const PATH = '/women/tops.html';

/** How long a look waits without an idle callback, and how long after the first look the second one is asked for */
const IDLE = 2000;
const AGAIN = 5000;

/** The largest number a 32-bit draw can answer: outside every sample below 1 */
const TOP = 0xFFFFFFFF;

/** A draw inside a sample of 0.1: just below a tenth of the draws */
const INSIDE_TENTH = 429496729;

/** The first draw outside a sample of 0.1 */
const OUTSIDE_TENTH = 429496730;

const PIXEL = 'https://cdn.example.net/pixel/p.js';
const VIDEO = 'https://video.example.net/embed/abc';

/**
 * A browser session: its session storage and randomness, shared by every page view started in it
 *
 * @param {{draw?: number, failing?: boolean, initial?: Record<string, string>}} [options]
 */
function session(options = {}) {
    return {
        storage: memoryStorage(options.initial ?? {}, { failing: options.failing === true }),
        crypto: fixedCrypto({ bytes: [options.draw ?? 0] })
    };
}

/**
 * A server-gated script, as the server's gate writes it
 *
 * @param {FakeDom} dom
 * @param {string} category
 * @param {string | null} rule
 * @param {string} [src]
 */
function gatedScript(dom, category, rule, src = PIXEL) {
    /** @type {Record<string, string>} */
    const attributes = { type: 'text/plain', 'data-consent-category': category };
    if (rule !== null) {
        attributes['data-consent-rule'] = rule;
    }
    if (src !== '') {
        attributes['src'] = src;
    }

    return dom.element('script', attributes);
}

/**
 * A server-gated embed, as the server's gate writes it
 *
 * @param {FakeDom} dom
 * @param {string} category
 * @param {string | null} rule
 * @param {string} [address]
 */
function gatedEmbed(dom, category, rule, address = VIDEO) {
    /** @type {Record<string, string>} */
    const attributes = { 'data-consent-src': address, 'data-consent-category': category };
    if (rule !== null) {
        attributes['data-consent-rule'] = rule;
    }

    return dom.element('iframe', attributes);
}

/**
 * One page view of a session: the part started over a fresh document and network, with the page's held markup
 *
 * @param {ReturnType<typeof session>} browser
 * @param {{
 *     markup?: (dom: FakeDom) => import('./fakes/dom.mjs').FakeElement[],
 *     settings?: unknown,
 *     allowed?: readonly string[],
 *     test?: boolean,
 *     pathname?: string,
 *     dom?: FakeDom,
 *     onFetch?: () => void
 * }} [options]
 */
function pageView(browser, options = {}) {
    const onFetch = options.onFetch;
    const network = onFetch === undefined ? fakeNetwork() : fakeNetwork({ onFetch: onFetch });
    const dom = options.dom ?? new FakeDom();
    if (options.markup !== undefined) {
        dom.body.append(...options.markup(dom));
    }
    const logger = recordingLogger();
    const state = { view: consentView(options.allowed ?? ['necessary'], options.allowed !== undefined) };
    const win = Object.freeze({
        ...network.win,
        sessionStorage: browser.storage,
        crypto: browser.crypto,
        location: Object.freeze({ pathname: options.pathname ?? PATH })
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
        doc: dom,
        test: options.test === true
    });
    loadExtension('rule-hits')(deps);

    return {
        network: network,
        dom: dom,
        logger: logger,
        state: state,
        /**
         * The browser is idle for the first time
         *
         * @returns {void}
         */
        idle: function () {
            network.elapse(IDLE);
        },
        /**
         * The few seconds pass after which the page is looked at again, and the browser is idle once more
         *
         * @returns {void}
         */
        later: function () {
            network.elapse(AGAIN);
            network.elapse(IDLE);
        }
    };
}

/**
 * The body a request carries, parsed
 *
 * @param {ReturnType<typeof pageView>} page
 * @param {number} [index]
 * @returns {unknown}
 */
function bodyOf(page, index = 0) {
    return JSON.parse(String(page.network.requests[index]?.init['body']));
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

describe('rule-hits part', function () {
    it('compiles on its own as a classic script', function () {
        const file = join(RUNTIME_DIRECTORY, 'rule-hits.js');

        assert.doesNotThrow(function () {
            return new vm.Script(readFileSync(file, 'utf8'), { filename: file });
        });
    });

    it('reports a held server-gated script and embed with their rule ids once the page is idle', function () {
        const browser = session({ draw: INSIDE_TENTH });
        const page = pageView(browser, {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7'), gatedEmbed(dom, 'statistics', '31')];
            }
        });

        assert.equal(page.network.requests.length, 0);
        assert.equal(browser.storage.calls, 0, 'Nothing is read before the page is idle.');
        page.idle();

        assert.equal(page.network.requests.length, 1);
        const request = page.network.requests[0];
        assert.equal(request?.address, ENDPOINT);
        assert.equal(request?.init['method'], 'POST');
        assert.equal(request?.init['credentials'], 'omit');
        assert.equal(request?.init['keepalive'], true);
        assert.deepEqual(plain(request?.init['headers']), { 'Content-Type': 'application/json' });
        assert.deepEqual(bodyOf(page), { hits: ['7 ' + PIXEL, '31 ' + VIDEO], path: PATH, first: true });
        assert.deepEqual(JSON.parse(String(browser.storage.items.get(KEY))), ['7', '31']);
        assert.deepEqual(page.logger.lines, []);
    });

    it('counts no element whose category the consent in force allows', function () {
        const browser = session();
        const page = pageView(browser, {
            allowed: ['necessary', 'marketing'],
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7'), gatedEmbed(dom, 'statistics', '31')];
            }
        });
        page.idle();

        assert.deepEqual(bodyOf(page), { hits: ['31 ' + VIDEO], path: PATH, first: true });
    });

    it('never reports an element without a stored rule\'s id, nor one the gates already opened', function () {
        const browser = session();
        const page = pageView(browser, {
            markup: function (dom) {
                return [
                    gatedScript(dom, 'marketing', null),
                    gatedEmbed(dom, 'marketing', null),
                    gatedScript(dom, 'marketing', 'seven'),
                    gatedScript(dom, 'marketing', '07'),
                    gatedEmbed(dom, 'marketing', '0'),
                    dom.element('script', { 'data-consent-category': 'marketing', 'data-consent-rule': '8', src: PIXEL }),
                    dom.element('iframe', {
                        src: VIDEO,
                        'data-consent-src': VIDEO,
                        'data-consent-category': 'marketing',
                        'data-consent-rule': '9'
                    })
                ];
            }
        });
        page.idle();
        page.later();

        assert.equal(page.network.requests.length, 0);
        assert.equal(browser.storage.items.get(KEY), '[]');
        assert.deepEqual(page.logger.lines, []);
    });

    it('sends one hit per rule, the first element of the page, however many elements it holds back', function () {
        const browser = session();
        const page = pageView(browser, {
            markup: function (dom) {
                return [
                    gatedScript(dom, 'marketing', '7', 'https://cdn.example.net/a.js'),
                    gatedScript(dom, 'marketing', '7', 'https://cdn.example.net/b.js'),
                    gatedEmbed(dom, 'marketing', '7')
                ];
            }
        });
        page.idle();

        assert.deepEqual(bodyOf(page), { hits: ['7 https://cdn.example.net/a.js'], path: PATH, first: true });
    });

    it('names the address without its query or fragment, cut to 512 bytes, and none for an inline script', function () {
        const browser = session();
        const long = 'https://cdn.example.net/' + 'é'.repeat(300);
        const page = pageView(browser, {
            markup: function (dom) {
                return [
                    gatedScript(dom, 'marketing', '1', ' https://cdn.example.net/t.js?id=GA-1#top '),
                    gatedEmbed(dom, 'marketing', '2', 'https://video.example.net/e#t=10'),
                    gatedScript(dom, 'statistics', '3', ''),
                    gatedScript(dom, 'statistics', '4', long)
                ];
            }
        });
        page.idle();

        const body = bodyOf(page);
        assert.ok(typeof body === 'object' && body !== null && 'hits' in body && Array.isArray(body.hits));
        assert.deepEqual(body.hits.slice(0, 3), [
            '1 https://cdn.example.net/t.js',
            '2 https://video.example.net/e',
            '3 '
        ]);
        // 24 bytes of scheme and host, then 244 two-byte letters: the 245th would pass 512 bytes.
        assert.equal(body.hits[3], '4 https://cdn.example.net/' + 'é'.repeat(244));
    });

    it('percent-encodes a space or a control character in an address, and a lone surrogate as the replacement', function () {
        const page = pageView(session(), {
            markup: function (dom) {
                return [
                    gatedEmbed(dom, 'marketing', '1', 'https://video.example.net/my clip\t/\u00a0x'),
                    gatedScript(dom, 'marketing', '2', 'https://cdn.example.net/\ud800.js')
                ];
            }
        });
        page.idle();

        assert.deepEqual(bodyOf(page), {
            hits: ['1 https://video.example.net/my%20clip%09/%C2%A0x', '2 https://cdn.example.net/%EF%BF%BD.js'],
            path: PATH,
            first: true
        });
    });

    it('reports an id up to the largest 32-bit number, and none above it', function () {
        const page = pageView(session(), {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '4294967296'), gatedEmbed(dom, 'marketing', '4294967295')];
            }
        });
        page.idle();

        assert.deepEqual(bodyOf(page), { hits: ['4294967295 ' + VIDEO], path: PATH, first: true });
    });

    it('reports a rule once per session across page views, the session\'s first request alone marked first', function () {
        const browser = session();
        const first = pageView(browser, {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7')];
            }
        });
        first.idle();
        const second = pageView(browser, {
            pathname: '/checkout/cart',
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7'), gatedEmbed(dom, 'marketing', '12')];
            }
        });
        second.idle();
        const third = pageView(browser, {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7'), gatedEmbed(dom, 'marketing', '12')];
            }
        });
        third.idle();
        third.later();

        assert.deepEqual(bodyOf(first), { hits: ['7 ' + PIXEL], path: PATH, first: true });
        assert.deepEqual(bodyOf(second), { hits: ['12 ' + VIDEO], path: '/checkout/cart', first: false });
        assert.equal(third.network.requests.length, 0);
        assert.equal(browser.crypto.filled, 1, 'The sample is drawn once per session.');
    });

    it('keeps its memory under the one session key the module declares for it', function () {
        const browser = session();
        pageView(browser, {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7')];
            }
        }).idle();

        assert.deepEqual(Array.from(browser.storage.items.keys()), [KEY]);
        assert.equal(ownNamesIn('session_storage', true).includes(KEY), true);
    });

    it('looks again a few seconds later and reports only what was held back since', function () {
        const browser = session();
        const page = pageView(browser, {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7')];
            }
        });
        page.idle();
        page.dom.body.append(gatedScript(page.dom, 'marketing', '7'), gatedEmbed(page.dom, 'preferences', '40'));
        page.network.elapse(AGAIN);

        assert.equal(page.network.requests.length, 1, 'The second look waits for an idle moment.');
        page.network.elapse(IDLE);

        assert.equal(page.network.requests.length, 2);
        assert.deepEqual(bodyOf(page, 1), { hits: ['40 ' + VIDEO], path: PATH, first: false });
        page.later();
        assert.equal(page.network.requests.length, 2, 'There are two looks per page view.');
    });

    it('sends nothing for a session outside the sample, on this page view or a later one', function () {
        const browser = session({ draw: OUTSIDE_TENTH });
        /** @param {FakeDom} dom */
        const markup = function (dom) {
            return [gatedScript(dom, 'marketing', '7')];
        };
        const first = pageView(browser, { markup: markup });
        first.idle();
        first.later();
        const second = pageView(browser, { markup: markup });
        second.idle();

        assert.equal(first.network.requests.length + second.network.requests.length, 0);
        assert.equal(browser.storage.items.get(KEY), '0');
        assert.equal(browser.crypto.filled, 1);
    });

    it('reports every session at a sample of 1 and none at a sample of 0', function () {
        /** @param {FakeDom} dom */
        const markup = function (dom) {
            return [gatedScript(dom, 'marketing', '7')];
        };
        const all = pageView(session({ draw: TOP }), { settings: { sample: 1, endpoint: ENDPOINT }, markup: markup });
        const none = pageView(session({ draw: 0 }), { settings: { sample: 0, endpoint: ENDPOINT }, markup: markup });
        all.idle();
        none.idle();

        assert.equal(all.network.requests.length, 1);
        assert.equal(none.network.requests.length, 0);
    });

    it('sends 25 held rules in two requests of 20 and 5, the first of them alone marked first', function () {
        const browser = session();
        const ids = Array.from({ length: 25 }, function (_, index) {
            return String(index + 1);
        });
        const page = pageView(browser, {
            markup: function (dom) {
                return ids.map(function (id) {
                    return gatedScript(dom, 'marketing', id, 'https://cdn.example.net/' + id + '.js');
                });
            }
        });
        page.idle();

        assert.equal(page.network.requests.length, 2);
        assert.deepEqual(bodyOf(page, 0), {
            hits: ids.slice(0, 20).map(function (id) {
                return id + ' https://cdn.example.net/' + id + '.js';
            }),
            path: PATH,
            first: true
        });
        assert.deepEqual(bodyOf(page, 1), {
            hits: ids.slice(20).map(function (id) {
                return id + ' https://cdn.example.net/' + id + '.js';
            }),
            path: PATH,
            first: false
        });
        assert.deepEqual(JSON.parse(String(browser.storage.items.get(KEY))), ids);
    });

    it('remembers the rules before the request leaves', function () {
        const browser = session();
        /** @type {unknown[]} */
        const seen = [];
        const page = pageView(browser, {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7')];
            },
            onFetch: function () {
                seen.push(browser.storage.items.get(KEY));
            }
        });
        page.idle();

        assert.deepEqual(seen, ['["7"]']);
    });

    it('sends an empty path for a page whose path is longer than 255 characters', function () {
        const page = pageView(session(), {
            pathname: '/' + 'p'.repeat(255),
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7')];
            }
        });
        page.idle();

        assert.deepEqual(bodyOf(page), { hits: ['7 ' + PIXEL], path: '', first: true });
    });

    it('sends nothing in test mode and touches neither the session storage nor the timer', function () {
        const browser = session();
        const page = pageView(browser, {
            test: true,
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7')];
            }
        });

        assert.equal(page.network.timers.size, 0);
        page.idle();
        page.later();
        assert.equal(page.network.requests.length, 0);
        assert.equal(browser.storage.calls, 0);
        assert.deepEqual(page.logger.lines, []);
    });

    it('sends nothing on a page whose session storage cannot be used, and says so once', function () {
        const page = pageView(session({ failing: true }), {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7')];
            }
        });
        page.idle();
        page.later();

        assert.equal(page.network.requests.length, 0);
        assert.equal(page.logger.lines.length, 1);
        assert.equal(page.logger.lines[0]?.[0], 'warn');
    });

    [
        ['a text that is no list', 'many'],
        ['a list holding something else than rule ids', '["7", 8]'],
        ['a list holding a text that is no id', '["7", "x"]']
    ].forEach(function (entry) {
        it('sends nothing when the session\'s memory is ' + entry[0], function () {
            const browser = session({ initial: { [KEY]: String(entry[1]) } });
            const page = pageView(browser, {
                markup: function (dom) {
                    return [gatedScript(dom, 'marketing', '12')];
                }
            });
            page.idle();

            assert.equal(page.network.requests.length, 0);
            assert.equal(browser.storage.items.get(KEY), entry[1]);
            assert.equal(page.logger.lines.length, 1);
        });
    });

    [
        ['no object', 'sample'],
        ['a sample above 1', { sample: 1.5, endpoint: ENDPOINT }],
        ['a negative sample', { sample: -0.1, endpoint: ENDPOINT }],
        ['an empty endpoint', { sample: 0.1, endpoint: '' }],
        ['another key', { sample: 0.1, endpoint: ENDPOINT, rules: [] }],
        ['the endpoint missing', { sample: 0.1 }]
    ].forEach(function (entry) {
        it('warns once and does nothing else for a slice with ' + entry[0], function () {
            const browser = session();
            const page = pageView(browser, {
                settings: entry[1],
                markup: function (dom) {
                    return [gatedScript(dom, 'marketing', '7')];
                }
            });
            page.idle();
            page.later();

            assert.equal(page.network.requests.length, 0);
            assert.equal(browser.storage.calls, 0);
            assert.equal(page.logger.lines.length, 1);
            assert.equal(page.logger.lines[0]?.[0], 'warn');
        });
    });

    it('does not send a failed or refused report again, on this page view or a later one', async function () {
        const browser = session();
        /** @param {FakeDom} dom */
        const markup = function (dom) {
            return [gatedScript(dom, 'marketing', '7')];
        };
        const first = pageView(browser, { markup: markup });
        first.idle();
        first.network.requests[0]?.fail(new TypeError('Failed to fetch'));
        await settled();
        first.later();
        const second = pageView(browser, {
            markup: function (dom) {
                return [gatedScript(dom, 'marketing', '7'), gatedEmbed(dom, 'marketing', '9')];
            }
        });
        second.idle();
        second.network.requests[0]?.answer(429, '{"message":"Too many requests"}');
        await settled();

        assert.equal(first.network.requests.length, 1);
        assert.equal(second.network.requests.length, 1);
        assert.deepEqual(bodyOf(second), { hits: ['9 ' + VIDEO], path: PATH, first: false });
        assert.equal(first.logger.lines.length, 1);
        assert.equal(second.logger.lines.length, 1);
    });

    it('aborts a request that takes longer than its deadline, and logs nothing for one that is taken', async function () {
        /** @param {FakeDom} dom */
        const markup = function (dom) {
            return [gatedScript(dom, 'marketing', '7')];
        };
        const slow = pageView(session(), { markup: markup });
        slow.idle();
        slow.network.elapse(8000);
        await settled();
        const quick = pageView(session(), { markup: markup });
        quick.idle();
        quick.network.requests[0]?.answer(200, 'true');
        await settled();

        const signal = slow.network.requests[0]?.init['signal'];
        assert.ok(signal instanceof AbortSignal && signal.aborted);
        assert.equal(slow.logger.lines.length, 1);
        assert.deepEqual(quick.logger.lines, []);
    });
});

describe('rule-hits part beside the script guard', function () {
    it('reports a script and an embed the guard held back by a stored rule, and none of a contributed one', function () {
        const dom = new FakeDom();
        loadPart('guard-script')({
            doc: dom,
            win: Object.assign(dom.observerWindow(), { location: { pathname: PATH } }),
            logger: recordingLogger(),
            kernel: fakeKernel({ view: consentView(['necessary']) }),
            rule: loadPart('rule')(),
            slice: {
                rules: [
                    { target: 'script_src', pattern: 'cdn.example.net/pixel/', category: 'marketing', label: '', id: 5 },
                    { target: 'script_src', pattern: 'stats.example.net', category: 'statistics', label: '' },
                    { target: 'embed_src', pattern: 'video.example.net', category: 'marketing', label: 'Video', id: 6 }
                ],
                skip: []
            }
        });
        const pixel = dom.createElement('script');
        pixel.src = PIXEL + '?v=3';
        const stats = dom.createElement('script');
        stats.setAttribute('src', 'https://stats.example.net/s.js');
        const frame = dom.createElement('iframe');
        frame.src = VIDEO;
        dom.body.append(pixel, stats, frame);

        const page = pageView(session(), { dom: dom });
        page.idle();

        assert.equal(pixel.getAttribute('data-consent-rule'), '5');
        assert.deepEqual(bodyOf(page), { hits: ['5 ' + PIXEL, '6 ' + VIDEO], path: PATH, first: true });
    });
});

describe('rule-hits part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const canonical = map(load('config')['document'], 'document');
    const slices = map(canonical['parts'], 'parts');
    const CODES = Object.freeze(['necessary', 'preferences', 'statistics', 'marketing']);

    /**
     * A first page view under opt-in with the server's held markup, the gates, the guard and the reporter
     *
     * @param {Record<string, unknown>} document what the settings document holds besides the canonical one
     * @param {ReturnType<typeof session>} browser
     */
    function page(document, browser) {
        const codes = REQUIRED_PARTS.concat(['rule', 'gates', 'guard-script', 'rule-hits']);
        const settings = JSON.stringify({
            ...canonical,
            model: 'opt_in',
            privacySignal: false,
            ...document,
            active: codes,
            parts: {
                ...slices,
                gates: CODES,
                'guard-script': {
                    rules: [{ target: 'script_src', pattern: 'ads.example.net', category: 'marketing', label: '', id: 3 }],
                    skip: []
                },
                'rule-hits': { sample: 1, endpoint: ENDPOINT }
            }
        });
        const dom = new FakeDom({ now: Date.now(), elements: { [SETTINGS_ID]: { textContent: settings } } });
        dom.body.append(gatedEmbed(dom, 'marketing', '8'), gatedScript(dom, 'necessary', '9'));
        const network = fakeNetwork();
        const win = Object.assign(fakeWindow({ idle: true, pathname: PATH }), dom.observerWindow(), network.win, {
            sessionStorage: browser.storage,
            crypto: browser.crypto
        });
        runAssembled(assemble(codes), { window: win, document: dom });

        return {
            dom: dom,
            win: win,
            network: network,
            /**
             * Runs every idle task asked for so far
             *
             * @returns {void}
             */
            idle: function () {
                win.idle.splice(0).forEach(function (task) {
                    task();
                });
            }
        };
    }

    it('reports what the server and the guard hold back once the page is idle, and nothing the gates opened', function () {
        const made = page({}, session());
        const created = made.dom.createElement('script');
        created.src = 'https://ads.example.net/tag.js';
        made.dom.body.append(created);
        made.idle();

        assert.equal(made.network.requests.length, 1);
        assert.deepEqual(JSON.parse(String(made.network.requests[0]?.init['body'])), {
            hits: ['8 ' + VIDEO, '3 https://ads.example.net/tag.js'],
            path: PATH,
            first: true
        });
        assert.deepEqual(made.win.console.lines, []);
    });

    it('sends nothing on a test page view', function () {
        const browser = session();
        const made = page({ test: true }, browser);
        made.idle();

        assert.equal(made.network.requests.length, 0);
        assert.equal(browser.storage.items.has(KEY), false);
    });
});
