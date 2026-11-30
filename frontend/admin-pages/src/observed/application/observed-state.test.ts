/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How the Observed page's state moves, without a page: a name that leaves the list takes the drawer to the next row;
 * a refused declaration keeps the drawer open with its reason; a bulk declaration leaves only the refused rows ticked;
 * an answer of text help for a row the drawer left changes nothing; a new tab or filter starts the list over.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { parseCounts, parseObservedData, parseOutcome } from '../adapters/observed-data.ts';
import { contractPart, KNOWN_ID, observedData, OWN_ID, refused, SESSION_ID } from '../test/observed-fixtures.ts';
import { draftReady, initialObserved, reduceObserved, type ObservedState } from './observed-state.ts';

const start = (): ObservedState => initialObserved(parseObservedData(observedData(), '$'));
const counts = parseCounts(contractPart('counts'), '$');
const opened = (id: number): ObservedState => reduceObserved(start(), { type: 'rowOpened', id });

function drawerOf(state: ObservedState) {
    assert.equal(state.drawer.kind, 'open');
    if (state.drawer.kind !== 'open') {
        throw new Error('closed');
    }
    return state.drawer;
}

function rowsOf(state: ObservedState): readonly number[] {
    return state.listing.kind === 'loaded' ? state.listing.value.rows.map((row) => row.id) : [];
}

describe('the drawer', () => {
    it('opens on a listed row with its first draft, and not on one the list lacks', () => {
        assert.equal(drawerOf(opened(KNOWN_ID)).draft.category, 'statistics');
        assert.equal(draftReady(drawerOf(opened(KNOWN_ID))), true);
        assert.equal(draftReady(drawerOf(opened(OWN_ID))), false);
        assert.equal(reduceObserved(start(), { type: 'rowOpened', id: 404 }).drawer.kind, 'closed');
    });

    it('moves to the next row once the name is added, the counts and the message after it', () => {
        const writing = reduceObserved(opened(KNOWN_ID), { type: 'writeStarted', write: 'declare' });
        const after = reduceObserved(writing, { type: 'declared', outcome: parseOutcome(contractPart('outcome'), '$'), counts });
        assert.equal(drawerOf(after).id, SESSION_ID);
        assert.equal(rowsOf(after).includes(KNOWN_ID), false);
        assert.equal(after.writing, null);
        assert.equal(after.notice?.kind, 'added');
        assert.equal(after.listing.kind === 'loaded' ? after.listing.value.total : -1, 6);
    });

    it('stays open with the reason when the rules refuse', () => {
        const refusedOne = parseOutcome(refused({ id: KNOWN_ID }), '$');
        const after = reduceObserved(opened(KNOWN_ID), { type: 'declared', outcome: refusedOne, counts });
        assert.deepEqual(drawerOf(after).refusal, { kind: 'tracker', reason: 'pattern_taken' });
        assert.equal(rowsOf(after).includes(KNOWN_ID), true);
        assert.equal(after.notice, null);
    });

    it('forgets the reason and a failure once the draft is edited', () => {
        const refusedOne = parseOutcome(refused({ id: KNOWN_ID }), '$');
        const after = reduceObserved(opened(KNOWN_ID), { type: 'declared', outcome: refusedOne, counts });
        const edited = reduceObserved(after, { type: 'draftEdited', patch: { provider: 'Someone' } });
        assert.equal(drawerOf(edited).refusal, null);
        assert.equal(drawerOf(edited).draft.provider, 'Someone');
    });

    it('closes after the last row', () => {
        const last = reduceObserved(start(), { type: 'rowOpened', id: 17 });
        const after = reduceObserved(last, { type: 'ignoredOne', id: 17, counts });
        assert.equal(after.drawer.kind, 'closed');
    });

    it('takes no answer of text help for a row it left', () => {
        const asked = reduceObserved(opened(KNOWN_ID), { type: 'helpStarted' });
        const moved = reduceObserved(asked, { type: 'rowOpened', id: OWN_ID });
        const answer = { outcome: 'answered', text: 'Late.', category: 'marketing', reason: '' };
        const after = reduceObserved(moved, { type: 'helpAnswered', id: KNOWN_ID, answer });
        assert.equal(drawerOf(after).draft.purpose, '');
        assert.equal(drawerOf(after).help.kind, 'idle');
    });

    it('takes an answer for its row, with the category while none is chosen, until the purpose is edited', () => {
        const asked = reduceObserved(opened(OWN_ID), { type: 'helpStarted' });
        const answer = { outcome: 'answered', text: ' Remembers a banner. ', category: 'marketing', reason: '' };
        const after = reduceObserved(asked, { type: 'helpAnswered', id: OWN_ID, answer });
        assert.equal(drawerOf(after).draft.purpose, 'Remembers a banner.');
        assert.equal(drawerOf(after).draft.category, 'marketing');
        assert.equal(drawerOf(after).help.kind, 'applied');
        const edited = reduceObserved(after, { type: 'draftEdited', patch: { purpose: 'Mine.' } });
        assert.equal(drawerOf(edited).help.kind, 'idle');
    });
});

