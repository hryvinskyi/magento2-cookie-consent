/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The signal that keeps the platform's restriction cookie in step with the consent, loaded through the isolating
 * loader over a fake document: when the cookie is set and removed, what the other websites' keys do meanwhile,
 * what a value that is not the expected object means, the attributes of every write, a settings slice that does
 * not parse, and failures that stay inside the part. The last group runs it inside the assembled runtime.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { extensionDeps } from './fakes/extension.mjs';
import { consentView } from './fakes/kernel.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadExtension } from './load-part.mjs';
import { load, map } from './vectors.mjs';

const NAME = 'user_allowed_save_cookie';
const ALL = ['necessary', 'preferences', 'statistics', 'marketing'];

const SETTINGS = Object.freeze({
    name: NAME,
    websiteId: 1,
    lifetime: 31536000,
    path: '/',
    domain: '.shop.example',
    secure: true,
    sameSite: 'Lax',
    required: Object.freeze(['preferences', 'statistics', 'marketing'])
});

/** What the part writes for this website alone, allowed */
const SET = NAME + '=%7B%221%22%3A1%7D; Max-Age=31536000; Path=/; Domain=.shop.example; Secure; SameSite=Lax';

/** What it writes to remove the cookie */
const CLEAR = NAME + '=; Max-Age=0; Path=/; Domain=.shop.example; Secure; SameSite=Lax';

/**
 * @param {unknown} value
 * @returns {string}
 */
function encoded(value) {
    return encodeURIComponent(JSON.stringify(value));
}

/**
 * The part started over a fresh fake document that may already hold the platform's cookie
 *
 * @param {{settings?: unknown, doc?: FakeDocument, existing?: string}} [options]
 */
function started(options = {}) {
    const doc = options.doc ?? new FakeDocument();
    if (options.existing !== undefined) {
        doc.put(NAME, options.existing, 'shop.example');
    }
    const made = extensionDeps({ settings: 'settings' in options ? options.settings : SETTINGS, doc: doc });
    loadExtension('signal-native')(made.deps);

    return { ...made, doc: doc };
}

/**
 * Tells the registered signal a consent that allows the given codes. An update is told that consent; the default
 * is told the model's view before any decision, as the kernel does, while the consent in force, which the reader
 * answers, is the one that allows the given codes.
 *
 * @param {ReturnType<typeof started>} made
 * @param {readonly string[]} allowed
 * @param {'onDefault' | 'onUpdate'} [event]
 * @returns {void}
 */
function tell(made, allowed, event = 'onUpdate') {
    const signal = made.registered[0];
    if (signal === undefined) {
        throw new Error('No signal was registered');
    }
    made.state.view = consentView(allowed);
    signal[event](event === 'onDefault' ? consentView(['necessary'], false) : made.state.view);
}

/**
 * The platform's cookie as a script of the page reads it: the object it holds, or null without the cookie
 *
 * @param {FakeDocument} doc
 * @returns {unknown}
 */
function flags(doc) {
    const pair = doc.cookie.split('; ').find(function (part) {
        return part.startsWith(NAME + '=');
    });

    return pair === undefined ? null : JSON.parse(decodeURIComponent(pair.slice(NAME.length + 1)));
}

