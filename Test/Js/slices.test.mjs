/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The slices the server prints, from the shared fixture file Test/_vectors/slices.json, each handed to the part
 * that reads it: no line about malformed settings is logged, and the part behaves as one that read the slice
 * would. The server's tests build the same slices from the same fixture input and compare them with this file.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { FakeDom } from './fakes/dom.mjs';
import { extensionDeps } from './fakes/extension.mjs';
import { consentView } from './fakes/kernel.mjs';
import { fakeKernel } from './fakes/kernel.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { fixedCrypto } from './fakes/crypto.mjs';
import { fakeNetwork } from './fakes/network.mjs';
import { memoryStorage } from './fakes/storage.mjs';
import { loadExtension, loadPart } from './load-part.mjs';
import { bool, int, list, load, map, oneOf, ownNames, plain, records, string, strings } from './vectors.mjs';

const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
const fixture = load('slices');
const canonical = map(load('config')['document'], 'document');

/** @type {readonly BrowserKind[]} */
const BROWSER_KINDS = ['cookie', 'local_storage', 'session_storage'];

/**
 * A name of the pattern entry's resolution list, its kind, and the category whose tracker wins it, or null
 *
 * @typedef {{name: string, kind: BrowserKind, category: string | null}} Resolution
 */

/**
 * The names the fixture says a matcher built from the pattern slice resolves
 *
 * @returns {Resolution[]}
 */
function resolutions() {
    return records(map(fixture['pattern'], 'pattern'), 'resolves').map(function (entry) {
        const category = entry['category'];

        return {
            name: string(entry, 'name'),
            kind: oneOf(entry, 'kind', BROWSER_KINDS),
            category: category === null ? null : string(entry, 'category')
        };
    });
}

/**
 * The pattern entry's slice, exactly as the server prints it
 *
 * @returns {unknown}
 */
function patternSlice() {
    return list(map(fixture['pattern'], 'pattern')['slice'], 'pattern.slice');
}

/**
 * A consent in force that allows the given codes
 *
 * @param {readonly string[]} allowed
 * @returns {ConsentView}
 */
function view(allowed) {
    return Object.freeze({
        decided: true,
        allowed: Object.freeze(allowed.slice()),
        id: '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
        method: 'custom',
        decidedAt: 1794531600,
        revision: 7,
        signalApplied: false,
        renewal: false
    });
}

/**
 * The settings document of the vectors with the given part slices, starting the library, the sweep and the API, as
 * the page prints it
 *
 * @param {Record<string, unknown>} parts
 * @returns {string}
 */
function settingsWith(parts) {
    return JSON.stringify({ ...canonical, active: REQUIRED_PARTS.concat(['pattern', 'sweep', 'api']), parts: parts });
}

/**
 * A part that stands in for the public API and hands the kernel to the test through the window
 */
const KERNEL_PROBE = 'parts[\'api\'] = function (deps) { deps.win.kernel = deps.kernel;\n'
    + '    return { ready: function () {}, changed: function () {} }; };';

/**
 * A part under the sweep's code that writes what the matcher it is handed answers for each name
 *
 * @param {readonly Resolution[]} names
 * @returns {string}
 */
function matcherProbe(names) {
    return 'parts[\'sweep\'] = function (deps) {\n'
        + '    window.events.push(' + JSON.stringify(names.map(function (entry) {
            return [entry.name, entry.kind];
        })) + '.map(function (pair) {\n'
        + '        var winner = deps.declared.match(pair[0], pair[1]);\n'
        + '        return winner === null ? null : winner[2];\n'
        + '    }));\n'
        + '    return { sweep: function () {} }; };';
}

/**
 * Submits a decision through the kernel the probe handed over
 *
 * @param {ReturnType<typeof fakeWindow>} win
 * @param {DecisionMethod} method
 * @returns {void}
 */
function submit(win, method) {
    /** @type {unknown} */
    const kernel = Reflect.get(win, 'kernel');
    assert.equal(typeof kernel, 'object');
    Reflect.apply(Reflect.get(Object(kernel), 'submit'), undefined, [{ method: method, chosen: [] }]);
}

describe('the gates slice of the shared fixture', function () {
    const slice = strings(map(fixture['gates'], 'gates'), 'slice');

    it('is a list of the policy\'s category codes that the gates part reads without a complaint', function () {
        const dom = new FakeDom();
        dom.body.append(...slice.map(function (code) {
            return dom.element('script', { id: code, type: 'text/plain', 'data-consent-category': code });
        }), dom.element('script', { id: 'unlisted', type: 'text/plain', 'data-consent-category': 'unlisted' }));
        const logger = recordingLogger();
        const gates = loadPart('gates')({
            doc: dom,
            win: dom.observerWindow(),
            logger: logger,
            slice: slice,
            ui: { embed: function () {} }
        });

        assert.deepEqual(logger.lines, []);

        gates.apply(view(slice.concat(['unlisted'])));

        assert.deepEqual(dom.inserted.map(function (entry) {
            return entry.attributes['id'];
        }), slice);
        assert.deepEqual(logger.lines.map(function (line) {
            return [line[0], line[1]];
        }), [['warn', 'Gated markup names category "unlisted", which the policy does not hold']]);
    });
});

