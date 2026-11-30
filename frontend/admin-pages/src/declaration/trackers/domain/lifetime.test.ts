/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { lifetimeOf } from './lifetime.ts';

describe('how long a choice lasts', () => {
    it('reads the days the settings offer as months', () => {
        assert.deepEqual(lifetimeOf(183), { unit: 'months', count: 6 });
        assert.deepEqual(lifetimeOf(365), { unit: 'months', count: 12 });
        assert.deepEqual(lifetimeOf(395), { unit: 'months', count: 13 });
    });

    it('keeps the days that are not whole months', () => {
        assert.deepEqual(lifetimeOf(400), { unit: 'days', count: 400 });
        assert.deepEqual(lifetimeOf(10), { unit: 'days', count: 10 });
        assert.deepEqual(lifetimeOf(1), { unit: 'days', count: 1 });
    });
});
