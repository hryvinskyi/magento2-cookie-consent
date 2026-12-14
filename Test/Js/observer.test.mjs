/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The observer, loaded through the isolating loader over a fake network and timer, fake storages, fixed
 * randomness, a fake document's cookies, a page whose idle moments a test runs, and the real `pattern` matcher:
 * which names are found and sent, that no value and no query string leaves the page, once per session, the sample,
 * the batches, one attempt per batch, failures that stay inside the part, and when each request says its names
 * were set, from consent views the real `consent` part judges. The last group runs it inside the assembled
 * runtime, where the cookie guard hands it the names scripts write and the kernel tells it the consent in force.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { fixedCrypto } from './fakes/crypto.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { fakeNetwork } from './fakes/network.mjs';
import { memoryStorage } from './fakes/storage.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';
import { load, map, ownNames, ownNamesIn, plain } from './vectors.mjs';

const ENDPOINT = 'https://shop.example/rest/default/V1/cookie-consent/observations';
const KEY = 'hryvinskyi_cookie_consent_observed';
const PATHNAME = '/women/tops.html';

/** The largest number a 32-bit draw can answer */
const TOP = 0xFFFFFFFF;

/**
 * A store's declared trackers: a few of the platform's and a vendor's, and the module's own names, which every store
 * declares
 *
 * @type {readonly DeclaredTracker[]}
 */
const DECLARED = Object.freeze(/** @type {DeclaredTracker[]} */ ([
    ['form_key', 'cookie', 'necessary'],
    ['_ga', 'cookie', 'statistics'],
    ['_ga_*', 'cookie', 'statistics'],
    ['mage-cache-storage', 'local_storage', 'necessary'],
    ['mage-*', 'session_storage', 'necessary']
]).concat(ownNames().filter(function (own) {
    return own.declared;
}).map(function (own) {
    return /** @type {DeclaredTracker} */ ([own.name, own.storage, 'necessary']);
})));

/**
 * @typedef {object} ObservingOptions
 * @property {unknown} [slice] the part's settings slice; `{sample: 1}` when not given
 * @property {Record<string, string>} [cookies] the page's cookies by name
 * @property {Record<string, string>} [local] local storage items
 * @property {Record<string, string>} [session] session storage items
 * @property {ReturnType<typeof memoryStorage>} [sessionStorage] the session storage itself, as the next page view
 *     of the same session has it
 * @property {ReturnType<typeof memoryStorage>} [localStorage]
 * @property {boolean} [failingSession] session storage throws from every member
 * @property {number} [draw] the 32-bit number the randomness answers
 * @property {TrackerMatcher} [declared]
 * @property {(address: string, init: Record<string, unknown>) => void} [onFetch]
 * @property {() => ConsentView | null} [consent] the consent reader; one that does not know yet when not given
 */

/**
 * The part over fresh fakes; nothing runs until the test runs the page's idle tasks
 *
 * @param {ObservingOptions} [options]
 */