describe('the guard-script and rule slices of the shared fixture', function () {
    const guard = map(fixture['guard-script'], 'guard-script');
    const codes = strings(map(fixture['gates'], 'gates'), 'slice');

    /**
     * An element the fixture says a page creates, and what the guard makes of it
     *
     * @typedef {{element: 'script' | 'iframe', address: string, category: string | null, label: string}} Hold
     */

    /** @type {Hold[]} */
    const holds = records(guard, 'holds').map(function (entry) {
        const category = entry['category'];

        return {
            element: oneOf(entry, 'element', /** @type {const} */ (['script', 'iframe'])),
            address: string(entry, 'address'),
            category: category === null ? null : string(entry, 'category'),
            label: string(entry, 'label')
        };
    });

    it('prints no rule slice: the library\'s slice is empty', function () {
        assert.deepEqual(list(map(fixture['rule'], 'rule')['slice'], 'rule.slice'), []);
    });

    /**
     * The real runtime with the gates, the library and the guard, its guard slice the fixture's, on a page at the path
     *
     * @param {string} pathname
     */
    function page(pathname) {
        const settings = JSON.stringify({
            ...canonical,
            model: 'opt_in',
            privacySignal: false,
            active: REQUIRED_PARTS.concat(['rule', 'gates', 'guard-script']),
            parts: { gates: codes, 'guard-script': map(guard['slice'], 'guard-script.slice') }
        });
        const dom = new FakeDom({ now: Date.now(), elements: { [SETTINGS_ID]: { textContent: settings } } });
        const win = Object.assign(fakeWindow({ pathname: pathname }), dom.observerWindow());
        runAssembled(assemble(REQUIRED_PARTS.concat(['rule', 'gates', 'guard-script'])), {
            window: win,
            document: dom
        });

        return { dom: dom, win: win };
    }

    it('is read by the real guard, which holds back nothing on the fixture\'s never-block page', function () {
        const made = page(string(guard, 'skipped'));

        assert.equal(Object.prototype.hasOwnProperty.call(made.dom, 'createElement'), false);
        holds.forEach(function (hold) {
            const element = made.dom.createElement(hold.element);
            element.src = hold.address;

            assert.equal(element.hasAttribute('data-consent-category'), false, hold.element + ' ' + hold.address);
            assert.equal(element.getAttribute('src'), hold.address);
        });
        assert.deepEqual(made.win.console.lines.filter(function (line) {
            return line[0] !== 'info';
        }), []);
    });

    it('is read by the real guard, which builds its rules through the real library and holds back what they name',
        function () {
            const made = page('/de/catalog/product/view');
            const dom = made.dom;
            const win = made.win;

            holds.forEach(function (hold) {
                const element = dom.createElement(hold.element);
                element.src = hold.address;
                const held = hold.category === null
                    ? null
                    : {
                        category: hold.category,
                        type: hold.element === 'script' ? 'text/plain' : null,
                        src: hold.element === 'script' ? hold.address : null,
                        source: hold.element === 'iframe' ? hold.address : null,
                        label: hold.label === '' ? null : hold.label
                    };

                assert.deepEqual(element.hasAttribute('data-consent-category') ? {
                    category: element.getAttribute('data-consent-category'),
                    type: element.getAttribute('type'),
                    src: element.getAttribute('src'),
                    source: element.getAttribute('data-consent-src'),
                    label: element.getAttribute('data-consent-label')
                } : null, held, hold.element + ' ' + hold.address);
                if (held === null) {
                    assert.equal(element.getAttribute('src'), hold.address);
                }
            });
            assert.deepEqual(win.console.lines, []);
        });
});

