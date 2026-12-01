/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The composition root, run the way the page runs it: the part files and main.js joined into one closure, in a
 * context whose only globals are a fake window and document.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { load, map, plain, strings } from './vectors.mjs';

const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
const COOKIE = 'hryvinskyi_cookie_consent';
const canonical = map(load('config')['document'], 'document');
const ENDPOINTS = map(canonical['endpoints'], 'endpoints');
const SLICES = map(canonical['parts'], 'parts');

/** The parts the canonical document starts: the required ones, then those with a slice */
const ACTIVE = strings(canonical, 'active');

/**
 * An extension part, such as a vendor's signal: it writes what it was given and what it is told into the window
 *
 * @param {string} code
 * @returns {string}
 */
function signalPart(code) {
    return 'parts[\'' + code + '\'] = function (deps) {\n'
        + '    deps.win.events.push([\'' + code + ' got\', Object.keys(deps).sort(), deps.settings,\n'
        + '        Object.keys(deps.consent).sort(), Object.keys(deps.signals)]);\n'
        + '    deps.signals.register({ code: \'' + code + '\',\n'
        + '        onDefault: function (c) { deps.win.events.push([\'' + code + ' default\', c.allowed]); },\n'
        + '        onUpdate: function (c) { deps.win.events.push([\'' + code + ' update\', c.allowed]); } });\n'
        + '};';
}

/** An extension whose factory throws */
const BROKEN_PART = 'parts[\'broken\'] = function () { throw new Error(\'broken vendor part\'); };';

/**
 * Known optional parts that record when they are made and what they are asked; `api` hands the kernel to the
 * test through the window
 */
const OPTIONAL_PARTS = [
    'parts[\'gates\'] = function (deps) { deps.win.events.push([\'made gates\', typeof deps.ui.embed]);\n'
        + '    return { apply: function (c) { deps.win.events.push([\'apply\', c.allowed]); },\n'
        + '        hasRun: function () { return false; } }; };',
    'parts[\'ui-loader\'] = function (deps) { deps.win.events.push([\'made ui-loader\', typeof deps.load]);\n'
        + '    return { banner: function () { deps.win.events.push([\'banner\']); }, preferences: function () {},\n'
        + '        declaration: function () {}, embed: function () {}, trigger: function () {} }; };',
    'parts[\'receipt\'] = function (deps) { deps.win.events.push([\'made receipt\', deps.endpoint]);\n'
        + '    return { enqueue: function (r) { deps.win.events.push([\'enqueue\', r.method]); },\n'
        + '        sync: function () {} }; };',
    'parts[\'observer\'] = function (deps) { deps.win.events.push([\'made observer\', deps.endpoint]);\n'
        + '    return { report: function (names) { deps.win.events.push([\'report\', names]); } }; };',
    'parts[\'api\'] = function (deps) { deps.win.events.push([\'made api\']); deps.win.kernel = deps.kernel;\n'
        + '    return { ready: function (c) { deps.win.events.push([\'ready\', c.decided]); },\n'
        + '        changed: function (c) { deps.win.events.push([\'changed\', c.method]); } }; };',
    'parts[\'guard-cookie\'] = function (deps) { deps.win.events.push([\'made guard-cookie\']);\n'
        + '    deps.report([\'_unknown\'], \'cookie\', \'cdn.example\'); };',
    'parts[\'guard-script\'] = function (deps) { deps.win.events.push([\'made guard-script\', typeof deps.rule]); };'
];

const LIBRARIES = ['pattern', 'rule'];
const OPTIONAL_CODES = ['gates', 'ui-loader', 'receipt', 'observer', 'api', 'guard-cookie', 'guard-script'];
const RECEIPT_PART = OPTIONAL_PARTS[2] ?? '';
const API_PART = OPTIONAL_PARTS[4] ?? '';
const GUARD_SCRIPT_PART = OPTIONAL_PARTS[6] ?? '';

/** @type {DeclaredTracker[]} */
const DECLARED = [['form_key', 'cookie', 'necessary'], ['_ga', 'cookie', 'statistics']];