function observing(options = {}) {
    const network = options.onFetch === undefined ? fakeNetwork() : fakeNetwork({ onFetch: options.onFetch });
    const doc = new FakeDocument();
    Object.entries(options.cookies ?? {}).forEach(function (entry) {
        doc.put(entry[0], entry[1]);
    });
    const session = options.sessionStorage
        ?? memoryStorage(options.session ?? {}, { failing: options.failingSession === true });
    const local = options.localStorage ?? memoryStorage(options.local ?? {});
    const crypto = fixedCrypto({ bytes: [options.draw ?? 0] });
    /** @type {(() => void)[]} */
    const idle = [];
    const state = { brokenIdle: false };
    const page = {
        privacySignal: function () {
            return false;
        },
        path: function () {
            return '/';
        },
        reload: function () {},
        onReturn: function () {},
        /**
         * @param {() => void} task
         * @returns {void}
         */
        whenIdle: function (task) {
            if (state.brokenIdle) {
                throw new Error('The idle callback is broken');
            }
            idle.push(task);
        }
    };
    const win = Object.assign(network.win, {
        localStorage: local,
        sessionStorage: session,
        crypto: crypto,
        location: {
            pathname: PATHNAME,
            search: '?email=visitor%40mail.example',
            hash: '#token=abc',
            href: 'https://shop.example' + PATHNAME + '?email=visitor%40mail.example#token=abc'
        }
    });
    const logger = recordingLogger();
    const reporter = loadPart('observer')({
        win: win,
        doc: doc,
        logger: logger,
        page: page,
        declared: options.declared ?? loadPart('pattern')().matcher(DECLARED),
        endpoint: ENDPOINT,
        slice: 'slice' in options ? options.slice : { sample: 1 },
        consent: options.consent ?? function () {
            return null;
        }
    });

    return {
        network: network,
        win: win,
        doc: doc,
        session: session,
        local: local,
        crypto: crypto,
        idle: idle,
        state: state,
        logger: logger,
        reporter: reporter
    };
}

/**
 * Runs the page's idle tasks, those they schedule included
 *
 * @param {{idle: (() => void)[]}} made
 * @returns {void}
 */
function runIdle(made) {
    let task = made.idle.shift();
    while (task !== undefined) {
        task();
        task = made.idle.shift();
    }
}

/**
 * Lets every pending promise of the part settle
 *
 * @returns {Promise<void>}
 */
function settle() {
    return new Promise(function (resolve) {
        setImmediate(resolve);
    });
}

/**
 * The bodies of the requests sent so far, in order
 *
 * @param {ReturnType<typeof observing>} made
 * @returns {unknown[]}
 */
function bodies(made) {
    return made.network.requests.map(function (request) {
        /** @type {unknown} */
        const body = JSON.parse(String(request.init['body']));

        return body;
    });
}

/**
 * The names each request carried, by storage kind and initiator
 *
 * @param {ReturnType<typeof observing>} made
 * @returns {unknown[][]}
 */
function batches(made) {
    return bodies(made).map(function (body) {
        const fields = map(body, 'body');

        return [fields['storage'], fields['initiator'], fields['names']];
    });
}

/**
 * The session's remembered entries
 *
 * @param {ReturnType<typeof observing>} made
 * @returns {unknown}
 */
function remembered(made) {
    const text = made.session.items.get(KEY);

    return text === undefined ? undefined : JSON.parse(text);
}

