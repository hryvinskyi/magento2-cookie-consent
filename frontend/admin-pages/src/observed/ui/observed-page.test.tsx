/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page in every state it draws, from data as the server prints and answers it, with shares of visits
 * and of reports: the inbox of seven new names, four set without consent; the filter and the search; three names
 * ticked and added, one refused; after adding, with *Ask everyone again*; the decided tabs with undo, review and
 * restore; the drawer for a recognised name, one the catalogue does not know, one the shop sets itself and one set
 * without consent, text help in each state; nothing new, collection off, loading, could not load; every message after
 * an act. Every drawing reads its words through one recording translator: nothing may be missing, and every phrase the
 * contract lists must be read.
 */
import assert from 'node:assert/strict';
import { after, afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent } from '@testing-library/preact';
import { RequestError } from '@hryvinskyi/admin-ui';
import { parseCounts, parseListAnswer, parseOutcome } from '../adapters/observed-data.ts';
import { SEARCH_WAIT_MS } from '../application/use-observed.ts';
import type { Counts, DeclareOutcome } from '../domain/model.ts';
import { RULE_REASONS, TRACKER_REASONS } from '../domain/model.ts';
import {
    ALLOWED_ID,
    contractPart,
    counts,
    declaredRows,
    DECLARATION_URL,
    ignoredRows,
    KNOWN_ID,
    listAnswer,
    observedData,
    outcome,
    OWN_ID,
    PIXEL_ID,
    refused,
    row,
    SESSION_ID,
    SETTINGS_URL,
    textHelp,
    VARIANT_ID,
    waitingRows,
    type Raw,
} from '../test/observed-fixtures.ts';
import { contractKeys, drawObserved, last, manualScheduler, phraseLog, scripted, worded, type Scripted } from '../test/observed-harness.tsx';

afterEach(cleanup);

/** One log across every drawing of this file. */
const log = phraseLog();

const BASES = ['visits', 'reports'] as const;

const text = (): string => document.body.textContent ?? '';
const has = (fragment: string): boolean => text().includes(fragment);
const settled = (): Promise<void> => new Promise((done) => setTimeout(done, 0));

function buttons(): HTMLButtonElement[] {
    return [...document.querySelectorAll('button')];
}

/** The button named so, by its label or its text; cheaper than a role query over the whole page. */
function button(name: string): HTMLButtonElement {
    const found = buttons().find((candidate) =>
        candidate.getAttribute('aria-label') === name || (candidate.textContent ?? '').trim() === name);
    assert.ok(found !== undefined, `a button named "${name}"`);
    return found;
}

const hasButton = (name: string): boolean =>
    buttons().some((candidate) => candidate.getAttribute('aria-label') === name || (candidate.textContent ?? '').trim() === name);

const press = (name: string): void => {
    fireEvent.click(button(name));
};

/** The phrase of a key without values, as the page writes a label. */
const label = (key: string): string => worded(key);

const dialog = (): HTMLElement | null => document.querySelector('[role="dialog"]');
const drawerTitle = (): string => dialog()?.querySelector('h2, [id$="-title"]')?.textContent ?? '';

function element<T extends Element>(selector: string): T {
    const found = document.querySelector<T>(selector);
    assert.ok(found !== null, selector);
    return found;
}

const rowsShown = (): string[] =>
    [...document.querySelectorAll('.cc-observed__name')].map((name) => name.textContent ?? '');

const counted = (fields: Readonly<Raw> = {}): Counts => parseCounts(counts(fields), '$');
const outcomeOf = (raw: Raw): DeclareOutcome => parseOutcome(raw, '$');

function openRow(name: string): void {
    press(name);
    assert.ok(dialog() !== null, `the drawer of ${name}`);
}

function tick(name: string): void {
    fireEvent.click(element(`input[type="checkbox"][aria-label="Select ${name}"]`));
}

function choose(selector: string, value: string): void {
    fireEvent.change(element<HTMLSelectElement>(selector), { target: { value } });
}

function type(selector: string, value: string): void {
    fireEvent.input(element<HTMLInputElement>(selector), { target: { value } });
}

function tabNamed(key: string): HTMLElement {
    const found = [...document.querySelectorAll<HTMLElement>('[role="tab"]')].find((tab) => (tab.textContent ?? '').startsWith(label(key)));
    assert.ok(found !== undefined, `the tab ${key}`);
    return found;
}

/** Draws the page with scripted endpoints. */
function draw(data: Raw, calls: Scripted = scripted(), scheduler = manualScheduler()) {
    drawObserved(data, { log, calls, scheduler });
    return { calls, scheduler };
}

/** Opens a decided tab and answers its list. */
async function openTab(calls: Scripted, key: 'observed.tab.declared' | 'observed.tab.ignored', rows: readonly Raw[]): Promise<void> {
    fireEvent.click(tabNamed(key));
    last(calls.list).answer.resolve(parseListAnswer(listAnswer(rows)));
    await settled();
}

