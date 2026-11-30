/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { loadPart } from './load-part.mjs';
import { bool, list, load, oneOf, present, records, string, STORAGE_KINDS } from './vectors.mjs';

describe('pattern part: tracker patterns', function () {
    const pattern = loadPart('pattern')();
    const vectors = load('pattern');

    list(vectors['valid'], 'valid').forEach(function (value, index) {
        it('accepts valid pattern #' + index, function () {
            assert.equal(typeof value, 'string');
            if (typeof value === 'string') {
                assert.equal(pattern.refusal(value), null);
                assert.equal(pattern.isValid(value), true);
            }
        });
    });

    records(vectors, 'invalid').forEach(function (vector, index) {
        it('refuses invalid pattern #' + index + ' for its reason', function () {
            const value = string(vector, 'value');
            assert.equal(pattern.refusal(value), string(vector, 'reason'));
            assert.equal(pattern.isValid(value), false);
        });
    });

    records(vectors, 'matches').forEach(function (vector, index) {
        it('matches case #' + index, function () {
            assert.equal(
                pattern.matches(string(vector, 'pattern'), string(vector, 'name')),
                bool(vector, 'match')
            );
        });
    });

    records(vectors, 'resolution').forEach(function (vector, index) {
        it('resolves case #' + index, function () {
            /** @type {DeclaredTracker[]} */
            const declared = records(vector, 'declared').map(function (entry) {
                return [string(entry, 'pattern'), oneOf(entry, 'kind', STORAGE_KINDS), string(entry, 'category')];
            });
            const expect = present(vector, 'expect');
            const found = pattern.matcher(declared).match(string(vector, 'name'), oneOf(vector, 'kind', STORAGE_KINDS));

            assert.equal(found === null ? null : found[0], expect);
        });
    });

    it('answers with the first of two entries that declare the same exact pattern and kind', function () {
        const found = pattern.matcher([
            ['_ga', 'cookie', 'statistics'],
            ['_ga', 'cookie', 'marketing']
        ]).match('_ga', 'cookie');

        assert.deepEqual(found === null ? null : [...found], ['_ga', 'cookie', 'statistics']);
    });

    it('answers with the first of two entries that declare the same wildcard pattern and kind', function () {
        const found = pattern.matcher([
            ['_ga_*', 'cookie', 'statistics'],
            ['_ga_*', 'cookie', 'marketing']
        ]).match('_ga_ABC', 'cookie');

        assert.deepEqual(found === null ? null : [...found], ['_ga_*', 'cookie', 'statistics']);
    });

    it('leaves out an entry whose pattern could not be declared', function () {
        const matcher = pattern.matcher([
            ['a**', 'cookie', 'marketing'],
            ['a*', 'cookie', 'statistics']
        ]);

        assert.deepEqual(plainEntry(matcher.match('abc', 'cookie')), ['a*', 'cookie', 'statistics']);
        assert.equal(pattern.matches('a**', 'abc'), false);
    });

    it('answers the same entry for many lookups over many declared trackers', function () {
        /** @type {DeclaredTracker[]} */
        const declared = [];
        for (let index = 0; index < 2000; index++) {
            declared.push(['name_' + index, 'cookie', 'statistics']);
        }
        declared.push(['wild_*', 'cookie', 'marketing']);
        const matcher = pattern.matcher(declared);

        for (let lookup = 0; lookup < 10000; lookup++) {
            const exact = matcher.match('name_' + (lookup % 2000), 'cookie');
            assert.equal(exact === null ? null : exact[0], 'name_' + (lookup % 2000));
        }
        assert.deepEqual(plainEntry(matcher.match('wild_x', 'cookie')), ['wild_*', 'cookie', 'marketing']);
        assert.equal(matcher.match('name_1', 'local_storage'), null);
    });
});

/**
 * @param {DeclaredTracker | null} entry
 * @returns {string[] | null}
 */
function plainEntry(entry) {
    return entry === null ? null : [...entry];
}
