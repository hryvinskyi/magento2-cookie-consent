/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { canMove, inOrder, moved, orderOf } from './category-order.ts';

const rows = [
    { code: 'necessary', essential: true },
    { code: 'preferences', essential: false },
    { code: 'statistics', essential: false },
    { code: 'marketing', essential: false },
];

describe('where a category may move', () => {
    it('the essential category never moves and the one under it cannot go up', () => {
        assert.equal(canMove(rows, 0, -1), false);
        assert.equal(canMove(rows, 0, 1), false);
        assert.equal(canMove(rows, 1, -1), false);
        assert.equal(canMove(rows, 1, 1), true);
    });

    it('a category in the middle moves both ways, the last one only up', () => {
        assert.equal(canMove(rows, 2, -1), true);
        assert.equal(canMove(rows, 2, 1), true);
        assert.equal(canMove(rows, 3, -1), true);
        assert.equal(canMove(rows, 3, 1), false);
    });

    it('moving swaps the category with its neighbour', () => {
        assert.deepEqual(orderOf(moved(rows, 'marketing', -1)), ['necessary', 'preferences', 'marketing', 'statistics']);
        assert.deepEqual(orderOf(moved(rows, 'preferences', 1)), ['necessary', 'statistics', 'preferences', 'marketing']);
    });

    it('a move that is not allowed, or of a code not listed, gives back the same list', () => {
        assert.equal(moved(rows, 'preferences', -1), rows);
        assert.equal(moved(rows, 'necessary', 1), rows);
        assert.equal(moved(rows, 'marketing', 1), rows);
        assert.equal(moved(rows, 'nothing', 1), rows);
    });

    it('a list is put back in a saved order; a category the order does not name stays after the others', () => {
        const shuffled = moved(moved(rows, 'marketing', -1), 'marketing', -1);
        assert.deepEqual(orderOf(inOrder(shuffled, ['necessary', 'preferences', 'statistics', 'marketing'])), orderOf(rows));
        assert.deepEqual(
            orderOf(inOrder([...rows, { code: 'support', essential: false }], ['necessary', 'marketing', 'preferences', 'statistics'])),
            ['necessary', 'marketing', 'preferences', 'statistics', 'support'],
        );
    });
});