for (const basis of BASES) {
    describe(`the inbox, shares of ${basis}`, () => {
        it('o1: seven new names, the four set without consent first and marked, with the counts and the collection', () => {
            draw(observedData({}, basis));

            assert.deepEqual(rowsShown(), ['_exa_uid_3912', '_exa_session', '_exc_visitor', 'promo_seen', 'cart_hint', 'px_ads', 'ab_variant']);
            assert.equal(document.querySelectorAll('[data-flag="error"]').length, 4);
            assert.ok(has(worded('observed.collecting.oneIn', '10')));
            assert.ok(has(label('observed.settings')));
            assert.equal(element<HTMLAnchorElement>('.cc-observed__bar a').href, SETTINGS_URL);
            assert.ok(has(worded(`observed.share.${basis}`, '31%')));
            assert.ok(has(worded('observed.row.visits.other', '4,812')));
            assert.ok(has(worded('observed.row.kindKept', label('observed.kind.cookie'), '1 year')));
            assert.ok(has(label('observed.row.ownPages')));
            assert.ok(has(label('observed.row.byShop')));
            assert.ok(has(label('observed.row.noMatch')));
            assert.ok(has('Example Analytics'));
            assert.ok(has(label('observed.flag.before')) && has(label('observed.flag.refused')));
            assert.ok(has(label('observed.flag.allowed')) && has(label('observed.flag.unknown')));
            assert.ok(has(label('observed.kind.local_storage')) && has(label('observed.kind.pixel')));
            assert.ok(has(label('observed.kind.session_storage')));
            assert.ok(has(worded('observed.privacy.other', '30')));
            assert.ok(has(label('observed.footer.order')));
            assert.ok(has(worded('observed.footer.oneIn', '10')));
            assert.equal(has(label('observed.footer.reports')), basis === 'reports');
            assert.equal(document.querySelector('.cc-observed__footer a')?.getAttribute('href') ?? null, basis === 'reports' ? SETTINGS_URL : null);
            assert.ok((tabNamed('observed.tab.waiting').textContent ?? '').endsWith('7'));
            assert.equal(element('button[aria-pressed]').getAttribute('aria-pressed'), 'false');
        });

        it('o2–o3: three ticked and added to one category, one refused and left ticked with its reason', async () => {
            const { calls } = draw(observedData({}, basis));
            tick('_exa_uid_3912');
            tick('_exa_session');
            tick('promo_seen');
            assert.ok(has(worded('observed.bulk.selected.other', '3')));
            assert.equal(button(label('observed.bulk.add')).disabled, true, 'not before a category is chosen');

            choose('.cc-observed__bulk select', 'statistics');
            press(label('observed.bulk.add'));
            assert.ok(has(label('observed.bulk.adding')));
            assert.deepEqual(last(calls.declareMany).args, { ids: [KNOWN_ID, SESSION_ID, OWN_ID], category: 'statistics' });

            last(calls.declareMany).answer.resolve({
                outcomes: [
                    outcomeOf(contractPart('outcome')),
                    outcomeOf(outcome({ id: SESSION_ID, name: '_exa_session', holdBack: 'none', rule: null })),
                    outcomeOf(refused({ id: OWN_ID, name: 'promo_seen', result: 'rule_refused', detail: 'pattern_taken' })),
                ],
                counts: counted({ waiting: 5, declared: 4 }),
            });
            await settled();

            assert.deepEqual(rowsShown(), ['_exc_visitor', 'promo_seen', 'cart_hint', 'px_ads', 'ab_variant']);
            assert.ok(has(worded('observed.added.many.other', '2', 'Statistics')));
            assert.ok(has(worded('observed.added.manyRefused.one', '1')));
            assert.ok(has(worded('observed.row.refused', label('observed.refused.rule.pattern_taken'))));
            assert.ok(has(worded('observed.bulk.selected.one', '1')));
            assert.ok(has(label('observed.added.revision')));
            assert.ok((tabNamed('observed.tab.declared').textContent ?? '').endsWith('4'));
        });
    });
}