describe('observer part', function () {
    it('sends the unknown names of each storage kind once the page is idle, and leaves the declared ones',
        function () {
            const made = observing({
                cookies: { form_key: 'a', _ga: 'b', _ga_X1: 'c', _tracker: 'd', mage_cookie: 'e' },
                local: { 'mage-cache-storage': '{}', 'ad-cache': '1', 'mage-cache-timeout': '2' },
                session: { 'mage-messages': '[]', 'chat-state': 'open' }
            });
            assert.equal(made.network.requests.length, 0);

            runIdle(made);

            assert.deepEqual(batches(made), [
                ['cookie', '', ['_tracker', 'mage_cookie']],
                ['local_storage', '', ['ad-cache', 'mage-cache-timeout']],
                ['session_storage', '', ['chat-state']]
            ]);
            assert.deepEqual(made.logger.lines, []);
        });

    it('posts each batch as the endpoint takes it: JSON, keepalive, no credentials, an 8 second deadline, '
        + 'the fields an older runtime sent unchanged',
        function () {
            const made = observing({ cookies: { _tracker: 'd' } });
            runIdle(made);

            const sent = made.network.requests[0];
            assert.equal(made.network.requests.length, 1);
            assert.equal(sent?.address, ENDPOINT);
            assert.deepEqual(plain({
                method: sent?.init['method'],
                headers: sent?.init['headers'],
                credentials: sent?.init['credentials'],
                keepalive: sent?.init['keepalive']
            }), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'omit',
                keepalive: true
            });
            assert.deepEqual(JSON.parse(String(sent?.init['body'])), {
                names: ['_tracker'],
                storage: 'cookie',
                path: PATHNAME,
                initiator: '',
                first: true
            });
            assert.ok(sent?.init['signal'] instanceof AbortSignal);
            assert.deepEqual(Array.from(made.network.timers.values()).map(function (timer) {
                return timer.at;
            }).sort(), [5000, 8000]);
        });

    it('never reads a stored value, and sends, keeps and logs no value, no query string and no fragment',
        function () {
            const local = Object.assign(memoryStorage({ 'ad-cache': 'SECRET-local' }), {
                getItem: function () {
                    throw new Error('A value of local storage was read');
                }
            });
            const session = memoryStorage({ 'chat-state': 'SECRET-session' });
            const read = session.getItem;
            /** @type {string[]} */
            const asked = [];
            session.getItem = function (key) {
                asked.push(key);

                return read(key);
            };
            const made = observing({
                cookies: { _tracker: 'SECRET-cookie', _other: 'x=SECRET-cookie=y' },
                localStorage: local,
                sessionStorage: session
            });
            runIdle(made);
            made.network.elapse(5000);
            runIdle(made);

            const everything = JSON.stringify([bodies(made), Array.from(session.items.entries()).filter(function (e) {
                return e[0] === KEY;
            }), made.logger.lines]);
            assert.equal(made.network.requests.length, 3);
            assert.ok(!everything.includes('SECRET'), everything);
            assert.ok(!everything.includes('email') && !everything.includes('token'), everything);
            assert.deepEqual(asked, [KEY, KEY]);
        });

    it('sends no path for a pathname the server would not keep', function () {
        const made = observing({ cookies: { _tracker: 'd' } });
        made.win.location.pathname = '/' + 'a'.repeat(255);
        runIdle(made);

        assert.equal(map(bodies(made)[0], 'body')['path'], '');
    });

    it('reports none of the module\'s own names once the page declares them, as the store does', function () {
        const own = ownNames().filter(function (entry) {
            return entry.declared;
        });
        /** @type {Record<BrowserKind, Record<string, string>>} */
        const held = { cookie: { _tracker: 'a' }, local_storage: {}, session_storage: {} };
        own.forEach(function (entry) {
            held[entry.storage][entry.name] = '[]';
        });
        const made = observing({
            cookies: held.cookie,
            local: held.local_storage,
            session: held.session_storage
        });
        runIdle(made);

        assert.deepEqual(batches(made), [['cookie', '', ['_tracker']]]);
        assert.deepEqual(Array.from(made.session.items.keys()).filter(function (key) {
            return ownNamesIn('session_storage', true).indexOf(key) === -1;
        }), [], 'every key it writes is one of the module\'s declared names');
        assert.equal(made.session.items.has(KEY), true);
    });

    it('sends no name the server could not keep', function () {
        const made = observing({
            local: {
                'ok-name': '1',
                'has space': '1',
                'wild*card': '1',
                'semi;colon': '1',
                'equals=sign': '1',
                'ünïcode': '1',
                ['x'.repeat(128)]: '1',
                ['y'.repeat(129)]: '1'
            }
        });
        runIdle(made);
        made.network.elapse(5000);
        runIdle(made);

        assert.deepEqual(batches(made), [['local_storage', '', ['ok-name', 'x'.repeat(128)]]]);
    });

    it('splits 120 names into three requests of at most 50', function () {
        /** @type {Record<string, string>} */
        const local = {};
        for (let index = 0; index < 120; index++) {
            local['key-' + String(index).padStart(3, '0')] = '1';
        }
        const made = observing({ local: local });
        runIdle(made);

        const sent = batches(made);
        assert.deepEqual(sent.map(function (batch) {
            return [batch[0], Array.isArray(batch[2]) ? batch[2].length : null];
        }), [['local_storage', 50], ['local_storage', 50], ['local_storage', 20]]);
        assert.deepEqual(sent.flatMap(function (batch) {
            return Array.isArray(batch[2]) ? batch[2] : [];
        }), Object.keys(local));
    });
});

