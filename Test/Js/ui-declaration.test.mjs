/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The declaration module mounted on a storefront page in its own window, from the server's widget markup, with the
 * store's options from the shared config vector and a public API whose consent the test sets and whose withdrawals
 * it records: the card for a visitor who has not chosen, who has, who withdrew earlier and who withdrew just now,
 * the primary button's wording, the notice that follows the reveal, the marker a withdrawal leaves for the reload it
 * causes (written before the call, taken out as it is read, and absent when the browser refuses its storage), a
 * refused withdrawal that changes nothing, every card of a page, the look it takes from the options, and that
 * nothing outside the document it is handed is touched.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import {
    DECLARATION_WIDGET,
    SHOP,
    decided,
    fakeApi,
    handTimers,
    page,
    undecided,
    uiModule,
    withStandIn
} from './fakes/ui-page.mjs';
import { list, load, map, ownNamesIn, records, string, strings } from './vectors.mjs';

const declaration = await uiModule('declaration');
const cardState = declaration.exported('cardState');
const momentLine = declaration.exported('momentLine');
const withdrawnSince = declaration.exported('withdrawnSince');

/** @type {Readonly<Record<string, unknown>>} */
const OPTIONS = Object.freeze(map(map(map(load('config')['document'], 'document')['ui'], 'ui')['options'], 'options'));

const CONTRACT = load('ui-declaration');

/** The key the withdrawal leaves in the session's storage */
const MARKER = 'hryvinskyi-cc-withdrawn';

/** Noon UTC on 12 November 2026, the same calendar day in every time zone a test machine runs in */
const NOON = Date.UTC(2026, 10, 12, 12) / 1000;

const CHOSEN_ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
const WITHDRAWN_ID = '8d41c0f7-52ab-4c3e-9a6d-71e0b3f5c2a8';

/** @type {readonly PolicyCategory[]} */
const CATEGORIES = Object.freeze([
    Object.freeze({ code: 'necessary', essential: true }),
    Object.freeze({ code: 'preferences', essential: false }),
    Object.freeze({ code: 'statistics', essential: false }),
    Object.freeze({ code: 'marketing', essential: false })
]);

/** @type {import('happy-dom').Window[]} */
let windows = [];

afterEach(async function () {
    await Promise.all(windows.map(function (win) {
        return win.happyDOM.close();
    }));
    windows = [];
});

/**
 * @param {readonly string[]} allowed
 * @param {DecisionMethod} method
 * @param {string} id
 * @returns {ConsentView}
 */
function consentOf(allowed, method, id) {
    return Object.freeze({
        decided: true,
        allowed: Object.freeze(allowed.slice()),
        id: id,
        method: method,
        decidedAt: NOON,
        revision: 7,
        signalApplied: false,
        renewal: false
    });
}

const CHOSEN = consentOf(['necessary', 'preferences', 'statistics'], 'custom', CHOSEN_ID);
const WITHDRAWN = consentOf(['necessary'], 'withdraw', WITHDRAWN_ID);

/**
 * A page holding the widget (or the markup given), a public API whose consent the test sets and whose withdrawals
 * it records, and the declaration module mounted on them
 *
 * @param {ConsentView} consent
 * @param {{end?: string, options?: Readonly<Record<string, unknown>>, refuse?: boolean, lang?: string,
 *     marker?: string, storage?: 'refused'}} [given]
 */