describe('the pattern slice of the shared fixture', function () {
    const names = resolutions();

    it('gives every part that asks a matcher that resolves the fixture\'s names', function () {
        const win = fakeWindow();
        const doc = new FakeDocument({
            now: Date.now(),
            elements: { [SETTINGS_ID]: { textContent: settingsWith({ pattern: patternSlice() }) } }
        });
        runAssembled(assemble(REQUIRED_PARTS.concat(['pattern']), [matcherProbe(names)]), {
            window: win,
            document: doc
        });

        assert.deepEqual(plain(win.events), [names.map(function (entry) {
            return entry.category;
        })]);
        assert.deepEqual(win.console.lines, []);
    });

    it('lets the real sweep remove exactly what the withdrawn categories declare', function () {
        const win = fakeWindow();
        const doc = new FakeDocument({
            now: Date.now(),
            elements: { [SETTINGS_ID]: { textContent: settingsWith({ pattern: patternSlice() }) } }
        });
        /** @type {Readonly<Record<BrowserKind, (name: string) => void>>} */
        const stores = {
            cookie: function (name) {
                doc.put(name, '1');
            },
            local_storage: function (name) {
                win.localStorage.setItem(name, '1');
            },
            session_storage: function (name) {
                win.sessionStorage.setItem(name, '1');
            }
        };
        names.forEach(function (entry) {
            stores[entry.kind](entry.name);
        });
        runAssembled(assemble(REQUIRED_PARTS.concat(['pattern', 'sweep']), [KERNEL_PROBE]), {
            window: win,
            document: doc
        });

        submit(win, 'accept_all');
        submit(win, 'reject_all');

        const withdrawn = ['preferences', 'statistics', 'marketing'];
        const kept = names.filter(function (entry) {
            return entry.category === null || withdrawn.indexOf(entry.category) === -1;
        }).map(function (entry) {
            return entry.kind + ':' + entry.name;
        });
        const left = Array.from(doc.jar.values()).map(function (cookie) {
            return 'cookie:' + cookie.name;
        }).filter(function (cookie) {
            return cookie !== 'cookie:hryvinskyi_cookie_consent';
        }).concat(Array.from(win.localStorage.items.keys()).map(function (key) {
            return 'local_storage:' + key;
        }), Array.from(win.sessionStorage.items.keys()).map(function (key) {
            return 'session_storage:' + key;
        }));

        assert.deepEqual(left.sort(), kept.sort());
        assert.deepEqual(win.console.lines, []);
    });
});

describe('the native slice of the shared fixture', function () {
    const slice = map(map(fixture['native'], 'native')['slice'], 'native.slice');
    const required = strings(slice, 'required');
    const name = string(slice, 'name');
    const attributes = '; Path=' + string(slice, 'path') + '; Domain=' + string(slice, 'domain')
        + (bool(slice, 'secure') ? '; Secure' : '') + '; SameSite=' + string(slice, 'sameSite');
    const flag = encodeURIComponent(JSON.stringify({ [String(int(slice, 'websiteId'))]: 1 }));

    /**
     * The part started over a fresh document, with the slice as its settings
     *
     * @returns {ReturnType<typeof extensionDeps> & {doc: FakeDocument}}
     */
    function started() {
        const doc = new FakeDocument();
        const made = extensionDeps({ settings: slice, doc: doc });
        loadExtension('signal-native')(made.deps);

        return { ...made, doc: doc };
    }

    /**
     * @param {ReturnType<typeof started>} made
     * @param {readonly string[]} allowed
     * @returns {void}
     */
    function update(made, allowed) {
        const signal = made.registered[0];
        assert.ok(signal !== undefined);
        signal.onUpdate(consentView(allowed));
    }

    it('is a slice the native part reads without a complaint, and registers its signal', function () {
        const made = started();

        assert.deepEqual(made.registered.map(function (signal) {
            return signal.code;
        }), ['native']);
        assert.deepEqual(made.logger.lines, []);
    });

    it('sets the website\'s key with the fixture\'s attributes when every required category is allowed', function () {
        const made = started();
        update(made, ['necessary'].concat(required));

        assert.deepEqual(made.doc.writes, [
            name + '=' + flag + '; Max-Age=' + String(int(slice, 'lifetime')) + attributes
        ]);
    });

    it('sets nothing when one required category is refused', function () {
        const made = started();
        update(made, ['necessary'].concat(required.slice(1)));

        assert.deepEqual(made.doc.writes, []);
        assert.deepEqual(made.logger.lines, []);
    });

    it('removes the cookie with the fixture\'s attributes when consent is withdrawn', function () {
        const made = started();
        update(made, ['necessary'].concat(required));
        update(made, ['necessary']);

        assert.equal(made.doc.writes[1], name + '=; Max-Age=0' + attributes);
        assert.equal(made.doc.cookie, '');
    });
});

