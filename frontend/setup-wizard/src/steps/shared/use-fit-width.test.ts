/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fitScale } from './use-fit-width.ts';

describe('fitting the preview into its place', () => {
    it('scales a box wider than its place down to the place, and never up', () => {
        assert.equal(fitScale(600, 800), 0.75);
        assert.equal(fitScale(900, 795), 1);
        assert.equal(fitScale(795, 795), 1);
    });

    it('leaves a box it cannot measure as it is', () => {
        assert.equal(fitScale(0, 795), 1);
        assert.equal(fitScale(600, 0), 1);
    });
});