describe('observer part, once per session', function () {
    it('remembers what it sends before the request starts', function () {
        /** @type {unknown[]} */
        const memory = [];
        const made = observing({
            cookies: { _tracker: 'd' },
            onFetch: function () {
                memory.push(remembered(made));
            }
        });
        runIdle(made);

        assert.deepEqual(memory, [['cookie _tracker']]);
    });

    it('looks again a few seconds later and sends only the names it has not sent', function () {
        const made = observing({ cookies: { _tracker: 'd' } });
        runIdle(made);
        made.doc.put('_later', 'e');
        made.network.elapse(4999);
        assert.equal(made.idle.length, 0);
        made.network.elapse(1);
        runIdle(made);

        assert.deepEqual(batches(made), [['cookie', '', ['_tracker']], ['cookie', '', ['_later']]]);
    });

    it('sends nothing again on the next page view of the session; the memory is per storage kind', function () {
        const first = observing({ cookies: { _tracker: 'd' } });
        runIdle(first);

        const next = observing({
            cookies: { _tracker: 'd' },
            local: { _tracker: '1' },
            sessionStorage: first.session
        });
        runIdle(next);
        next.reporter.report(['_tracker'], 'cookie', 'cdn.example');
        runIdle(next);

        assert.deepEqual(batches(next), [['local_storage', '', ['_tracker']]]);
        assert.deepEqual(remembered(next), ['cookie _tracker', 'local_storage _tracker']);
        assert.equal(next.crypto.filled, 0);
    });
});

describe('observer part, the sample', function () {
    [
        [0.25, 0x3FFFFFFF, true],
        [0.25, 0x40000000, false],
        [0, 0, false],
        [1, TOP, true],
        [0.1, TOP, false]
    ].forEach(function (row) {
        it('with a sample of ' + row[0] + ' a draw of ' + row[1] + ' puts the session ' + (row[2] ? 'in' : 'out'),
            function () {
                const made = observing({ slice: { sample: row[0] }, draw: Number(row[1]), cookies: { _tracker: 'd' } });
                runIdle(made);

                assert.equal(made.crypto.filled, 1);
                assert.equal(made.network.requests.length, row[2] ? 1 : 0);
                assert.equal(made.session.items.get(KEY), row[2] ? '["cookie _tracker"]' : '0');
                assert.deepEqual(made.logger.lines, []);
            });
    });

    it('keeps a session outside the sample outside, whatever the sample now says, without drawing again',
        function () {
            const made = observing({ slice: { sample: 1 }, session: { [KEY]: '0' }, cookies: { _tracker: 'd' } });
            runIdle(made);
            made.reporter.report(['_px'], 'cookie', 'cdn.example');

            assert.equal(made.crypto.filled, 0);
            assert.equal(made.idle.length, 0);
            made.network.elapse(5000);
            runIdle(made);
            assert.equal(made.network.requests.length, 0);
        });

    it('keeps a session inside the sample inside, even when the sample is now 0', function () {
        const made = observing({ slice: { sample: 0 }, session: { [KEY]: '[]' }, cookies: { _tracker: 'd' } });
        runIdle(made);

        assert.equal(made.crypto.filled, 0);
        assert.deepEqual(batches(made), [['cookie', '', ['_tracker']]]);
    });

    [undefined, null, 0.1, [], {}, { sample: '0.1' }, { sample: 1.5 }, { sample: -0.01 }, { sample: NaN },
        { sample: null }].forEach(function (slice) {
        it('does nothing, and says so once, with the slice ' + JSON.stringify(slice), function () {
            const made = observing({ slice: slice, cookies: { _tracker: 'd' } });
            made.reporter.report(['_px'], 'cookie', 'cdn.example');
            runIdle(made);

            assert.equal(made.idle.length, 0);
            assert.equal(made.network.requests.length, 0);
            assert.equal(made.session.calls, 0);
            assert.equal(made.crypto.filled, 0);
            assert.deepEqual(made.logger.lines, [[
                'warn', 'The observer settings are not a sample from 0 to 1; no storage name is reported', undefined
            ]]);
        });
    });
});

