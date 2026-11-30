/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isConsentId, readConsentId, shortId } from './consent-id.ts';
import { back, cursorOf, FIRST_PAGE, forward, pageNumber, type CursorTrail } from './cursor-trail.ts';
import type { ConsentId, ExportState, Method, NoticeFacts, RecordList, RecordRow } from './model.ts';
import {
    addressOf,
    allowedOf,
    DEFAULT_FILTERS,
    filtersSet,
    isPreparing,
    listKindOf,
    stripOf,
    utcOffset,
    whenKindOf,
    withoutHistory,
} from './records-view.ts';

const ID = '8d41c0f7-52ab-4c3e-9a6d-71e0b3f5c2a8';

function id(raw: string): ConsentId {
    assert.ok(isConsentId(raw), raw);
    return raw;
}

const row = (consentId: string, method: Method, allowed: readonly string[] = []): RecordRow => ({
    consentId: id(consentId),
    recordedAt: 1_794_661_092,
    decidedAt: 1_794_661_092,
    method,
    allowed,
    revision: 4,
    storeId: 1,
    source: 'banner',
    page: '/',
    test: false,
});

const exportIn = (status: ExportState['status']): ExportState => ({
    id: 7,
    status,
    total: 10,
    capped: false,
    done: 0,
    test: false,
    fileName: 'consent-records-2026-11-14.csv',
    createdAt: 1,
    readyAt: null,
    expiresAt: null,
});

describe('a consent id typed to find', () => {
    it('is read in any case and with spaces around it', () => {
        assert.deepEqual(readConsentId(`  ${ID.toUpperCase()}\t`), { ok: true, id: ID });
    });

    it('is nothing when nothing is typed, and incomplete when it is not a whole UUID v4', () => {
        assert.deepEqual(readConsentId('   '), { ok: false, problem: 'empty' });
        for (const typed of ['8d41c0f7-52ab', `${ID}0`, ID.replace('-4', '-1'), ID.replace('-9a6d', '-ca6d'), `{${ID}}`]) {
            assert.deepEqual(readConsentId(typed), { ok: false, problem: 'format' }, typed);
        }
    });

    it('is shortened to its ends where the table is narrow', () => {
        assert.equal(shortId(id(ID)), '8d41c0f7…c2a8');
    });
});

describe('the cursors the pager walks', () => {
    it('starts on the first page, which has no cursor', () => {
        assert.equal(cursorOf(FIRST_PAGE), null);
        assert.equal(pageNumber(FIRST_PAGE), 1);
        assert.equal(back(FIRST_PAGE), null, 'there is nothing before the first page');
    });

    it('goes forward with the cursor the page gave and back to the cursor each page was asked with', () => {
        const second = forward(FIRST_PAGE, 801);
        assert.ok(second !== null);
        const third = forward(second, 789);
        assert.ok(third !== null);
        assert.deepEqual([cursorOf(third), pageNumber(third)], [789, 3]);

        const again: CursorTrail | null = back(third);
        assert.ok(again !== null);
        assert.deepEqual([cursorOf(again), pageNumber(again)], [801, 2]);
        const first = back(again);
        assert.ok(first !== null);
        assert.deepEqual([cursorOf(first), pageNumber(first)], [null, 1]);
    });

    it('has no next page without a cursor, and forgets the pages ahead when it goes forward from a page behind', () => {
        assert.equal(forward(FIRST_PAGE, null), null);
        const third = forward(forward(FIRST_PAGE, 801) ?? FIRST_PAGE, 789);
        const second = back(third ?? FIRST_PAGE);
        const branched = forward(second ?? FIRST_PAGE, 700);
        assert.deepEqual(branched?.cursors, [null, 801, 700]);
    });
});