/** Wraps the pattern library so that each matcher it builds is written into the window */
const COUNTING_PATTERN = '(function () {\n'
    + '    var real = parts[\'pattern\'];\n'
    + '    parts[\'pattern\'] = function () { var made = real();\n'
    + '        return { refusal: made.refusal, isValid: made.isValid, matches: made.matches,\n'
    + '            matcher: function (d) { window.events.push([\'matcher\', null, d.length]);\n'
    + '                return made.matcher(d); } };\n'
    + '    };\n'
    + '})();';

/** The three parts that ask which tracker a name belongs to, each writing the matcher it got and its answer */
const MATCHER_USERS = [
    ['sweep', '{ sweep: function () {} }'],
    ['observer', '{ report: function () {} }'],
    ['guard-cookie', 'undefined']
].map(function (pair) {
    return 'parts[\'' + pair[0] + '\'] = function (deps) {\n'
        + '    window.events.push([\'' + pair[0] + '\', deps.declared, deps.declared.match(\'_ga\', \'cookie\')]);\n'
        + '    return ' + pair[1] + '; };';
});

/** The library and the three parts that ask it */
const MATCHING = ['pattern', 'sweep', 'observer', 'guard-cookie'];

/**
 * A page with the given settings text, or none when it is null
 *
 * @param {string | null} settings
 * @param {{privacySignal?: boolean}} [options]
 */
function pageWith(settings, options = {}) {
    const win = fakeWindow(options);
    const doc = new FakeDocument({
        now: Date.now(),
        elements: settings === null ? {} : { [SETTINGS_ID]: { textContent: settings } }
    });

    return { win: win, doc: doc };
}

/**
 * @param {string} script
 * @param {ReturnType<typeof pageWith>} page
 * @returns {import('node:vm').Context}
 */
function run(script, page) {
    return runAssembled(script, { window: page.win, document: page.doc });
}

/**
 * The settings document with some fields changed, as the page prints it
 *
 * @param {Record<string, unknown>} [changes]
 * @returns {string}
 */
function settingsText(changes = {}) {
    return JSON.stringify({ ...canonical, ...changes });
}

/**
 * The settings document that starts the required parts and the given ones, with some fields changed
 *
 * @param {readonly string[]} codes
 * @param {Record<string, unknown>} [changes]
 * @returns {string}
 */
function settingsStarting(codes, changes = {}) {
    return settingsText({ active: REQUIRED_PARTS.concat(codes), ...changes });
}

const CORE = assemble(REQUIRED_PARTS, [signalPart('signal-native')]);

