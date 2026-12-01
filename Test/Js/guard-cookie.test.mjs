/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The cookie guard, loaded through the isolating loader in front of a fake document whose `cookie` accessor sits
 * on its prototype, with a fake kernel, the real `pattern` matcher and a recording reporter: what reaches the
 * document's setter, what is reported, and what is left alone. The last group runs it inside the assembled
 * runtime, where the composition root makes it after the kernel.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { FakeCookieStore } from './fakes/cookie-store.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { consentView, fakeKernel } from './fakes/kernel.mjs';
import { webStorages } from './fakes/storage.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';
import { load, map, plain } from './vectors.mjs';

/** Unix milliseconds the page's clock reads */
const NOW = Date.UTC(2026, 10, 13, 12);

/** @type {readonly DeclaredTracker[]} */
const DECLARED = Object.freeze([
    ['form_key', 'cookie', 'necessary'],
    ['hryvinskyi_cookie_consent', 'cookie', 'necessary'],
    ['_ga', 'cookie', 'statistics'],
    ['_ga_*', 'cookie', 'statistics'],
    ['_fbp', 'cookie', 'marketing'],
    ['_fbp', 'local_storage', 'necessary']
]);

/** The prefix of the storefront check's session keys, which only a tester's browser holds */
const OWN = Object.freeze([Object.freeze(['session_storage', 'hryvinskyi-consent-check'])]);
const STRICT = Object.freeze({ mode: 'strict', unknown: 'marketing', own: OWN });
const OPEN = Object.freeze({ mode: 'declared', unknown: 'marketing', own: OWN });

/**
 * The page's clock as the window carries it: the navigation started five seconds before `NOW`
 *
 * @param {FakeCookieStore} [store]
 */
function guardWindow(store) {
    const performance = {
        timeOrigin: NOW - 5000,
        now: function () {
            return 5000;
        }
    };

    return store === undefined ? { performance: performance } : { performance: performance, cookieStore: store };
}

/**
 * A guard over a fresh fake document, with the given consent and settings
 *
 * @param {{allowed?: readonly string[], slice?: unknown, doc?: FakeDocument, store?: FakeCookieStore,
 *     declared?: TrackerMatcher}} [options]
 */
function guarded(options = {}) {
    const doc = options.doc ?? new FakeDocument({ now: NOW });
    const kernel = fakeKernel({ view: consentView(options.allowed ?? ['necessary']) });
    const logger = recordingLogger();
    /** @type {unknown[]} */
    const reports = [];
    loadPart('guard-cookie')({
        doc: doc,
        win: guardWindow(options.store),
        logger: logger,
        kernel: kernel,
        declared: options.declared ?? loadPart('pattern')().matcher(DECLARED),
        slice: 'slice' in options ? options.slice : STRICT,
        report: function (names, kind, initiator) {
            reports.push(plain([names, kind, initiator]));
        }
    });

    return { doc: doc, kernel: kernel, logger: logger, reports: reports };
}

/**
 * Writes each text the way a script does
 *
 * @param {FakeDocument} doc
 * @param {readonly unknown[]} texts
 * @returns {void}
 */
function write(doc, texts) {
    texts.forEach(function (text) {
        Reflect.set(doc, 'cookie', text);
    });
}

