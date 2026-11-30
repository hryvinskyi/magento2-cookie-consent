/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Records page in every state it draws, from data as the server prints and answers it: the list, filtered and
 * matching nothing; a record found by its id, an id no record has and an incomplete one; a withdrawn record with its
 * history and a privacy signal in the drawer; an export being prepared, ready, cancelled, failed and resumed on
 * opening; no records yet, loading, could not load; the narrow table. Filters and pages ask again and drop the late
 * answer of the request before; deleting a history takes every listed row of it off the list. Every drawing reads its
 * words through one recording translator: nothing may be missing, and every phrase the contract lists must be read.
 */
import assert from 'node:assert/strict';
import { after, afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/preact';
import { RequestError } from '@hryvinskyi/admin-ui';
import { parseExport, parseList, parseOpened } from '../adapters/records-data.ts';
import { POLL_MS } from '../application/use-records.ts';
import {
    exportAt,
    firstRows,
    listOf,
    NEWEST,
    openedSignal,
    openedWithdrawn,
    OWN_CHOICE_ID,
    recordsData,
    row,
    SIGNAL_ID,
    TEST_ID,
    WITHDRAWN_ID,
    type Raw,
} from '../test/records-fixtures.ts';
import {
    contractKeys,
    drawRecords,
    manualScheduler,
    phraseLog,
    recordingClipboard,
    scripted,
    switchedVisibility,
    wording,
} from '../test/records-harness.tsx';

afterEach(cleanup);

/** One log across every drawing of this file. */
const log = phraseLog();

const has = (text: string): boolean => (document.body.textContent ?? '').includes(text);
/** Cheap enough to ask on every change a wait observes, unlike a query by role over the whole page. */
const dialogOpen = (): boolean => document.querySelector('[role="dialog"]') !== null;
const settled = (): Promise<void> => new Promise((done) => setTimeout(done, 0));
const list = (raw: Raw) => parseList(raw, '$');
const opened = (raw: Raw) => parseOpened(raw, '$');
const exported = (fields: Raw) => parseExport(exportAt(fields), '$');

const press = (name: string): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};
const openRow = (id: string): void => press(`records.table.rowName ${id} %2 %3`);
const select = (label: string): HTMLElement => screen.getByLabelText(wording(label));
const drawer = (): HTMLElement => screen.getByRole('dialog');

function typeAndFind(text: string): void {
    fireEvent.input(screen.getByLabelText(wording('records.find.label')), { target: { value: text } });
    const form = screen.getByRole('search');
    fireEvent.submit(form);
}

