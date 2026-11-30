/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page's edge: the data and answers as the server writes them (the contract fixture's among them), read
 * or refused at the field that is wrong; the requests each endpoint sends; the page's dates.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isContractError, type Fetch } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../../shared/page-client.ts';
import { parseTextHelp } from '../../shared/text-help-data.ts';
import {
    contractPart,
    DECLARATION_URL,
    KNOWN_ID,
    listAnswer,
    NOW,
    observedData,
    observedDocument,
    textHelp,
    waitingRows,
} from '../test/observed-fixtures.ts';
import {
    parseCollection,
    parseCounts,
    parseHelpAnswer,
    parseListAnswer,
    parseManyAnswer,
    parseObservedData,
    parseOutcome,
    parseRaiseAnswer,
    parseRow,
    parseStartAnswer,
} from './observed-data.ts';
import { OBSERVED_ENDPOINTS, parseObservedDocument, type ObservedEndpointName } from './observed-document.ts';
import { httpObservedEndpoints, listParams } from './observed-endpoints.ts';
import { createObservedTime } from './observed-time.ts';

function failedPath(read: () => unknown): string {
    try {
        read();
    } catch (error) {
        if (isContractError(error)) {
            return error.path;
        }
        throw error;
    }
    throw new Error('The data was read');
}

const urlOf = (name: ObservedEndpointName): string => `https://admin.test/admin/hryvinskyi_cookieconsent/observed/${name}/key/0a1b2c/`;

interface Sent {
    readonly url: URL;
    readonly init: RequestInit;
}

function network(status: number, body: unknown): { readonly fetch: Fetch; readonly sent: Sent[] } {
    const sent: Sent[] = [];
    return {
        sent,
        fetch: (url, init) => {
            sent.push({ url: new URL(url), init });
            return Promise.resolve({ status, redirected: false, text: async () => JSON.stringify(body) });
        },
    };
}

const endpointsOver = (fake: { readonly fetch: Fetch }) => httpObservedEndpoints(
    createPageClient({ formKey: 'form-key', baseUrl: 'https://admin.test/admin/', fetch: fake.fetch }),
    urlOf,
);

function only(fake: { readonly sent: Sent[] }): Sent {
    assert.equal(fake.sent.length, 1);
    const [request] = fake.sent;
    assert.ok(request !== undefined);
    return request;
}

const bodyOf = (sent: Sent): unknown => JSON.parse(String(sent.init.body));
const signal = (): AbortSignal => new AbortController().signal;
const countsAnswer = { counts: contractPart('counts') };