function mounted(consent, given) {
    const win = page(given?.end ?? DECLARATION_WIDGET);
    windows.push(win);
    win.document.documentElement.lang = given?.lang ?? 'en-GB';
    if (given?.marker !== undefined) {
        win.sessionStorage.setItem(MARKER, given.marker);
    }
    if (given?.storage === 'refused') {
        Reflect.defineProperty(win, 'sessionStorage', {
            get: function () {
                throw new win.DOMException('Storage is refused', 'SecurityError');
            }
        });
    }
    const timers = handTimers(win);
    const fake = fakeApi(consent);
    /** @type {{context: unknown, markerThen: string | null}[]} */
    const withdrawals = [];
    let refuse = given?.refuse === true;
    /** @type {CookieConsentApi} */
    const api = Object.freeze({
        ...fake.api,
        categories: function () {
            return CATEGORIES;
        },
        withdraw: function (/** @type {unknown} */ context) {
            let markerThen = null;
            if (given?.storage !== 'refused') {
                markerThen = win.sessionStorage.getItem(MARKER);
            }
            withdrawals.push({ context: context, markerThen: markerThen });
            if (refuse) {
                return Object.freeze({ ok: false, reason: 'invalid_method' });
            }
            fake.change(WITHDRAWN);

            return Object.freeze({ ok: true });
        }
    });
    const handle = declaration.mount({ api: api, options: given?.options ?? OPTIONS, doc: win.document, cause: 'boot' });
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
        fake: fake,
        withdrawals: withdrawals,
        handle: handle,
        one: one,
        /** @param {boolean} next */
        refuse: function (next) {
            refuse = next;
        },
        card: function () {
            return one('[data-consent-ui="declaration"]');
        },
        /** @returns {Record<string, string>} the entries as `code: state: word` */
        entries: function () {
            return Object.fromEntries(Array.from(doc.body.querySelectorAll('[data-cc-states] [data-consent-category]'))
                .map(function (entry) {
                    return [
                        entry.getAttribute('data-consent-category') ?? '',
                        (entry.getAttribute('data-cc-state') ?? '') + ': '
                            + (entry.querySelector('[data-cc-word]')?.textContent ?? '')
                    ];
                }));
        },
        /** @returns {string} what the notice says; empty while it is hidden */
        notice: function () {
            const notice = one('[data-cc-notice]');

            return notice.hidden ? '' : (notice.querySelector('[data-cc-notice-text]')?.textContent ?? '');
        },
        /** @returns {string} what the line says; empty while it is hidden */
        line: function () {
            const line = one('[data-cc-line]');

            return line.hidden ? '' : (line.textContent ?? '');
        },
        primary: function () {
            return one('[data-cc-primary]').textContent ?? '';
        },
        canWithdraw: function () {
            return !one('[data-cc-withdraw]').hidden;
        }
    };
}

describe('the declaration widget the module tests draw from', function () {
    it('holds what the shared contract says', function () {
        const win = page(DECLARATION_WIDGET);
        windows.push(win);
        const root = win.document.body.querySelector('.hryvinskyi-cc-declaration');
        if (root === null) {
            throw new Error('The page has no declaration widget');
        }
        assert.deepEqual(Array.from(root.classList).sort(), strings(CONTRACT, 'root').slice().sort());
        const cards = root.querySelectorAll('[data-consent-ui]');
        assert.equal(cards.length, 1);
        const card = cards[0];
        if (card === undefined) {
            throw new Error('The widget has no card');
        }
        const spec = map(CONTRACT['card'], 'card');
        assert.equal(card.getAttribute('data-consent-ui'), string(spec, 'ui'));
        assert.equal(card.getAttribute('data-consent-source'), string(spec, 'source'));
        assert.equal(card.hasAttribute('hidden'), true);
        list(CONTRACT['hooks'], 'hooks').forEach(function (hook) {
            assert.equal(card.querySelectorAll('[' + String(hook) + ']').length, 1, String(hook));
        });
        records(CONTRACT, 'phrases').forEach(function (phrase) {
            const carrier = card.querySelector('[' + string(phrase, 'hook') + ']');
            if (carrier === null) {
                throw new Error('The card has no ' + string(phrase, 'hook'));
            }
            strings(phrase, 'attributes').forEach(function (attribute) {
                assert.notEqual(carrier.getAttribute(attribute) ?? '', '', attribute);
            });
        });
        const entries = card.querySelectorAll('[data-cc-states] [data-consent-category]');
        assert.deepEqual(Array.from(entries).map(function (entry) {
            return entry.getAttribute('data-consent-category');
        }), ['necessary', 'preferences', 'statistics', 'marketing']);
        entries.forEach(function (entry) {
            const word = entry.querySelector('[data-cc-word]');
            assert.notEqual(word?.getAttribute('data-cc-yes') ?? '', '');
            assert.notEqual(word?.getAttribute('data-cc-no') ?? '', '');
            assert.equal(word?.textContent, '');
        });
        const primary = card.querySelector('[data-cc-primary]');
        assert.equal(primary?.getAttribute('data-consent-action'), string(CONTRACT, 'primaryAction'));
        const withdraw = card.querySelector('[data-cc-withdraw]');
        assert.equal(withdraw?.localName, 'button');
        assert.equal(withdraw?.hasAttribute('data-consent-action'), false);
        assert.equal(withdraw?.hasAttribute('hidden'), true);
        assert.equal(card.querySelector('.hcc-decl__status')?.getAttribute('role'), 'status');
        assert.equal(root.querySelectorAll('[style], script').length, 0);
    });
});

