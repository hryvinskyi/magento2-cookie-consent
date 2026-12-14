/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The public API part, loaded through the isolating loader over a kernel that records its calls: the global and
 * its members, untrusted arguments, change listeners, the document events and the delegated click actions. The
 * last group runs it inside the assembled runtime, where the real kernel decides.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { EventDom } from './fakes/events.mjs';
import { consentView, fakeKernel } from './fakes/kernel.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';
import { load, map, plain } from './vectors.mjs';

const NAME = 'hryvinskyiCookieConsent';
const READY = 'hryvinskyi-cookie-consent:ready';
const CHANGED = 'hryvinskyi-cookie-consent:changed';

/** @type {Policy} */
const POLICY = Object.freeze({
    model: 'opt_in',
    revision: 7,
    lifetime: 31536000,
    categories: Object.freeze([
        Object.freeze({ code: 'necessary', essential: true }),
        Object.freeze({ code: 'statistics', essential: false }),
        Object.freeze({ code: 'marketing', essential: false })
    ]),
    grantedBeforeDecision: Object.freeze([])
});

/**
 * The API part over a fake kernel, a recording UI loader and a page with events
 *
 * @param {{view?: ConsentView, refuse?: DecisionRefusal, taken?: unknown, policy?: Policy}} [options]
 */
function apiOver(options = {}) {
    const dom = new EventDom();
    const win = Object.assign(fakeWindow(), dom.eventWindow());
    if (options.taken !== undefined) {
        Reflect.set(win, NAME, options.taken);
    }
    const kernel = fakeKernel({
        ...(options.view === undefined ? {} : { view: options.view }),
        ...(options.refuse === undefined ? {} : { refuse: options.refuse })
    });
    const logger = recordingLogger();
    /** @type {string[]} */
    const asked = [];
    const publisher = loadPart('api')({
        win: win,
        doc: dom,
        logger: logger,
        kernel: kernel,
        policy: options.policy ?? POLICY,
        sources: loadPart('consent')(),
        ui: {
            preferences: function (cause) {
                asked.push('preferences ' + cause);
            }
        }
    });

    return { dom: dom, win: win, kernel: kernel, logger: logger, asked: asked, publisher: publisher };
}

/**
 * @param {unknown} value
 * @returns {value is CookieConsentApi}
 */
function isApi(value) {
    return typeof value === 'object' && value !== null && Reflect.get(value, 'version') === '1';
}

/**
 * The installed global
 *
 * @param {object} win
 * @returns {CookieConsentApi}
 */
function globalOf(win) {
    /** @type {unknown} */
    const api = Reflect.get(win, NAME);
    if (!isApi(api)) {
        throw new Error('The global is not installed');
    }

    return api;
}

/**
 * The decisions the kernel was asked to make
 *
 * @param {ReturnType<typeof fakeKernel>} kernel
 * @returns {unknown[]}
 */
function submitted(kernel) {
    return kernel.calls.filter(function (call) {
        return call[0] === 'submit';
    }).map(function (call) {
        return call[1];
    });
}