describe('guard-cookie part', function () {
    it('reads through the getter it found, unchanged', function () {
        const doc = new FakeDocument({ now: NOW });
        doc.put('_fbp', 'fb.1');
        doc.put('form_key', 'abc');
        const original = Object.getOwnPropertyDescriptor(FakeDocument.prototype, 'cookie');
        guarded({ doc: doc });

        assert.equal(doc.cookie, '_fbp=fb.1; form_key=abc');
        assert.equal(Object.getOwnPropertyDescriptor(doc, 'cookie')?.get, original?.get);
    });

    it('writes a declared cookie of an allowed category with the very text the script wrote', function () {
        const made = guarded({ allowed: ['necessary', 'statistics'] });
        const text = '_ga=GA1.1.123.456; Path=/; Max-Age=63072000; SameSite=Lax';
        write(made.doc, [text, '_ga_ABC123=GS1.1; path=/']);

        assert.deepEqual(made.doc.writes, [text, '_ga_ABC123=GS1.1; path=/']);
        assert.equal(made.doc.cookie, '_ga=GA1.1.123.456; _ga_ABC123=GS1.1');
        assert.deepEqual(made.reports, []);
    });

    it('silently drops a declared cookie of a refused category, and writes it once the consent allows it', function () {
        const made = guarded({ allowed: ['necessary', 'statistics'] });
        const text = '_fbp=fb.1.1794531600.42; path=/; expires=Sat, 13 Nov 2027 00:00:00 GMT';
        write(made.doc, [text]);

        assert.deepEqual(made.doc.writes, []);
        assert.equal(made.doc.cookie, '');
        assert.deepEqual(made.reports, []);

        made.kernel.state.view = consentView(['necessary', 'statistics', 'marketing']);
        write(made.doc, [text]);

        assert.deepEqual(made.doc.writes, [text]);
        assert.equal(made.doc.cookie, '_fbp=fb.1.1794531600.42');
    });

    it('reads the consent at the moment of each write: a withdrawn category is refused again', function () {
        const made = guarded({ allowed: ['necessary', 'marketing'] });
        write(made.doc, ['_fbp=1']);
        made.kernel.state.view = consentView(['necessary']);
        write(made.doc, ['_fbp=2']);

        assert.deepEqual(made.doc.writes, ['_fbp=1']);
    });

    it('lets every removal of a refused category\'s cookie through', function () {
        const made = guarded();
        const removals = [
            '_fbp=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/',
            '_fbp=; Max-Age=0; path=/',
            '_fbp=x; max-age=-1',
            '_fbp=x; EXPIRES=' + new Date(NOW - 1000).toUTCString(),
            '_fbp=x; max-age=soon; expires=Thu, 01 Jan 1970 00:00:00 GMT',
            '_fbp=x; expires=Sat, 13 Nov 2027 00:00:00 GMT; max-age=0',
            'tracker_id=; expires=Thu, 01 Jan 1970 00:00:00 GMT'
        ];
        write(made.doc, removals);

        assert.deepEqual(made.doc.writes, removals);
        assert.deepEqual(made.reports, [], 'a removal of an undeclared name is not reported');
    });

    it('refuses a write whose expiry is not past, whatever comes first', function () {
        const made = guarded();
        write(made.doc, [
            '_fbp=x; expires=' + new Date(NOW + 1000).toUTCString(),
            '_fbp=x; max-age=60; expires=Thu, 01 Jan 1970 00:00:00 GMT',
            '_fbp=x; max-age=0; max-age=60',
            '_fbp=x; expires=not a date',
            '_fbp=x; max-age'
        ]);

        assert.deepEqual(made.doc.writes, []);
    });

    it('lets an undeclared name through under the declared mode and reports it with the writing script\'s host',
        function () {
            const made = guarded({ slice: OPEN });
            made.doc.currentScript = { src: 'https://user@cdn.example:8443/t.js?id=1#x' };
            write(made.doc, ['tracker_id=1; path=/']);
            made.doc.currentScript = { src: '' };
            write(made.doc, ['inline_id=2']);
            made.doc.currentScript = null;
            write(made.doc, ['later_id=3']);

            assert.deepEqual(made.doc.writes, ['tracker_id=1; path=/', 'inline_id=2', 'later_id=3']);
            assert.deepEqual(made.reports, [
                [['tracker_id'], 'cookie', 'cdn.example:8443'],
                [['inline_id'], 'cookie', ''],
                [['later_id'], 'cookie', '']
            ]);
        });

    it('treats an undeclared name as the settings\' category under the strict mode, and reports it', function () {
        const made = guarded({ allowed: ['necessary', 'statistics'] });
        made.doc.currentScript = { src: 'https://tags.example/x.js' };
        write(made.doc, ['tracker_id=1']);
        made.kernel.state.view = consentView(['necessary', 'marketing']);
        write(made.doc, ['tracker_id=2']);

        assert.deepEqual(made.doc.writes, ['tracker_id=2']);
        assert.deepEqual(made.reports, [
            [['tracker_id'], 'cookie', 'tags.example'],
            [['tracker_id'], 'cookie', 'tags.example']
        ]);
        assert.deepEqual(made.kernel.calls.filter(function (call) {
            return call[0] === 'allows';
        }), [['allows', 'marketing'], ['allows', 'marketing']]);
    });

    it('lets the consent cookie and a required platform cookie through under strict with everything refused',
        function () {
            const made = guarded({ allowed: ['necessary'] });
            const texts = [
                'hryvinskyi_cookie_consent=1.abc; Path=/; Expires=Sat, 13 Nov 2027 00:00:00 GMT; Secure; SameSite=Lax',
                'form_key=Xy12; path=/; max-age=10800'
            ];
            write(made.doc, texts.concat(['_ga=1', 'tracker_id=1']));

            assert.deepEqual(made.doc.writes, texts);
        });

    it('passes a write it cannot read untouched, under strict with everything refused', function () {
        const made = guarded();
        const unreadable = ['novalue', '', 'my cookie=1', '=value', ' ; a=b', 42, null];
        write(made.doc, unreadable);

        assert.deepEqual(made.doc.writes, unreadable);
        assert.deepEqual(made.reports, []);
    });

    it('reads a name between spaces and tabs', function () {
        const made = guarded({ slice: OPEN });
        write(made.doc, [' \t_fbp \t= x', '\ttracker_id=1']);

        assert.deepEqual(made.doc.writes, ['\ttracker_id=1']);
        assert.deepEqual(made.reports, [[['tracker_id'], 'cookie', '']]);
    });

    it('leaves the runtime\'s cookie jar, made before it, writing through the original accessor', function () {
        const doc = new FakeDocument({ now: NOW });
        const jar = loadPart('cookie-jar')({
            doc: doc,
            attributes: { name: 'hryvinskyi_cookie_consent', path: '/', domain: '', secure: true, sameSite: 'Lax' }
        });
        const made = guarded({ doc: doc, declared: loadPart('pattern')().matcher([]) });

        assert.equal(jar.write('hryvinskyi_cookie_consent', '1.abc', 1826064000), true);
        assert.equal(jar.read('hryvinskyi_cookie_consent'), '1.abc');
        write(doc, ['hryvinskyi_cookie_consent=forged']);
        assert.equal(jar.read('hryvinskyi_cookie_consent'), '1.abc');
        assert.deepEqual(made.reports, [[['hryvinskyi_cookie_consent'], 'cookie', '']]);
    });

    it('stands in front of an accessor another script put on the document before it', function () {
        const doc = new FakeDocument({ now: NOW });
        const original = Object.getOwnPropertyDescriptor(FakeDocument.prototype, 'cookie');
        /** @type {unknown[]} */
        const seen = [];
        Object.defineProperty(doc, 'cookie', {
            configurable: true,
            enumerable: true,
            get: function () {
                return 'wrapped';
            },
            set: function (/** @type {unknown} */ text) {
                seen.push(text);
                original?.set?.call(doc, text);
            }
        });
        guarded({ doc: doc, allowed: ['necessary', 'statistics'] });
        write(doc, ['_ga=1', '_fbp=1']);

        assert.deepEqual(seen, ['_ga=1']);
        assert.deepEqual(doc.writes, ['_ga=1']);
        assert.equal(doc.cookie, 'wrapped');
    });

    it('logs one line and leaves a document whose cookie cannot be redefined as it was', function () {
        const doc = new FakeDocument({ now: NOW });
        const original = Object.getOwnPropertyDescriptor(FakeDocument.prototype, 'cookie');
        Object.defineProperty(doc, 'cookie', { ...original, configurable: false });
        const made = guarded({ doc: doc });
        write(doc, ['_fbp=1']);

        assert.deepEqual(made.logger.lines.map(function (line) {
            return line.slice(0, 2);
        }), [['warn', 'The cookie guard cannot wrap the document cookie; it is left unguarded']]);
        assert.deepEqual(doc.writes, ['_fbp=1']);
        assert.equal(doc.cookie, '_fbp=1');
    });

    it('logs one line and leaves a document that takes no new property as it was', function () {
        const doc = new FakeDocument({ now: NOW });
        Object.preventExtensions(doc);
        const made = guarded({ doc: doc });
        write(doc, ['_fbp=1']);

        assert.equal(made.logger.lines.length, 1);
        assert.deepEqual(doc.writes, ['_fbp=1']);
    });

    it('logs one line and installs nothing on a document without a cookie accessor', function () {
        const doc = new FakeDocument({ now: NOW });
        Object.setPrototypeOf(doc, Object.prototype);
        const made = guarded({ doc: doc });

        assert.equal(made.logger.lines.length, 1);
        assert.equal(Object.getOwnPropertyDescriptor(doc, 'cookie'), undefined);
    });

    it('installs nothing and logs one line for settings it cannot read', function () {
        const slices = [
            undefined,
            null,
            'strict',
            ['strict', 'marketing'],
            { mode: 'paranoid', unknown: 'marketing', own: OWN },
            { mode: 'strict', own: OWN },
            { mode: 'declared', unknown: '', own: OWN },
            { mode: 'strict', unknown: 5, own: OWN },
            { mode: 'toString', unknown: 'marketing', own: OWN },
            { unknown: 'marketing', own: OWN },
            { mode: 'strict', unknown: 'marketing' },
            { mode: 'strict', unknown: 'marketing', own: 'hryvinskyi-consent-check' },
            { mode: 'strict', unknown: 'marketing', own: [['indexed_db', 'hryvinskyi-consent-check']] },
            { mode: 'strict', unknown: 'marketing', own: [['session_storage', '']] },
            { mode: 'strict', unknown: 'marketing', own: [['session_storage']] }
        ];
        slices.forEach(function (slice) {
            const made = guarded({ slice: slice });
            write(made.doc, ['_fbp=1']);

            assert.equal(Object.getOwnPropertyDescriptor(made.doc, 'cookie'), undefined, JSON.stringify(slice));
            assert.deepEqual(made.doc.writes, ['_fbp=1']);
            assert.equal(made.logger.lines.length, 1, JSON.stringify(slice));
            assert.equal(made.logger.lines[0]?.[0], 'warn');
        });
    });

    it('installs nothing and logs nothing when the mode is off', function () {
        const made = guarded({ slice: { mode: 'off', unknown: 'marketing', own: OWN } });

        assert.equal(Object.getOwnPropertyDescriptor(made.doc, 'cookie'), undefined);
        assert.deepEqual(made.logger.lines, []);
    });

    it('lets the write through and logs once when the decision throws', function () {
        const made = guarded({
            declared: {
                match: function () {
                    throw new Error('broken matcher');
                }
            }
        });
        write(made.doc, ['_fbp=1', '_fbp=2']);

        assert.deepEqual(made.doc.writes, ['_fbp=1', '_fbp=2']);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'error');
        assert.equal(JSON.stringify(made.logger.lines).includes('_fbp'), false, 'no cookie text is logged');
    });

    it('never reports or logs a cookie\'s value', function () {
        const made = guarded({ slice: OPEN });
        write(made.doc, ['tracker_id=secret-value; path=/']);

        assert.equal(JSON.stringify(made.reports).includes('secret-value'), false);
        assert.deepEqual(made.logger.lines, []);
    });
});