describe('signal-native part', function () {
    it('registers one signal named native and writes nothing until it is told', function () {
        const made = started();

        assert.deepEqual(made.registered.map(function (signal) {
            return signal.code;
        }), ['native']);
        assert.deepEqual(made.doc.writes, []);
        assert.deepEqual(made.logger.lines, []);
    });

    ['onDefault', 'onUpdate'].forEach(function (event) {
        it('sets this website\'s key when every listed category is allowed, told by ' + event, function () {
            const made = started();
            tell(made, ALL, event === 'onDefault' ? 'onDefault' : 'onUpdate');

            assert.deepEqual(made.doc.writes, [SET]);
            assert.deepEqual(flags(made.doc), { 1: 1 });
        });

        it('removes the cookie when a listed category is refused, told by ' + event, function () {
            const made = started({ existing: encoded({ 1: 1 }) });
            tell(made, ['necessary', 'statistics', 'marketing'], event === 'onDefault' ? 'onDefault' : 'onUpdate');

            assert.deepEqual(made.doc.writes, [CLEAR]);
            assert.equal(made.doc.cookie, '');
        });
    });

    it('keeps the other websites\' keys exactly as they were when it sets its own', function () {
        const made = started({ existing: encoded({ 2: 1, 3: 'yes', 4: { until: 9 } }) });
        tell(made, ALL);

        assert.deepEqual(flags(made.doc), { 1: 1, 2: 1, 3: 'yes', 4: { until: 9 } });
        assert.equal(made.doc.writes.length, 1);
    });

    it('keeps the other websites\' keys when it removes its own', function () {
        const made = started({ existing: encoded({ 1: 1, 2: 1 }) });
        tell(made, ['necessary']);

        assert.deepEqual(flags(made.doc), { 2: 1 });
        assert.equal(made.doc.writes.length, 1);
        assert.match(made.doc.writes[0] ?? '', /^user_allowed_save_cookie=%7B%222%22%3A1%7D; Max-Age=31536000; /);
    });

    it('removes the cookie when the last key goes', function () {
        const made = started({ existing: encoded({ 1: 1 }) });
        tell(made, ['necessary', 'marketing']);

        assert.deepEqual(made.doc.writes, [CLEAR]);
        assert.equal(flags(made.doc), null);
    });

    it('follows the consent through every change', function () {
        const made = started();
        tell(made, ['necessary'], 'onDefault');
        tell(made, ALL);
        tell(made, ['necessary', 'preferences', 'statistics']);
        tell(made, ALL);

        assert.deepEqual(made.doc.writes, [SET, CLEAR, SET]);
        assert.deepEqual(flags(made.doc), { 1: 1 });
    });

    it('judges the reader\'s consent when told the default, and the consent it is told when updated', function () {
        const made = started();
        const signal = made.registered[0];
        made.state.view = consentView(ALL);
        signal?.onDefault(consentView(['necessary'], false));
        assert.deepEqual(made.doc.writes, [SET]);

        made.state.view = consentView(['necessary']);
        signal?.onDefault(consentView(ALL));
        assert.deepEqual(made.doc.writes, [SET, CLEAR]);

        signal?.onUpdate(consentView(ALL));
        assert.deepEqual(made.doc.writes, [SET, CLEAR, SET]);
        signal?.onUpdate(consentView(['necessary']));
        assert.deepEqual(made.doc.writes, [SET, CLEAR, SET, CLEAR]);
    });

    it('writes nothing for a decided visitor whose cookie already matches, whichever call is made first', function () {
        const accepted = started({ existing: encoded({ 1: 1 }) });
        tell(accepted, ALL, 'onDefault');
        tell(accepted, ALL);
        assert.deepEqual(accepted.doc.writes, []);

        const refused = started();
        tell(refused, ['necessary', 'statistics'], 'onDefault');
        tell(refused, ['necessary', 'statistics']);
        assert.deepEqual(refused.doc.writes, []);
    });

    it('needs every listed category, and refuses a listed category the store does not have', function () {
        const made = started({ settings: { ...SETTINGS, required: ['statistics', 'marketing', 'unknown'] } });
        tell(made, ALL);
        assert.deepEqual(made.doc.writes, []);

        const known = started({ settings: { ...SETTINGS, required: ['statistics'] } });
        tell(known, ['necessary', 'statistics']);
        assert.deepEqual(known.doc.writes, [SET]);
    });

    [
        ['text that is not JSON', 'not-json'],
        ['text that is not a valid encoding', '%E0%A4%A'],
        ['a list', encoded([1, 2])],
        ['a string', encoded('1')],
        ['null', 'null'],
        ['a number', '5'],
        ['nothing', '']
    ].forEach(function (pair) {
        it('treats ' + pair[0] + ' as an empty object', function () {
            const allowed = started({ existing: pair[1] ?? '' });
            tell(allowed, ALL);
            assert.deepEqual(allowed.doc.writes, [SET]);
            assert.deepEqual(flags(allowed.doc), { 1: 1 });

            const refused = started({ existing: pair[1] ?? '' });
            tell(refused, ['necessary']);
            assert.deepEqual(refused.doc.writes, []);
            assert.deepEqual(refused.logger.lines, []);
        });
    });

    it('writes only when the cookie would change', function () {
        const absent = started();
        tell(absent, ['necessary']);
        tell(absent, ['necessary', 'statistics']);
        assert.deepEqual(absent.doc.writes, []);

        const others = started({ existing: encoded({ 2: 1 }) });
        tell(others, ['necessary']);
        assert.deepEqual(others.doc.writes, []);

        const set = started({ existing: encoded({ 1: 1, 2: 1 }) });
        tell(set, ALL, 'onDefault');
        tell(set, ALL);
        assert.deepEqual(set.doc.writes, []);

        const twice = started();
        tell(twice, ALL);
        tell(twice, ALL);
        assert.equal(twice.doc.writes.length, 1);
    });

    it('sets a key that holds a false flag, and leaves one that holds any other true flag', function () {
        const refused = started({ existing: encoded({ 1: 0, 2: 1 }) });
        tell(refused, ALL);
        assert.deepEqual(flags(refused.doc), { 1: 1, 2: 1 });

        const kept = started({ existing: encoded({ 1: 'yes' }) });
        tell(kept, ALL);
        assert.deepEqual(kept.doc.writes, []);
    });

    it('removes a key that holds a false flag when a category is refused', function () {
        const made = started({ existing: encoded({ 1: 0, 2: 1 }) });
        tell(made, ['necessary']);

        assert.deepEqual(flags(made.doc), { 2: 1 });
    });

    it('keys the flag by the website\'s id, the admin website\'s included', function () {
        const made = started({ settings: { ...SETTINGS, websiteId: 0 }, existing: encoded({ 1: 1 }) });
        tell(made, ALL);

        assert.deepEqual(flags(made.doc), { 0: 1, 1: 1 });
    });

    it('writes the path, domain, Secure and SameSite of the settings and the lifetime in seconds', function () {
        const made = started({
            settings: {
                ...SETTINGS, path: '/shop', domain: 'shop.example', secure: false, sameSite: 'Strict', lifetime: 600
            }
        });
        tell(made, ALL);
        tell(made, ['necessary']);

        assert.deepEqual(made.doc.writes, [
            NAME + '=%7B%221%22%3A1%7D; Max-Age=600; Path=/shop; Domain=shop.example; SameSite=Strict',
            NAME + '=; Max-Age=0; Path=/shop; Domain=shop.example; SameSite=Strict'
        ]);
        assert.equal(made.doc.cookie, '');
    });

    it('writes no domain when the settings have none, and the same cookie to remove it', function () {
        const made = started({ settings: { ...SETTINGS, domain: '', sameSite: 'None' } });
        tell(made, ALL);
        assert.equal(made.doc.writes[0],
            NAME + '=%7B%221%22%3A1%7D; Max-Age=31536000; Path=/; Secure; SameSite=None');
        assert.deepEqual(flags(made.doc), { 1: 1 });

        tell(made, ['necessary']);
        assert.equal(made.doc.writes[1], NAME + '=; Max-Age=0; Path=/; Secure; SameSite=None');
        assert.equal(made.doc.cookie, '');
    });

    it('reads the cookie among the page\'s others, and leaves them alone', function () {
        const doc = new FakeDocument();
        doc.put('form_key', 'abc');
        doc.put(NAME + '_x', 'decoy');
        const made = started({ doc: doc, existing: encoded({ 2: 1 }) });
        doc.put('private_content_version', 'v1');
        tell(made, ALL);

        assert.deepEqual(flags(doc), { 1: 1, 2: 1 });
        assert.match(doc.cookie, /form_key=abc/);
        assert.match(doc.cookie, /user_allowed_save_cookie_x=decoy/);
        assert.match(doc.cookie, /private_content_version=v1/);
    });

    describe('with settings that do not parse', function () {
        /** @type {[string, unknown][]} */
        const BAD = [
            ['nothing', undefined],
            ['null', null],
            ['text', 'settings'],
            ['a list', [SETTINGS]],
            ['a missing field', { ...SETTINGS, name: undefined }],
            ['a name with a separator', { ...SETTINGS, name: 'a;b' }],
            ['an empty name', { ...SETTINGS, name: '' }],
            ['a website id in text', { ...SETTINGS, websiteId: '1' }],
            ['a negative website id', { ...SETTINGS, websiteId: -1 }],
            ['a fractional website id', { ...SETTINGS, websiteId: 1.5 }],
            ['a lifetime of zero', { ...SETTINGS, lifetime: 0 }],
            ['a lifetime in text', { ...SETTINGS, lifetime: '31536000' }],
            ['a path without a slash', { ...SETTINGS, path: 'shop' }],
            ['a path that adds an attribute', { ...SETTINGS, path: '/a; Domain=evil.example' }],
            ['a domain with a space', { ...SETTINGS, domain: 'shop example' }],
            ['a domain that is not text', { ...SETTINGS, domain: null }],
            ['a domain that adds an attribute', { ...SETTINGS, domain: 'a.example; Secure' }],
            ['a secure flag in text', { ...SETTINGS, secure: 'true' }],
            ['a same-site that is no known one', { ...SETTINGS, sameSite: 'lax' }],
            ['no required category', { ...SETTINGS, required: [] }],
            ['required categories in text', { ...SETTINGS, required: 'statistics' }],
            ['a required category that is no code', { ...SETTINGS, required: ['statistics', 1] }],
            ['an empty required code', { ...SETTINGS, required: [''] }]
        ];

        BAD.forEach(function (pair) {
            it('registers nothing and logs once for ' + pair[0], function () {
                const made = started({ settings: pair[1] });

                assert.deepEqual(made.registered, []);
                assert.equal(made.logger.lines.length, 1);
                assert.equal(made.logger.lines[0]?.[0], 'warn');
                assert.deepEqual(made.doc.writes, []);
            });
        });

        it('ignores a field it does not know', function () {
            const made = started({ settings: { ...SETTINGS, extra: true } });

            assert.equal(made.registered.length, 1);
            assert.deepEqual(made.logger.lines, []);
        });
    });

    describe('when the cookie cannot be used', function () {
        it('logs once and throws nothing when the browser keeps no cookie', function () {
            const made = started({ doc: new FakeDocument({ refuse: true }) });
            tell(made, ALL);
            tell(made, ALL);
            tell(made, ['necessary']);

            assert.equal(made.doc.writes.length, 2);
            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.logger.lines[0]?.[0], 'warn');
        });

        it('logs once and throws nothing when writing the cookie throws', function () {
            const doc = {
                get cookie() {
                    return '';
                },
                set cookie(/** @type {string} */ _text) {
                    throw new Error('sandboxed');
                }
            };
            const made = extensionDeps({ settings: SETTINGS, doc: doc });
            loadExtension('signal-native')(made.deps);
            const signal = made.registered[0];
            signal?.onDefault(consentView(ALL));
            signal?.onUpdate(consentView(ALL));

            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.logger.lines[0]?.[0], 'warn');
        });

        it('logs once and throws nothing when reading the cookie throws', function () {
            const doc = {
                get cookie() {
                    throw new Error('denied');
                },
                set cookie(/** @type {string} */ _text) {
                    throw new Error('not reached');
                }
            };
            const made = extensionDeps({ settings: SETTINGS, doc: doc });
            loadExtension('signal-native')(made.deps);
            const signal = made.registered[0];
            signal?.onUpdate(consentView(['necessary']));
            signal?.onUpdate(consentView(ALL));

            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.logger.lines[0]?.[0], 'warn');
        });
    });
});