describe('api part: the global', function () {
    it('installs exactly one global, with the published members and nothing else', function () {
        const before = Object.keys(Object.assign(fakeWindow(), new EventDom().eventWindow()));
        const made = apiOver();
        const api = globalOf(made.win);

        assert.deepEqual(Object.keys(made.win).filter(function (key) {
            return before.indexOf(key) === -1;
        }), [NAME]);
        assert.deepEqual(Object.keys(api).sort(), [
            'acceptAll', 'allow', 'allows', 'categories', 'choose', 'get', 'grantedBeforeDecision', 'onChange',
            'openPreferences', 'rejectAll', 'version', 'withdraw'
        ]);
        assert.equal(api.version, '1');
        Object.keys(api).filter(function (key) {
            return key !== 'version';
        }).forEach(function (key) {
            assert.equal(typeof Reflect.get(api, key), 'function', key);
        });
        assert.deepEqual(made.kernel.calls, []);
        assert.deepEqual(made.logger.lines, []);
    });

    it('is frozen, and the window keeps it', function () {
        const made = apiOver();
        const api = globalOf(made.win);

        assert.equal(Object.isFrozen(api), true);
        assert.equal(Reflect.set(api, 'version', '2'), false);
        assert.equal(Reflect.set(api, 'acceptAll', function () {}), false);
        assert.equal(Reflect.set(api, 'kernel', {}), false);
        assert.equal(Reflect.deleteProperty(api, 'get'), false);
        assert.equal(Reflect.set(made.win, NAME, {}), false);
        assert.equal(globalOf(made.win), api);
    });

    it('logs and leaves alone a name another script took, and still publishes', function () {
        const theirs = Object.freeze({ theirs: true });
        const made = apiOver({ taken: theirs });

        assert.equal(Reflect.get(made.win, NAME), theirs);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'error');
        made.publisher.ready(consentView(['necessary']));
        assert.deepEqual(made.dom.dispatched.map(function (event) {
            return event.type;
        }), [READY]);
    });

    it('answers a new frozen copy of the consent in force on every get()', function () {
        const view = consentView(['necessary', 'statistics']);
        const made = apiOver({ view: view });
        const api = globalOf(made.win);
        const first = api.get();
        const second = api.get();

        assert.notEqual(first, second);
        assert.notEqual(first, view);
        assert.equal(Object.isFrozen(first), true);
        assert.equal(Object.isFrozen(first.allowed), true);
        assert.deepEqual(plain(first), plain(view));
        assert.deepEqual(Object.keys(first).sort(), [
            'allowed', 'decided', 'decidedAt', 'id', 'method', 'renewal', 'revision', 'signalApplied'
        ]);
    });

    it('answers allows() from the kernel, and false for what is not a string without asking it', function () {
        const made = apiOver({ view: consentView(['necessary', 'statistics']) });
        const api = globalOf(made.win);

        assert.equal(api.allows('statistics'), true);
        assert.equal(api.allows('marketing'), false);
        assert.equal(Reflect.apply(api.allows, undefined, [null]), false);
        assert.equal(Reflect.apply(api.allows, undefined, [['statistics']]), false);
        assert.deepEqual(made.kernel.calls, [['allows', 'statistics'], ['allows', 'marketing']]);
    });

    it('lists the store\'s categories in its order, frozen', function () {
        const api = globalOf(apiOver().win);
        const categories = api.categories();

        assert.deepEqual(plain(categories), [
            { code: 'necessary', essential: true },
            { code: 'statistics', essential: false },
            { code: 'marketing', essential: false }
        ]);
        assert.equal(Object.isFrozen(categories), true);
        assert.equal(categories.every(Object.isFrozen), true);
    });

    it('answers the categories the store grants before a choice', function () {
        const api = globalOf(apiOver({
            policy: Object.freeze({ ...POLICY, grantedBeforeDecision: Object.freeze(['statistics']) })
        }).win);

        assert.deepEqual(plain(api.grantedBeforeDecision()), ['statistics']);
    });

    it('asks the UI loader for the preferences', function () {
        const made = apiOver();
        globalOf(made.win).openPreferences();

        assert.deepEqual(made.asked, ['preferences open']);
        assert.deepEqual(made.kernel.calls, []);
    });
});