describe('main.js in the assembled runtime', function () {
    it('boots without the libraries, and an extension part registers a signal that is told the default', function () {
        const page = pageWith(settingsText());
        const context = run(CORE, page);

        assert.deepEqual(plain(page.win.events), [
            ['signal-native got', ['consent', 'doc', 'logger', 'policy', 'settings', 'signals', 'test', 'win'],
                SLICES['signal-native'],
                ['allows', 'current', 'subscribe'], ['register']],
            ['signal-native default', ['necessary']]
        ]);
        assert.deepEqual(page.win.console.lines, []);
        assert.deepEqual(Object.keys(context), ['window', 'document']);
    });

    it('tells the extension the stored consent after the default', function () {
        const page = pageWith(settingsText());
        const decidedAt = Math.floor(Date.now() / 1000) - 60;
        page.doc.put(COOKIE, '1.3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90.7.' + decidedAt + '.custom.necessary-statistics');
        run(CORE, page);

        assert.deepEqual(plain(page.win.events.slice(1)), [
            ['signal-native default', ['necessary']],
            ['signal-native update', ['necessary', 'statistics']]
        ]);
    });

    ['opt_in', 'opt_out', 'notice'].forEach(function (model) {
        it('applies the browser privacy signal under ' + model + ' by writing a gpc consent', function () {
            const page = pageWith(settingsText({ model: model }), { privacySignal: true });
            run(CORE, page);

            assert.match(
                page.doc.cookie,
                /^hryvinskyi_cookie_consent=1\.[0-9a-f-]{36}\.7\.[0-9]{10}\.gpc\.necessary$/
            );
            assert.deepEqual(plain(page.win.events.slice(1)), [
                ['signal-native default', ['necessary']],
                ['signal-native update', ['necessary']]
            ]);
        });
    });

    [false, true].forEach(function (test) {
        it('tells an extension part whether the page view is a test request: ' + test, function () {
            const page = pageWith(settingsStarting(['visits'], { test: test }));
            run(assemble(REQUIRED_PARTS, [
                'parts[\'visits\'] = function (deps) { deps.win.events.push([\'test\', deps.test]); };'
            ]), page);

            assert.deepEqual(plain(page.win.events), [['test', test]]);
            assert.equal(Reflect.has(page.win, 'test'), false);
        });
    });

    it('writes no line of the console log before the settings turned it on', function () {
        const page = pageWith(settingsText({ log: true }));
        const codes = REQUIRED_PARTS.filter(function (code) {
            return code !== 'signals';
        });
        run(assemble(codes), page);

        assert.deepEqual(page.win.console.lines.map(function (line) {
            return line[0];
        }), ['error']);
    });

    it('writes the console log once the settings turned it on', function () {
        const page = pageWith(settingsText({ log: true }));
        run(CORE, page);

        assert.deepEqual(page.win.console.lines.map(function (line) {
            return line.slice(0, 3);
        }), [['info', '[hryvinskyi-cookie-consent]', 'Booted: undecided']]);
    });

    it('stands in for an absent UI loader with requests that do nothing', function () {
        const page = pageWith(settingsStarting(['api']));
        const decidedAt = Math.floor(Date.now() / 1000) - 60;
        page.doc.put(COOKIE, '1.3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90.7.' + decidedAt + '.custom.necessary-statistics');
        run(assemble(REQUIRED_PARTS, [API_PART]), page);
        /** @type {unknown} */
        const kernel = Reflect.get(page.win, 'kernel');
        Reflect.apply(Reflect.get(Object(kernel), 'submit'), undefined, [
            { method: 'accept_all', chosen: [], source: 'api' }
        ]);

        assert.deepEqual(plain(page.win.events), [['made api'], ['ready', true], ['changed', 'accept_all']]);
        assert.deepEqual(page.win.console.lines, []);
    });

    [
        ['no settings element', null],
        ['settings that are not JSON', '{"v": 1,'],
        ['settings the parser refuses', settingsText({ v: 1 })]
    ].forEach(function (pair) {
        it('runs nothing and logs one line with ' + pair[0], function () {
            const page = pageWith(pair[1] ?? null);
            run(CORE, page);

            assert.deepEqual(page.win.events, []);
            assert.deepEqual(page.doc.writes, []);
            assert.equal(page.win.console.lines.length, 1);
            assert.equal(page.win.console.lines[0]?.[0], 'error');
        });
    });

    it('names the field the parser refused, and no value', function () {
        const page = pageWith(settingsText({ v: 1 }));
        run(CORE, page);

        assert.match(String(page.win.console.lines[0]?.[3]), /refused at \$\.v$/);
    });

    it('runs nothing and logs one line naming a required part that is missing', function () {
        const page = pageWith(settingsText());
        const codes = REQUIRED_PARTS.filter(function (code) {
            return code !== 'signals';
        });
        run(assemble(codes, [signalPart('signal-native')]), page);

        assert.deepEqual(page.win.events, []);
        assert.equal(page.win.console.lines.length, 1);
        assert.match(String(page.win.console.lines[0]?.[3]), /missing: signals$/);
    });

    it('runs nothing when the kernel cannot be made', function () {
        const page = pageWith(settingsText());
        run(assemble(REQUIRED_PARTS, [signalPart('signal-native'), 'parts[\'kernel\'] = function () {\n'
            + '    throw new Error(\'broken kernel\'); };']), page);

        assert.deepEqual(page.win.events, []);
        assert.equal(page.win.console.lines.length, 1);
    });

    it('logs an extension whose factory throws and runs the others', function () {
        const page = pageWith(settingsText({ active: ACTIVE.concat(['broken']) }));
        run(assemble(REQUIRED_PARTS, [BROKEN_PART, signalPart('signal-native')]), page);

        assert.deepEqual(plain(page.win.events.map(function (event) {
            return Array.isArray(event) ? event[0] : null;
        })), ['signal-native got', 'signal-native default']);
        assert.equal(page.win.console.lines.length, 1);
        assert.equal(page.win.console.lines[0]?.[2], 'Part broken failed');
    });

    it('wires the known optional parts in order, before the extensions and the boot', function () {
        const page = pageWith(settingsStarting(LIBRARIES.concat(OPTIONAL_CODES, ['signal-native']), {
            parts: { ...SLICES, pattern: [] }
        }));
        run(assemble(REQUIRED_PARTS.concat(LIBRARIES), OPTIONAL_PARTS.concat([signalPart('signal-native')])), page);

        assert.deepEqual(plain(page.win.events.map(function (event) {
            return Array.isArray(event) ? event.slice(0, 2) : null;
        })), [
            ['made ui-loader', 'function'],
            ['made gates', 'function'],
            ['made receipt', ENDPOINTS['decisions']],
            ['made observer', ENDPOINTS['observations']],
            ['made api'],
            ['made guard-cookie'],
            ['report', ['_unknown']],
            ['made guard-script', 'object'],
            ['signal-native got', ['consent', 'doc', 'logger', 'policy', 'settings', 'signals', 'test', 'win']],
            ['signal-native default', ['necessary']],
            ['apply', ['necessary']],
            ['ready', false],
            ['banner']
        ]);
        assert.deepEqual(page.win.console.lines, []);
    });

    it('does not make a part whose library is missing, warns once, and still boots', function () {
        const page = pageWith(settingsStarting(['sweep', 'api', 'guard-script']));
        run(assemble(REQUIRED_PARTS.concat(['sweep']), [API_PART, GUARD_SCRIPT_PART]), page);

        assert.deepEqual(plain(page.win.events), [['made api'], ['ready', false]]);
        assert.deepEqual(page.win.console.lines.map(function (line) {
            return line.slice(0, 3);
        }), [
            ['warn', '[hryvinskyi-cookie-consent]', 'Part sweep needs part pattern, which is not in the page'],
            ['warn', '[hryvinskyi-cookie-consent]', 'Part guard-script needs part rule, which is not in the page']
        ]);
    });

    it('builds one matcher from the declared trackers and hands that one to every part that asks', function () {
        const page = pageWith(settingsStarting(MATCHING, { parts: { pattern: DECLARED } }));
        run(assemble(REQUIRED_PARTS.concat(['pattern']), [COUNTING_PATTERN].concat(MATCHER_USERS)), page);
        const events = page.win.events.filter(Array.isArray);

        assert.deepEqual(plain(events.map(function (event) {
            return [event[0], event[2]];
        })), [
            ['matcher', 2],
            ['sweep', ['_ga', 'cookie', 'statistics']],
            ['observer', ['_ga', 'cookie', 'statistics']],
            ['guard-cookie', ['_ga', 'cookie', 'statistics']]
        ]);
        assert.equal(events[1]?.[1], events[2]?.[1]);
        assert.equal(events[2]?.[1], events[3]?.[1]);
        assert.deepEqual(page.win.console.lines, []);
    });

    [
        ['a slice that is not a list', 'trackers'],
        ['a triple of a kind no script sees', [['db', 'indexed_db', 'statistics']]],
        ['a pair', [['_ga', 'cookie']]],
        ['no slice', undefined]
    ].forEach(function (pair) {
        it('gives the parts a matcher that matches nothing for ' + pair[0] + ', warned once', function () {
            const page = pageWith(settingsStarting(MATCHING, {
                parts: pair[1] === undefined ? {} : { pattern: pair[1] }
            }));
            run(assemble(REQUIRED_PARTS.concat(['pattern']), MATCHER_USERS), page);

            assert.deepEqual(plain(page.win.events.filter(Array.isArray).map(function (event) {
                return [event[0], event[2]];
            })), [['sweep', null], ['observer', null], ['guard-cookie', null]]);
            assert.equal(page.win.console.lines.length, 1);
            assert.equal(page.win.console.lines[0]?.[0], 'warn');
        });
    });

    it('stands in for absent optional parts and sweeps what a withdrawal took away', function () {
        const page = pageWith(settingsStarting(['pattern', 'sweep', 'api'], {
            parts: {
                pattern: [
                    ['hryvinskyi_cookie_consent', 'cookie', 'necessary'],
                    ['form_key', 'cookie', 'necessary'],
                    ['*', 'cookie', 'statistics']
                ]
            }
        }));
        page.doc.put('_ga_ABC', '1');
        page.doc.put('form_key', '2');
        run(assemble(REQUIRED_PARTS.concat(['pattern', 'sweep']), [API_PART]), page);
        /** @type {unknown} */
        const kernel = Reflect.get(page.win, 'kernel');
        assert.equal(typeof kernel, 'object');

        Reflect.apply(Reflect.get(Object(kernel), 'submit'), undefined, [
            { method: 'accept_all', chosen: [], source: 'api' }
        ]);
        Reflect.apply(Reflect.get(Object(kernel), 'submit'), undefined, [
            { method: 'reject_all', chosen: [], source: 'api' }
        ]);

        assert.deepEqual(plain(page.win.events), [
            ['made api'],
            ['ready', false],
            ['changed', 'accept_all'],
            ['changed', 'reject_all']
        ]);
        assert.equal(page.doc.cookie.includes('_ga_ABC'), false);
        assert.equal(page.doc.cookie.includes('form_key=2'), true);
        assert.match(page.doc.cookie, /hryvinskyi_cookie_consent=1\.[0-9a-f-]{36}\.7\.\d{10}\.reject_all\.necessary/);
        assert.deepEqual(page.win.console.lines, []);
    });

    it('stands in for a known part the script carries and the settings do not start, without making it', function () {
        const page = pageWith(settingsStarting(['api']));
        run(assemble(REQUIRED_PARTS, [RECEIPT_PART, API_PART]), page);
        /** @type {unknown} */
        const kernel = Reflect.get(page.win, 'kernel');
        Reflect.apply(Reflect.get(Object(kernel), 'submit'), undefined, [
            { method: 'accept_all', chosen: [], source: 'api' }
        ]);

        assert.deepEqual(plain(page.win.events), [['made api'], ['ready', false], ['changed', 'accept_all']]);
        assert.deepEqual(page.win.console.lines, []);
    });

    it('never calls an extension the settings do not start, and calls the one they start once with its slice', function () {
        const page = pageWith(settingsText());
        run(assemble(REQUIRED_PARTS, [signalPart('visits'), signalPart('signal-native')]), page);

        assert.deepEqual(plain(page.win.events), [
            ['signal-native got', ['consent', 'doc', 'logger', 'policy', 'settings', 'signals', 'test', 'win'],
                SLICES['signal-native'],
                ['allows', 'current', 'subscribe'], ['register']],
            ['signal-native default', ['necessary']]
        ]);
    });

    it('runs nothing and logs one line naming the required parts the settings do not start', function () {
        const page = pageWith(settingsText({
            active: ACTIVE.filter(function (code) {
                return code !== 'clock' && code !== 'signals';
            })
        }));
        run(CORE, page);

        assert.deepEqual(page.win.events, []);
        assert.deepEqual(page.doc.writes, []);
        assert.equal(page.win.console.lines.length, 1);
        assert.match(String(page.win.console.lines[0]?.[3]), /not active: clock, signals$/);
    });

    it('warns once for a started extension the script does not carry, stands in for a known one, and boots', function () {
        const page = pageWith(settingsText({ active: ACTIVE.concat(['receipt', 'visits']) }));
        run(CORE, page);

        assert.deepEqual(plain(page.win.events.map(function (event) {
            return Array.isArray(event) ? event[0] : null;
        })), ['signal-native got', 'signal-native default']);
        assert.deepEqual(page.win.console.lines.map(function (line) {
            return line.slice(0, 3);
        }), [['warn', '[hryvinskyi-cookie-consent]', 'Part visits is active but the script does not carry it']]);
    });

    it('makes the extensions in the order the settings start them, not in the order of the script', function () {
        const page = pageWith(settingsStarting(['visits', 'signal-native']));
        run(assemble(REQUIRED_PARTS, [signalPart('signal-native'), signalPart('visits')]), page);

        assert.deepEqual(plain(page.win.events.map(function (event) {
            return Array.isArray(event) ? event[0] : null;
        })), ['visits got', 'signal-native got', 'visits default', 'signal-native default']);
    });
});