describe('a bulk declaration', () => {
    it('takes the added out and leaves only the refused ticked, with their reasons and the category', () => {
        const ticked = reduceObserved(start(), { type: 'selectionChanged', selection: new Set(['11', '12', '14']) });
        const chosen = reduceObserved(ticked, { type: 'bulkCategoryChosen', category: 'statistics' });
        const outcomes = [
            parseOutcome(contractPart('outcome'), '$'),
            parseOutcome(refused({ id: SESSION_ID }), '$'),
            parseOutcome(refused({ id: OWN_ID, result: 'gone' }), '$'),
        ];
        const after = reduceObserved(chosen, { type: 'declaredMany', outcomes, counts, category: 'statistics' });
        assert.deepEqual([...after.selection], ['12']);
        assert.deepEqual([...after.refusals.keys()], [SESSION_ID]);
        assert.equal(after.bulkCategory, 'statistics');
        assert.deepEqual(rowsOf(after), [SESSION_ID, 13, 15, 16, 17]);
        assert.deepEqual(after.notice, { kind: 'addedMany', added: 1, refused: 1, category: 'statistics' });
    });

    it('clears the category once nothing was refused', () => {
        const ticked = reduceObserved(start(), { type: 'bulkCategoryChosen', category: 'statistics' });
        const after = reduceObserved(ticked, {
            type: 'declaredMany',
            outcomes: [parseOutcome(contractPart('outcome'), '$')],
            counts,
            category: 'statistics',
        });
        assert.equal(after.bulkCategory, '');
        assert.equal(after.selection.size, 0);
    });
});

describe('the list', () => {
    it('starts over on a new tab, without the filter, the search, the selection or the drawer', () => {
        const filtered = reduceObserved(reduceObserved(opened(KNOWN_ID), { type: 'flaggedToggled' }), { type: 'searchTyped', text: 'exa' });
        const after = reduceObserved(filtered, { type: 'tabChanged', tab: 'declared' });
        assert.deepEqual([after.tab, after.flagged, after.search, after.listing.kind, after.drawer.kind], ['declared', false, '', 'loading', 'closed']);
    });

    it('closes the drawer when the list cannot be read', () => {
        const failed = reduceObserved(opened(KNOWN_ID), { type: 'listFailed', failure: { kind: 'network', reason: null } });
        assert.equal(failed.drawer.kind, 'closed');
        assert.equal(failed.listing.kind, 'failed');
    });

    it('waits for the confirmation before an undo, and forgets it when cancelled', () => {
        const asked = reduceObserved(start(), { type: 'undoAsked', tracker: 7 });
        assert.equal(asked.confirmingUndo, 7);
        assert.equal(reduceObserved(asked, { type: 'undoCancelled' }).confirmingUndo, null);
    });
});