describe('api part: decisions', function () {
    [
        ['acceptAll', 'accept_all'],
        ['rejectAll', 'reject_all'],
        ['withdraw', 'withdraw']
    ].forEach(function (pair) {
        it(pair[0] + '() submits ' + pair[1] + ' and answers ok', function () {
            const made = apiOver();
            const result = Reflect.apply(Reflect.get(globalOf(made.win), pair[0] ?? ''), undefined, []);

            assert.deepEqual(submitted(made.kernel), [{ method: pair[1], chosen: [], source: 'api' }]);
            assert.deepEqual(plain(result), { ok: true });
            assert.equal(Object.isFrozen(result), true);
        });
    });

    it('choose() submits a custom decision with exactly the codes given', function () {
        const made = apiOver();
        const api = globalOf(made.win);

        assert.deepEqual(plain(api.choose(['statistics'])), { ok: true });
        assert.deepEqual(plain(api.choose([])), { ok: true });
        assert.deepEqual(submitted(made.kernel), [
            { method: 'custom', chosen: ['statistics'], source: 'api' },
            { method: 'custom', chosen: [], source: 'api' }
        ]);
    });

    it('choose() hands the kernel a copy, not the caller\'s array', function () {
        const made = apiOver();
        const codes = ['statistics'];
        /** @type {unknown[]} */
        const seen = [];
        made.kernel.submit = function (decision) {
            seen.push(decision.chosen);

            return Object.freeze({ ok: true, consent: made.kernel.state.view });
        };
        globalOf(made.win).choose(codes);

        assert.equal(seen.length, 1);
        assert.notEqual(seen[0], codes);
    });

    it('allow() adds one category to what is allowed now', function () {
        const made = apiOver({ view: consentView(['necessary', 'statistics']) });

        assert.deepEqual(plain(globalOf(made.win).allow('marketing')), { ok: true });
        assert.deepEqual(submitted(made.kernel), [
            { method: 'custom', chosen: ['necessary', 'statistics', 'marketing'], source: 'api' }
        ]);
    });

    it('answers the reason of a refused decision', function () {
        const made = apiOver({ refuse: 'unknown_code' });
        const result = globalOf(made.win).choose(['ads']);

        assert.deepEqual(plain(result), { ok: false, reason: 'unknown_code' });
        assert.equal(Object.isFrozen(result), true);
        assert.deepEqual(Object.keys(result).sort(), ['ok', 'reason']);
    });

    [
        ['choose', 'x'],
        ['choose', [1]],
        ['choose', ['statistics', null]],
        ['choose', null],
        ['choose', undefined],
        ['choose', { 0: 'statistics', length: 1 }],
        ['allow', null],
        ['allow', 5],
        ['allow', ['marketing']]
    ].forEach(function (pair) {
        it(String(pair[0]) + '(' + JSON.stringify(pair[1]) + ') is an invalid code and never reaches the kernel',
            function () {
                const made = apiOver();
                const result = Reflect.apply(Reflect.get(globalOf(made.win), String(pair[0])), undefined, [pair[1]]);

                assert.deepEqual(plain(result), { ok: false, reason: 'invalid_code' });
                assert.deepEqual(made.kernel.calls, []);
            });
    });
});

describe('api part: change listeners', function () {
    it('calls a listener at once, again on a change, and not after it unsubscribed', function () {
        const made = apiOver({ view: consentView(['necessary']) });
        /** @type {ConsentView[]} */
        const told = [];
        const unsubscribe = globalOf(made.win).onChange(function (consent) {
            told.push(consent);
        });
        made.publisher.changed(consentView(['necessary', 'statistics']));
        unsubscribe();
        made.publisher.changed(consentView(['necessary', 'marketing']));

        assert.deepEqual(plain(told.map(function (consent) {
            return consent.allowed;
        })), [['necessary'], ['necessary', 'statistics']]);
        assert.equal(told.every(Object.isFrozen), true);
    });

    it('does not call listeners when the consent is ready', function () {
        const made = apiOver();
        let calls = 0;
        globalOf(made.win).onChange(function () {
            calls++;
        });
        made.publisher.ready(consentView(['necessary']));

        assert.equal(calls, 1);
    });

    it('logs a listener that throws and still calls the next one', function () {
        const made = apiOver();
        const api = globalOf(made.win);
        /** @type {string[]} */
        const told = [];
        api.onChange(function () {
            throw new Error('broken listener');
        });
        api.onChange(function (consent) {
            told.push(consent.allowed.join());
        });
        made.publisher.changed(consentView(['necessary', 'statistics']));

        assert.deepEqual(told, ['necessary', 'necessary,statistics']);
        assert.equal(made.logger.lines.length, 2);
        assert.deepEqual(made.logger.lines.map(function (line) {
            return line[0];
        }), ['error', 'error']);
        assert.deepEqual(made.dom.dispatched.map(function (event) {
            return event.type;
        }), [CHANGED]);
    });

    it('unsubscribes one subscription of a listener given twice', function () {
        const made = apiOver();
        const api = globalOf(made.win);
        let calls = 0;
        const listener = function () {
            calls++;
        };
        api.onChange(listener);
        const unsubscribe = api.onChange(listener);
        unsubscribe();
        made.publisher.changed(consentView(['necessary']));

        assert.equal(calls, 3);
    });

    [null, 'listener', { handleEvent: function () {} }].forEach(function (value) {
        it('ignores ' + JSON.stringify(value) + ' and answers an unsubscribe that does nothing', function () {
            const made = apiOver();
            const unsubscribe = Reflect.apply(globalOf(made.win).onChange, undefined, [value]);

            assert.equal(typeof unsubscribe, 'function');
            assert.doesNotThrow(function () {
                Reflect.apply(unsubscribe, undefined, []);
            });
            made.publisher.changed(consentView(['necessary']));
            assert.deepEqual(made.logger.lines, []);
        });
    });
});

