/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isContractError, isRequestError, type Fetch } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../../shared/page-client.ts';
import { isConsentId } from '../domain/consent-id.ts';
import type { ConsentId } from '../domain/model.ts';
import { contractPart, recordsData, recordsDocument, type Raw } from '../test/records-fixtures.ts';
import { createRecordTime } from './record-time.ts';
import { parseDeleteAnswer, parseExportAnswer, parseOpened, parseRecordsData, parseRow, parseSearchAnswer } from './records-data.ts';
import { parseRecordsDocument, RECORDS_ENDPOINTS, type RecordsEndpointName } from './records-document.ts';
import { filterParams, httpRecordsEndpoints, recordsAddresses } from './records-endpoints.ts';

const WITHDRAWN = '8d41c0f7-52ab-4c3e-9a6d-71e0b3f5c2a8';

function consentId(raw: string): ConsentId {
    assert.ok(isConsentId(raw), raw);
    return raw;
}

const WITHDRAWN_ID = consentId(WITHDRAWN);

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

const urlOf = (name: RecordsEndpointName): string => `https://admin.test/admin/cookieconsent/records/${name}/key/0a1b2c/`;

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

const endpointsOver = (fake: { readonly fetch: Fetch }) => httpRecordsEndpoints(
    createPageClient({ formKey: 'form-key', baseUrl: 'https://admin.test/admin/', fetch: fake.fetch }),
    urlOf,
);

const only = (fake: { readonly sent: Sent[] }): Sent => {
    assert.equal(fake.sent.length, 1);
    const [request] = fake.sent;
    assert.ok(request !== undefined);
    return request;
};

describe('the Records page\'s data', () => {
    it('reads the records as the server writes them, the contract\'s withdrawn record among them', () => {
        const record = parseRow(contractPart('row'), '$');
        assert.equal(record.consentId, WITHDRAWN);
        assert.deepEqual([record.method, record.source, record.page, record.storeId, record.test], ['withdraw', 'declaration', '/cookie-policy', 1, false]);
        assert.deepEqual([record.recordedAt, record.decidedAt], [1_794_661_061, 1_794_661_060]);
    });

    it('reads a record opened: its detail, what was shown, its history, and how much deleting it takes', () => {
        const opened = parseOpened(contractPart('opened'), '$');
        assert.equal(opened.detail.record.consentId, WITHDRAWN);
        assert.equal(opened.detail.categories.length, 4);
        assert.equal(opened.detail.categories[0]?.essential, true);
        assert.equal(opened.detail.askAgain, 'next_visit');
        assert.equal(opened.detail.askAgainAt, null);
        assert.deepEqual(opened.detail.shown.buttons, ['Accept all', 'Reject all', 'Let me choose']);
        assert.deepEqual(opened.detail.history.map((entry) => entry.method), ['accept_all', 'custom', 'withdraw']);
        assert.deepEqual(opened.erase, { count: 3, tooLong: false });

        const withoutErase = { ...contractPart('opened') };
        delete withoutErase['erase'];
        assert.equal(parseOpened(withoutErase, '$').erase, null, 'an admin who may not delete is told nothing about it');
    });

    it('reads the page\'s first state: store views, methods, the first page, the notice, permissions and the export', () => {
        const data = parseRecordsData(recordsData({ export: contractPart('export') }), '$.data');
        assert.deepEqual(data.stores.map((store) => store.id), [1, 2, 3]);
        assert.deepEqual(data.methods, ['accept_all', 'custom', 'reject_all', 'gpc', 'withdraw']);
        assert.equal(data.page.records.length, 12);
        assert.deepEqual([data.page.next, data.page.total, data.page.capped], [801, 48_210, false]);
        assert.equal(data.pageSize, 12);
        assert.deepEqual([data.notice.retentionDays, data.notice.retentionPeriod, data.notice.address.all], [730, '24 months', 'nothing']);
        assert.equal(data.notice.address.stores.get(2), 'nothing');
        assert.deepEqual(data.permissions, { export: true, delete: true });
        assert.equal(data.export?.fileName, 'consent-records-2026-11-14.csv');
        assert.match(data.links.rules ?? '', /hryvinskyi_setup_wizard\/wizard\/index\/id\/cookie_consent/);

        const plain = parseRecordsData(recordsData({ links: { rules: null }, notice: { ...contractPart('notice'), retentionPeriod: null } }), '$.data');
        assert.equal(plain.export, null);
        assert.equal(plain.links.rules, null);
        assert.equal(plain.notice.retentionPeriod, null);
    });

    it('refuses the first wrong field, naming its path', () => {
        const withRow = (fields: Raw): Raw => recordsData({ page: { records: [{ ...contractPart('row'), ...fields }], next: null, total: 1, capped: false } });
        assert.equal(failedPath(() => parseRecordsData(withRow({ consentId: WITHDRAWN.toUpperCase() }), '$.data')), '$.data["page"]["records"][0]["consentId"]');
        assert.equal(failedPath(() => parseRecordsData(withRow({ method: 'maybe' }), '$.data')), '$.data["page"]["records"][0]["method"]');
        assert.equal(failedPath(() => parseRecordsData(withRow({ source: 'email' }), '$.data')), '$.data["page"]["records"][0]["source"]');
        assert.equal(failedPath(() => parseRecordsData(recordsData({ pageSize: 0 }), '$.data')), '$.data["pageSize"]');
        assert.equal(
            failedPath(() => parseRecordsData(recordsData({ export: { ...contractPart('export'), status: 'expired' } }), '$.data')),
            '$.data.export["status"]',
        );
        assert.equal(
            failedPath(() => parseRecordsData(recordsData({ notice: { ...contractPart('notice'), address: { all: 'full', stores: [] } } }), '$.data')),
            '$.data["notice"]["address"].all',
        );
        assert.equal(failedPath(() => parseOpened({ ...contractPart('opened'), erase: { count: -1, tooLong: false } }, '$')), '$.erase["count"]');
    });

    it('reads what the endpoints answer', () => {
        assert.equal(parseSearchAnswer({ page: { records: [], next: null, total: 0, capped: false } }).total, 0);
        assert.equal(parseExportAnswer({ export: contractPart('export') }).status, 'ready');
        assert.equal(parseDeleteAnswer({ deleted: 3 }), 3);
        assert.equal(failedPath(() => parseDeleteAnswer({ deleted: 'all' })), '$["deleted"]');
    });

    it('reads the whole page document with the page\'s nine endpoints', () => {
        const document = parseRecordsDocument(recordsDocument(recordsData(), { 'records.title': 'Records' }));
        assert.deepEqual(RECORDS_ENDPOINTS.map((name) => document.url(name)), RECORDS_ENDPOINTS.map((name) => urlOf(name)));
        assert.equal(document.data.pageSize, 12);
        const missing = recordsDocument(recordsData(), {});
        const urls = { ...(missing['urls'] as Raw) };
        delete urls['exportDownload'];
        assert.equal(failedPath(() => parseRecordsDocument({ ...missing, urls })), '$["urls"]["exportDownload"]');
    });
});