describe('the Observed page\'s data', () => {
    it('reads the contract\'s rows: a waiting name shared over visits, a declared one shared over reports', () => {
        const waiting = parseRow(contractPart('row'), '$');
        assert.equal(waiting.id, KNOWN_ID);
        assert.equal(waiting.flag, 'before');
        assert.equal(waiting.basis, 'visits');
        assert.equal(waiting.suggestion?.pattern, '_exa_uid_*');
        assert.deepEqual(waiting.pages, [{ path: '/', sightings: 1620 }, { path: '/bags.html', sightings: 1204 }]);
        assert.equal(waiting.tracker, null);

        const declared = parseRow(contractPart('declaredRow'), '$');
        assert.equal(declared.basis, 'reports');
        assert.equal(declared.flag, 'unknown');
        assert.deepEqual(declared.tracker, { id: 7, pattern: '_exb_click', category: 'statistics', provider: 'Example Ads', automatic: true });
        assert.equal(declared.decidedAt, 1_794_316_800);
    });

    it('reads the contract\'s outcomes, the collection and the counts', () => {
        const held = parseOutcome(contractPart('outcome'), '$');
        assert.equal(held.holdBack, 'created');
        assert.deepEqual(held.rule, { id: 9, host: 'static.analytics.example', label: 'Example Analytics', category: 'statistics', active: true });
        const refused = parseOutcome(contractPart('refusedOutcome'), '$');
        assert.deepEqual([refused.result, refused.detail, refused.trackerId, refused.rule], ['tracker_refused', 'pattern_taken', null, null]);
        assert.deepEqual(parseCollection(contractPart('collection'), '$'), { on: true, sampleEvery: 10, keepDays: 30 });
        assert.deepEqual(parseCounts(contractPart('counts'), '$'), { waiting: 7, declared: 2, ignored: 2, flagged: 4 });
    });

    it('reads the page as printed, with the pages the admin may not open as null', () => {
        const data = parseObservedData(observedData({ links: { settings: null, declaration: DECLARATION_URL } }), '$');
        assert.equal(data.listing.rows.length, 7);
        assert.equal(data.links.settings, null);
        assert.equal(data.links.declaration, DECLARATION_URL);
        assert.deepEqual(data.permissions, { startCollecting: true, raise: true });
        assert.equal(data.revision, 4);
    });

    it('refuses what the page cannot show, at the field that is wrong', () => {
        assert.equal(failedPath(() => parseRow({ ...contractPart('row'), status: 'archived' }, '$')), '$["status"]');
        assert.equal(failedPath(() => parseRow({ ...contractPart('row'), flag: '' }, '$')), '$["flag"]');
        assert.equal(failedPath(() => parseRow({ ...contractPart('row'), basis: 'pages' }, '$')), '$["basis"]');
        assert.equal(failedPath(() => parseRow({ ...contractPart('row'), kind: 'flash' }, '$')), '$["kind"]');
        assert.equal(failedPath(() => parseOutcome({ ...contractPart('outcome'), holdBack: 'maybe' }, '$')), '$["holdBack"]');
        assert.equal(failedPath(() => parseObservedData(observedData({ pageSize: 0 }), '$')), '$["pageSize"]');
        assert.equal(failedPath(() => parseObservedData(observedData({ tab: 'all' }), '$')), '$["tab"]');
    });

    it('reads text help absent, or with its words, its set-up link and its state', () => {
        assert.deepEqual(parseTextHelp({ present: false }, '$'), { present: false });
        const help = parseTextHelp(textHelp('paused', 'Budget spent.'), '$');
        assert.ok(help.present);
        assert.equal(help.presentation.get('suggestLabel'), 'Suggest with the helper');
        assert.deepEqual(help.availability.get('suggest'), { state: 'paused', reason: 'Budget spent.', link: null });
        assert.deepEqual(help.setUp, { label: 'Set up the helper', url: 'https://admin.test/admin/helper/setup/' });
    });

    it('reads the answers of the writes', () => {
        assert.equal(parseListAnswer(listAnswer(waitingRows())).listing.rows.length, 7);
        const many = parseManyAnswer({ outcomes: [contractPart('outcome'), contractPart('refusedOutcome')], counts: contractPart('counts') });
        assert.deepEqual(many.outcomes.map((one) => one.result), ['declared', 'tracker_refused']);
        assert.deepEqual(parseStartAnswer({ collection: contractPart('collection'), offWebsites: ['Wholesale'] }).offWebsites, ['Wholesale']);
        assert.deepEqual(parseHelpAnswer({ outcome: 'answered', text: 'Counts visits.' }), {
            outcome: 'answered',
            text: 'Counts visits.',
            category: '',
            reason: '',
        });
        assert.equal(parseRaiseAnswer({ current: 5, since: 1_794_736_800, raised: true }), 5);
    });

    it('reads the document with its ten endpoints', () => {
        const document = parseObservedDocument(observedDocument(observedData(), {}));
        assert.equal(OBSERVED_ENDPOINTS.length, 10);
        assert.equal(document.url('raise'), 'https://admin.test/admin/hryvinskyi_cookieconsent/revision/raise/key/0a1b2c/');
        assert.equal(document.data.tab, 'waiting');
    });
});