describe('api part: document events', function () {
    it('dispatches ready once with the consent as a frozen plain detail', function () {
        const view = consentView(['necessary'], false);
        const made = apiOver({ view: view });
        made.publisher.ready(view);

        assert.equal(made.dom.dispatched.length, 1);
        const event = made.dom.dispatched[0];
        assert.equal(event?.type, READY);
        assert.notEqual(event?.detail, view);
        assert.equal(Object.isFrozen(event?.detail), true);
        assert.deepEqual(JSON.parse(JSON.stringify(event?.detail)), plain(view));
        assert.deepEqual(structuredClone(event?.detail), plain(view));
    });

    it('dispatches changed on each change, after the listeners, with the object they were given', function () {
        const made = apiOver();
        /** @type {[number, ConsentView][]} */
        const told = [];
        globalOf(made.win).onChange(function (consent) {
            told.push([made.dom.dispatched.length, consent]);
        });
        made.publisher.changed(consentView(['necessary', 'statistics']));
        made.publisher.changed(consentView(['necessary']));

        assert.deepEqual(made.dom.dispatched.map(function (event) {
            return event.type;
        }), [CHANGED, CHANGED]);
        assert.deepEqual(told.map(function (pair) {
            return pair[0];
        }), [0, 0, 1]);
        assert.equal(made.dom.dispatched[0]?.detail, told[1]?.[1]);
        assert.equal(made.dom.dispatched[1]?.detail, told[2]?.[1]);
        assert.deepEqual(plain(made.dom.dispatched[1]?.detail), plain(consentView(['necessary'])));
    });
});

describe('api part: delegated actions', function () {
    /**
     * A marked element with a child, placed in the page; answers the child
     *
     * @param {EventDom} dom
     * @param {Record<string, string>} attributes
     */
    function markedChild(dom, attributes) {
        const child = dom.element('span');
        dom.body.append(dom.element('div').append(dom.element('button', attributes).append(child)));

        return child;
    }

    [
        ['accept-all', [{ method: 'accept_all', chosen: [], source: 'api' }], []],
        ['reject-all', [{ method: 'reject_all', chosen: [], source: 'api' }], []],
        ['withdraw', [{ method: 'withdraw', chosen: [], source: 'api' }], []],
        ['preferences', [], ['preferences open']]
    ].forEach(function (row) {
        it('does ' + String(row[0]) + ' for a click inside the marked element and prevents its default', function () {
            const made = apiOver();
            const event = made.dom.click(markedChild(made.dom, { 'data-consent-action': String(row[0]) }));

            assert.deepEqual(submitted(made.kernel), row[1]);
            assert.deepEqual(made.asked, row[2]);
            assert.equal(event.defaultPrevented, true);
        });
    });

    it('allows the category named on the marked element', function () {
        const made = apiOver({ view: consentView(['necessary']) });
        const event = made.dom.click(markedChild(made.dom, {
            'data-consent-action': 'allow',
            'data-consent-category': 'marketing'
        }));

        assert.deepEqual(submitted(made.kernel), [
            { method: 'custom', chosen: ['necessary', 'marketing'], source: 'api' }
        ]);
        assert.equal(event.defaultPrevented, true);
    });

    it('does nothing for allow without a category', function () {
        const made = apiOver();
        made.dom.click(markedChild(made.dom, { 'data-consent-action': 'allow' }));

        assert.deepEqual(made.kernel.calls, []);
    });

    it('acts on the closest marked element', function () {
        const made = apiOver();
        const child = made.dom.element('span');
        made.dom.body.append(made.dom.element('div', { 'data-consent-action': 'accept-all' }).append(
            made.dom.element('button', { 'data-consent-action': 'reject-all' }).append(child)
        ));
        made.dom.click(child);

        assert.deepEqual(submitted(made.kernel), [{ method: 'reject_all', chosen: [], source: 'api' }]);
    });

    ['explode', 'toString', 'constructor', '__proto__', ''].forEach(function (action) {
        it('ignores the unknown action "' + action + '" and keeps the default', function () {
            const made = apiOver();
            const event = made.dom.click(markedChild(made.dom, { 'data-consent-action': action }));

            assert.deepEqual(made.kernel.calls, []);
            assert.deepEqual(made.asked, []);
            assert.equal(event.defaultPrevented, false);
            assert.deepEqual(made.logger.lines, []);
        });
    });

    it('ignores a click elsewhere, and one whose target is not an element', function () {
        const made = apiOver();
        markedChild(made.dom, { 'data-consent-action': 'accept-all' });
        const events = [
            made.dom.click(made.dom.body),
            made.dom.click(null),
            made.dom.click({ nodeType: 3 }),
            made.dom.click(made.dom)
        ];

        assert.deepEqual(made.kernel.calls, []);
        assert.deepEqual(events.map(function (event) {
            return event.defaultPrevented;
        }), [false, false, false, false]);
    });
});