describe('the Records page\'s endpoints', () => {
    it('search with the filters and the cursor as query parameters, with the caller\'s signal', async () => {
        const fake = network(200, { page: { records: [contractPart('row')], next: 790, total: 1, capped: false } });
        const caller = new AbortController();

        const list = await endpointsOver(fake).search({ period: '7d', store: 2, method: 'withdraw', test: true }, 801, caller.signal);

        assert.equal(list.records[0]?.consentId, WITHDRAWN);
        const request = only(fake);
        assert.equal(request.init.method, 'GET');
        assert.equal(request.url.pathname, '/admin/cookieconsent/records/search/key/0a1b2c/');
        const params = ['period', 'store', 'method', 'test', 'before', 'isAjax'].map((name) => request.url.searchParams.get(name));
        assert.deepEqual(params, ['7d', '2', 'withdraw', '1', '801', 'true']);
        assert.equal(request.url.searchParams.has('form_key'), false, 'a read carries no form key');
        const signal = request.init.signal;
        assert.ok(signal instanceof AbortSignal);
        caller.abort();
        assert.equal(signal.aborted, true, 'the caller\'s abort reaches the request');
    });

    it('send the filters as the list opens with empty values for the ones not set', () => {
        assert.deepEqual(filterParams({ period: 'all', store: null, method: null, test: false }), { period: 'all', store: '', method: '', test: '0' });
    });

    it('find and open a record by its id', async () => {
        const fake = network(200, contractPart('opened'));
        const opened = await endpointsOver(fake).find(WITHDRAWN_ID, new AbortController().signal);
        assert.equal(opened.detail.history.length, 3);
        assert.equal(only(fake).url.searchParams.get('id'), WITHDRAWN);
        assert.equal(only(fake).url.pathname, '/admin/cookieconsent/records/find/key/0a1b2c/');

        const again = network(200, contractPart('opened'));
        await endpointsOver(again).detail(WITHDRAWN_ID, new AbortController().signal);
        assert.equal(only(again).url.pathname, '/admin/cookieconsent/records/detail/key/0a1b2c/');
    });

    it('post a deletion and the export\'s writes with the form key, as JSON', async () => {
        const deletion = network(200, { deleted: 3 });
        assert.equal(await endpointsOver(deletion).erase(WITHDRAWN_ID, new AbortController().signal), 3);
        const sent = only(deletion);
        assert.equal(sent.init.method, 'POST');
        assert.equal(sent.url.pathname, '/admin/cookieconsent/records/delete/key/0a1b2c/');
        assert.equal(sent.url.searchParams.get('form_key'), 'form-key');
        assert.deepEqual(JSON.parse(String(sent.init.body)), { id: WITHDRAWN });

        const start = network(200, { export: contractPart('export') });
        await endpointsOver(start).startExport({ period: 'today', store: null, method: 'gpc', test: false }, new AbortController().signal);
        assert.equal(only(start).url.pathname, '/admin/cookieconsent/records/exportStart/key/0a1b2c/');
        assert.deepEqual(JSON.parse(String(only(start).init.body)), { period: 'today', store: '', method: 'gpc', test: '0' });

        const cancel = network(200, { export: { ...contractPart('export'), status: 'cancelled' } });
        assert.equal((await endpointsOver(cancel).cancelExport(7, new AbortController().signal)).status, 'cancelled');
        assert.equal(only(cancel).url.pathname, '/admin/cookieconsent/records/exportCancel/key/0a1b2c/');
        assert.deepEqual(JSON.parse(String(only(cancel).init.body)), { export: 7 });
    });

    it('ask how far an export has got by its id', async () => {
        const fake = network(200, { export: { ...contractPart('export'), status: 'running', done: 100 } });
        const state = await endpointsOver(fake).exportStatus(7, new AbortController().signal);
        assert.deepEqual([state.status, state.done], ['running', 100]);
        assert.equal(only(fake).init.method, 'GET');
        assert.equal(only(fake).url.searchParams.get('export'), '7');
    });

    it('turn an id no record has into a refusal with the server\'s reason', async () => {
        const fake = network(400, { error: 'not_found' });
        await assert.rejects(endpointsOver(fake).find(WITHDRAWN_ID, new AbortController().signal), (error: unknown) => {
            assert.ok(isRequestError(error));
            assert.deepEqual([error.kind, error.reason], ['rejected', 'not_found']);
            return true;
        });
    });

    it('build the two download addresses on the server\'s own, its secret key kept', () => {
        const addresses = recordsAddresses(urlOf, 'https://admin.test/admin/cookieconsent/records/index/');
        assert.equal(addresses.pdfUrl(WITHDRAWN_ID), `https://admin.test/admin/cookieconsent/records/pdf/key/0a1b2c/?id=${WITHDRAWN}`);
        assert.equal(addresses.downloadUrl(7), 'https://admin.test/admin/cookieconsent/records/exportDownload/key/0a1b2c/?export=7');
        const relative = recordsAddresses(() => '/admin/cookieconsent/records/pdf/?lang=en', 'https://admin.test/admin/');
        assert.equal(relative.pdfUrl(WITHDRAWN_ID), `https://admin.test/admin/cookieconsent/records/pdf/?lang=en&id=${WITHDRAWN}`);
    });
});