describe('observer part, reports from another part', function () {
    it('only queues when called; at idle it sends each storage kind and initiator in its own request', function () {
        const made = observing();
        runIdle(made);
        made.reporter.report(['_a'], 'cookie', 'cdn.example');
        made.reporter.report(['_b', '_a'], 'cookie', 'cdn.example');
        made.reporter.report(['_a'], 'cookie', 'cdn.example');
        made.reporter.report(['_c'], 'cookie', 'tags.example:8443');
        made.reporter.report(['_ga', '_d'], 'cookie', 'https://tags.example/x.js');
        made.reporter.report(['store'], 'indexed_db', '');

        assert.equal(made.network.requests.length, 0);
        assert.equal(made.idle.length, 1);
        runIdle(made);

        assert.deepEqual(batches(made), [
            ['cookie', 'cdn.example', ['_a', '_b']],
            ['cookie', 'tags.example', ['_c']],
            ['cookie', '', ['_d']],
            ['indexed_db', '', ['store']]
        ]);
    });

    it('sends a name reported and found in the same idle moment once', function () {
        const made = observing({ cookies: { _tracker: 'd' } });
        made.reporter.report(['_tracker'], 'cookie', 'cdn.example');
        runIdle(made);

        assert.deepEqual(batches(made), [['cookie', 'cdn.example', ['_tracker']]]);
    });

    it('throws nothing into its caller when the page cannot schedule, and logs it', function () {
        const made = observing();
        made.state.brokenIdle = true;

        assert.doesNotThrow(function () {
            made.reporter.report(['_a'], 'cookie', '');
        });
        assert.deepEqual(made.logger.lines.map(function (line) {
            return line.slice(0, 2);
        }), [['error', 'Storage names could not be queued']]);
    });

    it('throws nothing into the page when matching fails, and logs it', function () {
        const made = observing({
            cookies: { _tracker: 'd' },
            declared: {
                match: function () {
                    throw new Error('broken matcher');
                }
            }
        });

        assert.doesNotThrow(function () {
            runIdle(made);
        });
        assert.equal(made.network.requests.length, 0);
        assert.deepEqual(made.logger.lines.map(function (line) {
            return line.slice(0, 2);
        }), [['error', 'Storage names could not be reported']]);
    });
});

describe('observer part, one attempt', function () {
    /**
     * @param {(made: ReturnType<typeof observing>) => void} failure
     * @param {string} line
     * @param {Omit<ObservingOptions, 'cookies'>} [options]
     */
    async function failingOnce(failure, line, options = {}) {
        const made = observing({ ...options, cookies: { _tracker: 'd' } });
        runIdle(made);
        failure(made);
        await settle();
        made.network.elapse(10000);
        runIdle(made);
        made.reporter.report(['_tracker'], 'cookie', '');
        runIdle(made);
        await settle();

        assert.equal(made.network.requests.length, options.onFetch === undefined ? 1 : 0);
        assert.equal(made.network.timers.size, 0);
        assert.deepEqual(made.logger.lines, [['warn', line, undefined]]);
    }

    it('swallows a rejected request and does not send it again', async function () {
        await failingOnce(function (made) {
            made.network.requests[0]?.fail(new TypeError('Failed to fetch'));
        }, 'Storage names were not reported (status 0); they are not sent again');
    });

    it('aborts a request at its deadline, swallows it and does not send it again', async function () {
        await failingOnce(function (made) {
            made.network.elapse(8000);
        }, 'Storage names were not reported (status 0); they are not sent again');
    });

    it('does not send again what a throttle refused', async function () {
        await failingOnce(function (made) {
            made.network.requests[0]?.answer(429, '');
        }, 'Storage names were not reported (status 429); they are not sent again');
    });

    it('swallows a fetch that throws at once', async function () {
        await failingOnce(function () {}, 'Storage names were not reported (status 0); they are not sent again', {
            onFetch: function () {
                throw new TypeError('fetch is blocked');
            }
        });
    });

    it('reads no answer beyond its status and logs nothing for an accepted one', async function () {
        const made = observing({ cookies: { _tracker: 'd' } });
        runIdle(made);
        made.network.requests[0]?.answer(200, 'not json');
        await settle();

        assert.deepEqual(made.logger.lines, []);
        assert.deepEqual(Array.from(made.network.timers.values()).map(function (timer) {
            return timer.at;
        }), [5000]);
    });
});