describe('api part: where a decision was made', function () {
    /** @type {[string, unknown[]][]} */
    const CALLS = [
        ['acceptAll', []],
        ['rejectAll', []],
        ['withdraw', []],
        ['choose', [['statistics']]],
        ['allow', ['marketing']]
    ];
    const SOURCES = ['banner', 'preferences', 'declaration', 'embed', 'signal', 'api'];

    CALLS.forEach(function (call) {
        it(call[0] + '() carries each source it is given', function () {
            const made = apiOver();
            const member = Reflect.get(globalOf(made.win), call[0]);
            SOURCES.forEach(function (source) {
                Reflect.apply(member, undefined, call[1].concat([{ source: source }]));
            });

            assert.deepEqual(submitted(made.kernel).map(function (decision) {
                return map(decision, 'decision')['source'];
            }), SOURCES);
        });

        it(call[0] + '() counts a missing or unknown source as api', function () {
            const made = apiOver();
            const member = Reflect.get(globalOf(made.win), call[0]);
            [
                [],
                [undefined],
                [null],
                ['banner'],
                [{}],
                [{ source: 'footer' }],
                [{ source: 'Banner' }],
                [{ source: ['banner'] }],
                [Object.create({ source: 'toString' })]
            ].forEach(function (context) {
                Reflect.apply(member, undefined, call[1].concat(context));
            });

            assert.deepEqual(submitted(made.kernel).map(function (decision) {
                return map(decision, 'decision')['source'];
            }), Array(9).fill('api'));
            assert.deepEqual(made.logger.lines, []);
        });
    });

    it('reads a source a context inherits like any other field', function () {
        const made = apiOver();
        globalOf(made.win).acceptAll(Object.create({ source: 'embed' }));

        assert.deepEqual(submitted(made.kernel), [{ method: 'accept_all', chosen: [], source: 'embed' }]);
    });

    /**
     * A page whose marked button sits inside the given wrapper attributes, the button carrying its own; answers
     * the button's child
     *
     * @param {EventDom} dom
     * @param {Record<string, string>} outer
     * @param {Record<string, string>} button
     */
    function nested(dom, outer, button) {
        const child = dom.element('span');
        dom.body.append(dom.element('section', outer).append(
            dom.element('div').append(dom.element('button', button).append(child))
        ));

        return child;
    }

    [
        ['accept-all', 'banner', { method: 'accept_all', chosen: [] }],
        ['reject-all', 'banner', { method: 'reject_all', chosen: [] }],
        ['withdraw', 'declaration', { method: 'withdraw', chosen: [] }],
        ['allow', 'embed', { method: 'custom', chosen: ['necessary', 'marketing'] }]
    ].forEach(function (row) {
        it('takes the source of ' + String(row[0]) + ' from the clicked action itself', function () {
            const made = apiOver({ view: consentView(['necessary']) });
            made.dom.click(nested(made.dom, { 'data-consent-source': 'preferences' }, {
                'data-consent-action': String(row[0]),
                'data-consent-source': String(row[1]),
                'data-consent-category': 'marketing'
            }));

            assert.deepEqual(submitted(made.kernel), [{ ...Object(row[2]), source: row[1] }]);
        });
    });

    it('takes the source from the nearest ancestor that names one', function () {
        const made = apiOver();
        const child = made.dom.element('span');
        made.dom.body.append(made.dom.element('div', { 'data-consent-source': 'banner' }).append(
            made.dom.element('div', { 'data-consent-source': 'preferences' }).append(
                made.dom.element('button', { 'data-consent-action': 'reject-all' }).append(child)
            )
        ));
        made.dom.click(child);

        assert.deepEqual(submitted(made.kernel), [{ method: 'reject_all', chosen: [], source: 'preferences' }]);
    });

    [
        ['no source anywhere', {}],
        ['a source that is not one', { 'data-consent-source': 'footer' }],
        ['an empty source', { 'data-consent-source': '' }]
    ].forEach(function (pair) {
        it('counts a click with ' + pair[0] + ' as api', function () {
            const made = apiOver();
            made.dom.click(nested(made.dom, {}, { 'data-consent-action': 'accept-all', ...Object(pair[1]) }));

            assert.deepEqual(submitted(made.kernel), [{ method: 'accept_all', chosen: [], source: 'api' }]);
        });
    });
});

