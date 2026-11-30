/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import type { Choices, Split, Status } from './model.ts';
import {
    barLabels,
    basisLine,
    basisWords,
    choicesBody,
    granularityOf,
    partsOf,
    showsStoreTable,
    statusNote,
    storeRows,
    storeViewOf,
} from './overview-view.ts';

const split = (fields: Partial<Split> = {}): Split => ({
    total: 100,
    acceptAll: 50,
    custom: 10,
    rejectAll: 30,
    noChoice: 10,
    acceptAllShare: 50,
    customShare: 10,
    rejectAllShare: 30,
    noChoiceShare: 10,
    privacySignal: 5,
    privacySignalShare: 5,
    hasNumbers: true,
    ...fields,
});

const choices = (fields: Partial<Choices> = {}): Choices => ({
    days: 7,
    from: '2026-11-08',
    to: '2026-11-14',
    storeId: null,
    basis: 'visits',
    countingSince: null,
    hasNumbers: true,
    split: split(),
    categoryBase: 90,
    categories: [],
    buckets: [],
    stores: [{ storeId: 2, split: split() }, { storeId: 9, split: split() }],
    ...fields,
});

const status = (fields: Partial<Status> = {}): Status => ({
    live: true,
    liveStoreViews: 3,
    switchedOnAt: 1_000,
    setUp: true,
    setupFinishedAt: 900,
    revision: 4,
    revisionSince: null,
    facts: [],
    ...fields,
});

describe('the Overview\'s own arithmetic', () => {
    it('shows "No choice" only when visits were counted, with the server\'s counts and shares', () => {
        assert.deepEqual(partsOf(split(), 'visits').map((part) => [part.part, part.value, part.share]), [
            ['acceptAll', 50, 50],
            ['custom', 10, 10],
            ['rejectAll', 30, 30],
            ['noChoice', 10, 10],
        ]);
        assert.deepEqual(partsOf(split(), 'decisions').map((part) => part.part), ['acceptAll', 'custom', 'rejectAll']);
    });

    it('words each basis its own way', () => {
        assert.equal(basisWords('visits').subtitle, 'overview.choices.asked');
        assert.equal(basisWords('decisions').subtitle, 'overview.choices.decided');
        assert.equal(basisWords('visits').tableOf, 'overview.table.ofVisits');
        assert.equal(basisWords('decisions').tableOf, 'overview.table.ofDecisions');
    });

    it('says what decisions are counted against when visits were not counted throughout', () => {
        assert.deepEqual(basisLine(choices()), { kind: 'none' });
        assert.deepEqual(basisLine(choices({ basis: 'decisions' })), { kind: 'notCounted' });
        assert.deepEqual(basisLine(choices({ basis: 'decisions', countingSince: 77 })), { kind: 'countedSince', at: 77 });
    });

    it('labels every bar over 7 days, every fifth over 30 and every second week over 90, today\'s always', () => {
        assert.deepEqual(barLabels(7, 7), Array.from({ length: 7 }, () => 'weekday'));
        const month = barLabels(30, 30);
        assert.equal(month.filter((label) => label === 'dayMonth').length, 6);
        assert.equal(month[29], 'dayMonth');
        assert.equal(month[28], 'blank');
        assert.equal(month[24], 'dayMonth');
        assert.deepEqual(barLabels(90, 4), ['blank', 'dayMonth', 'blank', 'dayMonth']);
        assert.equal(granularityOf(90), 'week');
        assert.equal(granularityOf(30), 'day');
    });

    it('shows numbers when there are some, else why there are none', () => {
        assert.deepEqual(choicesBody(status(), choices()), { kind: 'numbers' });
        assert.deepEqual(choicesBody(status(), choices({ hasNumbers: false })), { kind: 'collecting' });
        assert.deepEqual(choicesBody(status({ live: false, switchedOnAt: null }), choices({ hasNumbers: false })), { kind: 'none' });
    });

    it('words the status line from what is known', () => {
        const never = (): boolean => false;
        assert.deepEqual(statusNote(status(), never), [{ kind: 'asked', count: 3 }, { kind: 'switchedOn', at: 1_000 }]);
        assert.deepEqual(statusNote(status(), () => true), [
            { kind: 'switchedOnToday', at: 1_000 },
            { kind: 'asked', count: 3 },
        ]);
        assert.deepEqual(statusNote(status({ switchedOnAt: null }), never), [{ kind: 'asked', count: 3 }]);
        const off = status({ live: false, liveStoreViews: 0, switchedOnAt: null });
        assert.deepEqual(statusNote(off, never), [{ kind: 'notAsked' }, { kind: 'setupFinished', at: 900 }]);
        assert.deepEqual(statusNote({ ...off, setupFinishedAt: null }, never), [{ kind: 'notAsked' }]);
    });

    it('joins each row with its store view, an unknown one included, and shows the table for every store view only', () => {
        const stores = [{ id: 2, name: 'Deutsch', website: 'Main Website', locale: 'de_DE' }];
        assert.deepEqual(storeRows(choices(), stores).map((row) => [row.storeId, row.view?.name ?? null]), [
            [2, 'Deutsch'],
            [9, null],
        ]);
        assert.equal(showsStoreTable(choices()), true);
        assert.equal(showsStoreTable(choices({ storeId: 2 })), false);
        assert.equal(showsStoreTable(choices({ hasNumbers: false })), false);
        assert.equal(storeViewOf(2, stores)?.name, 'Deutsch');
        assert.equal(storeViewOf(null, stores), null);
        assert.equal(storeViewOf(5, stores), null);
    });
});
