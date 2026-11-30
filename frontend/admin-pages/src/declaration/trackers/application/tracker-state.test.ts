/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { RequestError, failureOf } from '@hryvinskyi/admin-ui';
import { listingOf, rawTrackers, written } from '../../../test/tracker-fixtures.ts';
import type { HelpAnswer } from '../domain/tracker-model.ts';
import {
    initialTrackers,
    reduceTrackers,
    trackersReducer,
    type OpenDrawer,
    type TrackersEvent,
    type TrackersState,
} from './tracker-state.ts';

const listing = listingOf(rawTrackers());
const start = { scope: 0, filter: 'all', tracker: null } as const;
const loaded = (state: TrackersState = initialTrackers(start)): TrackersState =>
    reduceTrackers(state, { type: 'listingLoaded', listing });
const idOf = (pattern: string): number => {
    const row = listing.trackers.find((candidate) => candidate.pattern === pattern);
    if (row === undefined) {
        throw new Error(pattern);
    }
    return row.id;
};
const opened = (pattern: string, state: TrackersState = loaded()): TrackersState =>
    reduceTrackers(state, { type: 'drawerOpened', id: idOf(pattern) });
const drawerOf = (state: TrackersState): OpenDrawer => {
    if (state.drawer.kind !== 'open') {
        throw new Error('The drawer is closed.');
    }
    return state.drawer;
};
const answer = (fields: Partial<HelpAnswer>): HelpAnswer => ({
    outcome: 'answered',
    text: '',
    category: '',
    provider: '',
    providerUrl: '',
    retention: '',
    reason: '',
    ...fields,
});

describe('the Trackers state', () => {
    it('starts loading on the chip and the tracker an address asked for', () => {
        const state = initialTrackers({ scope: 0, filter: 'changed', tracker: 7 });

        assert.equal(state.listing.kind, 'loading');
        assert.equal(state.filter, 'changed');
        assert.equal(state.opening, 7);
        assert.equal(state.drawer.kind, 'closed');
    });

    it('opens the tracker an address asked for once the list is in, and only once', () => {
        const first = reduceTrackers(initialTrackers({ ...start, tracker: idOf('_ga') }), { type: 'listingLoaded', listing });

        assert.equal(drawerOf(first).draft.pattern, '_ga');
        assert.equal(first.opening, null);
        const closed = reduceTrackers(first, { type: 'drawerClosed' });
        assert.equal(reduceTrackers(closed, { type: 'listingLoaded', listing }).drawer.kind, 'closed');
    });

    it('leaves the page as it stands when the tracker an address asked for is gone', () => {
        const state = reduceTrackers(initialTrackers({ ...start, tracker: 999 }), { type: 'listingLoaded', listing });

        assert.equal(state.drawer.kind, 'closed');
        assert.equal(state.opening, null);
    });

    it('reads a new scope afresh and closes the drawer', () => {
        const state = reduceTrackers(opened('_ga'), { type: 'scopeSet', scope: 2 });

        assert.equal(state.scope, 2);
        assert.equal(state.listing.kind, 'loading');
        assert.equal(state.drawer.kind, 'closed');
    });

    it('presses a chip, and takes it back when it is pressed again', () => {
        const pressed = reduceTrackers(loaded(), { type: 'filterChosen', filter: 'text' });

        assert.equal(pressed.filter, 'text');
        assert.equal(reduceTrackers(pressed, { type: 'filterChosen', filter: 'text' }).filter, 'all');
        assert.equal(reduceTrackers(pressed, { type: 'filterChosen', filter: 'changed' }).filter, 'changed');
    });

    it('shows exactly one chip with the search emptied, and clears both', () => {
        const typed = reduceTrackers(loaded(), { type: 'queryTyped', query: 'google' });

        assert.deepEqual(
            [reduceTrackers(typed, { type: 'filterShown', filter: 'changed' }).filter, reduceTrackers(typed, { type: 'filterShown', filter: 'changed' }).query],
            ['changed', ''],
        );
        const cleared = reduceTrackers(reduceTrackers(typed, { type: 'filterChosen', filter: 'text' }), { type: 'viewCleared' });
        assert.deepEqual([cleared.filter, cleared.query], ['all', '']);
    });

    it('folds a group and opens it again', () => {
        const folded = reduceTrackers(loaded(), { type: 'groupToggled', code: 'marketing' });

        assert.deepEqual(folded.folded, ['marketing']);
        assert.deepEqual(reduceTrackers(folded, { type: 'groupToggled', code: 'marketing' }).folded, []);
    });
});

