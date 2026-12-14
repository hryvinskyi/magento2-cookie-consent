/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The preferences module mounted on a storefront page in its own window, from the server's template, with the
 * store's options from the shared config vector, a public API whose consent the test sets and a fetch the test
 * answers: opening and leaving, focus, the switches before and after a decision, saving and a refusal, the
 * chosen-on line, the lists fetched once and sliced per category, a failure that blocks nothing, the deadline, an
 * answer that arrives too late, the answer's scripts, and that nothing outside the document it is handed is touched.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import {
    BANNER_TEMPLATE,
    DECLARATION_ADDRESS,
    DECLARATION_FRAGMENT,
    PREFERENCES_TEMPLATE,
    decided,
    fakeApi,
    handTimers,
    page,
    undecided,
    uiModule,
    withStandIn
} from './fakes/ui-page.mjs';
import { load, map, records, string, strings } from './vectors.mjs';

const preferences = await uiModule('preferences');
const banner = await uiModule('banner');
const switchedOn = preferences.exported('switchedOn');
const chosenLine = preferences.exported('chosenLine');

/** @type {Readonly<Record<string, unknown>>} */
const OPTIONS = Object.freeze(map(map(map(load('config')['document'], 'document')['ui'], 'ui')['options'], 'options'));

const CONTRACT = load('ui-preferences');

/** Noon UTC on 12 November 2026, the same calendar day in every time zone a test machine runs in */
const NOON = Date.UTC(2026, 10, 12, 12) / 1000;

/** @type {import('happy-dom').Window[]} */
let windows = [];

afterEach(async function () {
    await Promise.all(windows.map(function (win) {
        return win.happyDOM.close();
    }));
    windows = [];
    Reflect.deleteProperty(globalThis, 'preferencesScriptRan');
});

/**
 * Lets every promise that is ready settle
 *
 * @returns {Promise<void>}
 */
function settled() {
    return new Promise(function (resolve) {
        setImmediate(resolve);
    });
}

/**
 * @typedef {object} Answer
 * @property {(body: string) => void} succeed
 * @property {(status: number) => void} refuse answers with an error status
 * @property {import('happy-dom').AbortSignal | null} signal what the call was handed
 * @property {Readonly<Record<string, unknown>>} init
 * @property {string} address
 */

/**
 * A fetch the test answers by hand; a call that listens rejects when its signal aborts, as the browser's does
 *
 * @param {import('happy-dom').Window} win
 * @param {boolean} listens
 * @returns {{calls: Answer[]}}
 */
function handFetch(win, listens) {
    /** @type {Answer[]} */
    const calls = [];
    /** @type {object} the window, as a place to put a fetch of another shape than the browser's */
    const target = win;
    Reflect.set(target, 'fetch', function (/** @type {unknown} */ address, /** @type {unknown} */ init) {
        return new Promise(function (resolve, reject) {
            /** @type {unknown} */
            const signal = typeof init === 'object' && init !== null ? Reflect.get(init, 'signal') : null;
            const handed = signal instanceof win.AbortSignal ? signal : null;
            if (listens && handed !== null) {
                handed.addEventListener('abort', function () {
                    reject(new Error('Aborted'));
                });
            }
            calls.push({
                succeed: function (body) {
                    resolve({ ok: true, status: 200, text: function () {
                        return Promise.resolve(body);
                    } });
                },
                refuse: function (status) {
                    resolve({ ok: false, status: status, text: function () {
                        return Promise.resolve('');
                    } });
                },
                signal: handed,
                init: Object.freeze(map(init, 'init')),
                address: String(address)
            });
        });
    });

    return { calls: calls };
}

/**
 * A page, a fake API whose decisions the test records and may refuse, a hand-answered fetch, and the preferences
 * module mounted on them
 *
 * @param {ConsentView} consent
 * @param {{cause?: UiCause, end?: string, deaf?: boolean, options?: Readonly<Record<string, unknown>>,
 *     granted?: readonly string[]}} [given]
 */
