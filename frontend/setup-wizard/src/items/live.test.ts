/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { jsonObject, type ItemCell, type ItemTransport } from '@hryvinskyi/admin-setup-wizard';
import { finishedLive } from '../test/harness.tsx';
import { fixture } from '../test/contract.ts';
import { contractTranslator } from '../test/translator.ts';
import { createLiveItem } from './live.ts';

const item = createLiveItem(contractTranslator());
const read = (value: unknown): ItemCell => item.read(jsonObject(value, '$'), '$.state.items.live');
const fresh = (): ItemCell => read(fixture('items', 'live', 'state'));

function choose(cell: ItemCell, on: boolean, target = 'default'): ItemCell {
    const result = item.edit(cell, { type: 'choose', on, target });
    assert.ok(result.ok);
    return result.value;
}

function answering(answer: unknown): ItemTransport & { readonly sent: unknown[] } {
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

const rows = (cell: ItemCell): readonly (readonly string[])[] =>
    item.reviewRows(cell).map((row) => [row.key, row.step, row.label, row.current, row.next, row.scope ?? '']);

describe('the banner switch item', () => {
    it('is saved after everything else', () => {
        assert.equal(item.saveOrder, 'last');
    });

    it('on a shop whose setup is not finished, is pending as "Banner · Off → Stays off"', () => {
        assert.deepEqual(item.stateOf(fresh()), {
            stored: false,
            setupFinished: false,
            scopes: [
                { id: 'website:1', name: 'Main Website', own: false, value: false },
                { id: 'store:1', name: 'English', own: false, value: false },
                { id: 'store:2', name: 'Deutsch', own: false, value: false },
            ],
            target: 'default',
            on: false,
            finish: true,
        });
        assert.equal(item.isPending(fresh()), true);
        assert.deepEqual(rows(fresh()), [['live', 'banner', 'Banner', 'Off', 'Stays off', 'default']]);
    });

    it('on a finished setup, is pending only once the choice differs, as "Banner · Off → Shown to visitors"', () => {
        const finished = read(finishedLive());
        assert.equal(item.isPending(finished), false);
        assert.deepEqual(rows(finished), []);
        assert.deepEqual(rows(choose(finished, true)), [['live', 'banner', 'Banner', 'Off', 'Shown to visitors', 'default']]);
        assert.equal(item.isPending(choose(choose(finished, true), false)), false);
    });

    it('discarding its row leaves the stored choice and nothing to finish', () => {
        const discarded = item.discardRow(choose(fresh(), true), 'live');
        assert.equal(item.isPending(discarded), false);
        assert.equal(item.stateOf(discarded).on, false);
    });

    it('sends the choice and takes the stored switch from the answer, setup finished', async () => {
        const network = answering(fixture('items', 'live', 'switchOn', 'answer'));
        const sent = choose(fresh(), true);
        const settle = await item.send(sent, network, new AbortController().signal);
        assert.deepEqual(network.sent, [fixture('items', 'live', 'switchOn', 'body')]);
        const settled = settle(sent);
        assert.deepEqual(item.stateOf(settled.cell), {
            stored: true,
            setupFinished: true,
            scopes: [
                { id: 'website:1', name: 'Main Website', own: false, value: true },
                { id: 'store:1', name: 'English', own: false, value: true },
                { id: 'store:2', name: 'Deutsch', own: false, value: true },
            ],
            target: 'default',
            on: true,
            finish: false,
        });
        assert.equal(settled.refused.size, 0);
        assert.equal(item.isPending(settled.cell), false);
    });

    it('a first save that keeps the banner off finishes setup and leaves nothing pending', async () => {
        const network = answering(fixture('items', 'live', 'keepOff', 'answer'));
        const settle = await item.send(fresh(), network, new AbortController().signal);
        assert.deepEqual(network.sent, [fixture('items', 'live', 'keepOff', 'body')]);
        const settled = settle(fresh());
        assert.equal(item.stateOf(settled.cell).setupFinished, true);
        assert.equal(item.isPending(settled.cell), false);
    });

    it('a choice made while the save was out stays pending', async () => {
        const network = answering(fixture('items', 'live', 'keepOff', 'answer'));
        const settle = await item.send(fresh(), network, new AbortController().signal);
        const settled = settle(choose(fresh(), true));
        assert.equal(item.stateOf(settled.cell).on, true);
        assert.equal(item.isPending(settled.cell), true);
    });

    it('a refusal keeps the choice pending and puts the server\'s reason on the row', async () => {
        const network = answering(fixture('items', 'live', 'locked', 'answer'));
        const sent = choose(fresh(), true);
        const settled = (await item.send(sent, network, new AbortController().signal))(sent);
        assert.deepEqual([...settled.refused], [['live', {
            reason: 'locked',
            message: 'Locked in app/etc/env.php by your deployment configuration.',
        }]]);
        assert.equal(item.stateOf(settled.cell).on, true);
        assert.equal(item.isPending(settled.cell), true);
    });

    it('keeping the banner off for a store view sends that store view and is measured against what it reads', async () => {
        const onEverywhere = read(fixture('items', 'live', 'keepOffStoreView', 'state'));
        assert.equal(item.isPending(onEverywhere), false);
        const sent = choose(onEverywhere, false, 'store:2');
        assert.deepEqual(rows(sent), [['live', 'banner', 'Banner', 'Shown to visitors', 'Off', 'store:2']]);
        const network = answering(fixture('items', 'live', 'keepOffStoreView', 'answer'));
        const settled = (await item.send(sent, network, new AbortController().signal))(sent);
        assert.deepEqual(network.sent, [fixture('items', 'live', 'keepOffStoreView', 'body')]);
        const state = item.stateOf(settled.cell);
        assert.equal(state.target, 'store:2');
        assert.equal(state.stored, true, 'the default scope stays on');
        assert.deepEqual(
            state.scopes.map((scope) => [scope.id, scope.value]),
            [['website:1', true], ['store:1', true], ['store:2', false]],
            'its website and its sibling stay on',
        );
        assert.equal(item.isPending(settled.cell), false);
    });

    it('refuses an answer of the wrong shape', async () => {
        const network = answering({ stored: true, setupFinished: true, scopes: [], outcome: 'maybe' });
        await assert.rejects(item.send(choose(fresh(), true), network, new AbortController().signal), /outcome/);
    });
});