describe('observer part, storage that refuses', function () {
    const UNUSABLE = 'Storage names cannot be remembered in this browser; none is reported';

    /**
     * @param {ReturnType<typeof observing>} made
     * @returns {void}
     */
    function assertSilent(made) {
        runIdle(made);
        made.reporter.report(['_px'], 'cookie', 'cdn.example');
        made.network.elapse(5000);
        runIdle(made);

        assert.equal(made.network.requests.length, 0);
        assert.deepEqual(made.logger.lines.map(function (line) {
            return line.slice(0, 2);
        }), [['warn', UNUSABLE]]);
    }

    it('sends nothing when session storage throws', function () {
        assertSilent(observing({ failingSession: true, cookies: { _tracker: 'd' } }));
    });

    it('sends nothing when session storage cannot even be reached', function () {
        const made = observing({ cookies: { _tracker: 'd' } });
        Object.defineProperty(made.win, 'sessionStorage', {
            get: function () {
                throw new Error('SecurityError: storage is not available');
            }
        });
        assertSilent(made);
    });

    it('sends nothing when what it sent cannot be written', function () {
        const made = observing({ session: { [KEY]: '[]' }, cookies: { _tracker: 'd' } });
        made.session.setItem = function () {
            throw new Error('QuotaExceededError');
        };
        assertSilent(made);
    });

    ['not json', '{"cookie": []}', '["cookie _a", 1]', '1'].forEach(function (text) {
        it('sends nothing, and leaves it, when the memory reads ' + text, function () {
            const made = observing({ session: { [KEY]: text }, cookies: { _tracker: 'd' } });
            assertSilent(made);

            assert.equal(made.session.items.get(KEY), text);
        });
    });

    it('still sends the other kinds when local storage throws', function () {
        const made = observing({
            localStorage: memoryStorage({}, { failing: true }),
            cookies: { _tracker: 'd' }
        });
        runIdle(made);

        assert.deepEqual(batches(made), [['cookie', '', ['_tracker']]]);
        assert.deepEqual(made.logger.lines.map(function (line) {
            return line.slice(0, 2);
        }), [['warn', 'Could not read the names of local_storage']]);
    });
});

