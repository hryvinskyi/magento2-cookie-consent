/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Overview in every state it draws, from data as the server prints and answers it: live with nothing to fix and
 * with things to fix, one store view, not set up, set up and off, just switched on, loading, the numbers failed, the
 * narrow page, and both bases — visits counted, and only decisions. Picking a period or a store view aborts the
 * request before it, so a late answer never replaces the newest. Every drawing reads its words through one recording
 * translator: nothing may be missing, and every phrase the contract lists must have been read.
 */
import assert from 'node:assert/strict';
import { after, afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, screen, waitFor, within } from '@testing-library/preact';
import { RequestError } from '@hryvinskyi/admin-ui';
import { contractKeys, drawOverview, phraseLog } from '../../test/harness.tsx';
import { contractData, decisionsChoices, merged, stateData } from '../../test/fixtures.ts';
import type { OverviewEndpoints } from '../adapters/overview-endpoints.ts';
import { parseChoices, parseStatusAnswer } from '../adapters/overview-data.ts';
import type { Choices, Period, StatusAnswer } from '../domain/model.ts';

afterEach(cleanup);

/** One log across every drawing of this file. */
const log = phraseLog();

const has = (text: string): boolean => (document.body.textContent ?? '').includes(text);

interface Deferred<T> {
    readonly promise: Promise<T>;
    resolve(value: T): void;
    reject(error: unknown): void;
}

function deferred<T>(): Deferred<T> {
    let resolve: (value: T) => void = () => undefined;
    let reject: (error: unknown) => void = () => undefined;
    const promise = new Promise<T>((done, fail) => {
        resolve = done;
        reject = fail;
    });
    return { promise, resolve, reject };
}

/** UTC days, `count` of them ending on 14 November 2026, a week apart or a day apart. */
function daysBack(count: number, step: number): string[] {
    const last = Date.UTC(2026, 10, 14);
    return Array.from({ length: count }, (_, index) => new Date(last - (count - 1 - index) * step * 86_400_000)
        .toISOString()
        .slice(0, 10));
}

/** The contract's choices over another period: a bar a day over 30 days, a bar a week over 90. */
function choicesOver(days: Period, raw: unknown = contractData()['choices']): Choices {
    const base = parseChoices(raw, '$');
    const first = base.buckets[0];
    if (first === undefined) {
        throw new Error('The fixture has bars');
    }
    const bars = days === 90 ? daysBack(14, 7) : daysBack(days, 1);
    return { ...base, days, from: bars[0] ?? base.from, buckets: bars.map((day) => ({ ...first, day, lastDay: day })) };
}

interface Scripted {
    readonly endpoints: OverviewEndpoints;
    readonly choices: { period: Period; store: number | null; signal: AbortSignal; answer: Deferred<Choices> }[];
    readonly status: { store: number | null; signal: AbortSignal; answer: Deferred<StatusAnswer> }[];
}

/** Endpoints whose every call waits for the test to answer it. */
function scripted(): Scripted {
    const calls: Scripted = {
        choices: [],
        status: [],
        endpoints: {
            choices: (period, store, signal) => {
                const answer = deferred<Choices>();
                calls.choices.push({ period, store, signal, answer });
                return answer.promise;
            },
            status: (store, signal) => {
                const answer = deferred<StatusAnswer>();
                calls.status.push({ store, signal, answer });
                return answer.promise;
            },
        },
    };
    return calls;
}

const press = (name: string): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};

