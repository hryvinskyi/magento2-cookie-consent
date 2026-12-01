/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The script guard, loaded through the isolating loader in front of a fake document's `createElement`, with a fake
 * kernel and the real `rule` library: what a created script or embed turns into, what is left as the page made it,
 * and what happens when the guard cannot do its work. The whole path runs with the real gates part observing the
 * same document, and the last group inside the assembled runtime, where the composition root makes the guard after
 * the kernel.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { FakeDom, FakeElement } from './fakes/dom.mjs';
import { consentView, fakeKernel } from './fakes/kernel.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';
import { bool, load, map, records, string, strings } from './vectors.mjs';

/** The codes of the policy's categories, as the gates slice lists them */
const CODES = Object.freeze(['necessary', 'preferences', 'statistics', 'marketing']);

/** The store's rules for script and embed addresses, as the guard's settings slice lists them */
const RULES = Object.freeze([
    Object.freeze({ target: 'script_src', pattern: 'tracker.example', category: 'marketing', label: 'Ads' }),
    Object.freeze({ target: 'script_src', pattern: 'stats.example/js/', category: 'statistics', label: '' }),
    Object.freeze({
        target: 'embed_src',
        pattern: 'www.video.example/embed/',
        category: 'marketing',
        label: 'Video player'
    }),
    Object.freeze({ target: 'embed_src', pattern: 'maps.example', category: 'preferences', label: '' })
]);

/** The guard's settings slice: the rules, and no page on which nothing is held back */
const SETTINGS = Object.freeze({ rules: RULES, skip: Object.freeze([]) });

const TRACKER = 'https://tracker.example/tag.js?id=1';
const STATS = 'https://stats.example/js/s.js';
const LIBRARY = 'https://cdn.example/library.js';
const VIDEO = 'https://www.video.example/embed/abc';
const MAP = 'https://maps.example/embed?q=shop';

/**
 * The guard over a fresh fake document, with the given consent and settings, on a page at the given path
 *
 * @param {{allowed?: readonly string[], slice?: unknown, dom?: FakeDom, pathname?: string}} [options]
 */
function guarded(options = {}) {
    const dom = options.dom ?? new FakeDom();
    const kernel = fakeKernel({ view: consentView(options.allowed ?? ['necessary']) });
    const logger = recordingLogger();
    loadPart('guard-script')({
        doc: dom,
        win: Object.assign(dom.observerWindow(), { location: { pathname: options.pathname ?? '/' } }),
        logger: logger,
        kernel: kernel,
        rule: loadPart('rule')(),
        slice: 'slice' in options ? options.slice : SETTINGS
    });

    return { dom: dom, kernel: kernel, logger: logger, infos: logger.infos };
}

/**
 * @param {FakeElement} element
 * @returns {Record<string, string>}
 */
function attributes(element) {
    return Object.fromEntries(element.attrs);
}

/**
 * The calls the consent was asked, by category
 *
 * @param {ReturnType<typeof fakeKernel>} kernel
 * @returns {unknown[]}
 */
function asked(kernel) {
    return kernel.calls.filter(function (call) {
        return call[0] === 'allows';
    }).map(function (call) {
        return call[1];
    });
}

/**
 * The ways a page gives a created element its address
 *
 * @type {readonly (readonly [string, (element: FakeElement, address: string) => void])[]}
 */
const WAYS = [
    ['the src property', function (element, address) {
        element.src = address;
    }],
    ['setAttribute', function (element, address) {
        element.setAttribute('src', address);
    }],
    ['setAttribute with an upper-case name', function (element, address) {
        element.setAttribute('SRC', address);
    }]
];