describe('the inbox', () => {
    it('filters to the names set without consent, and asks again from the first row', async () => {
        const { calls } = draw(observedData());
        fireEvent.click(element('button[aria-pressed]'));
        assert.deepEqual(last(calls.list).args, { tab: 'waiting', search: '', flagged: true, offset: 0 });
        last(calls.list).answer.resolve(parseListAnswer(listAnswer(waitingRows().slice(0, 4))));
        await settled();
        assert.equal(element('button[aria-pressed]').getAttribute('aria-pressed'), 'true');
        assert.equal(rowsShown().length, 4);
        assert.ok(has(label('observed.filter.flagged')));
    });

    it('searches once typing stops, and drops the answer of the search before', async () => {
        const { calls, scheduler } = draw(observedData());
        type('#cc-observed-search', '_ex');
        assert.deepEqual(scheduler.pending(), [SEARCH_WAIT_MS]);
        assert.equal(calls.list.length, 0, 'nothing asked while typing');
        scheduler.runAll();
        type('#cc-observed-search', '_exa');
        scheduler.runAll();
        assert.equal(calls.list.length, 2);
        assert.equal(last(calls.list).args.search, '_exa');
        assert.ok(calls.list[0]?.signal.aborted, 'the search before is aborted');

        last(calls.list).answer.resolve(parseListAnswer(listAnswer(waitingRows().slice(0, 2))));
        await settled();
        assert.deepEqual(rowsShown(), ['_exa_uid_3912', '_exa_session']);
    });

    it('says when nothing matches, and clears the filters', async () => {
        const { calls, scheduler } = draw(observedData());
        type('#cc-observed-search', 'nothing');
        scheduler.runAll();
        last(calls.list).answer.resolve(parseListAnswer(listAnswer([])));
        await settled();
        assert.ok(has(label('observed.noMatch.title')));

        press('kit.state.clear');
        assert.deepEqual(last(calls.list).args, { tab: 'waiting', search: '', flagged: false, offset: 0 });
    });

    it('shows more rows, and says when they could not be loaded', async () => {
        const all = waitingRows();
        const { calls } = draw(observedData({ listing: { rows: all.slice(0, 3), total: 7, more: true }, pageSize: 3 }));
        press(worded('observed.more.other', '3'));
        assert.deepEqual(last(calls.list).args, { tab: 'waiting', search: '', flagged: false, offset: 3 });
        last(calls.list).answer.reject(new RequestError('network'));
        await settled();
        assert.ok(has(label('observed.failed.more')));

        press(worded('observed.more.other', '3'));
        last(calls.list).answer.resolve(parseListAnswer(listAnswer(all.slice(3, 6), {}, 7, true)));
        await settled();
        assert.equal(rowsShown().length, 6);
        assert.ok(hasButton(worded('observed.more.one', '1')));
    });

    it('ignores the ticked names, and clears a selection', async () => {
        const { calls } = draw(observedData());
        tick('cart_hint');
        tick('ab_variant');
        press(label('observed.bulk.ignore'));
        assert.deepEqual(last(calls.ignore).args, [ALLOWED_ID, VARIANT_ID]);
        last(calls.ignore).answer.resolve(counted({ waiting: 5, ignored: 4 }));
        await settled();
        assert.equal(rowsShown().includes('cart_hint'), false);
        assert.equal(document.querySelector('.cc-observed__bulk'), null);

        tick('px_ads');
        press(label('observed.bulk.clear'));
        assert.equal(document.querySelector('.cc-observed__bulk'), null);
    });

    it('says a bulk act failed, in the words of the act', async () => {
        const { calls } = draw(observedData());
        tick('cart_hint');
        choose('.cc-observed__bulk select', 'marketing');
        press(label('observed.bulk.add'));
        last(calls.declareMany).answer.reject(new RequestError('server'));
        await settled();
        assert.ok(has(label('observed.failed.declareMany')));

        press(label('observed.bulk.ignore'));
        last(calls.ignore).answer.reject(new RequestError('timeout'));
        await settled();
        assert.ok(has(label('observed.failed.ignoreMany')));
    });

    it('a name stored in the browser\'s database, reported once', () => {
        draw(observedData({ listing: { rows: [row({ id: 50, name: 'cache_db', kind: 'indexed_db', sightings: 1 })], total: 1, more: false } }));
        assert.ok(has(label('observed.kind.indexed_db')));
        assert.ok(has(worded('observed.row.visits.one', '1')));
    });

    it('one name added in bulk is said in the singular', async () => {
        const { calls } = draw(observedData());
        tick('cart_hint');
        choose('.cc-observed__bulk select', 'preferences');
        press(label('observed.bulk.add'));
        last(calls.declareMany).answer.resolve({
            outcomes: [outcomeOf(outcome({ id: ALLOWED_ID, name: 'cart_hint', category: 'preferences', holdBack: 'none', rule: null }))],
            counts: counted({ waiting: 6 }),
        });
        await settled();
        assert.ok(has(worded('observed.added.many.one', '1', 'Preferences')));
        assert.equal(has(label('observed.added.manyRefused.one')), false);
    });

    it('o13: at 900 px the table keeps every column', () => {
        draw(observedData());
        const headers = [...document.querySelectorAll('[role="columnheader"]')].map((header) => (header.textContent ?? '').trim());
        for (const key of ['observed.col.name', 'observed.col.setBy', 'observed.col.seen', 'observed.col.when', 'observed.col.suggested']) {
            assert.ok(headers.includes(label(key)), key);
        }
    });
});