describe('guard-cookie part over web storage', function () {
    /** @type {readonly DeclaredTracker[]} */
    const STORAGE_DECLARED = Object.freeze([
        ['mage-cache-storage', 'local_storage', 'necessary'],
        ['mage-cache-storage', 'session_storage', 'necessary'],
        ['product_data_storage', 'local_storage', 'preferences'],
        ['product_data_storage', 'session_storage', 'preferences'],
        ['recently_viewed_product', 'local_storage', 'preferences']
    ]);

    /**
     * A guard over a window whose two storages share the prototype that holds `setItem`, as a browser's do
     *
     * @param {{allowed?: readonly string[], slice?: unknown, win?: object}} [options]
     */
    function storageGuarded(options = {}) {
        const stores = webStorages();
        const kernel = fakeKernel({ view: consentView(options.allowed ?? ['necessary']) });
        const logger = recordingLogger();
        /** @type {unknown[]} */
        const reports = [];
        loadPart('guard-cookie')({
            doc: new FakeDocument({ now: NOW }),
            win: options.win ?? { ...guardWindow(), localStorage: stores.local, sessionStorage: stores.session },
            logger: logger,
            kernel: kernel,
            declared: loadPart('pattern')().matcher(STORAGE_DECLARED),
            slice: options.slice ?? STRICT,
            report: function (names, kind, initiator) {
                reports.push(plain([names, kind, initiator]));
            }
        });

        return { stores: stores, kernel: kernel, logger: logger, reports: reports };
    }

    it('drops a declared key of a refused category in either storage, and writes it once the consent allows it',
        function () {
            const made = storageGuarded();
            made.stores.local.setItem('product_data_storage', '{}');
            made.stores.session.setItem('product_data_storage', '{}');
            made.stores.local.setItem('mage-cache-storage', '{}');
            made.stores.session.setItem('mage-cache-storage', '{}');

            assert.deepEqual(Array.from(made.stores.local.items.keys()), ['mage-cache-storage']);
            assert.deepEqual(Array.from(made.stores.session.items.keys()), ['mage-cache-storage']);
            assert.deepEqual(made.reports, []);

            made.kernel.state.view = consentView(['necessary', 'preferences']);
            made.stores.local.setItem('product_data_storage', '{"1":{}}');

            assert.equal(made.stores.local.getItem('product_data_storage'), '{"1":{}}');
        });

    it('judges a key by what is declared for the storage it is written to', function () {
        const made = storageGuarded({ allowed: ['necessary', 'preferences'] });
        made.stores.local.setItem('recently_viewed_product', '{}');
        made.stores.session.setItem('recently_viewed_product', '{}');

        assert.equal(made.stores.local.getItem('recently_viewed_product'), '{}');
        assert.equal(made.stores.session.getItem('recently_viewed_product'), null);
        assert.deepEqual(made.reports, [[['recently_viewed_product'], 'session_storage', '']]);
    });

    it('treats an undeclared key as the settings\' category under strict, lets it through under declared, and '
        + 'reports it with its storage kind', function () {
        const strict = storageGuarded();
        strict.stores.local.setItem('tracker_id', '1');
        strict.kernel.state.view = consentView(['necessary', 'marketing']);
        strict.stores.local.setItem('tracker_id', '2');
        const open = storageGuarded({ slice: OPEN });
        open.stores.session.setItem('tracker_id', '1');

        assert.equal(strict.stores.local.getItem('tracker_id'), '2');
        assert.deepEqual(strict.reports, [[['tracker_id'], 'local_storage', ''], [['tracker_id'], 'local_storage', '']]);
        assert.equal(open.stores.session.getItem('tracker_id'), '1');
        assert.deepEqual(open.reports, [[['tracker_id'], 'session_storage', '']]);
    });

    it('lets the module\'s own tester keys through unreported, only in the storage the slice names', function () {
        const made = storageGuarded();
        made.stores.session.setItem('hryvinskyi-consent-check-run', '{}');
        made.stores.local.setItem('hryvinskyi-consent-check-run', '{}');

        assert.equal(made.stores.session.getItem('hryvinskyi-consent-check-run'), '{}');
        assert.equal(made.stores.local.getItem('hryvinskyi-consent-check-run'), null);
        assert.deepEqual(made.reports, [[['hryvinskyi-consent-check-run'], 'local_storage', '']]);
    });

    it('leaves a storage that is neither of the page\'s two, and a key it cannot read, as they were', function () {
        const made = storageGuarded();
        made.stores.other.setItem('product_data_storage', '{}');
        made.stores.local.setItem(5, 'x');
        made.stores.local.setItem('', 'y');

        assert.equal(made.stores.other.getItem('product_data_storage'), '{}');
        assert.deepEqual(Array.from(made.stores.local.items.keys()), ['5', '']);
        assert.deepEqual(made.reports, []);
    });

    it('logs one line and still guards the other storage when one cannot be reached', function () {
        const stores = webStorages();
        const win = Object.defineProperty({ ...guardWindow(), sessionStorage: stores.session }, 'localStorage', {
            get: function () {
                throw new Error('SecurityError: storage is not available');
            }
        });
        const made = storageGuarded({ win: win });
        stores.session.setItem('product_data_storage', '{}');

        assert.equal(stores.session.getItem('product_data_storage'), null);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'warn');
    });
});