describe('guard-script part', function () {
    it('returns every other element as the original made it, for the receiver and arguments given', function () {
        const dom = new FakeDom();
        const original = dom.createElement;
        /** @type {[unknown, unknown[], FakeElement][]} */
        const calls = [];
        dom.createElement = function (tag) {
            const made = original.call(this, tag);
            calls.push([this, Array.from(arguments), made]);

            return made;
        };
        const made = guarded({ dom: dom });
        const fresh = Object.getOwnPropertyNames(new FakeElement(dom, 'div'));

        ['div', 'img', 'A', 'constructor', '__proto__', 'scripts', 'frame'].forEach(function (tag, index) {
            /** @type {unknown} */
            const element = Reflect.apply(dom.createElement, dom, [tag, { is: 'shop-widget' }]);

            assert.equal(element, calls[index]?.[2]);
            assert.equal(calls[index]?.[0], dom);
            assert.deepEqual(calls[index]?.[1], [tag, { is: 'shop-widget' }]);
            assert.deepEqual(Object.getOwnPropertyNames(element), fresh, tag);
        });
        assert.deepEqual(made.kernel.calls, []);
        assert.deepEqual(made.logger.lines, []);
    });

    it('lets a script and an embed whose address no rule names be made as the page asks', function () {
        const made = guarded();
        const script = made.dom.createElement('script');
        script.src = LIBRARY;
        script.setAttribute('async', '');
        script.type = 'module';
        const frame = made.dom.createElement('iframe');
        frame.setAttribute('src', 'https://www.video.example/watch/abc');

        assert.deepEqual(attributes(script), { src: LIBRARY, async: '', type: 'module' });
        assert.equal(script.src, LIBRARY);
        assert.deepEqual(attributes(frame), { src: 'https://www.video.example/watch/abc' });
        assert.deepEqual(asked(made.kernel), []);
        assert.deepEqual(made.logger.lines, []);
    });

    WAYS.forEach(function (way) {
        it('holds back a script of a refused category given its address by ' + way[0], function () {
            const made = guarded();
            const script = made.dom.createElement('script');
            script.setAttribute('async', '');
            way[1](script, TRACKER);

            assert.deepEqual(attributes(script), {
                async: '',
                type: 'text/plain',
                'data-consent-category': 'marketing',
                src: TRACKER
            });
            assert.equal(script.matches('script[type="text/plain"][data-consent-category]'), true);
            assert.deepEqual(asked(made.kernel), ['marketing']);
        });

        it('holds back an embed of a refused category given its address by ' + way[0], function () {
            const made = guarded();
            const frame = made.dom.createElement('iframe');
            way[1](frame, VIDEO);

            assert.deepEqual(attributes(frame), {
                'data-consent-src': VIDEO,
                'data-consent-category': 'marketing',
                'data-consent-label': 'Video player'
            });
            assert.equal(frame.src, '');
            assert.equal(frame.matches('[data-consent-src][data-consent-category]:not([src]):not(script)'), true);
        });
    });

    it('writes no label for an embed whose rule has none', function () {
        const made = guarded();
        const frame = made.dom.createElement('iframe');
        frame.src = MAP;

        assert.deepEqual(attributes(frame), { 'data-consent-src': MAP, 'data-consent-category': 'preferences' });
    });

    it('keeps the type a script had as the server gate does: a module type, never a classic one', function () {
        [
            ['module', { 'data-consent-type': 'module' }],
            ['text/javascript', {}],
            [' Application/X-JavaScript ', {}],
            ['text/javascript1.5', {}],
            ['text/jscript', {}],
            ['', {}],
            ['text/javascript; charset=utf-8', { 'data-consent-type': 'text/javascript; charset=utf-8' }]
        ].forEach(function (pair) {
            const made = guarded();
            const script = made.dom.createElement('script');
            script.type = String(pair[0]);
            script.src = TRACKER;

            assert.deepEqual(attributes(script), {
                type: 'text/plain',
                'data-consent-category': 'marketing',
                src: TRACKER,
                ...Object(pair[1])
            }, String(pair[0]));
        });
    });

    it('keeps a type given to a held-back script after its address where the gates part reads it', function () {
        const made = guarded();
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        script.type = 'module';

        assert.equal(script.getAttribute('type'), 'text/plain');
        assert.equal(script.getAttribute('data-consent-type'), 'module');

        script.setAttribute('Type', 'text/javascript');

        assert.deepEqual(attributes(script), {
            type: 'text/plain',
            'data-consent-category': 'marketing',
            src: TRACKER
        });
    });

    it('hands a setAttribute call without a value to the original, which decides what it means', function () {
        const made = guarded();
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        Reflect.apply(script.setAttribute, script, ['type']);

        assert.equal(script.getAttribute('type'), 'undefined');
        assert.equal(script.hasAttribute('data-consent-type'), false);
    });

    it('judges a held-back element again when the page gives it another address', function () {
        const made = guarded();
        const script = made.dom.createElement('script');
        script.type = 'module';
        script.src = TRACKER;
        script.src = STATS;
        const frame = made.dom.createElement('iframe');
        frame.src = MAP;
        frame.src = VIDEO;
        frame.setAttribute('src', VIDEO);

        assert.deepEqual(attributes(script), {
            type: 'text/plain',
            'data-consent-type': 'module',
            'data-consent-category': 'statistics',
            src: STATS
        });
        assert.deepEqual(attributes(frame), {
            'data-consent-src': VIDEO,
            'data-consent-category': 'marketing',
            'data-consent-label': 'Video player'
        });
    });

    it('leaves alone an address whose category is allowed at the time, and never looks at it again', function () {
        const made = guarded({ allowed: ['necessary', 'marketing'] });
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        const frame = made.dom.createElement('iframe');
        frame.setAttribute('src', VIDEO);
        made.kernel.state.view = consentView(['necessary']);
        script.src = STATS;
        script.type = 'module';
        frame.src = VIDEO + '?t=2';

        assert.deepEqual(attributes(script), { src: STATS, type: 'module' });
        assert.deepEqual(attributes(frame), { src: VIDEO + '?t=2' });
        assert.deepEqual(asked(made.kernel), ['marketing', 'marketing']);
    });

    it('leaves alone an element the page marked with a category itself', function () {
        const made = guarded();
        const script = made.dom.createElement('script');
        script.setAttribute('data-consent-category', 'necessary');
        script.src = TRACKER;
        script.type = 'module';
        const frame = made.dom.createElement('iframe');
        frame.setAttribute('data-consent-category', 'necessary');
        frame.setAttribute('src', VIDEO);

        assert.deepEqual(attributes(script), { 'data-consent-category': 'necessary', src: TRACKER, type: 'module' });
        assert.deepEqual(attributes(frame), { 'data-consent-category': 'necessary', src: VIDEO });
        assert.deepEqual(asked(made.kernel), []);
    });

    it('does not judge the text of an inline script', function () {
        const made = guarded();
        const script = made.dom.createElement('script');
        script.text = 'load("' + TRACKER + '")';
        script.setAttribute('id', 'inline');

        assert.deepEqual(attributes(script), { id: 'inline' });
        assert.deepEqual(asked(made.kernel), []);
    });

    it('watches elements whatever the case of the tag name, the second argument or the receiver', function () {
        const made = guarded();
        const other = new FakeDom();
        /** @type {unknown} */
        const upper = Reflect.apply(made.dom.createElement, made.dom, ['SCRIPT', { is: 'shop-loader' }]);
        const frame = made.dom.createElement('IFrame');
        const foreign = made.dom.createElement.call(other, 'script');
        if (!(upper instanceof FakeElement)) {
            throw new Error('No element was made');
        }
        upper.src = TRACKER;
        frame.src = VIDEO;
        foreign.src = TRACKER;

        assert.equal(upper.getAttribute('data-consent-category'), 'marketing');
        assert.equal(frame.getAttribute('data-consent-src'), VIDEO);
        assert.equal(foreign.owner, other);
        assert.equal(foreign.getAttribute('type'), 'text/plain');
        assert.deepEqual(made.logger.lines, []);
    });

    it('wraps createElement once, on the document itself', function () {
        const made = guarded();

        assert.equal(Object.prototype.hasOwnProperty.call(made.dom, 'createElement'), true);
        assert.equal(Object.getPrototypeOf(made.dom).createElement, FakeDom.prototype.createElement);
        assert.equal(Object.getOwnPropertyDescriptor(made.dom, 'createElement')?.enumerable, true);
    });

    [
        ['a bare list of rules', RULES],
        ['an object without rules', { skip: [] }],
        ['an object whose rules are an object', { rules: { 0: RULES[0] }, skip: [] }],
        ['text', 'tracker.example'],
        ['null', null],
        ['nothing', undefined],
        ['rules that are tuples', { rules: [['script_src', 'tracker.example', 'marketing', 'Ads']], skip: [] }],
        ['rules holding an inline rule', {
            rules: [RULES[0], { target: 'script_inline', pattern: 'track(', category: 'marketing', label: '' }],
            skip: []
        }],
        ['rules holding one without a label', {
            rules: [{ target: 'script_src', pattern: 'tracker.example', category: 'marketing' }],
            skip: []
        }],
        ['rules holding a pattern that is no text', {
            rules: [{ target: 'embed_src', pattern: 7, category: 'marketing', label: '' }],
            skip: []
        }]
    ].forEach(function (pair) {
        it('logs one line and leaves the page as it was for a slice that is ' + pair[0], function () {
            const made = guarded({ slice: pair[1] });
            const script = made.dom.createElement('script');
            script.src = TRACKER;

            assert.equal(Object.prototype.hasOwnProperty.call(made.dom, 'createElement'), false);
            assert.deepEqual(attributes(script), { src: TRACKER });
            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.logger.lines[0]?.[0], 'warn');
        });
    });

    it('installs nothing and logs nothing for a store without an address rule', function () {
        const made = guarded({ slice: { rules: [], skip: [] } });

        assert.equal(Object.prototype.hasOwnProperty.call(made.dom, 'createElement'), false);
        assert.deepEqual(made.logger.lines, []);
    });

    it('logs one line and leaves the page working when createElement cannot be replaced', function () {
        const dom = new FakeDom();
        Object.defineProperty(dom, 'createElement', {
            value: FakeDom.prototype.createElement,
            writable: false,
            configurable: false,
            enumerable: true
        });
        const made = guarded({ dom: dom });
        const script = dom.createElement('script');
        script.src = TRACKER;

        assert.equal(dom.createElement, FakeDom.prototype.createElement);
        assert.deepEqual(attributes(script), { src: TRACKER });
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'warn');
    });

    it('logs one line and installs nothing when the document has no createElement to wrap', function () {
        const dom = new FakeDom();
        Object.defineProperty(dom, 'createElement', { value: undefined, writable: true, configurable: true });
        const made = guarded({ dom: dom });

        assert.equal(dom.createElement, undefined);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'warn');
    });

    it('makes the write as the page asked when judging it fails, and logs the first failure only', function () {
        const made = guarded();
        made.kernel.allows = function () {
            throw new Error('consent unavailable');
        };
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        const frame = made.dom.createElement('iframe');
        frame.setAttribute('src', VIDEO);

        assert.deepEqual(attributes(script), { src: TRACKER });
        assert.deepEqual(attributes(frame), { src: VIDEO });
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'error');
    });

    it('returns an element it cannot watch as the original made it, and logs it', function () {
        const dom = new FakeDom();
        const odd = { localName: 'script', setAttribute: function () {} };
        Object.defineProperty(dom, 'createElement', {
            value: function () {
                return odd;
            },
            writable: true,
            configurable: true
        });
        const made = guarded({ dom: dom });
        /** @type {unknown} */
        const element = Reflect.apply(dom.createElement, dom, ['script']);

        assert.equal(element, odd);
        assert.deepEqual(Object.getOwnPropertyNames(odd), ['localName', 'setAttribute']);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'error');
    });
});