describe('the Observed page\'s endpoints', () => {
    it('ask the list for the tab, the trimmed search, the filter and the offset', async () => {
        assert.deepEqual(listParams({ tab: 'declared', search: ' _exa ', flagged: false, offset: 50 }), {
            tab: 'declared',
            q: '_exa',
            flagged: '0',
            offset: '50',
        });
        const fake = network(200, listAnswer(waitingRows()));
        const answer = await endpointsOver(fake).list({ tab: 'waiting', search: '', flagged: true, offset: 0 }, signal());
        const sent = only(fake);
        assert.equal(sent.url.searchParams.get('flagged'), '1');
        assert.equal(sent.url.searchParams.get('tab'), 'waiting');
        assert.equal(sent.url.searchParams.has('form_key'), false, 'a read carries no form key');
        assert.equal(answer.counts.flagged, 4);
    });

    it('send a declaration as the drawer built it', async () => {
        const fake = network(200, { outcome: contractPart('outcome'), counts: contractPart('counts') });
        const command = {
            id: KNOWN_ID,
            category: 'statistics',
            pattern: '_exa_uid_*',
            provider: 'Example Analytics',
            providerUrl: 'https://analytics.example/privacy',
            purpose: 'Counts.',
            retention: '1 year',
            holdBackHost: true,
        };
        const answer = await endpointsOver(fake).declare(command, signal());
        const sent = only(fake);
        assert.equal(sent.url.pathname, new URL(urlOf('declare')).pathname);
        assert.equal(sent.url.searchParams.get('form_key'), 'form-key');
        assert.deepEqual(bodyOf(sent), command);
        assert.equal(answer.outcome.holdBack, 'created');
    });

    it('send the bulk acts, the restore, the undo and the review by their ids', async () => {
        const cases: readonly [ObservedEndpointName, (endpoints: ReturnType<typeof endpointsOver>) => Promise<unknown>, unknown, unknown][] = [
            ['declareMany', (e) => e.declareMany([11, 12], 'marketing', signal()), { ids: [11, 12], category: 'marketing' },
                { outcomes: [], counts: contractPart('counts') }],
            ['ignore', (e) => e.ignore([11], signal()), { ids: [11] }, countsAnswer],
            ['restore', (e) => e.restore(31, signal()), { id: 31 }, countsAnswer],
            ['undo', (e) => e.undo(7, signal()), { tracker: 7 }, countsAnswer],
            ['review', (e) => e.review(7, signal()), { tracker: 7 }, countsAnswer],
            ['startCollecting', (e) => e.startCollecting(signal()), {}, { collection: contractPart('collection'), offWebsites: [] }],
            ['raise', (e) => e.raise(4, signal()), { seen: 4 }, { current: 5, since: 0, raised: true }],
        ];
        for (const [name, call, body, answer] of cases) {
            const fake = network(200, answer);
            await call(endpointsOver(fake));
            const sent = only(fake);
            assert.equal(sent.url.pathname, new URL(urlOf(name)).pathname, name);
            assert.equal(sent.init.method, 'POST', name);
            assert.deepEqual(bodyOf(sent), body, name);
        }
    });

    it('ask text help in the default texts, the host as the host that wrote the name', async () => {
        const fake = network(200, { outcome: 'answered', text: 'Counts visits.', category: 'statistics' });
        const answer = await endpointsOver(fake).suggest(
            { name: '_exa_uid_3912', kind: 'cookie', provider: 'Example Analytics', host: 'static.analytics.example', category: '', purpose: '' },
            signal(),
        );
        assert.deepEqual(bodyOf(only(fake)), {
            store: 0,
            name: '_exa_uid_3912',
            kind: 'cookie',
            provider: 'Example Analytics',
            initiatorHost: 'static.analytics.example',
            category: '',
            purpose: '',
        });
        assert.equal(answer.category, 'statistics');
    });
});

describe('the Observed page\'s dates', () => {
    const time = createObservedTime('en_GB', 'Europe/Berlin');

    it('show a calendar day as that day, with the year only when it is not this year\'s', () => {
        assert.equal(time.calendarDay('2026-11-09', NOW), '9 November');
        assert.equal(time.calendarDay('2025-12-30', NOW), '30 December 2025');
        assert.equal(time.calendarDay('soon', NOW), 'soon');
    });

    it('know today as the inbox\'s day, in UTC', () => {
        assert.equal(time.isToday('2026-11-15', NOW), true);
        assert.equal(time.isToday('2026-11-14', NOW), false);
    });

    it('show a moment in the configured time zone', () => {
        assert.equal(time.moment(1_794_316_800), '10 November 2026');
        // 10 November 2026, 23:30 UTC: already the 11th in Berlin.
        assert.equal(time.moment(1_794_353_400), '11 November 2026');
        assert.equal(createObservedTime('en_GB', 'UTC').moment(1_794_353_400), '10 November 2026');
    });
});