describe('the card of the declaration module', function () {
    it('stays hidden until the module fills it, and holds nothing of a visitor', function () {
        const win = page(DECLARATION_WIDGET);
        windows.push(win);

        assert.equal(win.document.body.querySelector('[data-consent-ui]')?.hasAttribute('hidden'), true);
        assert.equal(win.document.body.querySelector('[data-cc-line]')?.textContent, '');
        assert.equal(win.document.body.querySelector('[data-cc-notice-text]')?.textContent, '');
    });

    it('says only necessary cookies are in use for a visitor who has not chosen, and offers to choose', function () {
        const page = mounted(undecided());
        page.timers.advance(100);

        assert.equal(page.card().hidden, false);
        assert.deepEqual(page.entries(), {
            necessary: 'allowed: Allowed',
            preferences: 'denied: Not allowed',
            statistics: 'denied: Not allowed',
            marketing: 'denied: Not allowed'
        });
        assert.equal(page.notice(), 'You have not made a choice yet. Only necessary cookies are in use.');
        assert.equal(page.line(), '');
        assert.equal(page.primary(), 'Choose cookies');
        assert.equal(page.canWithdraw(), false);
    });

    it('shows a renewal as a visitor who has not chosen, and never the stale choice', function () {
        const page = mounted(undecided(true));
        page.timers.advance(100);

        assert.equal(page.notice(), 'You have not made a choice yet. Only necessary cookies are in use.');
        assert.equal(page.line(), '');
        assert.equal(page.primary(), 'Choose cookies');
    });

    it('has no such sentence for a store that grants optional categories until they are refused', function () {
        const granted = Object.freeze({ ...undecided(), allowed: Object.freeze(['necessary', 'statistics']) });
        const page = mounted(granted);
        page.timers.advance(100);

        assert.equal(page.entries()['statistics'], 'allowed: Allowed');
        assert.equal(page.notice(), '');
    });

    it('shows what the choice allows, when it was made and its id, and offers to change or withdraw it', function () {
        const page = mounted(CHOSEN);
        page.timers.advance(100);

        assert.deepEqual(page.entries(), {
            necessary: 'allowed: Allowed',
            preferences: 'allowed: Allowed',
            statistics: 'allowed: Allowed',
            marketing: 'denied: Not allowed'
        });
        assert.equal(page.line(), 'Chosen on 12 November 2026 · Consent ID ' + CHOSEN_ID);
        assert.equal(page.notice(), '');
        assert.equal(page.primary(), 'Change my choice');
        assert.equal(page.canWithdraw(), true);
    });

    it('shows only the withdrawn-on line for a withdrawal made earlier, and no longer offers to withdraw', function () {
        const page = mounted(WITHDRAWN);
        page.timers.advance(100);

        assert.equal(page.line(), 'Withdrawn on 12 November 2026 · Consent ID ' + WITHDRAWN_ID);
        assert.equal(page.notice(), '');
        assert.deepEqual(Object.values(page.entries()), [
            'allowed: Allowed', 'denied: Not allowed', 'denied: Not allowed', 'denied: Not allowed'
        ]);
        assert.equal(page.primary(), 'Change my choice');
        assert.equal(page.canWithdraw(), false);
    });

    it('words the date in the language of the page', function () {
        const page = mounted(CHOSEN, { lang: 'de' });

        assert.equal(page.line(), 'Chosen on 12. November 2026 · Consent ID ' + CHOSEN_ID);
    });

    it('writes the notice a moment after the card is revealed, so that it is announced', function () {
        const page = mounted(undecided());

        assert.equal(page.card().hidden, false);
        assert.equal(page.notice(), '');
        page.timers.advance(99);
        assert.equal(page.notice(), '');
        page.timers.advance(1);
        assert.notEqual(page.notice(), '');
    });

    it('follows every change of the consent', function () {
        const page = mounted(undecided());
        page.timers.advance(100);

        page.fake.change(CHOSEN);
        assert.equal(page.notice(), '');
        assert.equal(page.line(), 'Chosen on 12 November 2026 · Consent ID ' + CHOSEN_ID);
        assert.equal(page.entries()['preferences'], 'allowed: Allowed');
        assert.equal(page.primary(), 'Change my choice');
        assert.equal(page.canWithdraw(), true);
        page.fake.change(decided('other', 'reject_all'));
        assert.equal(page.entries()['preferences'], 'denied: Not allowed');
    });

    it('fills every card the page holds', function () {
        const page = mounted(CHOSEN, { end: DECLARATION_WIDGET + DECLARATION_WIDGET });
        page.timers.advance(100);

        const cards = Array.from(page.doc.body.querySelectorAll('[data-consent-ui]'));
        assert.equal(cards.length, 2);
        cards.forEach(function (card) {
            assert.equal(card.hasAttribute('hidden'), false);
            assert.equal(card.querySelector('[data-cc-primary]')?.textContent, 'Change my choice');
        });
    });

    it('does nothing on a page without a card, and answers its handle', function () {
        const page = mounted(CHOSEN, { end: '' });

        assert.equal(page.doc.body.innerHTML, SHOP);
        assert.doesNotThrow(function () {
            page.fake.change(WITHDRAWN);
            page.handle.update(OPTIONS);
        });
    });

    it('waits for the document to be parsed', function () {
        const win = page(DECLARATION_WIDGET);
        windows.push(win);
        Reflect.defineProperty(win.document, 'readyState', { get: function () {
            return 'loading';
        } });
        const fake = fakeApi(CHOSEN);
        declaration.mount({
            api: Object.freeze({ ...fake.api, categories: function () {
                return CATEGORIES;
            } }),
            options: OPTIONS,
            doc: win.document,
            cause: 'boot'
        });

        assert.equal(win.document.body.querySelector('[data-consent-ui]')?.hasAttribute('hidden'), true);
        win.document.dispatchEvent(new win.Event('DOMContentLoaded'));
        assert.equal(win.document.body.querySelector('[data-consent-ui]')?.hasAttribute('hidden'), false);
    });
});