describe('guard-script part on the store\'s never-block pages', function () {
    /** The page paths the guard's settings list, as the server joins them for a store under `/de/` */
    const SKIP = Object.freeze(['/de/checkout', '/de/customer/account/']);

    /**
     * The guard with the rules and the given never-block pages, on a page at the path
     *
     * @param {unknown} skip
     * @param {string} pathname
     */
    function on(skip, pathname) {
        return guarded({ slice: { rules: RULES, skip: skip }, pathname: pathname });
    }

    /**
     * @param {ReturnType<typeof guarded>} made
     * @returns {boolean}
     */
    function wrapped(made) {
        return Object.prototype.hasOwnProperty.call(made.dom, 'createElement');
    }

    it('holds nothing back on a never-block page and says so once in the console log', function () {
        const made = on(SKIP, '/de/checkout/onepage/success');
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        const frame = made.dom.createElement('iframe');
        frame.src = VIDEO;

        assert.equal(wrapped(made), false);
        assert.deepEqual(attributes(script), { src: TRACKER });
        assert.deepEqual(attributes(frame), { src: VIDEO });
        assert.deepEqual(asked(made.kernel), []);
        assert.equal(made.infos.length, 1);
        assert.deepEqual(made.logger.lines, []);
    });

    it('holds back on a page whose path only starts with the same letters', function () {
        const made = on(SKIP, '/de/checkoutx');
        const script = made.dom.createElement('script');
        script.src = TRACKER;

        assert.equal(wrapped(made), true);
        assert.equal(script.getAttribute('type'), 'text/plain');
        assert.deepEqual(made.infos, []);
        assert.deepEqual(made.logger.lines, []);
    });

    it('leaves markup the page held back by hand closed on a never-block page while its category is refused',
        function () {
            const dom = new FakeDom();
            const kernel = fakeKernel({ view: consentView(['necessary']) });
            const logger = recordingLogger();
            const gates = loadPart('gates')({
                doc: dom,
                win: dom.observerWindow(),
                logger: logger,
                slice: CODES,
                ui: { embed: function () {} }
            });
            loadPart('guard-script')({
                doc: dom,
                win: Object.assign(dom.observerWindow(), { location: { pathname: '/de/checkout' } }),
                logger: logger,
                kernel: kernel,
                rule: loadPart('rule')(),
                slice: { rules: RULES, skip: SKIP }
            });
            const byHand = dom.element('script', {
                type: 'text/plain',
                'data-consent-category': 'marketing',
                src: TRACKER
            });
            dom.body.append(byHand);
            gates.apply(kernel.current());

            assert.equal(byHand.getAttribute('type'), 'text/plain');
            assert.equal(dom.inserted.length, 0);
            assert.equal(gates.hasRun('marketing'), false);

            kernel.state.view = consentView(['necessary', 'marketing']);
            gates.apply(kernel.current());

            assert.deepEqual(dom.inserted.map(function (entry) {
                return entry.attributes;
            }), [{ src: TRACKER }]);
        }
    );

    [
        ['text', '/de/checkout'],
        ['missing', undefined],
        ['an object', { 0: '/de/checkout' }]
    ].forEach(function (pair) {
        it('logs one line and still holds back when the never-block pages are ' + pair[0], function () {
            const made = guarded({
                slice: pair[1] === undefined ? { rules: RULES } : { rules: RULES, skip: pair[1] },
                pathname: '/de/checkout'
            });
            const script = made.dom.createElement('script');
            script.src = TRACKER;

            assert.equal(wrapped(made), true);
            assert.equal(script.getAttribute('type'), 'text/plain');
            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.logger.lines[0]?.[0], 'warn');
            assert.deepEqual(made.infos, []);
        });
    });

    it('drops an item that is not a path with one line and stands down by the paths that are', function () {
        const made = on([7, null, '/de/checkout'], '/de/checkout/cart');

        assert.equal(wrapped(made), false);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'warn');
        assert.equal(made.infos.length, 1);
    });

    describe('the shared skip-path vector', function () {
        records(load('skip-path'), 'cases').forEach(function (entry) {
            const name = string(entry, 'name');
            const skipped = bool(entry, 'skipped');

            it(name + ': ' + string(entry, 'request') + (skipped ? ' is' : ' is not') + ' a never-block page',
                function () {
                    const made = on(strings(entry, 'paths'), string(entry, 'request'));
                    const script = made.dom.createElement('script');
                    script.src = TRACKER;

                    assert.equal(wrapped(made), !skipped);
                    assert.equal(script.getAttribute('type'), skipped ? null : 'text/plain');
                    assert.equal(made.infos.length, skipped ? 1 : 0);
                    assert.deepEqual(made.logger.lines, []);
                }
            );
        });
    });
});