describe('the Overview', () => {
    it('v1 live, nothing to fix: the status, the four facts, the numbers by store view and the privacy signal', () => {
        drawOverview(stateData('healthy'), { log });

        assert.ok(has('overview.status.live'));
        assert.ok(has('overview.status.asked.other 3'), 'live on three store views');
        assert.ok(has('overview.status.switchedOn 14 October 2026'), 'switched on another day');
        assert.deepEqual(
            [...document.querySelectorAll('.hui-facts__label')].map((label) => label.textContent),
            ['Revision', 'A choice lasts', 'Layout', 'Storefront check'],
        );
        assert.ok(screen.getByRole('link', { name: 'overview.status.openSetup %1 %2 %3' }));
        assert.ok(has('overview.choices.asked.other 15,480 overview.periodIn.7'));
        assert.ok(has('52%'), 'the share that accepted all, as the server rounded it');
        assert.ok(has('overview.part.noChoice'), 'visits counted: "No choice" is shown');
        assert.deepEqual(
            [...document.querySelectorAll('.cc-overview__category > span:first-child')].map((cell) => cell.textContent),
            ['Preferences', 'Statistics', 'Marketing'],
        );
        assert.ok(has('overview.chart.day'));
        const table = screen.getByRole('table', { name: 'overview.table.label %1 %2 %3' });
        assert.deepEqual(within(table).getAllByRole('row').slice(1).map((row) => row.textContent?.split('overview')[0]), [
            'English',
            'Deutsch',
            'Trade',
        ]);
        assert.ok(has('overview.table.ofVisits 6%'));
        assert.ok(has('overview.attention.nothing'));
        assert.ok(has('overview.privacy.visits.other 990 overview.periodIn.7'));
    });

    it('v2 live, four things to fix: most urgent first, each with its link', () => {
        drawOverview(stateData('attention'), { log });

        const items = [...document.querySelectorAll('.cc-overview__item')];
        assert.deepEqual(items.map((item) => item.getAttribute('data-severity')), ['error', 'warning', 'warning', 'info']);
        assert.equal(document.querySelector('.cc-overview__attention-count')?.textContent, '4');
        const link = within(items[0] instanceof HTMLElement ? items[0] : document.body).getByRole('link');
        assert.match(link.getAttribute('href') ?? '', /cookieconsent\/observed\/index/);
        assert.ok(screen.getByRole('img', { name: 'overview.severity.error %1 %2 %3' }));
        assert.ok(screen.getByRole('img', { name: 'overview.severity.info %1 %2 %3' }));
    });

    it('v3 one store view: the bar says which, and the table by store view gives way', () => {
        drawOverview(stateData('deutsch'), { log });

        assert.ok(has('overview.store.oneLine Deutsch Main Website'));
        assert.equal(screen.queryByRole('table', { name: 'overview.table.label %1 %2 %3' }), null);
        const select = screen.getByLabelText('overview.store.label %1 %2 %3');
        assert.ok(select instanceof HTMLSelectElement);
        assert.equal(select.value, '2');
    });

    it('v4 not set up: the hero with the nine steps and one action', () => {
        drawOverview(stateData('none'), { log });

        assert.ok(has('overview.setup.title'));
        const steps = screen.getByRole('list', { name: 'overview.setup.steps %1 %2 %3' });
        assert.equal(within(steps).getAllByRole('listitem').length, 9);
        assert.match(
            screen.getByRole('link', { name: /overview\.setup\.start/ }).getAttribute('href') ?? '',
            /hryvinskyi_setup_wizard\/wizard\/index\/id\/cookie_consent/,
        );
        assert.equal(document.querySelector('.cc-overview__status'), null, 'no status card before setup');
        assert.equal(document.querySelector('.cc-overview__storebar'), null);
    });

    it('v5 set up and off: nobody is asked since setup, and Switch on leads to the wizard', () => {
        drawOverview(stateData('off'), { log });

        assert.ok(has('overview.status.off'));
        assert.ok(has('overview.status.notAsked'));
        assert.ok(has('overview.status.setupFinished 12 November 2026'));
        assert.ok(screen.getByRole('link', { name: /overview\.status\.switchOn/ }));
        assert.ok(has('overview.choices.bannerOff'));
        assert.ok(has('overview.choices.noneTitle'));
        assert.ok(has('overview.choices.noneText'));
        assert.equal(document.querySelector('.cc-overview__privacy'), null);
    });

    it('v6 just switched on: when, today, and that the numbers are being collected', () => {
        drawOverview(stateData('nodata'), { log });

        assert.ok(has('overview.status.switchedOnToday 13:40'), 'the time in the configured time zone');
        assert.ok(has('overview.choices.nothingYet'));
        assert.ok(has('overview.choices.collectingTitle'));
        assert.ok(has('overview.choices.collectingText'));
    });

    it('v7 loading: skeletons in the numbers\' place while the status and the attention list stay', async () => {
        const calls = scripted();
        drawOverview(stateData('attention'), { log, endpoints: calls.endpoints });

        press('overview.period.30 %1 %2 %3');

        await waitFor(() => assert.ok(document.querySelector('.cc-overview__skeleton')));
        assert.ok(has('overview.choices.loading'));
        assert.equal(document.querySelector('.hui-card[aria-busy="true"]')?.contains(document.querySelector('.cc-overview__skeleton')), true);
        assert.ok(document.querySelector('.cc-overview__status'), 'the status card stays');
        assert.equal(document.querySelectorAll('.cc-overview__item').length, 4, 'the attention list stays');
        assert.deepEqual(calls.choices.map((call) => [call.period, call.store]), [[30, null]]);

        calls.choices[0]?.answer.resolve(choicesOver(30));
        await waitFor(() => assert.ok(has('overview.choices.asked.other 15,480 overview.periodIn.30')));
        assert.ok(has('8 Nov'), 'every fifth day of the month is labelled under its bar');
    });

    it('v8 the numbers failed: the card says so and Try again loads them again', async () => {
        const calls = scripted();
        drawOverview(stateData('attention'), { log, endpoints: calls.endpoints });

        press('overview.period.90 %1 %2 %3');
        calls.choices[0]?.answer.reject(new RequestError('server'));

        await waitFor(() => assert.ok(has('overview.choices.failedTitle')));
        assert.ok(has('overview.choices.unavailable'));
        assert.ok(has('overview.choices.failedText'));
        assert.equal(document.querySelectorAll('.cc-overview__item').length, 4, 'the attention list stays');
        press('overview.retry %1 %2 %3');
        assert.deepEqual(calls.choices.map((call) => call.period), [90, 90]);

        calls.choices[1]?.answer.resolve(choicesOver(90));
        await waitFor(() => assert.ok(has('overview.chart.week')));
        assert.ok(has('overview.chart.heightVisits'));
    });

    it('v8 a failure that trying again cannot mend: the session ended, the role does not allow it', async () => {
        const calls = scripted();
        drawOverview(stateData('attention'), { log, endpoints: calls.endpoints });

        press('overview.period.30 %1 %2 %3');
        calls.choices[0]?.answer.reject(new RequestError('forbidden'));
        await waitFor(() => assert.ok(has('page.failure.forbidden')));
        assert.equal(screen.queryByRole('button', { name: 'overview.retry %1 %2 %3' }), null);

        fireEvent.change(screen.getByLabelText('overview.store.label %1 %2 %3'), { target: { value: '1' } });
        calls.status[0]?.answer.reject(new RequestError('expired'));
        await waitFor(() => assert.ok(has('page.failure.expired')));
    });

    it('v9 the narrow page: the side panels come after the main column', () => {
        drawOverview(stateData('attention'), { log });

        const main = document.querySelector('.hui-columns__main');
        const aside = document.querySelector('.hui-columns__aside');
        assert.ok(main !== null && aside !== null);
        assert.ok(main.compareDocumentPosition(aside) & Node.DOCUMENT_POSITION_FOLLOWING);
        assert.ok(aside.querySelector('.cc-overview__attention'));
        assert.ok(aside.querySelector('.cc-overview__privacy'));
    });

    it('counts against decisions when visits were not counted: no "No choice", and a link to the setting', () => {
        drawOverview(stateData('decisions'), { log });

        assert.ok(has('overview.choices.decided.other 13,628 overview.periodIn.7'));
        assert.equal(has('overview.part.noChoice'), false);
        assert.ok(has('overview.basis.notCounted'));
        assert.match(
            screen.getByRole('link', { name: /overview\.basis\.countVisits/ }).getAttribute('href') ?? '',
            /section\/hryvinskyi_cookie_consent/,
        );
        assert.ok(has('overview.table.decisions'));
        assert.ok(has('overview.table.subDecisions'));
        assert.ok(has('overview.table.ofDecisions'));
        assert.ok(has('overview.chart.heightDecisions'));
        assert.ok(has('overview.choices.decided.other 990 overview.periodIn.7'), 'the privacy signal in decisions');
    });

    it('words the weekly bars of decisions over 90 days', async () => {
        const calls = scripted();
        drawOverview(stateData('decisions'), { log, endpoints: calls.endpoints });

        press('overview.period.90 %1 %2 %3');
        calls.choices[0]?.answer.resolve(choicesOver(90, decisionsChoices(contractData()['choices'], null)));

        await waitFor(() => assert.ok(has('overview.chart.week')));
        assert.ok(screen.getByRole('img', { name: /overview\.chart\.summary\.decisions\.week overview\.periodIn\.90/ }));
    });

    it('says since when visits are counted when counting started inside the period', () => {
        drawOverview(stateData('decisionsSince'), { log });

        assert.ok(has('overview.basis.countedSince 11 November 2026'));
    });

    it('words a single one of everything in the singular, whatever the basis', () => {
        const single = { total: 1, acceptAll: 1, custom: 0, rejectAll: 0, noChoice: 0, acceptAllShare: 100, customShare: 0 };
        const one = (raw: unknown): Record<string, unknown> => {
            const lone = merged(merged(raw, ['split'], { ...single, privacySignal: 1, privacySignalShare: 50 }), [], { categoryBase: 1 });
            return { ...lone, stores: [{ storeId: 99, split: lone['split'] }] };
        };
        const data = contractData();
        const status = merged(data['status'], [], { liveStoreViews: 1 });
        drawOverview({ ...data, status, choices: one(data['choices']) }, { log });
        assert.ok(has('overview.status.asked.one 1'));
        assert.ok(has('overview.choices.asked.one 1'));
        assert.ok(has('overview.categories.base.one 1'));
        assert.ok(has('overview.privacy.visits.one 1'));
        assert.ok(has('overview.table.unknownStore 99'), 'a row of a store view the page was not told about');
        cleanup();

        drawOverview({ ...data, choices: one(decisionsChoices(data['choices'], null)) }, { log });
        assert.ok(has('overview.choices.decided.one 1'));
        assert.ok(has('overview.count.decisions.one 1'));
    });

    it('a newer pick aborts the request before it; the late answer of the older never replaces the newer', async () => {
        const calls = scripted();
        drawOverview(stateData('attention'), { log, endpoints: calls.endpoints });

        press('overview.period.30 %1 %2 %3');
        press('overview.period.90 %1 %2 %3');
        const [older, newer] = calls.choices;
        assert.ok(older !== undefined && newer !== undefined);
        assert.equal(older.signal.aborted, true);
        assert.equal(newer.signal.aborted, false);

        newer.answer.resolve(choicesOver(90));
        await waitFor(() => assert.ok(has('overview.periodIn.90')));
        older.answer.resolve(choicesOver(30));
        await new Promise((settled) => setTimeout(settled, 0));
        assert.ok(has('overview.periodIn.90'), 'still the newer period');
        assert.equal(has('overview.periodIn.30'), false);
        const pressed = screen.getByRole('button', { name: 'overview.period.90 %1 %2 %3' });
        assert.equal(pressed.getAttribute('aria-pressed'), 'true');
    });

    it('a store view picked reloads the numbers and the status; the earlier store view\'s answers are dropped', async () => {
        const calls = scripted();
        drawOverview(stateData('attention'), { log, endpoints: calls.endpoints });
        const select = screen.getByLabelText('overview.store.label %1 %2 %3');

        fireEvent.change(select, { target: { value: '1' } });
        fireEvent.change(select, { target: { value: '3' } });
        assert.deepEqual(calls.choices.map((call) => [call.store, call.signal.aborted]), [[1, true], [3, false]]);
        assert.deepEqual(calls.status.map((call) => [call.store, call.signal.aborted]), [[1, true], [3, false]]);

        const data = contractData();
        const quiet = parseStatusAnswer({ status: data['status'], attention: [] }, '$');
        calls.status[1]?.answer.resolve(quiet);
        calls.choices[1]?.answer.resolve({ ...parseChoices(data['choices'], '$'), storeId: 3, stores: [] });
        await waitFor(() => assert.ok(has('overview.store.oneLine Trade Wholesale en_GB')));
        await waitFor(() => assert.ok(has('overview.attention.nothing')));
        calls.status[0]?.answer.resolve(parseStatusAnswer(data, '$'));
        await new Promise((settled) => setTimeout(settled, 0));
        assert.ok(has('overview.attention.nothing'), 'the earlier store view\'s list never comes back');

        fireEvent.change(select, { target: { value: '' } });
        calls.status[2]?.answer.reject(new RequestError('network'));
        await waitFor(() => assert.ok(has('overview.status.failed')));
        assert.ok(has('overview.store.allLine'));
        press('overview.retry %1 %2 %3');
        assert.equal(calls.status.length, 4);
    });
});

after(() => {
    assert.deepEqual([...log.missing], [], 'every phrase the page reads is in its contract');
    const unread = contractKeys().filter((key) => !log.read.has(key));
    assert.deepEqual(unread, [], 'every phrase of the contract is read by some state');
});