describe('the drawer', () => {
    for (const basis of BASES) {
        it(`o5 and o14: a recognised name set before a choice, the rule offered and ticked, shares of ${basis}`, () => {
            draw(observedData({}, basis));
            openRow('_exa_uid_3912');

            assert.equal(drawerTitle(), '_exa_uid_3912');
            assert.ok(has(worded('observed.drawer.recognised', 'Example Analytics')));
            assert.ok(has(worded('observed.drawer.pattern', '_exa_uid_*')));
            assert.ok(has(worded(`observed.drawer.flag.before.${basis}`, '31%')));
            assert.ok(has(worded('observed.drawer.flag.host', 'static.analytics.example')));
            assert.ok(has(label('observed.fact.firstSeen')) && has('9 November'));
            assert.ok(has(label('observed.fact.lastSeen')) && has(label('observed.fact.today')));
            assert.ok(has(label('observed.fact.inDays')));
            assert.ok(has(label('observed.fact.stores')) && has('English and Deutsch'));
            assert.ok(has(label('observed.drawer.seenOn')) && has('/bags.html'));
            assert.ok(has(worded('observed.drawer.setBy.host', 'static.analytics.example')));
            assert.ok(has(worded('observed.drawer.position', '1', '7')));
            assert.equal(element<HTMLSelectElement>('#cc-observed-drawer-category').value, 'statistics');
            assert.equal(element<HTMLInputElement>('.cc-observed__block input').checked, true);
            assert.ok(has(worded('observed.field.blockLine', 'static.analytics.example', 'Statistics')));
            assert.equal(element<HTMLInputElement>('#cc-observed-drawer-provider').value, 'Example Analytics');
            assert.equal(element<HTMLTextAreaElement>('#cc-observed-drawer-purpose').value, 'Recognises a returning visitor in recordings and surveys.');
            assert.equal(element<HTMLInputElement>('#cc-observed-drawer-kept').value, '1 year');
            assert.ok(has(label('observed.field.keptForCatalogue')));
            for (const key of ['observed.field.category', 'observed.field.block', 'observed.field.provider', 'observed.field.purpose', 'observed.field.keptFor']) {
                assert.ok(has(label(key)), key);
            }
        });
    }

    it('adds the name with what the drawer holds and moves to the next row', async () => {
        const { calls } = draw(observedData());
        openRow('_exa_uid_3912');
        fireEvent.click(element('.cc-observed__block input'));
        type('#cc-observed-drawer-kept', ' 13 months ');
        press(label('observed.drawer.add'));
        assert.ok(has(label('observed.drawer.adding')));
        assert.deepEqual(last(calls.declare).args, {
            id: KNOWN_ID,
            category: 'statistics',
            pattern: '_exa_uid_*',
            provider: 'Example Analytics',
            providerUrl: 'https://analytics.example/privacy',
            purpose: 'Recognises a returning visitor in recordings and surveys.',
            retention: '13 months',
            holdBackHost: false,
        });
        press(label('observed.drawer.adding'));
        press(label('observed.drawer.ignore'));
        assert.equal(calls.declare.length, 1, 'a second press starts no second declaration');
        assert.equal(calls.ignore.length, 0, 'nor another write');

        last(calls.declare).answer.resolve({ outcome: outcomeOf(outcome({ holdBack: 'none', rule: null })), counts: counted({ waiting: 6 }) });
        await settled();
        assert.equal(drawerTitle(), '_exa_session');
        assert.ok(has(worded('observed.drawer.position', '1', '6')));
        assert.ok(has(worded('observed.added.plain', '_exa_uid_3912', 'Statistics')));
        assert.equal(has(label('observed.field.keptForCatalogue')), true, 'the next row\'s retention is the catalogue\'s');
    });

    it('o6: a name the catalogue does not know needs a category, said under the field, and nothing is sent', () => {
        const { calls } = draw(observedData());
        openRow('promo_seen');
        assert.ok(has(label('observed.drawer.unknown')));
        assert.ok(has(label('observed.drawer.flag.own')));
        assert.ok(has(label('observed.drawer.setBy.own')));
        assert.ok(has(label('observed.fact.noStores')));
        assert.equal(document.querySelector('.cc-observed__block'), null, 'no rule for the shop\'s own pages');
        assert.equal(element<HTMLInputElement>('#cc-observed-drawer-kept').value, '');
        assert.equal(has(label('observed.field.keptForCatalogue')), false);
        assert.ok(has(label('observed.field.categoryPlaceholder')));
        assert.equal(element('#cc-observed-drawer-provider').getAttribute('placeholder'), label('observed.field.providerPlaceholder'));
        assert.equal(element('#cc-observed-drawer-purpose').getAttribute('placeholder'), label('observed.field.purposePlaceholder'));

        press(label('observed.drawer.add'));
        assert.ok(has(label('observed.field.categoryRequired')));
        assert.equal(calls.declare.length, 0);
    });

    for (const basis of BASES) {
        it(`a name set after a refusal, recognised without a provider, first seen last year, shares of ${basis}`, () => {
            draw(observedData({}, basis));
            openRow('_exc_visitor');
            assert.ok(has(label('observed.drawer.recognisedPlain')));
            assert.ok(has(worded(`observed.drawer.flag.refused.${basis}`, '6%')));
            assert.ok(has('30 December 2025'));
        });
    }

    it('a name set after a refusal offers the rule in the chosen category, or in any', () => {
        draw(observedData());
        openRow('_exc_visitor');
        assert.ok(has(worded('observed.field.blockLine', 'px.social.example', 'Marketing')));
        choose('#cc-observed-drawer-category', '');
        assert.ok(has(worded('observed.field.blockLine', 'px.social.example', label('observed.field.blockAnyCategory'))));
    });

    it('a name the shop sets after consent says nothing about consent and offers no rule', () => {
        draw(observedData({}, 'reports'));
        openRow('cart_hint');
        assert.equal(document.querySelector('[role="dialog"] .hui-notice[data-tone="error"]'), null);
        assert.equal(document.querySelector('.cc-observed__block'), null);
        assert.ok(has(label('observed.drawer.setBy.own')));
    });

    it('o6 at another flag: the rules refuse, the reason is said in the drawer and it stays open', async () => {
        const { calls } = draw(observedData());
        openRow('_exa_uid_3912');
        press(label('observed.drawer.add'));
        last(calls.declare).answer.resolve({ outcome: outcomeOf(refused({ id: KNOWN_ID })), counts: counted() });
        await settled();
        assert.equal(drawerTitle(), '_exa_uid_3912');
        assert.ok(has(label('observed.refused.tracker.pattern_taken')));

        type('#cc-observed-drawer-provider', 'Example Analytics Ltd');
        assert.equal(has(label('observed.refused.tracker.pattern_taken')), false, 'forgotten once the draft changes');
    });

    it('says a declaration or an ignore could not be saved, and that the session ended', async () => {
        const { calls } = draw(observedData());
        openRow('_exa_uid_3912');
        press(label('observed.drawer.add'));
        last(calls.declare).answer.reject(new RequestError('server'));
        await settled();
        assert.ok(has(label('observed.failed.declare')));

        press(label('observed.drawer.ignore'));
        last(calls.ignore).answer.reject(new RequestError('network'));
        await settled();
        assert.ok(has(label('observed.failed.ignoreOne')));

        press(label('observed.drawer.ignore'));
        last(calls.ignore).answer.reject(new RequestError('expired'));
        await settled();
        assert.ok(has(label('page.failure.expired')));
    });

    it('ignores the name and moves on; someone else deciding it first is said', async () => {
        const { calls } = draw(observedData());
        openRow('px_ads');
        press(label('observed.drawer.ignore'));
        assert.deepEqual(last(calls.ignore).args, [PIXEL_ID]);
        last(calls.ignore).answer.resolve(counted({ waiting: 6 }));
        await settled();
        assert.equal(drawerTitle(), 'ab_variant');

        choose('#cc-observed-drawer-category', 'preferences');
        press(label('observed.drawer.add'));
        last(calls.declare).answer.resolve({
            outcome: outcomeOf(refused({ id: VARIANT_ID, name: 'ab_variant', result: 'gone', detail: '' })),
            counts: counted({ waiting: 5 }),
        });
        await settled();
        assert.equal(dialog(), null, 'the last row has no row after it');
        assert.ok(has(worded('observed.decided.gone', 'ab_variant')));
    });

    it('closes, and returns to the list', () => {
        draw(observedData());
        openRow('_exa_uid_3912');
        press('kit.drawer.close');
        assert.equal(dialog(), null);
    });
});