describe('observer part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const canonical = map(load('config')['document'], 'document');
    const OBSERVATIONS = map(canonical['endpoints'], 'endpoints')['observations'];
    const COOKIE = String(map(canonical['cookie'], 'cookie')['name']);

    it('reports a cookie a script writes, with the host of that script, once the page is idle', function () {
        const network = fakeNetwork();
        const win = Object.assign(fakeWindow({ idle: true }), network.win);
        Object.assign(win.location, { pathname: '/checkout/cart/' });
        const doc = new FakeDocument({
            now: Date.now(),
            elements: {
                [SETTINGS_ID]: {
                    textContent: JSON.stringify({
                        ...canonical,
                        model: 'opt_in',
                        privacySignal: false,
                        active: REQUIRED_PARTS.concat(['pattern', 'observer', 'guard-cookie']),
                        parts: {
                            pattern: DECLARED,
                            observer: { sample: 1 },
                            'guard-cookie': { mode: 'declared', unknown: 'marketing', own: [] }
                        }
                    })
                }
            }
        });
        runAssembled(assemble(REQUIRED_PARTS.concat(['pattern', 'observer', 'guard-cookie'])), {
            window: win,
            document: doc
        });

        doc.currentScript = { src: 'https://tags.example/tag.js?id=1' };
        Reflect.set(doc, 'cookie', '_tracker=SECRET; path=/');
        Reflect.set(doc, 'cookie', 'form_key=abc; path=/');
        doc.currentScript = null;
        let task = win.idle.shift();
        while (task !== undefined) {
            task();
            task = win.idle.shift();
        }

        assert.equal(network.requests.length, 1);
        assert.equal(network.requests[0]?.address, OBSERVATIONS);
        assert.deepEqual(JSON.parse(String(network.requests[0]?.init['body'])), {
            names: ['_tracker'],
            storage: 'cookie',
            path: '/checkout/cart/',
            initiator: 'tags.example',
            state: 'before',
            first: true
        });
        assert.deepEqual(win.console.lines, []);
    });

    it('says when a name was set from the consent the kernel put in force at boot', function () {
        const network = fakeNetwork();
        const win = Object.assign(fakeWindow({ idle: true, privacySignal: true }), network.win);
        const doc = new FakeDocument({
            now: Date.now(),
            elements: {
                [SETTINGS_ID]: {
                    textContent: JSON.stringify({
                        ...canonical,
                        model: 'opt_in',
                        privacySignal: true,
                        active: REQUIRED_PARTS.concat(['pattern', 'observer']),
                        parts: { pattern: DECLARED.concat([[COOKIE, 'cookie', 'necessary']]), observer: { sample: 1 } }
                    })
                }
            }
        });
        doc.put('_tracker', 'd');
        runAssembled(assemble(REQUIRED_PARTS.concat(['pattern', 'observer'])), { window: win, document: doc });

        let task = win.idle.shift();
        while (task !== undefined) {
            task();
            task = win.idle.shift();
        }

        assert.deepEqual(network.requests.filter(function (request) {
            return request.address === OBSERVATIONS;
        }).map(function (request) {
            const body = map(JSON.parse(String(request.init['body'])), 'body');

            return [body['names'], body['state'], body['first']];
        }), [[['_tracker'], 'refused', true]]);
    });
});