describe('guard-script part with the gates part observing', function () {
    /** The own properties of an element nothing watches */
    const FRESH = Object.getOwnPropertyNames(new FakeElement(new FakeDom(), 'script'));

    /**
     * The gates part and the guard over one fake document, with the same consent
     */
    function page() {
        const dom = new FakeDom();
        const kernel = fakeKernel({ view: consentView(['necessary']) });
        const logger = recordingLogger();
        const gates = loadPart('gates')({
            doc: dom,
            win: dom.observerWindow(),
            logger: logger,
            slice: CODES,
            ui: { embed: function () {} }
        });
        loadPart('guard-script')({
            doc: dom,
            win: dom.observerWindow(),
            logger: logger,
            kernel: kernel,
            rule: loadPart('rule')(),
            slice: SETTINGS
        });
        gates.apply(kernel.current());

        return { dom: dom, kernel: kernel, logger: logger, gates: gates };
    }

    /**
     * Appends the elements as a page does, and tells the observers as the browser would
     *
     * @param {FakeDom} dom
     * @param {FakeElement[]} elements
     * @returns {void}
     */
    function append(dom, elements) {
        dom.body.append(...elements);
        dom.mutate(elements);
    }

    it('keeps a created script and embed of a refused category closed, and opens each once it is allowed', function () {
        const made = page();
        const script = made.dom.createElement('script');
        script.setAttribute('async', '');
        script.src = TRACKER;
        const frame = made.dom.createElement('iframe');
        frame.src = VIDEO;
        append(made.dom, [script, frame]);

        assert.equal(script.getAttribute('type'), 'text/plain');
        assert.equal(made.dom.inserted.length, 0);
        assert.equal(frame.hasAttribute('src'), false);
        assert.equal(made.gates.hasRun('marketing'), false);

        made.kernel.state.view = consentView(['necessary', 'marketing']);
        made.gates.apply(made.kernel.current());
        made.gates.apply(made.kernel.current());
        made.dom.mutate([script, frame]);

        assert.equal(made.dom.inserted.length, 1);
        assert.deepEqual(made.dom.inserted[0]?.attributes, { async: '', src: TRACKER });
        assert.equal(made.dom.body.children[0], made.dom.inserted[0]?.element);
        assert.deepEqual(Object.getOwnPropertyNames(made.dom.inserted[0]?.element), FRESH);
        assert.equal(frame.getAttribute('src'), VIDEO);
        assert.equal(made.gates.hasRun('marketing'), true);
        assert.deepEqual(made.logger.lines, []);
    });

    it('opens a script the markup put behind an allowed category once, whatever category a rule gives its address',
        function () {
            const made = page();
            const gated = made.dom.element('script', {
                type: 'text/plain',
                'data-consent-category': 'statistics',
                src: TRACKER
            });
            made.dom.body.append(gated);
            made.kernel.state.view = consentView(['necessary', 'statistics']);
            made.gates.apply(made.kernel.current());
            made.gates.apply(made.kernel.current());
            const opened = made.dom.inserted[0]?.element;
            made.dom.mutate(opened === undefined ? [] : [opened]);

            assert.equal(made.dom.inserted.length, 1);
            assert.deepEqual(made.dom.inserted[0]?.attributes, { src: TRACKER });
            assert.equal(made.dom.body.children[0], opened);
            assert.deepEqual(Object.getOwnPropertyNames(opened), FRESH);
            assert.equal(made.gates.hasRun('statistics'), true);
            assert.deepEqual(asked(made.kernel), []);
            assert.deepEqual(made.logger.lines, []);
        }
    );

    it('opens a held-back module script as a module', function () {
        const made = page();
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        script.type = 'module';
        append(made.dom, [script]);
        made.kernel.state.view = consentView(['necessary', 'marketing']);
        made.gates.apply(made.kernel.current());

        assert.deepEqual(made.dom.inserted.map(function (entry) {
            return entry.attributes;
        }), [{ src: TRACKER, type: 'module' }]);
    });

    it('leaves a created script whose category is allowed to run as it is', function () {
        const made = page();
        made.kernel.state.view = consentView(['necessary', 'marketing']);
        made.gates.apply(made.kernel.current());
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        append(made.dom, [script]);

        assert.deepEqual(attributes(script), { src: TRACKER });
        assert.deepEqual(made.dom.inserted, []);
    });
});