describe('withdrawing from the declaration card', function () {
    it('withdraws through the API with the declaration as the source', function () {
        const page = mounted(CHOSEN);
        page.one('[data-cc-withdraw]').click();

        assert.equal(page.withdrawals.length, 1);
        assert.deepEqual(page.withdrawals[0]?.context, { source: 'declaration' });
    });

    it('writes the marker before it withdraws, holding the id of the choice it replaces', function () {
        const page = mounted(CHOSEN);
        page.one('[data-cc-withdraw]').click();

        assert.equal(page.withdrawals[0]?.markerThen, CHOSEN_ID);
        assert.equal(page.win.sessionStorage.getItem(MARKER), CHOSEN_ID);
    });

    it('keeps the marker under a session key the module declares, and no other', function () {
        const page = mounted(CHOSEN);
        page.one('[data-cc-withdraw]').click();

        /** @type {string[]} */
        const keys = [];
        for (let index = 0; index < page.win.sessionStorage.length; index++) {
            keys.push(page.win.sessionStorage.key(index) ?? '');
        }
        assert.deepEqual(keys, [MARKER]);
        assert.equal(ownNamesIn('session_storage', true).includes(MARKER), true);
    });

    it('says it is done on this page view, takes the withdrawal away and keeps focus on the card', function () {
        const page = mounted(CHOSEN);
        page.one('[data-cc-withdraw]').focus();
        page.one('[data-cc-withdraw]').click();

        assert.equal(page.notice(), 'Your consent is withdrawn. Only necessary cookies are in use from now on.');
        assert.equal(page.line(), 'Withdrawn on 12 November 2026 · Consent ID ' + WITHDRAWN_ID);
        assert.equal(page.canWithdraw(), false);
        assert.equal(page.doc.activeElement, page.one('[data-cc-primary]'));
    });

    it('stops saying so once the consent changes again', function () {
        const page = mounted(CHOSEN);
        page.one('[data-cc-withdraw]').click();
        page.fake.change(CHOSEN);
        page.fake.change(WITHDRAWN);

        assert.equal(page.notice(), '');
    });

    it('leaves the card as it was when the withdrawal is refused, and takes the marker out again', function () {
        const page = mounted(CHOSEN, { refuse: true });
        page.timers.advance(100);
        const before = page.card().outerHTML;
        page.one('[data-cc-withdraw]').click();

        assert.equal(page.withdrawals.length, 1);
        assert.equal(page.card().outerHTML, before);
        assert.equal(page.win.sessionStorage.getItem(MARKER), null);
    });

    it('says it is done after the reload it caused, once, and takes the marker out as it reads it', function () {
        const page = mounted(WITHDRAWN, { marker: CHOSEN_ID });
        page.timers.advance(100);

        assert.equal(page.notice(), 'Your consent is withdrawn. Only necessary cookies are in use from now on.');
        assert.equal(page.line(), 'Withdrawn on 12 November 2026 · Consent ID ' + WITHDRAWN_ID);
        assert.equal(page.win.sessionStorage.getItem(MARKER), null);
    });

    it('says nothing of it on a view where the consent is not a withdrawal of that choice', function () {
        const chosen = mounted(CHOSEN, { marker: 'older' });
        chosen.timers.advance(100);
        assert.equal(chosen.notice(), '');
        assert.equal(chosen.win.sessionStorage.getItem(MARKER), null);

        const same = mounted(consentOf(['necessary'], 'withdraw', CHOSEN_ID), { marker: CHOSEN_ID });
        same.timers.advance(100);
        assert.equal(same.notice(), '');
    });

    it('works with a browser that refuses its storage, and shows no notice after a reload', function () {
        const page = mounted(CHOSEN, { storage: 'refused' });
        page.one('[data-cc-withdraw]').click();

        assert.equal(page.withdrawals.length, 1);
        assert.equal(page.notice(), 'Your consent is withdrawn. Only necessary cookies are in use from now on.');

        const later = mounted(WITHDRAWN, { storage: 'refused' });
        later.timers.advance(100);
        assert.equal(later.notice(), '');
        assert.equal(later.line(), 'Withdrawn on 12 November 2026 · Consent ID ' + WITHDRAWN_ID);
    });

    it('does not decide anything for a click on the primary button, which is the page\'s own action', function () {
        const page = mounted(CHOSEN);
        page.one('[data-cc-primary]').click();

        assert.deepEqual(page.withdrawals, []);
    });
});