describe('the list', () => {
    it('r1: the newest twelve records, their count, the pager and the notice worded from the settings', () => {
        drawRecords(recordsData(), { log });

        const table = screen.getByRole('table', { name: wording('records.table.label') });
        assert.equal(within(table).getAllByRole('row').length, 13, 'the heading and twelve rows');
        assert.ok(has('records.count.other 48,210'));
        assert.ok(has('1–12 of 48,210'));
        assert.ok(has('records.method.custom') && has('records.method.withdraw') && has('records.method.gpc'));
        assert.ok(has('Preferences and Statistics'), 'an own choice names what it allowed');
        assert.ok(has('records.allowed.everything') && has('records.allowed.necessaryOnly'));
        for (const source of ['banner', 'declaration', 'embed', 'signal', 'api', 'unknown', 'preferences']) {
            assert.ok(has(`records.source.${source}`), source);
        }
        assert.ok(has('records.store.unknown 9'), 'a deleted store view is named by its id');
        assert.ok(has('14 Nov 2026, 13:58:12'), 'the time to the second, on the Berlin clock');
        assert.ok(has('records.notice.kept 24 months'), 'the retention worded from the setting');
        assert.ok(has('records.notice.address.nothing') && has('records.notice.userAgent') && has('records.notice.consentId'));
        const rules = screen.getByRole('link', { name: /records\.notice\.rules/ });
        assert.match(rules.getAttribute('href') ?? '', /hryvinskyi_setup_wizard\/wizard\/index\/id\/cookie_consent/);
        assert.equal(has('records.test.badge'), false, 'test-mode records are left out as the page opens');
        const exportButton = screen.getByRole('button', { name: 'records.export.button %1 %2 %3' });
        assert.equal(exportButton.hasAttribute('disabled'), false);
    });

    it('r2: the filters change the list at once and start it over; the late answer of an earlier filter is dropped', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        fireEvent.change(select('records.filter.store'), { target: { value: '2' } });
        fireEvent.change(select('records.filter.choice'), { target: { value: 'reject_all' } });
        assert.equal(calls.search.length, 2);
        assert.equal(calls.search[0]?.signal.aborted, true);
        assert.deepEqual(calls.search[1]?.args, {
            filters: { period: 'all', store: 2, method: 'reject_all', test: false },
            before: null,
        });
        assert.ok(screen.getByRole('table').getAttribute('aria-busy') === 'true', 'placeholder rows while it loads');
        assert.ok(screen.getByRole('button', { name: 'records.filter.clear %1 %2 %3' }));

        calls.search[1]?.answer.resolve(list(listOf([row({ method: 'reject_all', storeId: 2, allowed: [] })], null, 1)));
        await waitFor(() => assert.ok(has('records.count.one 1')));
        calls.search[0]?.answer.resolve(list(listOf(firstRows(), 801, 48_210)));
        await settled();
        assert.equal(has('48,210'), false, 'the earlier filter\'s answer never comes back');

        fireEvent.change(select('records.filter.period'), { target: { value: 'today' } });
        assert.equal(calls.search[2]?.args.filters.period, 'today');
    });

    it('r3: no record matches: one action to get back', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        fireEvent.change(select('records.filter.store'), { target: { value: '3' } });
        fireEvent.change(select('records.filter.choice'), { target: { value: 'withdraw' } });
        calls.search[1]?.answer.resolve(list(listOf([], null, 0)));
        await waitFor(() => assert.ok(has('records.noMatch.title')));
        assert.ok(has('records.noMatch.text'));
        assert.ok(has('records.count.other 0'));

        const clear = screen.getAllByRole('button', { name: 'records.filter.clear %1 %2 %3' });
        fireEvent.click(clear[clear.length - 1] ?? document.body);
        assert.deepEqual(calls.search[2]?.args, { filters: { period: 'all', store: null, method: null, test: false }, before: null });
    });

    it('the count says when it stopped at its cap', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        fireEvent.change(select('records.filter.period'), { target: { value: '7d' } });
        calls.search[0]?.answer.resolve(list(listOf(firstRows(), 801, 100_000, true)));
        await waitFor(() => assert.ok(has('records.count.capped 100,000')));
    });

    it('the test-mode filter is off as the page opens; on, it lists test records with their badge', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });
        const checkbox = screen.getByRole('checkbox', { name: /records\.filter\.test/ });
        assert.equal((checkbox as HTMLInputElement).checked, false);

        fireEvent.change(checkbox, { target: { checked: true } });
        assert.equal(calls.search[0]?.args.filters.test, true);
        calls.search[0]?.answer.resolve(list(listOf([row({ consentId: TEST_ID, test: true }), ...firstRows().slice(0, 3)], null, 4)));
        await waitFor(() => assert.ok(has('records.test.badge')));
    });

    it('the pager walks back and forth over the cursors it has seen; a filter starts it over', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        press('kit.pager.next');
        assert.equal(calls.search[0]?.args.before, 801);
        calls.search[0]?.answer.resolve(list(listOf(firstRows(), 789, 48_210)));
        await waitFor(() => assert.ok(has('13–24 of 48,210')));

        press('kit.pager.next');
        assert.equal(calls.search[1]?.args.before, 789);
        calls.search[1]?.answer.resolve(list(listOf(firstRows(), 777, 48_210)));
        await waitFor(() => assert.ok(has('25–36 of 48,210')));

        press('kit.pager.previous');
        assert.equal(calls.search[2]?.args.before, 801, 'back to the cursor the second page was asked with');
        calls.search[2]?.answer.resolve(list(listOf(firstRows(), 789, 48_210)));
        await waitFor(() => assert.ok(has('13–24 of 48,210')));

        press('kit.pager.previous');
        assert.equal(calls.search[3]?.args.before, null, 'the first page has no cursor');
        calls.search[3]?.answer.resolve(list(listOf(firstRows(), 801, 48_210)));
        await waitFor(() => assert.ok(has('1–12 of 48,210')));

        press('kit.pager.next');
        calls.search[4]?.answer.resolve(list(listOf(firstRows(), 789, 48_210)));
        await waitFor(() => assert.ok(has('13–24 of 48,210')));
        fireEvent.change(select('records.filter.store'), { target: { value: '1' } });
        assert.equal(calls.search[5]?.args.before, null, 'a filter change resets the cursor');
    });

    it('r11: no records yet with the banner off; the export is unavailable', () => {
        drawRecords(recordsData({ page: listOf([], null, 0), live: false }), { log });

        assert.ok(has('records.empty.title') && has('records.empty.textOff'));
        const exportButton = screen.getByRole('button', { name: 'records.export.button %1 %2 %3' });
        assert.ok(exportButton.hasAttribute('disabled'));
    });

    it('no records yet with the banner on says only what is recorded', () => {
        drawRecords(recordsData({ page: listOf([], null, 0) }), { log });
        assert.ok(has('records.empty.textLive'));
    });

    it('r12 and r13: loading, then could not load, in the card; Try again asks again', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        fireEvent.change(select('records.filter.choice'), { target: { value: 'custom' } });
        assert.ok(screen.getByRole('table').getAttribute('aria-busy') === 'true');
        calls.search[0]?.answer.reject(new RequestError('network'));
        await waitFor(() => assert.ok(has('records.failed.title')));
        assert.ok(has('records.failed.text'));
        assert.equal(screen.queryByRole('button', { name: 'records.export.button %1 %2 %3' })?.hasAttribute('disabled'), true);

        press('records.retry %1 %2 %3');
        assert.equal(calls.search.length, 2);
        assert.equal(calls.search[1]?.args.filters.method, 'custom');
    });

    it('a refused session or role says so, and offers no Try again', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        fireEvent.change(select('records.filter.choice'), { target: { value: 'gpc' } });
        calls.search[0]?.answer.reject(new RequestError('forbidden'));
        await waitFor(() => assert.ok(has('page.failure.forbidden')));
        assert.equal(screen.queryByRole('button', { name: 'records.retry %1 %2 %3' }), null);

        fireEvent.change(select('records.filter.choice'), { target: { value: 'withdraw' } });
        calls.search[1]?.answer.reject(new RequestError('expired'));
        await waitFor(() => assert.ok(has('page.failure.expired')));
    });

    it('r14: at 900 px the table carries each id shortened beside it in full; the drawer shows it whole', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        assert.ok(has('3f2b8a5e…7b90'));
        const short = document.querySelector('.cc-records__id-short');
        assert.equal(short?.getAttribute('aria-hidden'), 'true', 'read aloud once, in full');
        openRow(OWN_CHOICE_ID);
        assert.equal(drawer().querySelector('h2')?.textContent ?? within(drawer()).getByText(OWN_CHOICE_ID).textContent, OWN_CHOICE_ID);
    });
});