describe('text help in the drawer', () => {
    it('o7: suggests a purpose, marks it until it is edited, and discards it', async () => {
        const { calls } = draw(observedData());
        openRow('promo_seen');
        press('Suggest with the helper');
        assert.ok(has('Suggesting…'));
        assert.deepEqual(last(calls.suggest).args, {
            name: 'promo_seen',
            kind: 'cookie',
            provider: '',
            host: '',
            category: '',
            purpose: '',
        });
        last(calls.suggest).answer.resolve({ outcome: 'answered', text: 'Remembers a banner was seen.', category: 'marketing', reason: '' });
        await settled();
        assert.equal(element<HTMLTextAreaElement>('#cc-observed-drawer-purpose').value, 'Remembers a banner was seen.');
        assert.equal(element<HTMLSelectElement>('#cc-observed-drawer-category').value, 'marketing');
        assert.ok(has('Suggested by the helper') && has('Check the text before you add it.'));
        assert.ok(hasButton('Suggest another'));

        press('Discard');
        assert.equal(element<HTMLTextAreaElement>('#cc-observed-drawer-purpose').value, '');
        assert.equal(has('Suggested by the helper'), false);
    });

    it('says when no text came back, in the helper\'s words or neutral ones, and when the request failed', async () => {
        const { calls } = draw(observedData());
        openRow('promo_seen');
        press('Suggest with the helper');
        last(calls.suggest).answer.resolve({ outcome: 'no_answer', text: '', category: '', reason: '' });
        await settled();
        assert.ok(has(label('observed.help.unanswered')));

        press('Suggest with the helper');
        last(calls.suggest).answer.resolve({ outcome: 'refused', text: '', category: '', reason: 'The helper declined.' });
        await settled();
        assert.ok(has('The helper declined.'));

        press('Suggest with the helper');
        last(calls.suggest).answer.reject(new RequestError('timeout'));
        await settled();
        assert.ok(has(label('observed.help.failed')));
    });

    it('is held back with its reason while paused, and links where the pause is lifted when it offers a link', () => {
        draw(observedData({ textHelp: textHelp('paused', 'This month\'s budget is spent.') }));
        openRow('promo_seen');
        assert.equal(button('Suggest with the helper').disabled, true);
        assert.ok(has('This month\'s budget is spent.'));
        assert.equal(element<HTMLElement>('[role="dialog"]').querySelectorAll('.cc-text-help a').length, 0);
        cleanup();

        const link = { label: 'Open AI Models', url: 'https://admin.test/admin/helper/usage/key/k/' };
        draw(observedData({ textHelp: textHelp('paused', 'The key was refused.', true, { link }) }));
        openRow('promo_seen');
        assert.equal(element<HTMLAnchorElement>('.cc-text-help a').textContent, 'Open AI Models');
        assert.equal(element<HTMLAnchorElement>('.cc-text-help a').href, link.url);
    });

    it('prints no label of a run of texts while it works, and no Discard it is not worded for', async () => {
        const words = { progressLabel: 'Writing %1 of %2…', discardLabel: '' };
        const { calls } = draw(observedData({ textHelp: textHelp('available', '', true, { words }) }));
        openRow('promo_seen');
        press('Suggest with the helper');
        assert.ok(has('Suggesting…'));
        assert.equal(element<HTMLElement>('.cc-text-help').textContent?.includes('%1'), false);
        assert.equal(has('Writing %1 of %2…'), false);

        last(calls.suggest).answer.resolve({ outcome: 'answered', text: 'Remembers a banner was seen.', category: '', reason: '' });
        await settled();
        assert.ok(has('Suggested by the helper'));
        assert.equal(hasButton('Discard'), false);
        assert.deepEqual(
            [...element<HTMLElement>('.cc-text-help').querySelectorAll('button')].map((one) => one.textContent?.trim() ?? ''),
            ['Suggest another'],
        );
    });

    it('o8: points to where it is set up while it is not; set by the shop, so no rule is offered', () => {
        draw(observedData({ textHelp: textHelp('not_configured') }));
        openRow('promo_seen');
        assert.equal(hasButton('Suggest with the helper'), false);
        assert.ok(has('Set up the helper to suggest purposes.'));
        assert.equal(element<HTMLAnchorElement>('.cc-text-help a').href, 'https://admin.test/admin/helper/setup/');
        assert.equal(document.querySelector('.cc-observed__block'), null);
    });

    it('is not offered without an implementation', () => {
        draw(observedData({ textHelp: { present: false } }));
        openRow('_exa_uid_3912');
        assert.equal(document.querySelector('.cc-text-help'), null);
    });
});

