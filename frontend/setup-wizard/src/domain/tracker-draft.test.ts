/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { readTrackersSlice } from '../items/trackers.ts';
import { fixture } from '../test/contract.ts';
import {
    editTrackers,
    followsSuggestion,
    isTrackersPending,
    prefill,
    rebaseTrackers,
    trackerChanges,
    trackerProblems,
    trackersFrom,
    trackersPerCategory,
    trackersReview,
    type TrackerEdit,
    type TrackersState,
} from './tracker-draft.ts';

const slice = () => readTrackersSlice(fixture('items', 'trackers', 'state'), '$');
const start = (): TrackersState => trackersFrom(slice());

function edited(state: TrackersState, ...edits: readonly TrackerEdit[]): TrackersState {
    return edits.reduce((current, edit) => {
        const result = editTrackers(current, edit);
        assert.ok(result.ok, `${edit.type} was refused: ${result.ok ? '' : result.error}`);
        return result.value;
    }, state);
}

const refusal = (state: TrackersState, edit: TrackerEdit): string | null => {
    const result = editTrackers(state, edit);
    return result.ok ? null : result.error;
};

describe('the trackers draft', () => {
    it('starts from the slice with nothing pending', () => {
        assert.equal(isTrackersPending(start()), false);
        assert.equal(trackersReview(start()), null);
        assert.deepEqual(trackerChanges(start()), { declared: [], known: [], classify: [] });
    });

    it('moves a declared tracker, and moving it back leaves nothing pending', () => {
        const moved = edited(start(), { type: 'setCategory', id: 7, category: 'marketing' });
        assert.deepEqual(trackerChanges(moved).declared, [{ id: 7, category: 'marketing' }]);
        const back = edited(moved, { type: 'setCategory', id: 7, category: 'statistics' });
        assert.equal(isTrackersPending(back), false);
    });

    it('keeps a locked tracker in its category', () => {
        assert.equal(refusal(start(), { type: 'setCategory', id: 1, category: 'statistics' }), 'locked');
        assert.equal(refusal(start(), { type: 'setCategory', id: 99, category: 'statistics' }), 'unknown_tracker');
    });

    it('adds known entries one by one or all at once, in the catalogue\'s order', () => {
        const one = edited(start(), { type: 'addKnown', key: 'cookie:_ads_click' });
        assert.deepEqual(trackerChanges(one).known, ['cookie:_ads_click']);
        const all = edited(one, { type: 'addAllKnown' });
        assert.deepEqual(trackerChanges(all).known, ['cookie:_track_ses', 'cookie:_ads_click']);
        assert.equal(refusal(start(), { type: 'addKnown', key: 'cookie:_gone' }), 'unknown_entry');
    });

    it('a suggestion pre-fills a waiting name without classifying it', () => {
        const waiting = slice().waiting;
        const suggested = waiting.find((item) => item.id === 32);
        const unknown = waiting.find((item) => item.id === 31);
        assert.ok(suggested !== undefined && unknown !== undefined);
        assert.deepEqual(prefill(suggested), {
            category: 'statistics',
            purpose: 'Keeps the visitor in the same test group between visits.',
            provider: 'Sample Tests',
            keptFor: 'Until cleared',
        });
        assert.deepEqual(prefill(unknown), { category: '', purpose: '', provider: '', keptFor: '' });
        assert.equal(isTrackersPending(start()), false);
    });

    it('classifies a waiting name, keeping its suggestion\'s provider and lifetime unless given', () => {
        const state = edited(start(), {
            type: 'classify',
            id: 32,
            category: 'statistics',
            purpose: 'Keeps the visitor in the same test group between visits.',
        });
        const [classification] = trackerChanges(state).classify;
        assert.deepEqual(classification, {
            id: 32,
            category: 'statistics',
            purpose: 'Keeps the visitor in the same test group between visits.',
            provider: 'Sample Tests',
            keptFor: 'Until cleared',
        });
        const waiting = state.stored.waiting.find((item) => item.id === 32);
        const held = state.classified.get(32);
        assert.ok(waiting !== undefined && held !== undefined);
        assert.equal(followsSuggestion(waiting, held), true);
        const changed = edited(state, { type: 'classify', id: 32, category: 'preferences', purpose: 'Another reason.' });
        const changedHeld = changed.classified.get(32);
        assert.ok(changedHeld !== undefined);
        assert.equal(followsSuggestion(waiting, changedHeld), false);
        assert.equal(isTrackersPending(edited(state, { type: 'unclassify', id: 32 })), false);
        assert.equal(refusal(start(), { type: 'classify', id: 7, category: 'statistics', purpose: 'x' }), 'not_waiting');
    });

    it('reports a classified name without a category or a purpose', () => {
        const state = edited(start(), { type: 'classify', id: 31, category: '', purpose: ' ' });
        assert.deepEqual(trackerProblems(state).map((problem) => [problem.kind, problem.waiting.name]), [
            ['category_missing', 'chat_session'],
            ['purpose_missing', 'chat_session'],
        ]);
    });

    it('sums the declaration up for the review', () => {
        const state = edited(
            start(),
            { type: 'setCategory', id: 7, category: 'marketing' },
            { type: 'addAllKnown' },
            { type: 'classify', id: 32, category: 'statistics', purpose: 'Groups.' },
        );
        assert.deepEqual(trackersReview(state), { before: 3, after: 6, moved: 1, withoutCategory: 1 });
    });

    it('counts the trackers each category will hold, moved and added ones under their new category', () => {
        const state = edited(
            start(),
            { type: 'setCategory', id: 7, category: 'marketing' },
            { type: 'addKnown', key: 'cookie:_ads_click' },
            { type: 'classify', id: 32, category: 'statistics', purpose: 'Groups.' },
        );
        assert.deepEqual([...trackersPerCategory(state)], [['necessary', 1], ['marketing', 2], ['preferences', 1], ['statistics', 1]]);
    });

    it('rebases on the stored slice, keeping only the edits that still apply and differ', () => {
        const current = edited(
            start(),
            { type: 'setCategory', id: 7, category: 'marketing' },
            { type: 'setCategory', id: 9, category: 'statistics' },
            { type: 'addKnown', key: 'cookie:_track_ses' },
            { type: 'classify', id: 32, category: 'statistics', purpose: 'Groups.' },
            { type: 'classify', id: 31, category: 'support', purpose: 'Keeps a chat open.' },
        );
        const stored = readTrackersSlice(fixture('items', 'trackers', 'save', 'answer'), '$');
        const rebased = rebaseTrackers(current, stored);
        assert.deepEqual([...rebased.moved], [[9, 'statistics']], 'the stored move is gone; the one not stored stays');
        assert.deepEqual(rebased.added, [], 'the added entry is declared now');
        assert.deepEqual([...rebased.classified.keys()], [31], 'the refused name still waits, with its classification');
        assert.equal(rebased.stored.waitingTotal, 56);
    });
});