function mounted(consent, given) {
    const win = page(given?.end ?? PREFERENCES_TEMPLATE);
    windows.push(win);
    const timers = handTimers(win);
    const network = handFetch(win, given?.deaf !== true);
    const fake = fakeApi(consent, given?.granted ?? []);
    /** @type {{codes: readonly string[], context: unknown}[]} */
    const chosen = [];
    /** @type {ConsentActionResult} */
    let answer = Object.freeze({ ok: true });
    /** @type {CookieConsentApi} */
    const api = Object.freeze({
        ...fake.api,
        choose: function (/** @type {readonly string[]} */ codes, /** @type {unknown} */ context) {
            chosen.push({ codes: codes, context: context });

            return answer;
        }
    });
    const handle = preferences.mount({
        api: api,
        options: given?.options ?? OPTIONS,
        doc: win.document,
        cause: given?.cause ?? 'open'
    });
    const doc = win.document;

    /**
     * @param {string} selector
     * @returns {import('happy-dom').HTMLElement}
     */
    function one(selector) {
        const found = doc.body.querySelector(selector);
        if (!(found instanceof win.HTMLElement)) {
            throw new Error('Nothing on the page matches ' + selector);
        }

        return found;
    }

    return {
        win: win,
        doc: doc,
        timers: timers,
        network: network,
        fake: fake,
        chosen: chosen,
        handle: handle,
        one: one,
        /** @param {ConsentActionResult} next */
        answer: function (next) {
            answer = next;
        },
        layers: function () {
            return doc.body.querySelectorAll('[data-cc-layer="preferences"]').length;
        },
        /** @param {string} code */
        row: function (code) {
            return one('[data-cc-layer="preferences"] [data-consent-category="' + code + '"]');
        },
        /** @param {string} code */
        disclose: function (code) {
            one('[data-consent-category="' + code + '"] [data-cc-disclosure]').click();
        },
        /** @param {string} code */
        list: function (code) {
            return one('[data-consent-category="' + code + '"] [data-cc-list]');
        },
        /** @returns {Record<string, string | null>} */
        switches: function () {
            return Object.fromEntries(Array.from(doc.body.querySelectorAll('[data-consent-category]')).map(function (row) {
                const button = row.querySelector('[data-cc-switch]');

                return [row.getAttribute('data-consent-category'), button === null ? null : button.getAttribute('aria-checked')];
            }));
        }
    };
}

/**
 * @param {import('happy-dom').Window} win
 * @param {import('happy-dom').Element} target
 * @param {string} key
 * @param {boolean} [shift]
 * @returns {boolean} whether the key's default action was prevented
 */
function press(win, target, key, shift) {
    const event = new win.KeyboardEvent('keydown', { key: key, shiftKey: shift === true, bubbles: true, cancelable: true });
    target.dispatchEvent(event);

    return event.defaultPrevented;
}

/**
 * A page button that opens the dialog, focused
 *
 * @param {ReturnType<typeof mounted>} page
 * @returns {import('happy-dom').HTMLElement}
 */
function opener(page) {
    const button = page.doc.createElement('button');
    button.setAttribute('data-consent-action', 'preferences');
    page.doc.body.prepend(button);
    button.focus();

    return button;
}

/**
 * A consent decided now and then, as a test needs it
 *
 * @param {{allowed: readonly string[], method?: DecisionMethod, decidedAt?: number, id?: string}} given
 * @returns {ConsentView}
 */
function decidedWith(given) {
    return Object.freeze({
        decided: true,
        allowed: Object.freeze(given.allowed.slice()),
        id: given.id ?? '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90',
        method: given.method ?? 'custom',
        decidedAt: given.decidedAt ?? NOON,
        revision: 7,
        signalApplied: false,
        renewal: false
    });
}