describe('the list as the page reads it', () => {
    it('knows whether any filter differs from the list as it opens', () => {
        assert.equal(filtersSet(DEFAULT_FILTERS), false);
        assert.equal(filtersSet({ ...DEFAULT_FILTERS, period: 'today' }), true);
        assert.equal(filtersSet({ ...DEFAULT_FILTERS, store: 2 }), true);
        assert.equal(filtersSet({ ...DEFAULT_FILTERS, method: 'gpc' }), true);
        assert.equal(filtersSet({ ...DEFAULT_FILTERS, test: true }), true);
        assert.equal(DEFAULT_FILTERS.test, false, 'test-mode records are left out as the page opens');
    });

    it('says what each method allowed', () => {
        assert.deepEqual(allowedOf(row(ID, 'accept_all', ['Preferences'])), { kind: 'everything' });
        assert.deepEqual(allowedOf(row(ID, 'custom', ['Preferences', 'Statistics'])), { kind: 'names', names: ['Preferences', 'Statistics'] });
        for (const method of ['custom', 'reject_all', 'gpc', 'withdraw'] as const) {
            assert.deepEqual(allowedOf(row(ID, method)), { kind: 'necessary' }, method);
        }
    });

    it('introduces a choice as chosen, a signal as applied and a withdrawal as withdrawn', () => {
        const words = (['accept_all', 'custom', 'reject_all', 'gpc', 'withdraw'] as const).map(whenKindOf);
        assert.deepEqual(words, ['chosen', 'chosen', 'chosen', 'applied', 'withdrawn']);
    });

    it('writes an offset from UTC in whole hours and minutes, and nothing at UTC itself', () => {
        assert.deepEqual([utcOffset(60), utcOffset(330), utcOffset(-300), utcOffset(-570), utcOffset(0)], ['+1', '+5:30', '−5', '−9:30', '']);
    });

    it('takes every row of a deleted history off the page and lowers the count by what was deleted', () => {
        const other = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
        const earlier = 'a3c1e5b7-2d4f-4a6b-8c9d-0e1f2a3b4c5d';
        const list: RecordList = { records: [row(other, 'custom'), row(ID, 'withdraw'), row(earlier, 'accept_all')], next: 801, total: 3, capped: false };
        const left = withoutHistory(list, new Set([id(ID), id(earlier)]), 5);
        assert.deepEqual(left.records.map((entry) => entry.consentId), [other]);
        assert.equal(left.total, 0, 'never below nothing');
        assert.equal(left.next, 801);
    });

    it('tells nothing recorded yet from nothing the filters match', () => {
        const none: RecordList = { records: [], next: null, total: 0, capped: false };
        assert.equal(listKindOf(none, DEFAULT_FILTERS), 'empty');
        assert.equal(listKindOf(none, { ...DEFAULT_FILTERS, method: 'withdraw' }), 'no-match');
        assert.equal(listKindOf({ ...none, records: [row(ID, 'withdraw')], total: 1 }, DEFAULT_FILTERS), 'rows');
    });

    it('words the address kept for the store view picked, falling back to every store view', () => {
        const notice: NoticeFacts = {
            retentionDays: 730,
            retentionPeriod: '24 months',
            address: { all: null, stores: new Map([[1, 'anonymised'], [2, 'nothing']]) },
            userAgent: true,
        };
        assert.equal(addressOf(notice, null), 'depends');
        assert.equal(addressOf(notice, 1), 'anonymised');
        assert.equal(addressOf(notice, 2), 'nothing');
        assert.equal(addressOf(notice, 9), 'depends', 'a store view not listed takes what every store view keeps');
        assert.equal(addressOf({ ...notice, address: { all: 'nothing', stores: new Map() } }, 3), 'nothing');
    });

    it('shows an export being prepared until it is ready, and a cancelled one not at all', () => {
        assert.deepEqual(
            [null, exportIn('queued'), exportIn('running'), exportIn('ready'), exportIn('failed'), exportIn('cancelled')].map(stripOf),
            ['none', 'preparing', 'preparing', 'ready', 'failed', 'none'],
        );
        assert.equal(isPreparing(exportIn('queued')), true);
        assert.equal(isPreparing(exportIn('ready')), false);
    });
});