describe('the look of the declaration card', function () {
    it('takes its attributes and properties from the store\'s options, on the layer that holds the card', function () {
        const page = mounted(CHOSEN, { options: { ...OPTIONS, look: 'paper', scheme: 'dark', accent: '#2F6F5E', zIndex: 5 } });
        const layer = page.one('.hryvinskyi-cc-declaration');

        assert.equal(layer.getAttribute('data-cc-look'), 'paper');
        assert.equal(layer.getAttribute('data-cc-scheme'), 'dark');
        assert.equal(layer.style.getPropertyValue('--cc-shop-accent'), '#2f6f5e');
        assert.equal(layer.style.getPropertyValue('--cc-z'), '5');
        assert.equal(layer.style.getPropertyValue('--cc-button'), '');
    });

    it('repaints when the options change', function () {
        const page = mounted(CHOSEN);
        page.handle.update({ ...OPTIONS, look: 'contrast' });

        assert.equal(page.one('.hryvinskyi-cc-declaration').getAttribute('data-cc-look'), 'contrast');
    });

    it('gives the ink look with the shop\'s own button colour that colour, and the text colour that reads on it', function () {
        const page = mounted(CHOSEN, { options: { ...OPTIONS, look: 'ink', buttons: 'own', accent: '#ffffff' } });
        const layer = page.one('.hryvinskyi-cc-declaration');

        assert.equal(layer.style.getPropertyValue('--cc-button'), '#ffffff');
        assert.equal(layer.style.getPropertyValue('--cc-on-button'), '#151515');
    });

    it('takes the defaults for options that are missing or not what the contract allows', function () {
        const page = mounted(CHOSEN, { options: { look: 'neon', accent: 'red', zIndex: -1 } });
        const layer = page.one('.hryvinskyi-cc-declaration');

        assert.equal(layer.getAttribute('data-cc-look'), 'ink');
        assert.equal(layer.style.getPropertyValue('--cc-shop-accent'), '#8c4a2b');
        assert.equal(layer.style.getPropertyValue('--cc-z'), '900');
    });
});