describe('guard-cookie part over the cookie store', function () {
    it('passes an allowed set with the same arguments to the store it was called on', async function () {
        const store = new FakeCookieStore();
        guarded({ store: store, allowed: ['necessary', 'statistics'] });

        assert.equal(await store.set('_ga', 'GA1.1'), undefined);
        await store.set({ name: '_ga_X', value: 'GS1', path: '/' });

        assert.deepEqual(store.calls, [
            { method: 'set', args: ['_ga', 'GA1.1'], count: 2 },
            { method: 'set', args: [{ name: '_ga_X', value: 'GS1', path: '/' }], count: 1 }
        ]);
    });

    it('resolves a refused set without writing, and writes it once the consent allows it', async function () {
        const store = new FakeCookieStore();
        const made = guarded({ store: store });

        assert.equal(await store.set('_fbp', 'fb.1'), undefined);
        assert.equal(await store.set({ name: 'tracker_id', value: '1', expires: NOW + 60000 }), undefined);
        assert.deepEqual(store.calls, []);
        assert.deepEqual(made.reports, [[['tracker_id'], 'cookie', '']]);

        made.kernel.state.view = consentView(['necessary', 'marketing']);
        await store.set('_fbp', 'fb.1');

        assert.deepEqual(store.calls, [{ method: 'set', args: ['_fbp', 'fb.1'], count: 2 }]);
    });

    it('lets a set that expires a cookie, a delete and a call it cannot read through', async function () {
        const store = new FakeCookieStore();
        const made = guarded({ store: store });
        await store.set({ name: '_fbp', value: '', expires: NOW - 1 });
        await store.delete('_fbp');
        await store.delete({ name: '_fbp', path: '/' });
        await store.set('_fbp');
        await store.set({ value: 'x' });
        await store.set('', 'x');

        assert.deepEqual(store.calls.map(function (call) {
            return [call.method, call.count];
        }), [['set', 1], ['delete', 1], ['delete', 1], ['set', 1], ['set', 1], ['set', 2]]);
        assert.deepEqual(made.reports, []);
        assert.equal(Object.getOwnPropertyDescriptor(store, 'delete'), undefined);
    });

    it('wraps nothing on a window without a cookie store', function () {
        const made = guarded();

        assert.deepEqual(made.logger.lines, []);
        assert.ok(Object.getOwnPropertyDescriptor(made.doc, 'cookie'));
    });
});