describe('signal-native part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const COOKIE = 'hryvinskyi_cookie_consent';
    const canonical = map(load('config')['document'], 'document');
    const EVERYTHING = ALL;
    const REFUSED = ['necessary', 'statistics', 'marketing'];
    const CODES = REQUIRED_PARTS.concat(['signal-native']);

    /**
     * What the store prints and the visitor's browser holds before the page runs: the store's model and slice for
     * the part, the consent cookie of a visitor who decided (none for one who did not) and the platform's cookie
     *
     * @param {{allowed?: readonly string[] | null, model?: string, slice?: unknown, existing?: string}} options
     * @returns {FakeDocument}
     */
    function visitor(options) {
        const doc = new FakeDocument({
            now: Date.now(),
            hostname: 'shop.example',
            elements: {
                [SETTINGS_ID]: {
                    textContent: JSON.stringify({
                        ...canonical,
                        model: options.model ?? 'opt_in',
                        active: CODES,
                        parts: { 'signal-native': 'slice' in options ? options.slice : SETTINGS }
                    })
                }
            }
        });
        if (options.allowed !== undefined && options.allowed !== null) {
            const decidedAt = Math.floor(Date.now() / 1000) - 60;
            const codes = options.allowed.join('-');
            doc.put(COOKIE, '1.3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90.7.' + decidedAt + '.custom.' + codes);
        }
        if (options.existing !== undefined) {
            doc.put(NAME, options.existing, 'shop.example');
        }

        return doc;
    }

    /**
     * One page view over the document, as the next one of the same browser is
     *
     * @param {FakeDocument} doc
     */
    function boot(doc) {
        const win = fakeWindow();
        runAssembled(assemble(CODES), { window: win, document: doc });

        return win;
    }

    /**
     * How many times the platform's cookie was written
     *
     * @param {FakeDocument} doc
     * @returns {number}
     */
    function writes(doc) {
        return doc.writes.filter(function (text) {
            return text.startsWith(NAME + '=');
        }).length;
    }

    it('writes nothing at boot for a visitor who accepted everything and whose cookie holds the key', function () {
        const doc = visitor({ allowed: EVERYTHING, existing: encoded({ 1: 1 }) });
        const win = boot(doc);

        assert.equal(writes(doc), 0);
        assert.deepEqual(flags(doc), { 1: 1 });
        assert.deepEqual(win.console.lines, []);
    });

    it('writes the key once at boot for a visitor who accepted everything, and nothing at the next', function () {
        const doc = visitor({ allowed: EVERYTHING });
        boot(doc);

        assert.equal(writes(doc), 1);
        assert.deepEqual(flags(doc), { 1: 1 });
        boot(doc);
        assert.equal(writes(doc), 1);
    });

    it('writes nothing at boot for a visitor who refused under opt-out and has no key', function () {
        const doc = visitor({ allowed: REFUSED, model: 'opt_out' });
        const win = boot(doc);

        assert.equal(writes(doc), 0);
        assert.equal(flags(doc), null);
        assert.deepEqual(win.console.lines, []);
    });

    it('removes the key once at boot for a visitor who refused under opt-out, and nothing at the next', function () {
        const doc = visitor({ allowed: REFUSED, model: 'opt_out', existing: encoded({ 1: 1, 2: 1 }) });
        boot(doc);

        assert.equal(writes(doc), 1);
        assert.deepEqual(flags(doc), { 2: 1 });
        boot(doc);
        assert.equal(writes(doc), 1);
    });

    it('removes a stale key once for a visitor who has not decided under opt-in', function () {
        const doc = visitor({ allowed: null, existing: encoded({ 1: 1 }) });
        boot(doc);

        assert.equal(writes(doc), 1);
        assert.equal(flags(doc), null);
    });

    it('sets the key once for a visitor who has not decided under opt-out', function () {
        const doc = visitor({ allowed: null, model: 'opt_out' });
        boot(doc);

        assert.equal(writes(doc), 1);
        assert.deepEqual(flags(doc), { 1: 1 });
    });

    it('logs one line and leaves the page working when the slice does not parse', function () {
        const doc = visitor({ allowed: EVERYTHING, slice: { websiteId: 1, required: ['statistics'] } });
        const win = boot(doc);

        assert.equal(flags(doc), null);
        assert.equal(win.console.lines.length, 1);
        assert.equal(win.console.lines[0]?.[0], 'warn');
    });
});