describe('api part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const canonical = map(load('config')['document'], 'document');
    const codes = REQUIRED_PARTS.concat(['ui-loader', 'api']);

    /**
     * A page with the store's settings and an accept-all button, the runtime with the UI loader and the API
     */
    function page() {
        const dom = new EventDom({
            now: Date.now(),
            elements: { [SETTINGS_ID]: { textContent: JSON.stringify({ ...canonical, active: codes }) } }
        });
        const label = dom.element('span');
        dom.body.append(dom.element('button', { 'data-consent-action': 'accept-all' }).append(label));
        const win = Object.assign(fakeWindow(), dom.eventWindow());
        runAssembled(assemble(codes), { window: win, document: dom });

        return { dom: dom, win: win, label: label };
    }

    it('installs the global before the page\'s next script and publishes the consent as ready', function () {
        const made = page();
        const api = globalOf(made.win);

        assert.equal(api.get().decided, false);
        assert.deepEqual(plain(api.categories()), canonical['categories']);
        assert.deepEqual(made.dom.dispatched.map(function (event) {
            return event.type;
        }), [READY]);
        assert.deepEqual(plain(made.dom.dispatched[0]?.detail), plain(api.get()));
    });

    it('decides on a click on a marked button and publishes the change', function () {
        const made = page();
        /** @type {unknown[]} */
        const told = [];
        globalOf(made.win).onChange(function (consent) {
            told.push(consent.method);
        });
        made.dom.click(made.label);

        assert.deepEqual(told, [null, 'accept_all']);
        assert.deepEqual(made.dom.dispatched.map(function (event) {
            return event.type;
        }), [READY, CHANGED]);
        assert.match(made.dom.cookie, /hryvinskyi_cookie_consent=1\.[0-9a-f-]{36}\.7\.\d{10}\.accept_all\./);
        assert.equal(globalOf(made.win).allows('marketing'), true);
    });

    it('asks for the banner of an undecided visitor, and logs a module that does not load', async function () {
        const made = page();
        await new Promise(function (resolve) {
            setImmediate(resolve);
        });

        assert.deepEqual(made.dom.head.children.map(function (element) {
            return [element.tagName, element.href];
        }), [['LINK', map(canonical['ui'], 'ui')['styles']]]);
        assert.deepEqual(made.win.console.lines.map(function (line) {
            return line.slice(0, 3);
        }), [['error', '[hryvinskyi-cookie-consent]', 'UI module banner failed']]);
    });
});
