/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * What the always-printed runtime does for the storefront check: the settings of a test request carry the check's
 * addresses and phrases and still parse, the kernel asks for the agent once per page view after `ready` in a test
 * request only, the UI loader loads it only when the settings carry its address, and the simulated signal counts in
 * a test request only — each part on its own, then the assembled runtime as the page runs it.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { EventDom } from './fakes/events.mjs';
import { fakePorts } from './fakes/ports.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';
import { load, map, plain, strings } from './vectors.mjs';

const consent = loadPart('consent')();
const configPart = loadPart('config')({ consent: consent });
const vectors = load('config');
const canonical = map(vectors['document'], 'document');
const origins = strings(vectors, 'origins');
const UI = map(canonical['ui'], 'ui');
const MODULES = map(UI['modules'], 'modules');
const ENDPOINTS = map(canonical['endpoints'], 'endpoints');
const CHECK_MODULE = 'https://shop.example/static/version1794528000/frontend/Magento/luma/en_US/'
    + 'Hryvinskyi_CookieConsent/js/ui/check.js';
const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
const SIGNAL_KEY = 'hryvinskyi-consent-check-signal';

/**
 * The settings document of a test request, as the server prints it, with some fields changed
 *
 * @param {Record<string, unknown>} [changes]
 * @returns {Record<string, unknown>}
 */
function testDocument(changes = {}) {
    return {
        ...canonical,
        test: true,
        endpoints: { ...ENDPOINTS, check: 'https://shop.example/cookie-consent/check/report' },
        ui: {
            ...UI,
            modules: { ...MODULES, check: CHECK_MODULE },
            check: { step: 'Consent check · step %1 of %2', finished: 'Check finished: you can close this window' }
        },
        ...changes
    };
}

/**
 * @param {unknown} document
 * @returns {RuntimeConfig}
 */
function parsed(document) {
    const result = configPart.parse(document, { origins: origins });
    if (!result.ok) {
        throw new Error('The settings are refused at ' + result.reason);
    }

    return result.config;
}

/**
 * Lets every pending promise settle
 *
 * @returns {Promise<void>}
 */
function settle() {
    return new Promise(function (resolve) {
        setImmediate(resolve);
    });
}

describe('the settings of a test request', function () {
    it('parse with the check\'s addresses and phrases, and hand the loader the agent\'s address', function () {
        const config = parsed(testDocument());

        assert.equal(config.test, true);
        assert.equal(config.ui.modules.check, CHECK_MODULE);
        assert.equal(config.ui.modules.banner, MODULES['banner']);
    });

    it('carry no agent in an ordinary request\'s settings', function () {
        assert.equal(parsed(canonical).ui.modules.check, undefined);
    });

    it('refuse an agent address no origin serves, and any other key still', function () {
        [
            [{ ...MODULES, check: 'http://elsewhere.example/check.js' }, '$.ui.modules.check'],
            [{ ...MODULES, check: 7 }, '$.ui.modules.check'],
            [{ ...MODULES, check: CHECK_MODULE, other: CHECK_MODULE }, '$.ui.modules.other']
        ].forEach(function (pair) {
            const result = configPart.parse(testDocument({ ui: { ...UI, modules: pair[0] } }), { origins: origins });

            assert.deepEqual(plain(result), { ok: false, reason: pair[1] });
        });
        const extra = configPart.parse(testDocument({ endpoints: { ...ENDPOINTS, other: '/' } }), { origins: origins });
        assert.deepEqual(plain(extra), { ok: false, reason: '$.endpoints.other' });
    });
});

describe('the kernel and the check agent', function () {
    /**
     * @param {RuntimeConfig} config
     * @returns {string[]}
     */
    function bootSteps(config) {
        const ports = fakePorts();
        loadPart('kernel')({
            consent: consent,
            policy: config,
            settings: config,
            cookieJar: ports.cookieJar,
            clock: ports.clock,
            ids: ports.ids,
            page: ports.page,
            signals: ports.signals,
            gates: ports.gates,
            sweeper: ports.sweeper,
            publisher: ports.publisher,
            outbox: ports.outbox,
            ui: ports.ui,
            logger: ports.logger
        }).boot();

        return ports.journal.map(function (entry) {
            return entry[0] + (entry[0] === 'ui.check' ? ' ' + String(entry[1]) : '');
        });
    }

    it('asks for the agent once, after the consent is published as ready, in a test request', function () {
        const steps = bootSteps(parsed(testDocument()));

        assert.deepEqual(steps.filter(function (step) {
            return step.startsWith('ui.check');
        }), ['ui.check boot']);
        assert.ok(steps.indexOf('publisher.ready') < steps.indexOf('ui.check boot'));
    });

    it('never asks for the agent in an ordinary request', function () {
        assert.equal(bootSteps(parsed(canonical)).some(function (step) {
            return step.startsWith('ui.check');
        }), false);
    });
});

