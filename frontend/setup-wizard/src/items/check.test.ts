/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { jsonObject, requireScopeId } from '@hryvinskyi/admin-setup-wizard';
import { fixture } from '../test/contract.ts';
import { createCheckItem } from './check.ts';

const item = createCheckItem();

describe('the storefront check item', () => {
    it('reads whether the admin may run the check and each store view\'s newest finished run, and is never pending', () => {
        const cell = item.read(jsonObject(fixture('items', 'check', 'state'), '$'), '$.state.items.check');
        const state = item.stateOf(cell);
        assert.equal(state.allowed, true);
        assert.deepEqual([...state.runs.keys()], ['store:1', 'store:2']);
        assert.equal(state.runs.get(requireScopeId('store:1')), null);
        assert.equal(state.runs.get(requireScopeId('store:2'))?.runId, 5);
        assert.equal(item.isPending(cell), false);
        assert.deepEqual(item.reviewRows(cell), []);
    });
});
