/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isRequestError, jsonObject, RequestError, type ItemCell, type ItemTransport } from '@hryvinskyi/admin-setup-wizard';
import { fixture } from '../test/contract.ts';
import { contractTranslator } from '../test/translator.ts';
import { createRevisionItem } from './revision.ts';

const item = createRevisionItem(contractTranslator());
const slice = (): ItemCell => item.read(jsonObject(fixture('items', 'revision', 'state'), '$'), '$.state.items.revision');

function raised(): ItemCell {
    const result = item.edit(slice(), 'raise');
    assert.ok(result.ok);
    return result.value;
}

function answering(...answers: readonly (unknown | Error)[]): ItemTransport & { readonly sent: unknown[] } {
    const sent: unknown[] = [];
    const queue = [...answers];
    return {
        sent,
        post: async (endpoint, body) => {
            assert.equal(endpoint, 'save');
            sent.push(body);
            const answer = queue.shift();
            if (answer instanceof Error) {
                throw answer;
            }
            return answer;
        },
    };
}

describe('the revision item', () => {
    it('reads the revision and since when, with nothing asked', () => {
        assert.deepEqual(item.stateOf(slice()), { current: 4, since: '2026-09-02T08:15:00Z', raise: false });
        assert.equal(item.isPending(slice()), false);
    });

    it('asking everyone again is one pending row, and undo takes it back', () => {
        assert.deepEqual(item.reviewRows(raised()).map((row) => [row.key, row.step, row.label, row.current, row.next, row.scope]), [
            ['revision', 'rules', 'Revision', '4', '5 · every visitor is asked again', 'default'],
        ]);
        const undone = item.edit(raised(), 'undo');
        assert.ok(undone.ok);
        assert.equal(item.isPending(undone.value), false);
        assert.equal(item.isPending(item.discardRow(raised(), 'revision')), false);
    });

    it('sends the revision it saw and takes the answer as its state', async () => {
        const network = answering(fixture('items', 'revision', 'save', 'answer'));
        const settle = await item.send(raised(), network, new AbortController().signal);
        assert.deepEqual(network.sent, [fixture('items', 'revision', 'save', 'body')]);
        const settled = settle(raised());
        assert.deepEqual(item.stateOf(settled.cell), { current: 5, since: '2026-11-14T10:00:00Z', raise: false });
        assert.equal(settled.refused.size, 0);
    });

    it('sends the same body again after a timeout, and a repeat that raised nothing still settles', async () => {
        const network = answering(new RequestError('timeout'), fixture('items', 'revision', 'repeat', 'answer'));
        await assert.rejects(item.send(raised(), network, new AbortController().signal), (error) => isRequestError(error));
        const settle = await item.send(raised(), network, new AbortController().signal);
        assert.deepEqual(network.sent, [{ seen: 4 }, fixture('items', 'revision', 'repeat', 'body')]);
        assert.deepEqual(item.stateOf(settle(raised()).cell), { current: 5, since: '2026-11-14T10:00:00Z', raise: false });
    });
});