describe('the declaration module\'s rules for the card', function () {
    /** @type {readonly [string, ConsentView, boolean, readonly string[], object][]} */
    const CASES = [
        ['not decided', undecided(), false, ['necessary'],
            { notice: 'undecided', line: '', primary: 'choose', canWithdraw: false }],
        ['not decided, a renewal', undecided(true), true, ['necessary'],
            { notice: 'undecided', line: '', primary: 'choose', canWithdraw: false }],
        ['not decided, an optional category granted', Object.freeze({ ...undecided(), allowed: Object.freeze(['necessary', 'a']) }),
            false, ['necessary'], { notice: '', line: '', primary: 'choose', canWithdraw: false }],
        ['a custom choice', CHOSEN, false, ['necessary'],
            { notice: '', line: 'chosen', primary: 'change', canWithdraw: true }],
        ['a custom choice, whatever was just withdrawn', CHOSEN, true, ['necessary'],
            { notice: '', line: 'chosen', primary: 'change', canWithdraw: true }],
        ['a refusal from the privacy signal', consentOf(['necessary'], 'gpc', 'g'), false, ['necessary'],
            { notice: '', line: 'chosen', primary: 'change', canWithdraw: true }],
        ['a withdrawal made earlier', WITHDRAWN, false, ['necessary'],
            { notice: '', line: 'withdrawn', primary: 'change', canWithdraw: false }],
        ['a withdrawal made just now', WITHDRAWN, true, ['necessary'],
            { notice: 'withdrawn', line: 'withdrawn', primary: 'change', canWithdraw: false }]
    ];

    for (const [name, consent, just, essential, expected] of CASES) {
        it('state the card for ' + name, function () {
            assert.deepEqual(cardState(consent, just, essential), expected);
        });
    }

    it('know a withdrawal of the choice a marker was written for', function () {
        assert.equal(withdrawnSince(CHOSEN_ID, WITHDRAWN), true);
        assert.equal(withdrawnSince(null, WITHDRAWN), false);
        assert.equal(withdrawnSince(WITHDRAWN_ID, WITHDRAWN), false);
        assert.equal(withdrawnSince(CHOSEN_ID, CHOSEN), false);
        assert.equal(withdrawnSince(CHOSEN_ID, undecided()), false);
    });

    it('fill a phrase with the long date and the id, and none before a decision', function () {
        assert.equal(momentLine('On %1 as %2', CHOSEN, 'en-GB'), 'On 12 November 2026 as ' + CHOSEN_ID);
        assert.equal(momentLine('On %1 as %2', CHOSEN, 'not a language tag!'), momentLine('On %1 as %2', CHOSEN, ''));
        assert.equal(momentLine('On %1 as %2', undecided(), 'en'), '');
    });
});

describe('the declaration module and the page it is handed', function () {
    it('touches nothing but the document it is handed', async function () {
        const touched = await withStandIn(function () {
            const page = mounted(CHOSEN);
            page.timers.advance(100);
            page.one('[data-cc-withdraw]').click();
        });

        assert.equal(touched, false);
    });
});