describe('observer part, when the names were set', function () {
    const consent = loadPart('consent')();
    const DECIDED_AT = 1794528000;

    /** @type {Policy} */
    const POLICY = Object.freeze({
        model: 'opt_in',
        revision: 3,
        lifetime: 31536000,
        categories: Object.freeze([
            Object.freeze({ code: 'necessary', essential: true }),
            Object.freeze({ code: 'statistics', essential: false }),
            Object.freeze({ code: 'marketing', essential: false })
        ]),
        grantedBeforeDecision: Object.freeze([])
    });

    /**
     * The consent view a page holds after the decision, or before any when the method is null
     *
     * @param {DecisionMethod | null} method
     * @param {readonly string[]} [chosen]
     * @returns {ConsentView}
     */
    function viewAfter(method, chosen = []) {
        /** @type {ConsentState} */
        let state = consent.decode(null);
        if (method !== null) {
            const result = consent.decide(POLICY, method, chosen, '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90', DECIDED_AT);
            assert.equal(result.ok, true);
            if (result.ok) {
                state = result.state;
            }
        }
        const judgement = consent.judge(POLICY, state, DECIDED_AT, false);

        return Object.freeze({
            ...judgement,
            revision: POLICY.revision,
            signalApplied: method === 'gpc',
            renewal: false
        });
    }

    /**
     * The fields of each request after the page's idle tasks ran
     *
     * @param {ReturnType<typeof observing>} made
     * @returns {unknown[][]}
     */
    function flags(made) {
        return bodies(made).map(function (body) {
            const fields = map(body, 'body');

            return [fields['storage'], fields['state'], fields['first']];
        });
    }

    /** @type {[string, DecisionMethod | null, readonly string[], ObservedState][]} */
    const ROWS = [
        ['no decision', null, [], 'before'],
        ['"Reject all"', 'reject_all', [], 'refused'],
        ['the browser\'s privacy signal', 'gpc', [], 'refused'],
        ['a withdrawal', 'withdraw', [], 'refused'],
        ['an own choice of nothing', 'custom', [], 'refused'],
        ['an own choice of statistics', 'custom', ['statistics'], 'allowed'],
        ['"Accept all"', 'accept_all', [], 'allowed']
    ];
    ROWS.forEach(function (row) {
        it('says ' + row[3] + ' after ' + row[0], function () {
            const view = viewAfter(row[1], row[2]);
            const made = observing({
                cookies: { _tracker: 'd' },
                consent: function () {
                    return view;
                }
            });
            runIdle(made);

            assert.deepEqual(flags(made), [['cookie', row[3], true]]);
        });
    });

    it('leaves the state out while the consent is not known, and keeps every other field', function () {
        const made = observing({ cookies: { _tracker: 'd' } });
        runIdle(made);

        const body = map(bodies(made)[0], 'body');
        assert.deepEqual(Object.keys(body), ['names', 'storage', 'path', 'initiator', 'first']);
        assert.ok(!JSON.stringify(made.network.requests[0]?.init['body']).includes('state'));
    });

    it('gives the names of one look one state, and each look the state in force when it looked', function () {
        /** @type {ConsentView} */
        let view = viewAfter(null);
        /** @type {string[]} */
        const asked = [];
        const made = observing({
            cookies: { _tracker: 'd' },
            local: { 'ad-cache': '1' },
            consent: function () {
                asked.push(view.decided ? 'decided' : 'undecided');

                return view;
            }
        });
        runIdle(made);
        view = viewAfter('accept_all');
        made.doc.put('_later', 'e');
        made.network.elapse(5000);
        runIdle(made);

        assert.deepEqual(flags(made), [
            ['cookie', 'before', true],
            ['local_storage', 'before', false],
            ['cookie', 'allowed', false]
        ]);
        assert.deepEqual(asked, ['undecided', 'decided']);
    });

    it('says a name another part reported was set under the consent in force when it is sent', function () {
        /** @type {ConsentView} */
        let view = viewAfter(null);
        const made = observing({
            consent: function () {
                return view;
            }
        });
        made.reporter.report(['_px'], 'cookie', 'cdn.example');
        view = viewAfter('reject_all');
        runIdle(made);

        assert.deepEqual(flags(made), [['cookie', 'refused', true]]);
    });

    it('marks only the first request of the session first, even when that one is lost', async function () {
        const made = observing({ cookies: { _tracker: 'd' } });
        runIdle(made);
        made.network.requests[0]?.fail(new TypeError('Failed to fetch'));
        await settle();

        const next = observing({ cookies: { _other: 'd' }, sessionStorage: made.session });
        runIdle(next);
        next.reporter.report(['_px'], 'cookie', 'cdn.example');
        runIdle(next);

        assert.deepEqual(flags(made), [['cookie', undefined, true]]);
        assert.deepEqual(flags(next), [['cookie', undefined, false], ['cookie', undefined, false]]);
    });

    it('keeps the session\'s first request for a look that finds nothing to send', function () {
        const made = observing({ cookies: { form_key: 'a' } });
        runIdle(made);
        made.doc.put('_later', 'e');
        made.network.elapse(5000);
        runIdle(made);

        assert.deepEqual(flags(made), [['cookie', undefined, true]]);
    });
});