describe('the times of consent records', () => {
    it('shows a moment to the second on the configured clock, with that clock\'s offset from UTC', () => {
        const berlin = createRecordTime('en_GB', 'Europe/Berlin');
        assert.equal(berlin.short(1_794_661_060), '14 Nov 2026, 13:57:40');
        assert.equal(berlin.long(1_794_661_060), '14 November 2026 at 13:57:40');
        assert.equal(berlin.day(1_794_661_060), '14 November 2026');
        assert.equal(berlin.offsetMinutes(1_794_661_060), 60, 'winter time');
        assert.equal(berlin.offsetMinutes(1_784_000_000), 120, 'summer time');
    });

    it('knows a zone half an hour off the hour, and one west of UTC', () => {
        assert.equal(createRecordTime('en_GB', 'Asia/Kolkata').offsetMinutes(1_794_661_060), 330);
        assert.equal(createRecordTime('en_US', 'America/New_York').offsetMinutes(1_794_661_060), -300);
        assert.equal(createRecordTime('en_GB', 'UTC').offsetMinutes(1_794_661_060), 0);
    });

    it('writes the day after midnight on the configured clock, not in UTC', () => {
        // 23:30 UTC on 14 November is 00:30 on 15 November in Berlin.
        assert.equal(createRecordTime('en_GB', 'Europe/Berlin').day(1_794_699_000), '15 November 2026');
    });
});