describe('after adding', () => {
    it('o3: says the host is held back, reminds of the revision, and asks every visitor again after one confirmation', async () => {
        const { calls } = draw(observedData());
        openRow('_exa_uid_3912');
        press(label('observed.drawer.add'));
        last(calls.declare).answer.resolve({ outcome: outcomeOf(contractPart('outcome')), counts: counted({ waiting: 6 }) });
        await settled();
        assert.ok(has(worded('observed.added.held', '_exa_uid_3912', 'Statistics', 'static.analytics.example')));
        assert.ok(has(label('observed.added.revision')));

        press(label('observed.raise.ask'));
        assert.ok(has(label('observed.raise.confirm')));
        press(label('observed.raise.cancel'));
        assert.equal(has(label('observed.raise.confirm')), false);

        press(label('observed.raise.ask'));
        press(label('observed.raise.ask'));
        assert.equal(last(calls.raise).args, 4);
        assert.ok(has(label('observed.raise.busy')));
        last(calls.raise).answer.resolve(5);
        await settled();
        assert.ok(has(worded('observed.raise.done', '5')));
    });

    it('offers no raise to an admin who may not raise the revision', async () => {
        const { calls } = draw(observedData({ permissions: { startCollecting: true, raise: false } }));
        openRow('_exa_uid_3912');
        press(label('observed.drawer.add'));
        last(calls.declare).answer.resolve({ outcome: outcomeOf(contractPart('outcome')), counts: counted() });
        await settled();
        assert.equal(hasButton(label('observed.raise.ask')), false);
    });

    for (const [name, rule, key] of [
        ['an active rule already there', { active: true, label: 'Analytics' }, 'observed.added.existing'],
        ['a rule that is off', { active: false, label: '' }, 'observed.added.existingOff'],
    ] as const) {
        it(`says the host is held by ${name}`, async () => {
            const { calls } = draw(observedData());
            openRow('_exa_uid_3912');
            press(label('observed.drawer.add'));
            const ruleRaw = { id: 4, host: 'static.analytics.example', category: 'marketing', ...rule };
            last(calls.declare).answer.resolve({ outcome: outcomeOf(outcome({ holdBack: 'existing', rule: ruleRaw })), counts: counted() });
            await settled();
            const named = rule.label === '' ? 'static.analytics.example' : rule.label;
            assert.ok(has(worded(key, '_exa_uid_3912', 'Statistics', 'static.analytics.example', named, 'Marketing')));
        });
    }

    it('says the declaration listed the name already, without the reminder', async () => {
        const { calls } = draw(observedData());
        openRow('_exa_uid_3912');
        press(label('observed.drawer.add'));
        last(calls.declare).answer.resolve({
            outcome: outcomeOf(outcome({ result: 'already_declared', holdBack: 'none', rule: null })),
            counts: counted(),
        });
        await settled();
        assert.ok(has(worded('observed.added.already', '_exa_uid_3912', '_exa_uid_*')));
        assert.equal(has(label('observed.added.revision')), false);
        press(label('observed.dismiss'));
        assert.equal(has(worded('observed.added.already', '_exa_uid_3912', '_exa_uid_*')), false);
    });

    it('says another admin decided the name first', async () => {
        const { calls } = draw(observedData());
        openRow('_exa_uid_3912');
        press(label('observed.drawer.add'));
        last(calls.declare).answer.resolve({ outcome: outcomeOf(refused({ id: KNOWN_ID, name: '_exa_uid_3912', result: 'not_waiting' })), counts: counted() });
        await settled();
        assert.ok(has(worded('observed.decided.notWaiting', '_exa_uid_3912')));
    });

    for (const [reason, key] of [
        ['exhausted', 'observed.raise.exhausted'],
        ['unknown_revision', 'observed.raise.unknownRevision'],
        [null, 'observed.raise.failed'],
    ] as const) {
        it(`says the raise was refused or failed: ${reason ?? 'no reason'}`, async () => {
            const { calls } = draw(observedData());
            openRow('_exa_uid_3912');
            press(label('observed.drawer.add'));
            last(calls.declare).answer.resolve({ outcome: outcomeOf(contractPart('outcome')), counts: counted() });
            await settled();
            press(label('observed.raise.ask'));
            press(label('observed.raise.ask'));
            last(calls.raise).answer.reject(reason === null ? new RequestError('server') : new RequestError('rejected', reason));
            await settled();
            assert.ok(has(label(key)));
        });
    }
});