describe('guard-script part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const canonical = map(load('config')['document'], 'document');
    const slices = map(canonical['parts'], 'parts');

    /**
     * A first page view under opt-in, with the gates and the guard in the page
     */
    function page() {
        const codes = REQUIRED_PARTS.concat(['rule', 'gates', 'guard-script']);
        const settings = JSON.stringify({
            ...canonical,
            model: 'opt_in',
            privacySignal: false,
            active: codes,
            parts: { ...slices, gates: CODES, 'guard-script': SETTINGS }
        });
        const dom = new FakeDom({ now: Date.now(), elements: { [SETTINGS_ID]: { textContent: settings } } });
        const win = Object.assign(fakeWindow(), dom.observerWindow());
        runAssembled(assemble(codes), { window: win, document: dom });

        return { dom: dom, win: win };
    }

    it('holds back what a page creates before a decision, and the gates open it after one', function () {
        const made = page();
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        made.dom.body.append(script);
        made.dom.mutate([script]);

        assert.equal(script.getAttribute('type'), 'text/plain');
        assert.equal(made.dom.inserted.length, 0);

        const decidedAt = Math.floor(Date.now() / 1000) - 60;
        made.dom.put(
            'hryvinskyi_cookie_consent',
            '1.3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90.7.' + decidedAt + '.custom.necessary-marketing'
        );
        made.dom.dispatch('visibilitychange');

        assert.deepEqual(made.dom.inserted.map(function (entry) {
            return entry.attributes;
        }), [{ src: TRACKER }]);
        assert.deepEqual(made.win.console.lines, []);
    });
});

