/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { partsOf, totalOf } from './change-strip.ts';

const changes = (added: number, edited: number, removed: number) => ({ revision: 4, added, edited, removed, since: null });

describe('what the change strip counts', () => {
    it('names each kind of change that has a tracker, added then edited then removed', () => {
        assert.deepEqual(partsOf(changes(2, 1, 0)), [{ kind: 'added', count: 2 }, { kind: 'edited', count: 1 }]);
        assert.deepEqual(partsOf(changes(0, 0, 3)), [{ kind: 'removed', count: 3 }]);
        assert.deepEqual(partsOf(changes(0, 0, 0)), []);
    });

    it('counts the trackers that changed', () => {
        assert.equal(totalOf(changes(2, 1, 1)), 4);
        assert.equal(totalOf(changes(0, 0, 0)), 0);
    });
});