describe('the observer slice of the shared fixture', function () {
    const slice = map(map(fixture['observer'], 'observer')['slice'], 'observer.slice');
    const share = slice['sample'];
    /**
     * What every store declares however little else it does: the module's own names
     *
     * @type {readonly DeclaredTracker[]}
     */
    const OWN_DECLARED = Object.freeze(ownNames().filter(function (own) {
        return own.declared;
    }).map(function (own) {
        return /** @type {DeclaredTracker} */ ([own.name, own.storage, 'necessary']);
    }));

    /**
     * The real observer part handed the fixture's slice, in a page holding one undeclared cookie, in a session
     * whose 32-bit draw is the given one; the page's idle tasks have run
     *
     * @param {number} draw
     */
    function observed(draw) {
        const network = fakeNetwork();
        const doc = new FakeDocument();
        doc.put('_undeclared_tracker', '1');
        /** @type {(() => void)[]} */
        const idle = [];
        const logger = recordingLogger();
        loadPart('observer')({
            win: Object.assign(network.win, {
                localStorage: memoryStorage(),
                sessionStorage: memoryStorage(),
                crypto: fixedCrypto({ bytes: [draw] }),
                location: { pathname: '/', search: '', hash: '', href: 'https://shop.example/' }
            }),
            doc: doc,
            logger: logger,
            page: {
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
                    idle.push(task);
                }
            },
            declared: loadPart('pattern')().matcher(OWN_DECLARED),
            endpoint: 'https://shop.example/rest/default/V1/cookie-consent/observations',
            slice: slice,
            consent: function () {
                return null;
            }
        });
        let task = idle.shift();
        while (task !== undefined) {
            task();
            task = idle.shift();
        }

        return { requests: network.requests, lines: logger.lines };
    }

    it('is a share the observer part reads without a complaint: a session drawn below it reports', function () {
        assert.equal(typeof share, 'number');
        const made = observed(Math.ceil(Number(share) * 0x100000000) - 1);

        assert.deepEqual(made.lines, []);
        assert.equal(made.requests.length, 1);
        assert.deepEqual(JSON.parse(String(made.requests[0]?.init['body'])), {
            names: ['_undeclared_tracker'],
            storage: 'cookie',
            path: '/',
            initiator: '',
            first: true
        });
    });

    it('lets a session drawn at the share or above it send nothing', function () {
        const made = observed(Math.ceil(Number(share) * 0x100000000));

        assert.deepEqual(made.lines, []);
        assert.equal(made.requests.length, 0);
    });
});

describe('the guard-cookie slice of the shared fixture', function () {
    const entry = map(fixture['guard-cookie'], 'guard-cookie');
    const slice = map(entry['slice'], 'guard-cookie.slice');
    /** @type {readonly DeclaredTracker[]} */
    const NOTHING_DECLARED = Object.freeze([]);

    /**
     * A write the fixture lists: an undeclared cookie, the categories the consent allows, and whether it is written
     *
     * @typedef {{name: string, allowed: string[], written: boolean}} GuardedWrite
     */

    /** @type {GuardedWrite[]} */
    const writes = records(entry, 'writes').map(function (write) {
        return { name: string(write, 'name'), allowed: strings(write, 'allowed'), written: bool(write, 'written') };
    });

    /**
     * The real guard part handed the fixture's slice, over a fresh document, under a consent that allows the codes
     *
     * @param {readonly string[]} allowed
     */
    function guarded(allowed) {
        const now = Date.UTC(2026, 10, 13, 12);
        const doc = new FakeDocument({ now: now });
        const logger = recordingLogger();
        /** @type {unknown[]} */
        const reports = [];
        loadPart('guard-cookie')({
            doc: doc,
            win: {
                performance: {
                    timeOrigin: now,
                    now: function () {
                        return 0;
                    }
                }
            },
            logger: logger,
            kernel: fakeKernel({ view: consentView(allowed) }),
            declared: loadPart('pattern')().matcher(NOTHING_DECLARED),
            slice: slice,
            report: function (names, kind, initiator) {
                reports.push(plain([names, kind, initiator]));
            }
        });

        return { doc: doc, lines: logger.lines, reports: reports };
    }

    it('is a slice the guard part reads without a complaint: a mode and a category', function () {
        assert.equal(string(slice, 'mode'), 'strict');
        assert.notEqual(string(slice, 'unknown'), '');
        assert.deepEqual(guarded(['necessary']).lines, []);
    });

    it('treats an undeclared cookie as the slice\'s category: written exactly when the consent allows it', function () {
        assert.ok(writes.length > 0);
        writes.forEach(function (write) {
            const made = guarded(write.allowed);
            Reflect.set(made.doc, 'cookie', write.name + '=1; path=/');

            assert.deepEqual(made.doc.writes, write.written ? [write.name + '=1; path=/'] : [], write.allowed.join());
            assert.deepEqual(made.reports, [[[write.name], 'cookie', '']]);
            assert.deepEqual(made.lines, []);
        });
    });
});