describe('find by consent ID', () => {
    it('r4: a full id, in any case, opens its record and marks its row', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        typeAndFind(`  ${WITHDRAWN_ID.toUpperCase()} `);
        assert.equal(calls.find[0]?.args, WITHDRAWN_ID);
        calls.find[0]?.answer.resolve(opened(openedWithdrawn()));

        await waitFor(() => assert.ok(dialogOpen()));
        const marked = document.querySelector('[role="row"][data-open="true"]');
        assert.ok(marked?.textContent?.includes(WITHDRAWN_ID), 'its row is marked');
        assert.ok(has('records.find.help'));

        press('records.find.clear %1 %2 %3');
        assert.equal(screen.queryByRole('dialog'), null);
    });

    it('r5: an id no record has names the two usual reasons, the retention worded from the setting', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        typeAndFind('6b1d9e40-2f7a-4c85-b3e6-0a9c5d17f284');
        calls.find[0]?.answer.reject(new RequestError('rejected', 'not_found'));
        await waitFor(() => assert.ok(has('records.find.notFound 24 months')));
        assert.equal(screen.queryByRole('dialog'), null);
    });

    it('a retention of many days the setting does not offer as months is worded in days', () => {
        const notice = { retentionDays: 45, retentionPeriod: null, address: { all: 'nothing', stores: [] }, userAgent: true };
        drawRecords(recordsData({ notice }), { log });
        assert.ok(has('records.notice.kept records.retention.days.other 45'));
    });

    it('an id the setting does not offer as months is worded in days', async () => {
        const calls = scripted();
        const notice = { retentionDays: 1, retentionPeriod: null, address: { all: null, stores: [] }, userAgent: false };
        drawRecords(recordsData({ notice }), { log, calls });

        assert.ok(has('records.notice.kept records.retention.days.one 1'));
        typeAndFind('6b1d9e40-2f7a-4c85-b3e6-0a9c5d17f284');
        calls.find[0]?.answer.reject(new RequestError('rejected', 'not_found'));
        await waitFor(() => assert.ok(has('records.find.notFound records.retention.days.one 1')));
        assert.equal(has('records.notice.userAgent'), false, 'the user agent line follows the setting');
    });

    it('r6: an incomplete id is explained before anything is asked', () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        typeAndFind('3f2b8a5e-9c1d');
        assert.ok(has('records.find.format records.find.example'));
        assert.equal(calls.find.length, 0);
        assert.equal(screen.getByLabelText(wording('records.find.label')).getAttribute('aria-invalid'), 'true');

        typeAndFind('   ');
        assert.equal(calls.find.length, 0, 'nothing typed asks nothing');
    });

    it('a lookup that failed says so', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        typeAndFind(OWN_CHOICE_ID);
        calls.find[0]?.answer.reject(new RequestError('timeout'));
        await waitFor(() => assert.ok(has('records.find.failed')));
    });

    it('a test record found by its id opens with its mark', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });
        const base = openedWithdrawn();
        const detail = { ...(base['detail'] as Raw), record: row({ consentId: TEST_ID, test: true }) };

        typeAndFind(TEST_ID);
        calls.find[0]?.answer.resolve(opened({ ...base, detail }));
        await waitFor(() => assert.ok(has('records.test.line')));
    });
});