describe('the decided tabs', () => {
    it('o4: the ignored names, who ignored them and when, and restore puts one back under New', async () => {
        const { calls } = draw(observedData());
        await openTab(calls, 'observed.tab.ignored', ignoredRows());
        assert.deepEqual(last(calls.list).args, { tab: 'ignored', search: '', flagged: false, offset: 0 });
        assert.ok(has(worded('observed.list.ignored', '10 November 2026', 'jane')));
        assert.ok(has(worded('observed.list.ignoredNobody', '10 November 2026')));
        assert.ok(has(label('observed.ignored.note')));
        assert.ok(element(`[aria-label="${label('observed.list.label.ignored')}"]`) !== null);

        const restores = buttons().filter((candidate) => (candidate.textContent ?? '').trim() === label('observed.list.restore'));
        assert.equal(restores.length, 2);
        fireEvent.click(restores[0] ?? button(label('observed.list.restore')));
        assert.equal(last(calls.restore).args, 31);
        last(calls.restore).answer.resolve(counted({ waiting: 8, ignored: 1 }));
        await settled();
        assert.deepEqual(rowsShown(), ['old_test']);
        assert.ok((tabNamed('observed.tab.waiting').textContent ?? '').endsWith('8'));
    });

    it('says a restore was refused, with the server\'s reason or in general words', async () => {
        const { calls } = draw(observedData());
        await openTab(calls, 'observed.tab.ignored', ignoredRows());
        const restores = (): HTMLButtonElement[] => buttons().filter((candidate) => (candidate.textContent ?? '').trim() === label('observed.list.restore'));
        for (const [reason, key] of [
            ['not_ignored', 'observed.rejected.not_ignored'],
            ['unknown_observation', 'observed.rejected.unknown_observation'],
            [null, 'observed.failed.restore'],
        ] as const) {
            fireEvent.click(restores()[0] ?? button(label('observed.list.restore')));
            last(calls.restore).answer.reject(reason === null ? new RequestError('server') : new RequestError('rejected', reason));
            await settled();
            assert.ok(has(label(key)), key);
        }
    });

    it('the names added: the automatic first with undo and review, the others with who added them and a link', async () => {
        const { calls } = draw(observedData());
        const byNobody = row({
            id: 23,
            name: 'imported_name',
            status: 'declared',
            decidedAt: 1_794_316_800,
            tracker: { id: 9, pattern: 'imported_*', category: 'necessary', provider: '', automatic: false },
        });
        await openTab(calls, 'observed.tab.declared', [...declaredRows(), byNobody]);
        assert.ok(has(label('observed.list.automatic')));
        assert.ok(has(worded('observed.list.added', '10 November 2026', 'jane')));
        assert.ok(has(worded('observed.list.addedNobody', '10 November 2026')));
        assert.ok(element(`[aria-label="${label('observed.list.label.declared')}"]`) !== null);
        const link = element<HTMLAnchorElement>('.cc-observed__decided a');
        assert.equal(new URL(link.href).searchParams.get('tracker'), '8');
        assert.equal(new URL(link.href).pathname, new URL(DECLARATION_URL).pathname);
        assert.ok(has(label('observed.list.open')));
    });

    it('undoes an automatic declaration after one confirmation', async () => {
        const { calls } = draw(observedData());
        await openTab(calls, 'observed.tab.declared', declaredRows());
        press(label('observed.list.undo'));
        assert.ok(has(worded('observed.undo.confirm', '_exb_click')));
        press(label('observed.undo.cancel'));
        assert.equal(has(worded('observed.undo.confirm', '_exb_click')), false);
        assert.equal(calls.undo.length, 0);

        press(label('observed.list.undo'));
        press(label('observed.undo.yes'));
        assert.equal(last(calls.undo).args, 7);
        last(calls.undo).answer.resolve(counted({ waiting: 8, declared: 1 }));
        await settled();
        assert.deepEqual(rowsShown(), ['store_lang']);
    });

    it('says an undo was refused for each reason', async () => {
        const { calls } = draw(observedData());
        await openTab(calls, 'observed.tab.declared', declaredRows());
        for (const [reason, key] of [
            ['not_undoable', 'observed.rejected.not_undoable'],
            ['unknown_tracker', 'observed.rejected.unknown_tracker'],
            ['tracker_refused', 'observed.rejected.tracker_refused'],
            ['something_else', 'observed.failed.undo'],
            [null, 'observed.failed.undo'],
        ] as const) {
            press(label('observed.list.undo'));
            press(label('observed.undo.yes'));
            last(calls.undo).answer.reject(reason === null ? new RequestError('network') : new RequestError('rejected', reason));
            await settled();
            assert.ok(has(label(key)), key);
        }
    });

    it('marks an automatic declaration as reviewed and reads the tab again', async () => {
        const { calls } = draw(observedData());
        await openTab(calls, 'observed.tab.declared', declaredRows());
        press(label('observed.list.review'));
        assert.equal(last(calls.review).args, 7);
        const reads = calls.list.length;
        last(calls.review).answer.resolve(counted());
        await settled();
        assert.equal(calls.list.length, reads + 1);
        assert.equal(last(calls.list).args.tab, 'declared');
        assert.ok(has(label('observed.list.loading')));

        const reviewed = declaredRows().map((raw, index) => index === 0
            ? { ...raw, decidedBy: 'ada', tracker: { id: 7, pattern: '_exb_click', category: 'statistics', provider: 'Example Ads', automatic: false } }
            : raw);
        last(calls.list).answer.resolve(parseListAnswer(listAnswer(reviewed)));
        await settled();
        assert.equal(has(label('observed.list.automatic')), false);
    });

    it('says a review failed', async () => {
        const { calls } = draw(observedData());
        await openTab(calls, 'observed.tab.declared', declaredRows());
        press(label('observed.list.review'));
        last(calls.review).answer.reject(new RequestError('server'));
        await settled();
        assert.ok(has(label('observed.failed.review')));
    });

    it('say when they hold nothing', async () => {
        const { calls } = draw(observedData());
        await openTab(calls, 'observed.tab.declared', []);
        assert.ok(has(label('observed.empty.declared.title')) && has(label('observed.empty.declared.text')));
        await openTab(calls, 'observed.tab.ignored', []);
        assert.ok(has(label('observed.empty.ignored.title')) && has(label('observed.empty.ignored.text')));
    });
});

