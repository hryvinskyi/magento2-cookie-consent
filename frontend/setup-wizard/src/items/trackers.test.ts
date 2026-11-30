/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { jsonObject, type ItemCell, type ItemTransport } from '@hryvinskyi/admin-setup-wizard';
import type { TrackerEdit } from '../domain/tracker-draft.ts';
import { fixture, withField } from '../test/contract.ts';
import { contractTranslator } from '../test/translator.ts';
import { createTrackersItem, readTrackersAnswer } from './trackers.ts';

const item = createTrackersItem(contractTranslator());
const slice = (): ItemCell => item.read(jsonObject(fixture('items', 'trackers', 'state'), '$'), '$.state.items.trackers');

function edited(cell: ItemCell, ...edits: readonly TrackerEdit[]): ItemCell {
    return edits.reduce((current, edit) => {
        const result = item.edit(current, edit);
        assert.ok(result.ok, `${edit.type} was refused: ${result.ok ? '' : result.error}`);
        return result.value;
    }, cell);
}

function transport(answer: unknown): ItemTransport & { readonly sent: unknown[] } {
    const sent: unknown[] = [];
    return {
        sent,
        post: async (endpoint, body) => {
            assert.equal(endpoint, 'save');
            sent.push(body);
            return answer;
        },
    };
}

const EDITS: readonly TrackerEdit[] = [
    { type: 'setCategory', id: 7, category: 'marketing' },
    { type: 'addKnown', key: 'cookie:_track_ses' },
    {
        type: 'classify',
        id: 32,
        category: 'statistics',
        purpose: 'Keeps the visitor in the same test group between visits.',
    },
    {
        type: 'classify',
        id: 31,
        category: 'support',
        purpose: 'Keeps a support chat open while the visitor moves between pages.',
        provider: 'Sample Chat',
        keptFor: 'Session',
    },
];

describe('the trackers item', () => {
    it('is saved in the normal order and reads the slice with nothing pending', () => {
        assert.equal(item.saveOrder, 'normal');
        assert.equal(item.isPending(slice()), false);
        assert.deepEqual(item.reviewRows(slice()), []);
        assert.equal(item.stateOf(slice()).stored.waitingTotal, 57);
    });

    it('sends the moves, the additions and the classifications as the endpoint takes them', async () => {
        const net = transport(fixture('items', 'trackers', 'save', 'answer'));
        await item.send(edited(slice(), ...EDITS), net, new AbortController().signal);
        assert.deepEqual(net.sent, [{
            declared: [{ id: 7, category: 'marketing' }],
            known: ['cookie:_track_ses'],
            classify: [
                {
                    id: 31,
                    category: 'support',
                    purpose: 'Keeps a support chat open while the visitor moves between pages.',
                    provider: 'Sample Chat',
                    keptFor: 'Session',
                },
                {
                    id: 32,
                    category: 'statistics',
                    purpose: 'Keeps the visitor in the same test group between visits.',
                    provider: 'Sample Tests',
                    keptFor: 'Until cleared',
                },
            ],
        }]);
    });

    it('words its review row: declared before and after, moves, and names still without a category', () => {
        const rows = item.reviewRows(edited(slice(), ...EDITS.slice(0, 3)));
        assert.deepEqual(rows.map((row) => [row.key, row.step, row.label, row.current, row.next]), [[
            'trackers',
            'trackers',
            'Trackers',
            '3 declared',
            '5 declared · 1 moved to another category · 1 without a category',
        ]]);
    });

    it('reports a classified name without a category or a purpose on the Trackers step', () => {
        const cell = edited(slice(), { type: 'classify', id: 31, category: '', purpose: '' });
        assert.deepEqual(item.issues(cell).map((issue) => [issue.step, issue.row, issue.message]), [
            ['trackers', 'trackers', 'Choose a category for chat_session.'],
            ['trackers', 'trackers', 'Write what chat_session is for.'],
        ]);
    });

    it('rebases on the answer and words the first refusal on its review row', async () => {
        const cell = edited(slice(), ...EDITS);
        const settle = await item.send(cell, transport(fixture('items', 'trackers', 'save', 'answer')), new AbortController().signal);
        const settled = settle(cell);
        assert.deepEqual([...settled.refused], [[
            'trackers',
            { reason: 'required_locked', message: 'form_key was not saved. A tracker the shop needs stays in its category.' },
        ]]);
        const state = item.stateOf(settled.cell);
        assert.deepEqual(state.stored.declared.map((tracker) => tracker.name), ['form_key', '_track_id', 'loyalty_tier', '_track_ses', 'ab_*']);
        assert.deepEqual([...state.classified.keys()], [31], 'the refused classification stays pending');
        assert.equal(item.isPending(settled.cell), true);
    });

    it('answers "already" for every row of a repeated save, leaving only the refused name pending', async () => {
        const cell = edited(slice(), ...EDITS);
        const settle = await item.send(cell, transport(fixture('items', 'trackers', 'repeat', 'answer')), new AbortController().signal);
        assert.deepEqual([...item.stateOf(settle(cell).cell).classified.keys()], [31]);
    });

    it('refuses an answer of the wrong shape, naming the path', () => {
        const broken = withField(fixture('items', 'trackers', 'save', 'answer'), ['outcomes', 'known', 0, 'outcome'], 'maybe');
        assert.throws(() => readTrackersAnswer(broken), /outcome/);
    });

    it('reads whether a declared tracker is kept as long as a choice lasts', () => {
        const state = withField(fixture('items', 'trackers', 'state'), ['declared', 0, 'followsLifetime'], true);
        const read = item.stateOf(item.read(jsonObject(state, '$'), '$'));
        assert.deepEqual(read.stored.declared.map((tracker) => tracker.followsLifetime), [true, false, false]);
    });
});
