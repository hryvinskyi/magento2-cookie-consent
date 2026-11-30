/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { loadPart } from './load-part.mjs';
import { int, load, map, oneOf, plain, present, records, string, RULE_TARGETS } from './vectors.mjs';

/** The question a rule set answers for each target */
const ASK = Object.freeze({
    script_src: 'script',
    script_inline: 'inline',
    embed_src: 'embed'
});

/**
 * @param {RuleSet} set
 * @param {RuleTarget} target
 * @param {string} subject
 * @returns {RuleMatch | null}
 */
function ask(set, target, subject) {
    return set[ASK[target]](subject);
}

/**
 * The stored rule's id of a vector entry, when it names one: a contributed rule and its match carry none
 *
 * @param {Record<string, unknown>} entry
 * @returns {{id: number} | Record<never, never>}
 */
function withId(entry) {
    return Object.prototype.hasOwnProperty.call(entry, 'id') ? { id: int(entry, 'id') } : {};
}

describe('rule part: blocking rules', function () {
    const rule = loadPart('rule')();
    const vectors = load('rule');

    records(vectors, 'valid').forEach(function (vector, index) {
        it('accepts valid pattern #' + index, function () {
            assert.equal(rule.refusal(oneOf(vector, 'target', RULE_TARGETS), string(vector, 'value')), null);
        });
    });

    records(vectors, 'invalid').forEach(function (vector, index) {
        it('refuses invalid pattern #' + index + ' for its reason', function () {
            assert.equal(
                rule.refusal(oneOf(vector, 'target', RULE_TARGETS), string(vector, 'value')),
                string(vector, 'reason')
            );
        });
    });

    records(vectors, 'cases').forEach(function (vector, index) {
        it('answers case #' + index, function () {
            /** @type {BlockingRule[]} */
            const rules = records(vector, 'rules').map(function (entry) {
                return {
                    target: oneOf(entry, 'target', RULE_TARGETS),
                    pattern: string(entry, 'pattern'),
                    category: string(entry, 'category'),
                    label: string(entry, 'label'),
                    ...withId(entry)
                };
            });
            const raw = present(vector, 'expect');
            const expect = raw === null ? null : map(raw, 'expect');
            const found = ask(rule.ruleSet(rules), oneOf(vector, 'target', RULE_TARGETS), string(vector, 'subject'));

            assert.deepEqual(
                plain(found),
                expect === null
                    ? null
                    : { category: string(expect, 'category'), label: string(expect, 'label'), ...withId(expect) }
            );
        });
    });

    it('answers the stored rule\'s id with the match of the rule that wins, and none for a contributed rule', function () {
        const set = rule.ruleSet([
            { target: 'script_src', pattern: 'cdn.example.net', category: 'statistics', label: '', id: 3 },
            { target: 'script_src', pattern: 'cdn.example.net/ads/', category: 'marketing', label: 'Ads', id: 12 },
            { target: 'embed_src', pattern: 'video.example.net', category: 'marketing', label: 'Video' },
            { target: 'script_inline', pattern: 'pxq(', category: 'marketing', label: '', id: 40 }
        ]);

        assert.deepEqual(plain(set.script('https://cdn.example.net/ads/a.js')), {
            category: 'marketing',
            label: 'Ads',
            id: 12
        });
        assert.deepEqual(plain(set.script('https://cdn.example.net/lib.js')), { category: 'statistics', label: '', id: 3 });
        assert.deepEqual(plain(set.embed('https://video.example.net/e/1')), { category: 'marketing', label: 'Video' });
        assert.deepEqual(plain(set.inline('pxq("init")')), { category: 'marketing', label: '', id: 40 });
    });

    it('searches an inline text up to exactly 200 000 bytes of UTF-8, counting non-ASCII by its bytes', function () {
        const set = rule.ruleSet([{ target: 'script_inline', pattern: 'tagq(', category: 'statistics', label: '' }]);
        // Two bytes for each of the 1 000 characters, three for the euro sign, four for the emoji pair.
        const lead = '\u00e9'.repeat(1000) + '\u20ac' + '\ud83d\ude00';
        const filler = 'x'.repeat(200000 - 2000 - 3 - 4 - 'tagq('.length);

        assert.deepEqual(plain(set.inline(lead + filler + 'tagq(')), { category: 'statistics', label: '' });
        assert.equal(set.inline(lead + filler + 'x' + 'tagq('), null);
        assert.notEqual(set.inline(lead + filler + 'tagq(' + 'trailing text'), null);
    });

    it('counts a lone surrogate as three bytes', function () {
        const set = rule.ruleSet([{ target: 'script_inline', pattern: 'tagq(', category: 'statistics', label: '' }]);
        const filler = 'x'.repeat(200000 - 3 - 'tagq('.length);

        assert.notEqual(set.inline('\ud83d' + filler + 'tagq('), null);
        assert.equal(set.inline('\ud83d' + filler + 'xtagq('), null);
    });

    it('reads an address of up to exactly 2048 bytes of UTF-8 and no longer', function () {
        const set = rule.ruleSet([
            { target: 'script_src', pattern: 'tracker.example', category: 'marketing', label: '' }
        ]);
        const head = 'https://tracker.example/';
        const path = '\u00e9'.repeat(100) + 'x'.repeat(2048 - head.length - 200);

        assert.notEqual(set.script(head + path), null);
        assert.equal(set.script(head + path + 'x'), null);
    });

    it('answers with the first of two rules that share a pattern and a target', function () {
        const set = rule.ruleSet([
            { target: 'script_inline', pattern: 'pxq(', category: 'marketing', label: 'First' },
            { target: 'script_inline', pattern: 'pxq(', category: 'statistics', label: 'Second' }
        ]);

        assert.deepEqual(plain(set.inline('pxq("init")')), { category: 'marketing', label: 'First' });
    });

    it('leaves out a rule whose pattern its target refuses', function () {
        const set = rule.ruleSet([
            { target: 'script_src', pattern: 'example.com:8080', category: 'marketing', label: 'Refused' },
            { target: 'script_src', pattern: '*.com', category: 'statistics', label: 'Kept' }
        ]);

        assert.deepEqual(plain(set.script('https://example.com:8080/x.js')), {
            category: 'statistics',
            label: 'Kept'
        });
    });
});