describe('guard-cookie part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const canonical = map(load('config')['document'], 'document');

    /**
     * A first page view under opt-in: nothing is decided, so only the essential category is allowed
     *
     * @param {unknown} slice
     */
    function page(slice) {
        const win = Object.assign(fakeWindow(), guardWindow());
        const codes = REQUIRED_PARTS.concat(['pattern', 'guard-cookie']);
        const doc = new FakeDocument({
            now: NOW,
            elements: {
                [SETTINGS_ID]: {
                    textContent: JSON.stringify({
                        ...canonical,
                        model: 'opt_in',
                        privacySignal: false,
                        active: codes,
                        parts: { pattern: DECLARED, 'guard-cookie': slice }
                    })
                }
            }
        });
        runAssembled(assemble(codes), { window: win, document: doc });

        return { win: win, doc: doc };
    }

    it('refuses what the visitor has not allowed before a decision and writes what the store needs', function () {
        const made = page(STRICT);
        write(made.doc, ['_ga=1', 'tracker_id=1', 'form_key=Xy12; path=/']);

        assert.deepEqual(made.doc.writes, ['form_key=Xy12; path=/']);
        assert.deepEqual(made.win.console.lines, []);
    });

    it('lets undeclared names through under the declared mode', function () {
        const made = page(OPEN);
        write(made.doc, ['_ga=1', 'tracker_id=1']);

        assert.deepEqual(made.doc.writes, ['tracker_id=1']);
    });
});
