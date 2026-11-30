/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { jsonObject, type ItemCell, type ItemTransport } from '@hryvinskyi/admin-setup-wizard';
import { ownRef, type BlockingEdit } from '../domain/blocking-draft.ts';
import { fixture } from '../test/contract.ts';
import { contractTranslator } from '../test/translator.ts';
import { createBlockingItem } from './blocking.ts';

const item = createBlockingItem(contractTranslator());
const read = (state: unknown): ItemCell => item.read(jsonObject(state, '$'), '$.state.items.blocking');
const slice = (): ItemCell => read(fixture('items', 'blocking', 'state'));

function edited(cell: ItemCell, ...edits: readonly BlockingEdit[]): ItemCell {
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

const SUGGESTED = {
    title: 'Sample Analytics',
    kind: 'script' as const,
    address: 'tags.example.com/analytics.js',
    category: 'statistics',
    suggestion: {
        key: 'provider:sample analytics',
        title: 'Sample Analytics',
        kind: 'script',
        category: 'statistics',
        provider: 'Sample Analytics',
        reason: 'known_tracker',
    },
};

const EDITS: readonly BlockingEdit[] = [
    { type: 'toggle', rule: ownRef(3) },
    { type: 'add', draft: SUGGESTED },
    { type: 'add', draft: { title: 'Sample Ads', kind: 'script', address: '', category: 'marketing' } },
];

describe('the blocking item', () => {
    it('is saved in the normal order and reads the slice with nothing pending', () => {
        assert.equal(item.saveOrder, 'normal');
        assert.equal(item.isPending(slice()), false);
        assert.deepEqual(item.reviewRows(slice()), []);
    });

    it('sends the changed own rules whole and the new ones by key, with the provider of a suggestion', async () => {
        const net = transport(fixture('items', 'blocking', 'save', 'answer'));
        await item.send(edited(slice(), ...EDITS), net, new AbortController().signal);
        const sent = fixture('items', 'blocking', 'save', 'body', 'rules');
        assert.ok(Array.isArray(sent));
        assert.deepEqual(net.sent, [{ rules: [sent[0], sent[2], sent[3]] }], 'the fixture\'s rules but the one left as it is');
    });

    it('words its review row over the own rules', () => {
        assert.deepEqual(item.reviewRows(edited(slice(), ...EDITS)).map((row) => [row.key, row.step, row.label, row.current, row.next]), [
            ['rules', 'blocking', 'Blocking rules', '1 on · 1 off', '2 on · 2 off'],
        ]);
        const none = read({ own: [], suggested: [] });
        const added = edited(
            none,
            { type: 'add', draft: { title: 'A', kind: 'script', address: 'a.example/a.js', category: 'marketing' } },
            { type: 'add', draft: { title: 'B', kind: 'embed', address: 'b.example/embed', category: 'marketing' } },
            { type: 'toggle', rule: 'new:embed:b.example/embed' },
        );
        assert.deepEqual(item.reviewRows(added).map((row) => [row.current, row.next]), [['None', '1 on · 1 off']]);
    });

    it('reports a new rule without an address on the Blocking step', () => {
        assert.deepEqual(item.issues(edited(slice(), ...EDITS)).map((issue) => [issue.step, issue.row, issue.message]), [
            ['blocking', 'rules', 'Enter part of the address the script or embed is loaded from.'],
        ]);
    });

    it('rebases on the answer and words the refusal on its review row', async () => {
        const cell = edited(slice(), ...EDITS);
        const settle = await item.send(cell, transport(fixture('items', 'blocking', 'save', 'answer')), new AbortController().signal);
        const settled = settle(cell);
        assert.deepEqual([...settled.refused], [[
            'rules',
            { reason: 'patterns_empty', message: 'Sample Ads was not saved. Enter part of the address the script or embed is loaded from.' },
        ]]);
        const state = item.stateOf(settled.cell);
        assert.deepEqual(state.stored.own.map((rule) => [rule.id, rule.active, rule.origin]), [
            [3, false, 'hand'],
            [4, false, 'observed'],
            [5, true, 'setup'],
        ]);
        assert.deepEqual(state.added.map((rule) => rule.key), ['script:']);
    });

    it('a repeated save creates nothing twice: the rule it stored answers "already" with its id', async () => {
        const cell = edited(slice(), ...EDITS);
        const settle = await item.send(cell, transport(fixture('items', 'blocking', 'repeat', 'answer')), new AbortController().signal);
        const state = item.stateOf(settle(cell).cell);
        assert.deepEqual(state.own.map((rule) => rule.id), [3, 4, 5]);
        assert.deepEqual(state.added.map((rule) => rule.key), ['script:']);
    });
});
