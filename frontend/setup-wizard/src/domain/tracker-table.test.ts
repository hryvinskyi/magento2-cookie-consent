/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { readTrackersSlice } from '../items/trackers.ts';
import { fixture } from '../test/contract.ts';
import { editTrackers, trackersFrom, type TrackerEdit, type TrackersState } from './tracker-draft.ts';
import { chipCounts, effectiveFilter, filterRows, needsCategory, trackerRows } from './tracker-table.ts';

const start = (): TrackersState => trackersFrom(readTrackersSlice(fixture('items', 'trackers', 'state'), '$'));

function edited(state: TrackersState, edit: TrackerEdit): TrackersState {
    const result = editTrackers(state, edit);
    assert.ok(result.ok);
    return result.value;
}

const CODES = ['necessary', 'preferences', 'statistics', 'marketing'];

describe('the trackers table', () => {
    it('lists the declared trackers, then the known ones, then the waiting names', () => {
        assert.deepEqual(trackerRows(start()).map((row) => [row.kind, row.name, row.category]), [
            ['declared', 'form_key', 'necessary'],
            ['declared', '_track_id', 'statistics'],
            ['declared', 'loyalty_tier', 'preferences'],
            ['known', '_track_ses', 'statistics'],
            ['known', '_ads_click', 'marketing'],
            ['waiting', 'chat_session', ''],
            ['waiting', 'ab_bucket', ''],
        ]);
    });

    it('a waiting name shows its suggestion yet needs a category until it is classified', () => {
        const row = trackerRows(start()).find((item) => item.name === 'ab_bucket');
        assert.ok(row !== undefined && row.kind === 'waiting');
        assert.equal(row.shown.category, 'statistics');
        assert.equal(needsCategory(row), true);
        const classified = trackerRows(edited(start(), { type: 'classify', id: 32, category: 'statistics', purpose: 'Groups.' }))
            .find((item) => item.name === 'ab_bucket');
        assert.ok(classified !== undefined);
        assert.equal(needsCategory(classified), false);
    });

    it('counts every chip: all rows, the rows that need a category, and each category\'s', () => {
        const counts = chipCounts(trackerRows(start()), CODES);
        assert.equal(counts.all, 7);
        assert.equal(counts.needs, 2);
        assert.deepEqual([...counts.categories], [['necessary', 1], ['preferences', 1], ['statistics', 2], ['marketing', 1]]);
    });

    it('"Needs a category" lists only the rows that need one, and every row once none does', () => {
        const rows = trackerRows(start());
        assert.deepEqual(filterRows(rows, { kind: 'needs' }).map((row) => row.name), ['chat_session', 'ab_bucket']);
        assert.deepEqual(filterRows(rows, { kind: 'category', code: 'statistics' }).map((row) => row.name), ['_track_id', '_track_ses']);
        const done = edited(
            edited(start(), { type: 'classify', id: 32, category: 'statistics', purpose: 'Groups.' }),
            { type: 'classify', id: 31, category: 'preferences', purpose: 'Chat.' },
        );
        assert.deepEqual(effectiveFilter({ kind: 'needs' }, done), { kind: 'all' });
        assert.deepEqual(effectiveFilter({ kind: 'needs' }, start()), { kind: 'needs' });
    });

    it('a known tracker added stays in the catalogue\'s category and says it is added', () => {
        const row = trackerRows(edited(start(), { type: 'addAllKnown' })).find((item) => item.name === '_ads_click');
        assert.ok(row !== undefined && row.kind === 'known');
        assert.equal(row.added, true);
        assert.equal(row.category, 'marketing');
    });
});