describe('the record', () => {
    it('r7: withdrawn, with its history, its facts, what was shown, and the clock it is read on', async () => {
        const calls = scripted();
        const clipboard = recordingClipboard();
        drawRecords(recordsData(), { log, calls, clipboard });

        openRow(WITHDRAWN_ID);
        assert.equal(calls.detail[0]?.args, WITHDRAWN_ID);
        assert.ok(has('records.drawer.loading'));
        calls.detail[0]?.answer.resolve(opened(openedWithdrawn()));
        await waitFor(() => assert.ok(has('records.when.withdrawn')));
        const panel = drawer();
        const text = panel.textContent ?? '';

        assert.ok(text.includes('14 November 2026 at 13:57:40'), 'the decided time to the second, in Berlin');
        assert.ok(text.includes('records.time.offset +1'), 'and the offset of that clock');
        assert.ok(text.includes('records.category.alwaysOn') && text.includes('records.category.notAllowed'));
        assert.ok(text.includes('records.fact.storeLocale English en_GB'));
        assert.ok(text.includes('records.fact.revisionSince 4 2 November 2026'));
        assert.ok(text.includes('records.askAgain.next_visit'));
        assert.ok(text.includes('records.deleted.on'));
        assert.ok(text.includes('/cookie-policy'));
        assert.ok(text.includes('We use cookies'));
        assert.ok(text.includes('records.shown.buttons Accept all, Reject all and Let me choose'));
        assert.ok(text.includes('records.shown.declaration records.shown.trackers.other 17'));
        assert.ok(text.includes('records.shown.revision 4'));
        const steps = within(panel).getAllByRole('listitem').filter((item) => item.classList.contains('cc-records__step'));
        assert.equal(steps.length, 3, 'the history, oldest first');
        assert.ok(steps[0]?.textContent?.includes('records.method.accept_all'));
        assert.ok(steps[0]?.textContent?.includes('records.where.banner /'));
        assert.ok(steps[1]?.textContent?.includes('records.history.own records.method.custom'));
        assert.ok(steps[1]?.textContent?.includes('records.where.preferences /bags/field-satchel.html'));
        assert.equal(steps[2]?.getAttribute('aria-current'), 'step', 'the current record last');
        assert.ok(steps[2]?.textContent?.includes('records.where.declaration /cookie-policy'));

        const pdf = within(panel).getByRole('link', { name: /records\.pdf/ });
        assert.match(pdf.getAttribute('href') ?? '', new RegExp(`/records/pdf/key/0a1b2c/\\?id=${WITHDRAWN_ID}$`));
        assert.ok(text.includes('records.pdf.note'));

        press('records.drawer.copy %1 %2 %3');
        await waitFor(() => assert.ok(has('records.drawer.copied')));
        assert.deepEqual(clipboard.written, [WITHDRAWN_ID]);

        press('kit.drawer.close');
        assert.equal(screen.queryByRole('dialog'), null);
    });

    it('r8: a privacy signal: no banner, the notice shown instead, never asked while the signal lasts', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls, clipboard: recordingClipboard(true) });

        openRow(SIGNAL_ID);
        calls.detail[0]?.answer.resolve(opened(openedSignal()));
        await waitFor(() => assert.ok(has('records.when.applied')));
        const text = drawer().textContent ?? '';
        assert.ok(text.includes('records.fact.signalSource'));
        assert.ok(text.includes('records.shown.signal'));
        assert.ok(text.includes('Your browser asked us not to track you'));
        assert.ok(text.includes('records.shown.buttons records.shown.signalOk') && text.includes('records.shown.signalChange'));
        assert.ok(text.includes('records.askAgain.while_signal'));
        assert.equal(drawer().querySelectorAll('.cc-records__step').length, 0, 'a history of one is not drawn');

        press('records.drawer.copy %1 %2 %3');
        await waitFor(() => assert.ok(has('records.drawer.copyFailed')));
    });

    it('an own choice made now: asked again on a day, a record without wording, a page not known', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });
        const base = openedWithdrawn();
        const detail = base['detail'] as Raw;
        const own = row({ method: 'custom', allowed: ['Preferences'], page: '', source: 'unknown' });

        openRow(OWN_CHOICE_ID);
        calls.detail[0]?.answer.resolve(opened({
            erase: { count: 1, tooLong: false },
            detail: {
                ...detail,
                record: own,
                hasSnapshot: false,
                categories: [],
                revisionRaisedAt: null,
                askAgain: 'at',
                askAgainAt: NEWEST + 365 * 86_400,
                shown: { ...(detail['shown'] as Raw), hasWording: false, hasDeclaration: true, trackers: 1, categories: 1 },
                history: [own],
            },
        }));
        await waitFor(() => assert.ok(has('records.when.chosen')));
        const text = drawer().textContent ?? '';
        assert.ok(text.includes('records.askAgain.at 14 November 2027'));
        assert.ok(text.includes('records.category.none'));
        assert.ok(text.includes('records.fact.noPage'));
        assert.ok(text.includes('records.shown.noWording'));
        assert.ok(text.includes('records.shown.trackers.one 1') && text.includes('records.shown.categories.one 1'));
    });

    it('a category the visitor allowed is marked as allowed; when the visitor is asked again may be unknown', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });
        const base = openedWithdrawn();
        const detail = base['detail'] as Raw;
        const categories = [
            { code: 'necessary', name: 'Necessary', essential: true, allowed: true },
            { code: 'preferences', name: 'Preferences', essential: false, allowed: true },
        ];

        openRow(OWN_CHOICE_ID);
        calls.detail[0]?.answer.resolve(opened({ ...base, detail: { ...detail, categories, askAgain: 'unknown' } }));
        await waitFor(() => assert.ok(has('records.category.allowed')));
        assert.ok(has('records.askAgain.unknown'));
        assert.equal(has('records.category.notAllowed'), false);
    });

    it('every source is worded where it was made, with its page and without', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });
        const sources = ['banner', 'preferences', 'declaration', 'embed', 'signal', 'api', 'unknown'];
        const ids = (index: number, page: string): string => `${String(index).padStart(8, '0')}-1111-4111-8111-${page === '' ? '0' : '1'}${String(index).padStart(11, '0')}`;
        const history = sources.flatMap((source, index) => [
            row({ consentId: ids(index, '/x'), source, page: '/x' }),
            row({ consentId: ids(index, ''), source, page: '' }),
        ]);
        const base = openedWithdrawn();

        openRow(OWN_CHOICE_ID);
        calls.detail[0]?.answer.resolve(opened({ ...base, detail: { ...(base['detail'] as Raw), history } }));
        await waitFor(() => assert.ok(has('records.history.title')));
        for (const source of sources) {
            assert.ok(has(`records.where.${source} /x`), source);
            assert.ok(has(`records.whereNoPage.${source}`), source);
        }
    });

    it('a record that could not be loaded says so in the drawer, with Try again', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        openRow(OWN_CHOICE_ID);
        calls.detail[0]?.answer.reject(new RequestError('server'));
        await waitFor(() => assert.ok(has('records.drawer.failed')));
        press('records.retry %1 %2 %3');
        assert.equal(calls.detail[1]?.args, OWN_CHOICE_ID);
    });
});