describe('edge states', () => {
    it('o9: nothing new', () => {
        draw(observedData({ listing: { rows: [], total: 0, more: false }, counts: counts({ waiting: 0, flagged: 0 }) }));
        assert.ok(has(label('observed.empty.waiting.title')) && has(label('observed.empty.waiting.text')));
    });

    it('o10: collection off, what it does and the one action that starts it; a website that keeps it off is named', async () => {
        const off = { on: false, sampleEvery: 10, keepDays: 30 };
        const { calls } = draw(observedData({
            collection: off,
            listing: { rows: [], total: 0, more: false },
            counts: counts({ waiting: 0, declared: 0, ignored: 0, flagged: 0 }),
        }));
        assert.ok(has(label('observed.collecting.off')));
        assert.ok(has(label('observed.off.title')) && has(label('observed.off.text')));
        assert.equal(document.querySelector('[role="tablist"]'), null, 'nothing decided before: no tabs');

        press(label('observed.off.start'));
        assert.ok(has(label('observed.off.starting')));
        last(calls.startCollecting).answer.resolve({ collection: { ...off, on: true, sampleEvery: 1 }, offWebsites: ['Wholesale'] });
        await settled();
        assert.ok(has(worded('observed.started.offWebsites', 'Wholesale')));
        assert.ok(has(worded('observed.collecting.every', '1')));
        assert.equal(last(calls.list).args.tab, 'waiting');
        last(calls.list).answer.resolve(parseListAnswer(listAnswer([row({ id: 40, name: 'first_seen' })])));
        await settled();
        assert.ok(has(worded('observed.footer.every', '1')));
    });

    it('collection switched on everywhere, from no browser report', async () => {
        const off = { on: false, sampleEvery: 0, keepDays: 1 };
        const { calls } = draw(observedData({ collection: off, listing: { rows: [], total: 0, more: false }, counts: counts({ waiting: 0, declared: 0, ignored: 0, flagged: 0 }) }));
        press(label('observed.off.start'));
        last(calls.startCollecting).answer.resolve({ collection: { ...off, on: true }, offWebsites: [] });
        await settled();
        assert.ok(has(label('observed.started.on')));
        assert.ok(has(worded('observed.collecting.none', '0')));
        last(calls.list).answer.resolve(parseListAnswer(listAnswer([row({ id: 40, name: 'first_seen' })])));
        await settled();
        assert.ok(has(worded('observed.footer.none', '0')));
        assert.ok(has(worded('observed.privacy.one', '1')));
    });

    it('collection off with earlier decisions keeps the tabs, and says who may start it', async () => {
        const { calls } = draw(observedData({
            collection: { on: false, sampleEvery: 10, keepDays: 30 },
            permissions: { startCollecting: false, raise: false },
            links: { settings: null, declaration: null },
        }));
        assert.ok(has(label('observed.off.noPermission')));
        assert.equal(hasButton(label('observed.off.start')), false);
        assert.ok(document.querySelector('[role="tablist"]') !== null);
        assert.equal(has(label('observed.settings')), false);
        await openTab(calls, 'observed.tab.declared', declaredRows());
        assert.equal(document.querySelector('.cc-observed__decided a'), null, 'no link without the Declaration');
    });

    it('says starting collection failed', async () => {
        const { calls } = draw(observedData({ collection: { on: false, sampleEvery: 10, keepDays: 30 } }));
        press(label('observed.off.start'));
        last(calls.startCollecting).answer.reject(new RequestError('forbidden'));
        await settled();
        assert.ok(has(label('page.failure.forbidden')));
        press(label('observed.off.start'));
        last(calls.startCollecting).answer.reject(new RequestError('server'));
        await settled();
        assert.ok(has(label('observed.failed.start')));
    });

    it('o11: loading keeps the tabs and the header, the rows placeholders', () => {
        const { calls } = draw(observedData());
        fireEvent.click(element('button[aria-pressed]'));
        assert.equal(calls.list.length, 1);
        assert.ok(document.querySelector('[role="tablist"]') !== null);
        assert.ok(has(worded('observed.collecting.oneIn', '10')));
        assert.equal(rowsShown().length, 0);
        assert.ok(document.querySelector('[aria-busy="true"]') !== null);
    });

    it('o12: could not load, and try again reads the list once more', async () => {
        const { calls } = draw(observedData());
        fireEvent.click(element('button[aria-pressed]'));
        last(calls.list).answer.reject(new RequestError('network'));
        await settled();
        assert.ok(has(label('observed.failed.list')));
        assert.equal(document.querySelector('[role="tablist"]'), null);
        press(label('observed.retry'));
        assert.equal(calls.list.length, 2);
        assert.equal(last(calls.list).args.flagged, true);
    });
});

describe('the phrases', () => {
    it('every refusal of the rules is worded where a bulk declaration leaves its row', async () => {
        const reasons = [
            ...TRACKER_REASONS.map((reason) => ({ result: 'tracker_refused', detail: reason })),
            { result: 'tracker_refused', detail: 'unknown_reason' },
            ...RULE_REASONS.map((reason) => ({ result: 'rule_refused', detail: reason })),
            { result: 'rule_refused', detail: '' },
            { result: 'pattern_mismatch', detail: '' },
            { result: 'failed', detail: '' },
        ];
        const rows = reasons.map((_, index) => row({ id: 100 + index, name: `name_${index}` }));
        const { calls } = draw(observedData({ listing: { rows, total: rows.length, more: false } }));
        fireEvent.click(element('input[type="checkbox"][aria-label="kit.select.all"]'));
        choose('.cc-observed__bulk select', 'marketing');
        press(label('observed.bulk.add'));
        last(calls.declareMany).answer.resolve({
            outcomes: reasons.map((reason, index) => outcomeOf(refused({ id: 100 + index, name: `name_${index}`, ...reason }))),
            counts: counted(),
        });
        await settled();
        for (const reason of TRACKER_REASONS) {
            assert.ok(has(label(`observed.refused.tracker.${reason}`)), reason);
        }
        for (const reason of RULE_REASONS) {
            assert.ok(has(label(`observed.refused.rule.${reason}`)), reason);
        }
        assert.ok(has(label('observed.refused.tracker')) && has(label('observed.refused.rule')));
        assert.ok(has(label('observed.refused.pattern_mismatch')) && has(label('observed.refused.failed')));
        assert.ok(has(worded('observed.added.manyRefused.other', String(reasons.length))));
    });

    it('the island\'s table, card and tabs are named', () => {
        draw(observedData());
        tick('cart_hint');
        for (const key of ['observed.table.label', 'observed.card.label', 'observed.tabs.label', 'observed.bulk.label', 'observed.bulk.category']) {
            assert.ok(document.querySelector(`[aria-label="${label(key)}"]`) !== null, key);
        }
        assert.ok(has(label('observed.bulk.categoryPlaceholder')));
        assert.equal(element('#cc-observed-search').getAttribute('placeholder'), label('observed.filter.search'));
    });
});

after(() => {
    assert.deepEqual([...log.missing], [], 'every phrase the page reads is in its contract');
    const unread = contractKeys().filter((key) => !log.read.has(key));
    assert.deepEqual(unread, [], 'every phrase of the contract is read by some state');
});