describe('the preferences template the module tests draw from', function () {
    it('holds what the shared contract says', function () {
        const win = page(PREFERENCES_TEMPLATE);
        windows.push(win);
        const element = win.document.getElementById(string(CONTRACT, 'id'));
        if (!(element instanceof win.HTMLTemplateElement)) {
            throw new Error('The page has no preferences template');
        }
        const top = Array.from(element.content.children);
        const root = top.find(function (child) {
            return child.getAttribute('data-cc-layer') === string(CONTRACT, 'layer');
        });
        if (root === undefined) {
            throw new Error('The template has no preferences layer at its top');
        }

        assert.equal(root.classList.contains('hryvinskyi-cc'), true);
        assert.equal(root.getAttribute('data-consent-source'), string(CONTRACT, 'source'));
        assert.notEqual(root.getAttribute('data-cc-declaration') ?? '', '');
        strings(CONTRACT, 'hooks').forEach(function (hook) {
            assert.equal(root.querySelectorAll('[' + hook + ']').length, 1, hook);
        });
        const panelRules = map(CONTRACT['panel'], 'panel');
        const panel = root.querySelector('[data-cc-panel]');
        assert.equal(panel?.getAttribute('role'), string(panelRules, 'role'));
        assert.equal(panel?.getAttribute('aria-modal'), string(panelRules, 'modal'));
        assert.equal(panel?.getAttribute('aria-labelledby'), root.querySelector('[data-cc-title]')?.getAttribute('id'));
        strings(CONTRACT, 'phrases').forEach(function (hook) {
            const carrier = root.querySelector('[' + hook + ']');
            assert.notEqual(carrier?.getAttribute('data-cc-phrase') ?? '', '', hook);
            assert.equal(carrier?.textContent, '', hook);
        });
        assert.deepEqual(Array.from(root.querySelectorAll('[data-consent-action]')).map(function (hook) {
            return hook.getAttribute('data-consent-action');
        }), strings(CONTRACT, 'actions'));
        const rows = Array.from(root.querySelectorAll('[data-consent-category]'));
        assert.ok(rows.length > 1);
        rows.forEach(function (row) {
            const disclosure = row.querySelectorAll('[data-cc-disclosure]');
            const list = row.querySelectorAll('[data-cc-list]');
            assert.equal(disclosure.length, 1);
            assert.equal(list.length, 1);
            assert.equal(disclosure[0]?.getAttribute('aria-expanded'), 'false');
            assert.equal(disclosure[0]?.getAttribute('aria-controls'), list[0]?.getAttribute('id'));
            assert.equal(list[0]?.hasAttribute('hidden'), true);
            assert.equal(list[0]?.childNodes.length, 0);
        });
        for (const part of records(CONTRACT, 'parts')) {
            const name = string(part, 'part');
            const found = top.find(function (child) {
                return child.getAttribute('data-cc-part') === name;
            });
            assert.ok(found !== undefined, name);
            assert.equal(found.getAttribute('role') ?? '', string(part, 'role'), name);
            strings(part, 'hooks').forEach(function (hook) {
                assert.equal(found.querySelectorAll('[' + hook + ']').length, 1, name + ' ' + hook);
            });
        }
        assert.equal(element.content.querySelectorAll('[style], script').length, 0);
    });
});