describe('deleting the history of an id', () => {
    it('is not offered without the permission', async () => {
        const calls = scripted();
        drawRecords(recordsData({ permissions: { export: true, delete: false } }), { log, calls });
        const answer = openedWithdrawn();
        delete answer['erase'];

        openRow(WITHDRAWN_ID);
        calls.detail[0]?.answer.resolve(opened(answer));
        await waitFor(() => assert.ok(has('records.when.withdrawn')));
        assert.equal(screen.queryByRole('button', { name: 'records.delete.link %1 %2 %3' }), null);
    });

    it('asks once for the whole history, then takes every listed row of it off and lowers the count', async () => {
        const calls = scripted();
        const rows = firstRows();
        const history = openedWithdrawn();
        const earlier = ((history['detail'] as Raw)['history'] as Raw[])[0] ?? {};
        rows[5] = { ...earlier };
        drawRecords(recordsData({ page: listOf(rows, 801, 48_210) }), { log, calls });

        openRow(WITHDRAWN_ID);
        calls.detail[0]?.answer.resolve(opened(history));
        await waitFor(() => assert.ok(has('records.when.withdrawn')));
        press('records.delete.link %1 %2 %3');
        assert.ok(has('records.delete.ask.other 3'));
        assert.ok(has('records.delete.keeps'));
        press('records.delete.cancel %1 %2 %3');
        assert.equal(has('records.delete.ask.other'), false, 'Keep it takes the question back');

        press('records.delete.link %1 %2 %3');
        press('records.delete.confirm.other 3 %2 %3');
        assert.equal(calls.erase[0]?.args, WITHDRAWN_ID);
        calls.erase[0]?.answer.resolve(3);

        await waitFor(() => assert.equal(dialogOpen(), false));
        assert.ok(has('records.delete.done.other 3'));
        assert.ok(has('records.count.other 48,207'));
        assert.equal(has(WITHDRAWN_ID), false);
        assert.equal(has(String(earlier['consentId'])), false, 'the earlier record of the history left the list too');
        assert.equal(within(screen.getByRole('table')).getAllByRole('row').length, 11);
    });

    it('the only record of an id is asked about as one; a deletion that failed keeps the drawer', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        openRow(SIGNAL_ID);
        calls.detail[0]?.answer.resolve(opened(openedSignal()));
        await waitFor(() => assert.ok(has('records.when.applied')));
        press('records.delete.link %1 %2 %3');
        assert.ok(has('records.delete.ask.one 1'));
        press('records.delete.confirm.one 1 %2 %3');
        calls.erase[0]?.answer.reject(new RequestError('network'));
        await waitFor(() => assert.ok(has('records.delete.failed')));
        assert.ok(dialogOpen());

        press('records.delete.confirm.one 1 %2 %3');
        assert.equal(calls.erase.length, 2, 'sent again only when asked again');
        calls.erase[1]?.answer.resolve(1);
        await waitFor(() => assert.ok(has('records.delete.done.one 1')));
        assert.ok(has('records.count.other 48,209'));
    });

    it('a history too long to delete here is refused in the drawer, which stays open', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        openRow(WITHDRAWN_ID);
        calls.detail[0]?.answer.resolve(opened(openedWithdrawn()));
        await waitFor(() => assert.ok(has('records.when.withdrawn')));
        press('records.delete.link %1 %2 %3');
        press('records.delete.confirm.other 3 %2 %3');
        calls.erase[0]?.answer.reject(new RequestError('rejected', 'history_too_long'));
        await waitFor(() => assert.ok(has('records.delete.tooLong')));
        assert.ok(screen.getByRole('dialog'));
        assert.ok(has('records.count.other 48,210'), 'nothing left the list');
    });

    it('a history the server already counted as too long is refused without asking', async () => {
        const calls = scripted();
        drawRecords(recordsData(), { log, calls });

        openRow(WITHDRAWN_ID);
        calls.detail[0]?.answer.resolve(opened({ ...openedWithdrawn(), erase: { count: 0, tooLong: true } }));
        await waitFor(() => assert.ok(has('records.when.withdrawn')));
        press('records.delete.link %1 %2 %3');
        assert.ok(has('records.delete.tooLong'));
        assert.equal(calls.erase.length, 0);
    });
});

