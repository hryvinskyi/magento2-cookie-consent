/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { actionFor } from './help-action.ts';

describe('which text help the tracker drawer offers', () => {
    it('suggests in the default texts, translates in a store view that has a text to translate, else suggests', () => {
        assert.equal(actionFor(0, 'Counts visits.'), 'suggest');
        assert.equal(actionFor(2, 'Counts visits.'), 'translate');
        assert.equal(actionFor(2, '   '), 'suggest');
    });
});