describe('the preferences module', function () {
    it('opens on request as a modal dialog labelled by its title, which takes focus', function () {
        const page = mounted(undecided(), { cause: 'boot' });
        assert.equal(page.layers(), 0, 'Mounting for another cause draws nothing.');
        const from = opener(page);

        page.handle.request('open');

        assert.equal(page.layers(), 1);
        const root = page.one('[data-cc-layer="preferences"]');
        assert.equal(root.getAttribute('data-consent-source'), 'preferences');
        assert.equal(root.getAttribute('data-cc-look'), OPTIONS['look']);
        const panel = page.one('[data-cc-panel]');
        assert.equal(panel.getAttribute('role'), 'dialog');
        assert.equal(panel.getAttribute('aria-modal'), 'true');
        const title = page.one('[data-cc-title]');
        assert.equal(panel.getAttribute('aria-labelledby'), title.id);
        assert.equal(page.doc.activeElement, title);
        assert.notEqual(page.doc.activeElement, from);
        page.handle.request('open');
        assert.equal(page.layers(), 1, 'A second request keeps the one dialog.');
    });

    it('opens again after Close, and Close leaves without saving and gives focus back to the opener', function () {
        const page = mounted(undecided(), { cause: 'boot' });
        const from = opener(page);
        page.handle.request('open');
        page.one('[data-cc-switch]').click();

        page.one('[data-cc-close]').click();

        assert.equal(page.layers(), 0);
        assert.equal(page.chosen.length, 0, 'Nothing is decided.');
        assert.equal(page.doc.activeElement, from);
        page.handle.request('open');
        assert.equal(page.layers(), 1);
        assert.equal(page.one('[data-cc-switch]').getAttribute('aria-checked'), 'false', 'An unsaved switch is gone.');
    });

    it('leaves on Escape without saving and gives focus back to the opener', function () {
        const page = mounted(undecided(), { cause: 'boot' });
        const from = opener(page);
        page.handle.request('open');

        assert.equal(press(page.win, page.one('[data-cc-title]'), 'Escape'), true);

        assert.equal(page.layers(), 0);
        assert.equal(page.chosen.length, 0);
        assert.equal(page.doc.activeElement, from);
    });

    it('keeps focus inside: Tab cycles through its controls and focus moved to the page comes back', function () {
        const page = mounted(undecided());
        const title = page.one('[data-cc-title]');
        const close = page.one('[data-cc-close]');
        const save = page.one('[data-cc-save]');

        assert.equal(press(page.win, title, 'Tab', true), true);
        assert.equal(page.doc.activeElement, save, 'Shift+Tab from the title goes to the last control.');
        assert.equal(press(page.win, save, 'Tab'), true);
        assert.equal(page.doc.activeElement, close, 'Tab from the last control goes to the first.');
        assert.equal(press(page.win, close, 'Tab', true), true);
        assert.equal(page.doc.activeElement, save);

        const home = page.one('#home');
        home.focus();
        assert.equal(page.doc.activeElement, title, 'Focus moved to the page comes back to the title.');
    });

    it('sits over the modal banner, whose trap lets focus into it, and gives focus back to Let me choose', function () {
        const page = mounted(undecided(), { cause: 'boot', end: BANNER_TEMPLATE + PREFERENCES_TEMPLATE });
        banner.mount({ api: page.fake.api, options: { ...OPTIONS, layout: 'dialog' }, doc: page.doc, cause: 'boot' });
        const choose = page.one('[data-cc-layer="banner"] [data-consent-action="preferences"]');
        choose.focus();

        page.handle.request('open');

        const title = page.one('[data-cc-title]');
        assert.equal(page.doc.activeElement, title);
        const reject = page.one('[data-cc-layer="preferences"] [data-consent-action="reject-all"]');
        reject.focus();
        assert.equal(page.doc.activeElement, reject, 'Focus inside the dialog stays there.');
        page.one('[data-cc-close]').click();
        assert.equal(page.doc.activeElement, choose);
    });

    it('starts on, before a decision, the switch of a category the store grants before a choice', function () {
        const page = mounted(Object.freeze({ ...undecided(), allowed: Object.freeze(['necessary', 'statistics']) }), {
            granted: ['statistics']
        });

        assert.deepEqual(page.switches(), {
            necessary: null,
            preferences: 'false',
            statistics: 'true',
            marketing: 'false'
        });
    });

    it('starts every switch off before a decision, whatever the model grants an undecided visitor', function () {
        for (const allowed of [['necessary'], ['necessary', 'preferences', 'statistics', 'marketing']]) {
            const page = mounted(Object.freeze({ ...undecided(), allowed: Object.freeze(allowed) }));

            assert.deepEqual(page.switches(), {
                necessary: null,
                preferences: 'false',
                statistics: 'false',
                marketing: 'false'
            });
        }
    });

    it('starts the switches as the stored choice allows once decided, and the essential row has no switch', function () {
        const page = mounted(decidedWith({ allowed: ['necessary', 'preferences', 'statistics'] }));

        assert.deepEqual(page.switches(), {
            necessary: null,
            preferences: 'true',
            statistics: 'true',
            marketing: 'false'
        });
        const essential = page.row('necessary');
        assert.equal(essential.querySelector('[role="switch"]'), null);
        assert.match(essential.textContent ?? '', /Always on/);
        const statistics = page.one('[data-consent-category="statistics"] [data-cc-switch]');
        assert.equal(statistics.getAttribute('role'), 'switch');
        assert.equal(statistics.getAttribute('aria-label'), 'Statistics');
    });

    it('toggles a switch from the pointer and from the keyboard, which activates a native button', function () {
        const page = mounted(undecided());
        const button = page.one('[data-consent-category="marketing"] [data-cc-switch]');
        assert.equal(button.localName, 'button', 'Space and Enter activate it natively.');
        assert.equal(button.getAttribute('type'), 'button');

        button.click();
        assert.equal(button.getAttribute('aria-checked'), 'true');
        // What a browser dispatches when Space or Enter activates a button: a click with no pointer detail.
        button.dispatchEvent(new page.win.MouseEvent('click', { bubbles: true, cancelable: true, detail: 0 }));
        assert.equal(button.getAttribute('aria-checked'), 'false');
    });

    it('saves exactly the switched-on categories with the dialog as the source, then leaves', function () {
        const page = mounted(decidedWith({ allowed: ['necessary', 'preferences'] }), { cause: 'boot' });
        opener(page);
        page.handle.request('open');
        page.one('[data-consent-category="statistics"] [data-cc-switch]').click();

        page.one('[data-cc-save]').click();

        assert.deepEqual(page.chosen.map(function (call) {
            return [call.codes.slice(), call.context];
        }), [[['preferences', 'statistics'], { source: 'preferences' }]]);
        assert.equal(page.layers(), 0);
        assert.equal(page.doc.activeElement, page.doc.body, 'Focus after a saved choice is the trigger module\'s.');
    });

    it('stays open and says so when the choice is refused, and saves on a second try', function () {
        const page = mounted(undecided());
        const status = page.one('[data-cc-status]');
        assert.equal(status.getAttribute('role'), 'status');
        assert.equal(status.textContent, '');
        page.answer(Object.freeze({ ok: false, reason: 'unknown_code' }));

        page.one('[data-cc-save]').click();

        assert.equal(page.layers(), 1);
        assert.equal(status.textContent, 'Your choice could not be saved. Please try again.');
        page.answer(Object.freeze({ ok: true }));
        page.one('[data-cc-save]').click();
        assert.equal(page.chosen.length, 2);
        assert.equal(page.layers(), 0);
    });

    it('leaves when the consent changes by any means, without moving focus back', function () {
        const page = mounted(undecided(), { cause: 'boot' });
        opener(page);
        page.handle.request('open');
        assert.equal(page.layers(), 1, 'The consent in force at subscription does not close it.');

        page.fake.change(decided('8d41c0f7', 'reject_all'));

        assert.equal(page.layers(), 0);
        assert.equal(page.doc.activeElement, page.doc.body);
    });

    it('hands Accept all and Reject all to the page with the store\'s labels, one class, and redraws in place', function () {
        const page = mounted(undecided(), { options: { ...OPTIONS, textAccept: 'Yes to all', textReject: '<b>No</b>' } });
        const accept = page.one('[data-cc-layer="preferences"] [data-consent-action="accept-all"]');
        const reject = page.one('[data-cc-layer="preferences"] [data-consent-action="reject-all"]');

        assert.equal(accept.textContent, 'Yes to all');
        assert.equal(reject.textContent, '<b>No</b>', 'A label is written as text.');
        assert.equal(accept.getAttribute('class'), reject.getAttribute('class'));
        assert.equal(accept.closest('[data-consent-source]')?.getAttribute('data-consent-source'), 'preferences');
        reject.focus();

        page.handle.update({ ...OPTIONS, look: 'paper', scheme: 'dark', zIndex: 7, textAccept: 'Allow all' });

        assert.equal(page.layers(), 1);
        const root = page.one('[data-cc-layer="preferences"]');
        assert.equal(root.getAttribute('data-cc-look'), 'paper');
        assert.equal(root.getAttribute('data-cc-scheme'), 'dark');
        assert.equal(root.style.getPropertyValue('--cc-z'), '7');
        assert.equal(accept.textContent, 'Allow all');
        assert.equal(page.doc.activeElement, reject, 'A redraw does not move focus.');
    });

    it('shows when the choice was made and its consent id, in the page\'s language', function () {
        const page = mounted(decidedWith({ allowed: ['necessary'], id: 'c0ffee00-1234' }), { cause: 'boot' });
        page.doc.documentElement.lang = 'de';

        page.handle.request('open');

        const line = page.one('[data-cc-chosen]');
        assert.equal(line.hidden, false);
        assert.equal(line.textContent, 'Chosen on 12. November 2026 · Consent ID c0ffee00-1234');
    });

    it('shows no chosen-on line before a decision', function () {
        const page = mounted(undecided());

        const line = page.one('[data-cc-chosen]');
        assert.equal(line.hidden, true);
        assert.equal(line.textContent, '');
    });

    it('fetches the declaration once, with the page\'s credentials, for several opened rows, shows loading, then each row its own table', async function () {
        const page = mounted(undecided());
        page.disclose('statistics');
        page.disclose('preferences');

        assert.equal(page.network.calls.length, 1);
        const call = page.network.calls[0];
        assert.ok(call !== undefined);
        assert.equal(call.address, DECLARATION_ADDRESS);
        assert.equal(call.init['credentials'], 'same-origin');
        for (const code of ['statistics', 'preferences']) {
            const list = page.list(code);
            assert.equal(list.hidden, false);
            assert.equal(list.getAttribute('aria-busy'), 'true');
            assert.match(list.textContent ?? '', /Loading the list/);
        }
        const disclosure = page.one('[data-consent-category="statistics"] [data-cc-disclosure]');
        assert.equal(disclosure.getAttribute('aria-expanded'), 'true');

        call.succeed(DECLARATION_FRAGMENT);
        await settled();

        const statistics = page.list('statistics');
        assert.equal(statistics.hasAttribute('aria-busy'), false);
        assert.equal(statistics.querySelectorAll('table').length, 1);
        assert.match(statistics.textContent ?? '', /_ga/);
        assert.doesNotMatch(statistics.textContent ?? '', /form_key|store/);
        assert.equal(statistics.querySelectorAll('h3').length, 0, 'The row already names the category.');
        assert.match(page.list('preferences').textContent ?? '', /store/);
        page.disclose('marketing');
        assert.match(page.list('marketing').textContent ?? '', /no cookies or other trackers/);
        assert.equal(page.network.calls.length, 1, 'A row opened later takes its part of the same answer.');

        page.one('[data-cc-close]').click();
        page.handle.request('open');
        page.disclose('necessary');
        assert.match(page.list('necessary').textContent ?? '', /form_key/);
        assert.equal(page.network.calls.length, 1, 'The dialog opened again needs no second fetch.');
    });

    it('collapses a row again, hiding its list', function () {
        const page = mounted(undecided());
        page.disclose('statistics');
        page.disclose('statistics');

        assert.equal(page.list('statistics').hidden, true);
        assert.equal(page.one('[data-consent-category="statistics"] [data-cc-disclosure]').getAttribute('aria-expanded'), 'false');
    });

    it('shows a failure as an alert in the row, fetches again on Try again, and never blocks saving', async function () {
        const page = mounted(undecided());
        page.disclose('marketing');
        const first = page.network.calls[0];
        assert.ok(first !== undefined);

        first.refuse(503);
        await settled();

        const list = page.list('marketing');
        const alert = list.querySelector('[role="alert"]');
        assert.ok(alert !== null);
        assert.match(alert.textContent ?? '', /could not be loaded/);
        assert.equal(list.hasAttribute('aria-busy'), false);
        page.one('[data-consent-category="statistics"] [data-cc-switch]').click();
        page.one('[data-consent-category="marketing"] [data-cc-retry]').click();
        assert.equal(page.network.calls.length, 2, 'Try again asks again.');
        assert.equal(list.getAttribute('aria-busy'), 'true');
        page.disclose('preferences');
        assert.equal(page.network.calls.length, 2, 'A row opened while a fetch is out waits for it.');
        page.network.calls[1]?.succeed(DECLARATION_FRAGMENT);
        await settled();
        assert.match(page.list('marketing').textContent ?? '', /no cookies or other trackers/);
        assert.match(page.list('preferences').textContent ?? '', /store/);

        page.one('[data-cc-save]').click();
        assert.deepEqual(page.chosen[0]?.codes.slice(), ['statistics']);
    });

    it('fetches again on Try again after a failure', async function () {
        const page = mounted(undecided());
        page.disclose('statistics');
        page.network.calls[0]?.refuse(500);
        await settled();

        page.one('[data-consent-category="statistics"] [data-cc-retry]').click();

        assert.equal(page.network.calls.length, 2);
        assert.equal(page.list('statistics').getAttribute('aria-busy'), 'true');
        page.network.calls[1]?.succeed(DECLARATION_FRAGMENT);
        await settled();
        assert.match(page.list('statistics').textContent ?? '', /_ga/);
    });

    it('abandons the fetch after eight seconds and shows the failure', async function () {
        const page = mounted(undecided());
        page.disclose('statistics');
        const call = page.network.calls[0];
        assert.ok(call !== undefined && call.signal !== null);

        page.timers.advance(7999);
        assert.equal(call.signal.aborted, false);
        page.timers.advance(1);
        await settled();

        assert.equal(call.signal.aborted, true);
        assert.ok(page.list('statistics').querySelector('[role="alert"]') !== null);
    });

    it('drops an answer that arrives after the dialog closed', async function () {
        const page = mounted(undecided(), { deaf: true });
        page.disclose('statistics');
        const call = page.network.calls[0];
        assert.ok(call !== undefined && call.signal !== null);
        page.one('[data-cc-close]').click();
        assert.equal(call.signal.aborted, true, 'Closing abandons the fetch.');

        call.succeed(DECLARATION_FRAGMENT);
        await settled();

        assert.equal(page.layers(), 0);
        page.handle.request('open');
        page.disclose('statistics');
        assert.equal(page.network.calls.length, 2, 'The late answer was not kept.');
        assert.equal(page.list('statistics').getAttribute('aria-busy'), 'true');
    });

    it('imports each section into the page without running anything the answer holds', async function () {
        const page = mounted(undecided());
        page.disclose('statistics');

        page.network.calls[0]?.succeed('<section data-consent-category="statistics"><h3>Statistics</h3>'
            + '<script>globalThis.preferencesScriptRan = true;</script>'
            + '<table class="hcc-declaration__table"><tbody><tr><td class="hcc-declaration__name">_ga'
            + '<img src="x" onerror="globalThis.preferencesScriptRan = true"></td></tr></tbody></table>'
            + '<iframe src="https://elsewhere.example/"></iframe></section>');
        await settled();

        const list = page.list('statistics');
        assert.match(list.textContent ?? '', /_ga/);
        assert.equal(list.querySelectorAll('script, iframe').length, 0);
        assert.equal(list.querySelector('img')?.hasAttribute('onerror'), false);
        assert.equal(Reflect.get(globalThis, 'preferencesScriptRan'), undefined);
        assert.equal(Reflect.get(page.win, 'preferencesScriptRan'), undefined);
    });

    it('shows the failure without a fetch when the page names no usable address', async function () {
        const end = PREFERENCES_TEMPLATE.replace(DECLARATION_ADDRESS, 'javascript:alert(1)');
        const page = mounted(undecided(), { end: end });
        page.disclose('statistics');
        await settled();

        assert.equal(page.network.calls.length, 0);
        assert.ok(page.list('statistics').querySelector('[role="alert"]') !== null);
    });

    it('never touches the global window or document', async function () {
        const touched = await withStandIn(function () {
            mounted(decidedWith({ allowed: ['necessary', 'statistics'] }));
        });

        assert.equal(touched, false);
    });
});