describe('guard-script part and the merchant\'s stored rules', function () {
    /** The same addresses, the first and the third from the merchant's stored rules, the others contributed */
    const STORED = Object.freeze({
        rules: Object.freeze([
            Object.freeze({ ...RULES[0], id: 7 }),
            RULES[1],
            Object.freeze({ ...RULES[2], id: 31 }),
            RULES[3]
        ]),
        skip: Object.freeze([])
    });

    it('writes the stored rule\'s id on a script and an embed it holds back', function () {
        const made = guarded({ slice: STORED });
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        const frame = made.dom.createElement('iframe');
        frame.setAttribute('src', VIDEO);

        assert.deepEqual(attributes(script), {
            type: 'text/plain',
            'data-consent-category': 'marketing',
            'data-consent-rule': '7',
            src: TRACKER
        });
        assert.deepEqual(attributes(frame), {
            'data-consent-src': VIDEO,
            'data-consent-category': 'marketing',
            'data-consent-label': 'Video player',
            'data-consent-rule': '31'
        });
        assert.deepEqual(made.logger.lines, []);
    });

    it('writes no id for a contributed rule, and takes away the one an earlier address\'s rule wrote', function () {
        const made = guarded({ slice: STORED });
        const script = made.dom.createElement('script');
        script.src = TRACKER;
        script.src = STATS;
        const frame = made.dom.createElement('iframe');
        frame.src = MAP;

        assert.equal(script.getAttribute('data-consent-category'), 'statistics');
        assert.equal(script.hasAttribute('data-consent-rule'), false);
        assert.deepEqual(attributes(frame), { 'data-consent-src': MAP, 'data-consent-category': 'preferences' });
    });

    it('writes no id for an address whose category is allowed: nothing is held back', function () {
        const made = guarded({ slice: STORED, allowed: ['necessary', 'marketing'] });
        const script = made.dom.createElement('script');
        script.src = TRACKER;

        assert.deepEqual(attributes(script), { src: TRACKER });
    });

    [
        ['zero', 0],
        ['a negative number', -3],
        ['a fraction', 1.5],
        ['a text', '7'],
        ['null', null]
    ].forEach(function (entry) {
        it('stands down with one line for a rule whose id is ' + entry[0], function () {
            const made = guarded({ slice: { rules: [{ ...RULES[0], id: entry[1] }], skip: [] } });

            assert.equal(Object.prototype.hasOwnProperty.call(made.dom, 'createElement'), false);
            assert.equal(made.logger.lines.length, 1);
        });
    });
});