describe('the export', () => {
    it('r9 and r10: queued, then running with progress, then ready with Download; polling stops at ready', async () => {
        const calls = scripted();
        const scheduler = manualScheduler();
        drawRecords(recordsData(), { log, calls, scheduler });

        fireEvent.change(select('records.filter.store'), { target: { value: '2' } });
        calls.search[0]?.answer.resolve(list(listOf(firstRows(), 801, 14_000)));
        await waitFor(() => assert.ok(has('records.count.other 14,000')));
        press('records.export.button %1 %2 %3');
        assert.deepEqual(calls.startExport[0]?.args, { period: 'all', store: 2, method: null, test: false }, 'the filters as they stand');
        calls.startExport[0]?.answer.resolve(exported({ status: 'queued', total: 14_000, done: 0, readyAt: null, expiresAt: null }));

        await waitFor(() => assert.ok(has('records.export.preparing.other 14,000')));
        assert.ok(has('records.export.busyButton'));
        await waitFor(() => assert.deepEqual(scheduler.pending(), [POLL_MS]));
        scheduler.runAll();
        assert.equal(calls.exportStatus[0]?.args, 7);
        calls.exportStatus[0]?.answer.resolve(exported({ status: 'running', total: 14_000, done: 5_000, readyAt: null, expiresAt: null }));
        await waitFor(() => assert.equal(document.querySelector('[role="progressbar"]')?.getAttribute('aria-valuenow'), '5000'));
        assert.ok(has('records.export.progressText') || screen.getByRole('progressbar').getAttribute('aria-valuetext')?.includes('records.export.progressText'));

        await waitFor(() => assert.deepEqual(scheduler.pending(), [POLL_MS]));
        scheduler.runAll();
        calls.exportStatus[1]?.answer.resolve(exported({ total: 14_000, done: 14_000 }));
        await waitFor(() => assert.ok(has('records.export.ready.other 14,000 consent-records-2026-11-14.csv')));
        assert.ok(has('15 November 2026 at 13:50:00'), 'until when the link works, on the admin\'s clock');
        const download = screen.getByRole('link', { name: /records\.export\.download/ });
        assert.match(download.getAttribute('href') ?? '', /\/records\/exportDownload\/key\/0a1b2c\/\?export=7$/);
        await settled();
        assert.deepEqual(scheduler.pending(), [], 'nothing more is asked once it is ready');
    });

    it('Cancel stops a running export and takes the strip away', async () => {
        const calls = scripted();
        const scheduler = manualScheduler();
        drawRecords(recordsData({ export: exportAt({ status: 'running', done: 100, readyAt: null, expiresAt: null }) }), { log, calls, scheduler });

        assert.ok(has('records.export.preparing.other 48,210'), 'the admin\'s export is shown on opening');
        await waitFor(() => assert.deepEqual(scheduler.pending(), [POLL_MS]));
        press('records.export.cancel %1 %2 %3');
        assert.equal(calls.cancelExport[0]?.args, 7);
        calls.cancelExport[0]?.answer.resolve(exported({ status: 'cancelled', readyAt: null, expiresAt: null }));
        await waitFor(() => assert.equal(has('records.export.preparing'), false));
        await waitFor(() => assert.deepEqual(scheduler.pending(), []));
    });

    it('a failed export says so with Try again, which starts it over', async () => {
        const calls = scripted();
        drawRecords(recordsData({ export: exportAt({ status: 'failed', readyAt: null, expiresAt: null }) }), { log, calls });

        assert.ok(has('records.export.failed'));
        press('records.retry %1 %2 %3');
        assert.equal(calls.startExport.length, 1);
        calls.startExport[0]?.answer.reject(new RequestError('server'));
        await waitFor(() => assert.ok(has('records.export.startFailed')));
    });

    it('resumes on opening; polling stops while the page is hidden and starts again when it is back', async () => {
        const calls = scripted();
        const scheduler = manualScheduler();
        const visibility = switchedVisibility();
        drawRecords(recordsData({ export: exportAt({ status: 'queued', total: 1, done: 0, readyAt: null, expiresAt: null }) }), {
            log,
            calls,
            scheduler,
            visibility,
        });

        assert.ok(has('records.export.preparing.one 1'));
        await waitFor(() => assert.deepEqual(scheduler.pending(), [POLL_MS]));
        visibility.set(false);
        await waitFor(() => assert.deepEqual(scheduler.pending(), []));
        visibility.set(true);
        await waitFor(() => assert.deepEqual(scheduler.pending(), [POLL_MS]));

        scheduler.runAll();
        calls.exportStatus[0]?.answer.reject(new RequestError('network'));
        // A failed poll asks again later.
        await waitFor(() => assert.deepEqual(scheduler.pending(), [POLL_MS]));
        scheduler.runAll();
        calls.exportStatus[1]?.answer.resolve(exported({ total: 1, done: 1 }));
        await waitFor(() => assert.ok(has('records.export.ready.one 1')));
    });

    it('a capped export says how many it prepares at least; no export control without the permission', async () => {
        drawRecords(recordsData({ export: exportAt({ status: 'running', total: 100_000, capped: true, done: 0, readyAt: null, expiresAt: null }) }), { log });
        assert.ok(has('records.export.preparingCapped 100,000'));
        cleanup();

        drawRecords(recordsData({ permissions: { export: false, delete: false } }), { log });
        assert.equal(screen.queryByRole('button', { name: 'records.export.button %1 %2 %3' }), null);
    });
});

describe('the notice', () => {
    it('words the address for the store view picked, and says when it depends on the store view', () => {
        const notice = {
            retentionDays: 730,
            retentionPeriod: '24 months',
            address: { all: null, stores: [{ id: 1, mode: 'anonymised' }, { id: 2, mode: 'nothing' }, { id: 3, mode: 'nothing' }] },
            userAgent: true,
        };
        const calls = scripted();
        drawRecords(recordsData({ notice }), { log, calls });

        assert.ok(has('records.notice.address.depends'));
        fireEvent.change(select('records.filter.store'), { target: { value: '1' } });
        assert.ok(has('records.notice.address.anonymised'));
        assert.equal(has('records.notice.address.depends'), false);
    });

    it('offers no link to the wizard to an admin who may not open it', () => {
        drawRecords(recordsData({ links: { rules: null } }), { log });
        assert.equal(screen.queryByRole('link', { name: /records\.notice\.rules/ }), null);
    });
});

after(() => {
    assert.deepEqual([...log.missing], [], 'every phrase the page reads is in its contract');
    const unread = contractKeys().filter((key) => !log.read.has(key));
    assert.deepEqual(unread, [], 'every phrase of the contract is read by some state');
});