describe('the drawer', () => {
    it('opens on a tracker\'s draft or on an empty one, and says nothing of a tracker that is not listed', () => {
        assert.equal(drawerOf(opened('_ga')).draft.id, idOf('_ga'));
        assert.equal(drawerOf(reduceTrackers(loaded(), { type: 'addOpened' })).draft.id, null);
        assert.equal(reduceTrackers(loaded(), { type: 'drawerOpened', id: 999 }).drawer.kind, 'closed');
    });

    it('takes what is typed, and forgets the server\'s refusal of what it replaces', () => {
        const refused = reduceTrackers(opened('_ga'), {
            type: 'written',
            answer: written(rawTrackers(), { refused: { reason: 'pattern_taken', patternReason: null } }),
            intent: { kind: 'edit', pattern: '_ga' },
        });
        assert.equal(drawerOf(refused).refusal?.reason, 'pattern_taken');

        const typed = reduceTrackers(refused, { type: 'draftChanged', change: { pattern: '_ga2' } });

        assert.equal(drawerOf(typed).draft.pattern, '_ga2');
        assert.equal(drawerOf(typed).refusal, null);
    });

    it('marks what is wrong with the draft when a save is tried', () => {
        assert.equal(drawerOf(reduceTrackers(loaded(), { type: 'addOpened' })).tried, false);
        assert.equal(drawerOf(reduceTrackers(reduceTrackers(loaded(), { type: 'addOpened' }), { type: 'saveTried' })).tried, true);
    });

    it('waits for the confirmation of a removal, and keeps the tracker when asked to', () => {
        const asked = reduceTrackers(opened('_ga'), { type: 'removalAsked' });

        assert.equal(drawerOf(asked).confirmingRemoval, true);
        assert.equal(drawerOf(reduceTrackers(asked, { type: 'removalKept' })).confirmingRemoval, false);
    });

    it('does nothing to a drawer that is closed', () => {
        const state = loaded();

        for (const event of [
            { type: 'draftChanged', change: { pattern: 'x' } },
            { type: 'saveTried' },
            { type: 'removalAsked' },
            { type: 'helpStarted', action: 'suggest' },
            { type: 'helpDiscarded' },
        ] as const satisfies readonly TrackersEvent[]) {
            assert.equal(trackersReducer(state, event), state);
        }
    });
});

describe('a write', () => {
    const intent = { kind: 'edit', pattern: '_ga' } as const;

    it('closes the drawer on what it stored, takes the scope\'s list after it and says what it came to', () => {
        const state = reduceTrackers(
            reduceTrackers(opened('_ga'), { type: 'writeStarted' }),
            { type: 'written', answer: written(rawTrackers().slice(0, 3), { id: 10 }), intent },
        );

        assert.equal(state.busy, false);
        assert.equal(state.drawer.kind, 'closed');
        assert.deepEqual(state.outcome, { kind: 'saved', pattern: '_ga' });
        assert.equal(state.listing.kind === 'loaded' && state.listing.value.trackers.length, 3);
    });

    it('says what each kind of write came to', () => {
        const done = (kind: 'add' | 'edit' | 'remove') =>
            reduceTrackers(opened('_ga'), { type: 'written', answer: written(rawTrackers()), intent: { kind, pattern: '_ga' } }).outcome?.kind;

        assert.deepEqual([done('add'), done('edit'), done('remove')], ['added', 'saved', 'removed']);
    });

    it('keeps the drawer open on the draft with the refusal and marks the draft', () => {
        const state = reduceTrackers(opened('_ga'), {
            type: 'written',
            answer: written(rawTrackers(), { refused: { reason: 'kind_changed', patternReason: null } }),
            intent,
        });

        assert.equal(drawerOf(state).refusal?.reason, 'kind_changed');
        assert.equal(drawerOf(state).tried, true);
        assert.equal(drawerOf(state).draft.pattern, '_ga');
        assert.equal(state.outcome, null);
    });

    it('says a write failed, with the failure', () => {
        const failure = failureOf(new RequestError('network'));
        const state = reduceTrackers(reduceTrackers(opened('_ga'), { type: 'writeStarted' }), { type: 'writeFailed', failure });

        assert.equal(state.busy, false);
        assert.deepEqual(state.outcome, { kind: 'writeFailed', failure });
        assert.equal(state.drawer.kind, 'open', 'what was typed stays for another try');
    });
});