describe('what the dialog decides before drawing', function () {
    it('reads each own colour in lower case, and as empty when it is not a six-digit colour', function () {
        const parsed = map(
            preferences.exported('parseOptions')({ backgroundColour: '#ABCDEF', textColour: 'red', buttonTextColour: '#123abc' }),
            'parsed'
        );

        assert.deepEqual([parsed.backgroundColour, parsed.textColour, parsed.buttonTextColour], ['#abcdef', '', '#123abc']);
    });

    it('switches on what a decided consent allows, in the given order, and nothing before a decision', function () {
        const optional = ['preferences', 'statistics', 'marketing'];

        assert.deepEqual(switchedOn(undecided(), optional, []), []);
        assert.deepEqual(
            switchedOn(Object.freeze({ ...undecided(), allowed: ['necessary', ...optional] }), optional, []),
            []
        );
        assert.deepEqual(
            switchedOn(Object.freeze({ ...undecided(), allowed: ['necessary', ...optional] }), optional, ['statistics']),
            ['statistics'],
            'Before a decision only a granted category that runs is on.'
        );
        assert.deepEqual(
            switchedOn(Object.freeze({ ...undecided(), allowed: ['necessary'] }), optional, ['statistics']),
            [],
            'A granted category a privacy signal refused is off.'
        );
        assert.deepEqual(switchedOn(decidedWith({ allowed: ['marketing', 'necessary', 'preferences'] }), optional, []), [
            'preferences',
            'marketing'
        ]);
        assert.deepEqual(switchedOn(decided('a', 'reject_all'), optional, ['statistics']), []);
    });

    it('words the chosen-on line in the language given, and has none before a decision or after a withdrawal', function () {
        const phrase = 'Chosen on %1 · Consent ID %2';
        const consent = decidedWith({ allowed: ['necessary'], id: 'abc-%1' });

        assert.equal(chosenLine(phrase, consent, 'en-GB'), 'Chosen on 12 November 2026 · Consent ID abc-%1');
        assert.equal(chosenLine(phrase, consent, 'en-US'), 'Chosen on November 12, 2026 · Consent ID abc-%1');
        assert.equal(chosenLine('%2 (%1)', consent, 'de'), 'abc-%1 (12. November 2026)');
        assert.equal(chosenLine(phrase, undecided(), 'en'), '');
        assert.equal(chosenLine(phrase, decidedWith({ allowed: ['necessary'], method: 'withdraw' }), 'en'), '');
        assert.notEqual(chosenLine(phrase, consent, 'not a language tag!'), '', 'An unusable tag falls back.');
    });
});
