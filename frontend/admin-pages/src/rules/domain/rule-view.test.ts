/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a row says, as plain facts: the name a rule is shown under, how many rules are on and off (a row another
 * module loads the tags of is not counted), the share a rule held back as a whole percent, the hit line of a rule on
 * and off, and the categories a rule may wait for.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { listing } from '../test/rules-fixtures.ts';
import {
    categoryChoices,
    categoryName,
    countsOf,
    hitOf,
    isLive,
    isManaged,
    nameOf,
    percentOf,
    seenOn,
    startingCategory,
} from './rule-view.ts';

const rule = (id: number) => {
    const found = listing().rules.find((candidate) => candidate.id === id);
    if (found === undefined) {
        throw new Error(`No rule ${id}`);
    }
    return found;
};

describe('the name of a rule', () => {
    it('is its own name, or its first address when it has none', () => {
        assert.equal(nameOf(rule(3)), 'Analytics script');
        assert.equal(nameOf(rule(9)), 'window.exampleLayer = [');
        assert.equal(nameOf({ label: '   ', patterns: ['a.example.net'] }), 'a.example.net');
        assert.equal(nameOf({ label: '', patterns: [] }), '');
    });
});

describe('the counts of the sub-line', () => {
    it('count the merchant\'s rules and the contributed rows no other module manages', () => {
        const rows = listing();

        assert.deepEqual(rows.contributed.map(isManaged), [true, false, false]);
        assert.deepEqual(rows.contributed.map(isLive), [true, true, false]);
        // five rules on, the held-back chat row on, the beta row off, the managed row left out; one rule is off.
        assert.deepEqual(countsOf(rows), { on: 5, off: 2 });
    });

    it('leave the managed row out whatever it does', () => {
        const base = listing();
        const managedOff = { ...base, contributed: base.contributed.map((row) => (isManaged(row) ? { ...row, status: 'off' as const } : row)) };

        assert.deepEqual(countsOf(managedOff), countsOf(base));
        assert.deepEqual(countsOf({ rules: [], contributed: [] }), { on: 0, off: 0 });
    });
});

describe('a share', () => {
    it('is a whole percent, and under one percent says so', () => {
        assert.deepEqual(percentOf(0.31), { percent: 31, under: false });
        assert.deepEqual(percentOf(0.004), { percent: 1, under: true });
        assert.deepEqual(percentOf(0), { percent: 0, under: false });
        assert.deepEqual(percentOf(1), { percent: 100, under: false });
        assert.deepEqual(percentOf(7), { percent: 100, under: false }, 'a share past 1 is held at the whole');
    });
});

describe('the hit line of a rule', () => {
    it('says what an active rule held back, with the basis of its share', () => {
        assert.deepEqual(hitOf(rule(3), false), { kind: 'held', share: 0.31, basis: 'visits' });
        assert.deepEqual(hitOf(rule(5), false), { kind: 'held', share: 0.06, basis: 'reports' });
    });

    it('says nothing for an active rule that held nothing back, and that it was just added when this visit added it', () => {
        assert.deepEqual(hitOf(rule(8), false), { kind: 'none' });
        assert.deepEqual(hitOf(rule(8), true), { kind: 'justNow' });
    });

    it('says an off rule is off, with the page it was last seen on', () => {
        assert.deepEqual(hitOf(rule(6), false), { kind: 'off', seenOn: '/contact' });
        assert.deepEqual(hitOf({ ...rule(6), seen: [] }, false), { kind: 'off', seenOn: null });
        assert.deepEqual(hitOf(rule(6), true), { kind: 'off', seenOn: '/contact' }, 'off wins over just added');
    });

    it('names the address when the seen address has no page', () => {
        assert.equal(seenOn({ seen: [{ address: 'https://x.example.net/a', paths: [], morePaths: 2 }] }), 'https://x.example.net/a');
        assert.equal(seenOn({ seen: [] }), null);
    });
});

describe('the categories of a rule', () => {
    const categories = listing().categories;

    it('offers the ones that are not essential, and the essential one a rule waits for already', () => {
        assert.deepEqual(categoryChoices(categories, 'marketing').map((category) => category.code), ['preferences', 'statistics', 'marketing']);
        assert.deepEqual(categoryChoices(categories, 'necessary').map((category) => category.code), ['necessary', 'preferences', 'statistics', 'marketing']);
    });

    it('names a category by its name, or by its code when none has it', () => {
        assert.equal(categoryName(categories, 'statistics'), 'Statistics');
        assert.equal(categoryName(categories, 'retired'), 'retired');
    });

    it('starts an added rule with the suggested category when it may be chosen, else the first one that may', () => {
        assert.equal(startingCategory(categories, 'statistics'), 'statistics');
        assert.equal(startingCategory(categories, 'necessary'), 'preferences', 'the essential one is not offered');
        assert.equal(startingCategory(categories, null), 'preferences');
        assert.equal(startingCategory([], null), '');
    });
});