describe('text help in the drawer', () => {
    const draftOfStatistics = (): TrackersState => reduceTrackers(opened('_uetmsclkid'), { type: 'draftChanged', change: { provider: 'Microsoft' } });

    it('fills the purpose, and the other fields only where they are empty', () => {
        const state = reduceTrackers(draftOfStatistics(), {
            type: 'helpAnswered',
            action: 'suggest',
            answer: answer({ text: 'Links ad clicks.', category: 'statistics', provider: 'Other', providerUrl: 'https://microsoft.example/privacy', retention: '90 days' }),
        });

        const draft = drawerOf(state).draft;
        assert.equal(draft.purpose, 'Links ad clicks.');
        assert.equal(draft.category, 'marketing', 'a category already chosen is left');
        assert.equal(draft.provider, 'Microsoft', 'a provider already typed is left');
        assert.equal(draft.providerUrl, 'https://microsoft.example/privacy');
        assert.equal(draft.retention, '90 days', 'what was there is left');
        assert.equal(drawerOf(state).help.kind, 'applied');
    });

    it('fills an empty category, and a draft that has none yet', () => {
        const state = reduceTrackers(reduceTrackers(loaded(), { type: 'addOpened' }), {
            type: 'helpAnswered',
            action: 'suggest',
            answer: answer({ text: 'Counts.', category: 'statistics' }),
        });

        assert.equal(drawerOf(state).draft.category, 'statistics');
    });

    it('puts the fields back on discard, and ends the mark when the purpose is edited', () => {
        const applied = reduceTrackers(reduceTrackers(loaded(), { type: 'addOpened' }), {
            type: 'helpAnswered',
            action: 'suggest',
            answer: answer({ text: 'Counts.', category: 'statistics', retention: '1 year' }),
        });

        const discarded = reduceTrackers(applied, { type: 'helpDiscarded' });
        assert.deepEqual(
            [drawerOf(discarded).draft.purpose, drawerOf(discarded).draft.category, drawerOf(discarded).draft.retention, drawerOf(discarded).help.kind],
            ['', '', '', 'idle'],
        );

        const other = reduceTrackers(applied, { type: 'draftChanged', change: { provider: 'Acme' } });
        assert.equal(drawerOf(other).help.kind, 'applied', 'another field does not end it');
        const edited = reduceTrackers(applied, { type: 'draftChanged', change: { purpose: 'Counts, edited.' } });
        assert.equal(drawerOf(edited).help.kind, 'idle');
        assert.equal(drawerOf(edited).draft.category, 'statistics', 'what else was filled stays');
    });

    it('keeps the reason of an answer without a text, and the failure of a request', () => {
        const paused = reduceTrackers(loaded(), { type: 'addOpened' });
        const unanswered = reduceTrackers(paused, { type: 'helpAnswered', action: 'suggest', answer: answer({ outcome: 'paused', reason: 'Limit reached.' }) });
        assert.deepEqual(drawerOf(unanswered).help, { kind: 'unanswered', outcome: 'paused', reason: 'Limit reached.' });
        assert.equal(drawerOf(unanswered).draft.purpose, '');

        const empty = reduceTrackers(paused, { type: 'helpAnswered', action: 'suggest', answer: answer({ text: '' }) });
        assert.equal(drawerOf(empty).help.kind, 'unanswered', 'an answer with no text is no answer');

        const failure = failureOf(new RequestError('timeout'));
        assert.deepEqual(drawerOf(reduceTrackers(paused, { type: 'helpFailed', failure })).help, { kind: 'failed', failure });
    });
});

describe('asking every visitor again', () => {
    it('waits for its confirmation, then runs, then says what it came to', () => {
        const asked = reduceTrackers(loaded(), { type: 'raiseAsked' });
        assert.equal(asked.raise, 'confirming');
        assert.equal(reduceTrackers(asked, { type: 'raiseCancelled' }).raise, 'idle');

        const running = reduceTrackers(asked, { type: 'raiseStarted' });
        assert.equal(running.raise, 'raising');
        const done = reduceTrackers(running, { type: 'raiseDone', revision: 5 });
        assert.equal(done.raise, 'idle');
        assert.deepEqual(done.outcome, { kind: 'raised', revision: 5 });
        assert.equal(reduceTrackers(done, { type: 'outcomeDismissed' }).outcome, null);
    });

    it('says it failed, with the failure', () => {
        const failure = failureOf(new RequestError('network'));
        const state = reduceTrackers(reduceTrackers(loaded(), { type: 'raiseStarted' }), { type: 'raiseFailed', failure });

        assert.equal(state.raise, 'idle');
        assert.deepEqual(state.outcome, { kind: 'raiseFailed', failure });
    });
});