describe('the UI loader and the check agent', function () {
    /**
     * @param {UiSettings} ui
     */
    function loaderWith(ui) {
        const dom = new EventDom();
        /** @type {string[]} */
        const loaded = [];
        /** @type {unknown[]} */
        const mounts = [];
        const loader = loadPart('ui-loader')({
            doc: dom,
            win: Object.assign(fakeWindow(), dom.eventWindow()),
            logger: recordingLogger(),
            ui: ui,
            load: function (address) {
                loaded.push(address);

                return Promise.resolve({
                    default: function (/** @type {unknown} */ context) {
                        mounts.push(context);
                    }
                });
            }
        });

        return { dom: dom, loaded: loaded, mounts: mounts, loader: loader };
    }

    it('loads the agent from the address the settings carry', async function () {
        const made = loaderWith(parsed(testDocument()).ui);
        made.loader.check('boot');
        await settle();

        assert.deepEqual(made.loaded, [CHECK_MODULE]);
        assert.equal(made.mounts.length, 1);
        assert.equal(Reflect.get(Object(made.mounts[0]), 'cause'), 'boot');
    });

    it('loads nothing and links nothing when the settings carry no agent', async function () {
        const made = loaderWith(parsed(canonical).ui);
        made.loader.check('boot');
        await settle();

        assert.deepEqual(made.loaded, []);
        assert.deepEqual(made.dom.head.children, []);
    });
});

describe('the assembled runtime and the check agent', function () {
    /** Records every module the UI loader loads into the window, in place of the browser's dynamic import */
    const RECORDING_LOADER = '(function () {\n'
        + '    var real = parts[\'ui-loader\'];\n'
        + '    parts[\'ui-loader\'] = function (deps) {\n'
        + '        return real({ doc: deps.doc, win: deps.win, logger: deps.logger, ui: deps.ui,\n'
        + '            load: function (address) { deps.win.events.push([\'load\', address]);\n'
        + '                return Promise.resolve({ default: function () {} }); } });\n'
        + '    };\n'
        + '})();';
    const CODES = REQUIRED_PARTS.concat(['ui-loader']);
    const RUNTIME = assemble(CODES, [RECORDING_LOADER]);

    /**
     * Runs the runtime on a page with these settings
     *
     * @param {Record<string, unknown>} document
     * @param {(win: ReturnType<typeof fakeWindow>) => void} [prepare]
     */
    async function pageRunning(document, prepare) {
        const win = fakeWindow();
        /** @type {unknown[]} */
        const requests = [];
        Object.assign(win, {
            fetch: function (/** @type {unknown} */ address) {
                requests.push(address);

                return Promise.reject(new Error('offline'));
            }
        });
        if (prepare !== undefined) {
            prepare(win);
        }
        const doc = Object.assign(new FakeDocument({
            now: Date.now(),
            elements: { [SETTINGS_ID]: { textContent: JSON.stringify({ ...document, active: CODES }) } }
        }), {
            head: {
                append: function () {}
            },
            createElement: function () {
                return {};
            }
        });
        runAssembled(RUNTIME, { window: win, document: doc });
        await settle();

        return {
            win: win,
            doc: doc,
            requests: requests,
            loads: plain(win.events)
        };
    }

    it('loads the agent in a test request whose settings carry it', async function () {
        const page = await pageRunning(testDocument());

        assert.deepEqual(page.loads, [['load', MODULES['banner']], ['load', CHECK_MODULE]]);
        assert.deepEqual(page.win.console.lines, []);
    });

    it('imports nothing for the agent and sends nothing in an ordinary request', async function () {
        const page = await pageRunning(canonical);

        assert.deepEqual(page.loads, [['load', MODULES['banner']]]);
        assert.deepEqual(page.requests, []);
    });

    it('applies the simulated signal in a test request only, with the flag set in both', async function () {
        /**
         * @param {ReturnType<typeof fakeWindow>} win
         * @returns {void}
         */
        function flagged(win) {
            win.sessionStorage.setItem(SIGNAL_KEY, '1');
        }
        const test = await pageRunning(testDocument(), flagged);
        const ordinary = await pageRunning(canonical, flagged);

        assert.match(test.doc.cookie, /\.gpc\.necessary$/);
        assert.equal(ordinary.doc.cookie, '');
    });
});
