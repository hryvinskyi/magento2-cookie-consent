/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { categoriesFrom, type StoredCategory } from './category-draft.ts';
import { grantableCategories, grantedCodes, grantedOf, withGranted } from './granted-before-decision.ts';

const stored = (code: string, sortOrder: number, essential: boolean, active: boolean): StoredCategory => ({
    code,
    essential,
    active,
    sortOrder,
    trackers: 0,
    texts: new Map([[0, { name: code === 'statistics' ? 'Statistics' : '', description: '' }]]),
    shown: new Map(),
});

/** Stored out of order: visitors see necessary, preferences, statistics, marketing, loyalty (switched off). */
const STATE = categoriesFrom([
    stored('marketing', 40, false, true),
    stored('necessary', 10, true, true),
    stored('loyalty', 50, false, false),
    stored('statistics', 30, false, true),
    stored('preferences', 20, false, true),
], 1);
const OFFERED = grantableCategories(STATE);

describe('the categories run before a choice', () => {
    it('offers the active categories that are not essential, in the order visitors see them, named as they read them', () => {
        assert.deepEqual(OFFERED, [
            { code: 'preferences', name: '' },
            { code: 'statistics', name: 'Statistics' },
            { code: 'marketing', name: '' },
        ]);
    });

    it('reads the stored codes as the store does: trimmed, without empty or repeated ones', () => {
        assert.deepEqual(grantedCodes(''), []);
        assert.deepEqual(grantedCodes(' statistics , ,marketing,statistics'), ['statistics', 'marketing']);
    });

    it('writes the codes in the order visitors see the categories, whatever order they were switched on in', () => {
        const marketing = withGranted('', 'marketing', true, OFFERED);
        assert.equal(marketing, 'marketing');
        assert.equal(withGranted(marketing, 'preferences', true, OFFERED), 'preferences,marketing');
        assert.equal(withGranted('preferences,marketing', 'preferences', false, OFFERED), 'marketing');
        assert.equal(withGranted('marketing', 'marketing', true, OFFERED), 'marketing', 'A code is written once.');
    });

    it('keeps a stored code the step does not offer, after the others', () => {
        assert.equal(withGranted('loyalty', 'statistics', true, OFFERED), 'statistics,loyalty');
        assert.deepEqual(grantedOf('loyalty,statistics', OFFERED), [{ code: 'statistics', name: 'Statistics' }]);
    });
});
