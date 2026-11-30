/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { loadPart } from './load-part.mjs';
import {
    bool, int, list, load, map, oneOf, plain, policies, present, records, state, string, strings, METHODS
} from './vectors.mjs';

const DEFAULT_ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
const DEFAULT_DECIDED_AT = 1794528000;

/**
 * @param {Map<string, Policy>} all
 * @param {string} name
 * @returns {Policy}
 */
function named(all, name) {
    const found = all.get(name);
    if (found === undefined) {
        throw new TypeError('No policy named ' + name);
    }

    return found;
}

describe('consent part: cookie value, version 1', function () {
    const consent = loadPart('consent')();
    const vectors = load('cookie-codec');

    records(vectors, 'valid').forEach(function (vector, index) {
        const value = string(vector, 'value');
        const expected = state(map(vector['state'], 'state'));

        it('decodes and re-encodes valid value #' + index, function () {
            assert.deepEqual(plain(consent.decode(value)), expected);
            assert.equal(consent.encode(consent.decode(value)), value);
            assert.equal(consent.encode(expected), value);
        });
    });

    list(vectors['invalid'], 'invalid').forEach(function (value, index) {
        it('reads invalid value #' + index + ' as undecided', function () {
            assert.equal(typeof value, 'string');
            assert.deepEqual(plain(consent.decode(typeof value === 'string' ? value : null)), { decided: false });
        });
    });

    it('reads no cookie as undecided and encodes an undecided state as nothing', function () {
        assert.deepEqual(plain(consent.decode(null)), { decided: false });
        assert.deepEqual(plain(consent.decode(undefined)), { decided: false });
        assert.equal(consent.encode({ decided: false }), '');
    });

    it('hands out frozen states', function () {
        const decided = consent.decode('1.' + DEFAULT_ID + '.7.1794528000.custom.necessary-statistics');
        assert.equal(Object.isFrozen(decided), true);
        assert.equal(decided.decided && Object.isFrozen(decided.codes), true);
    });
});

describe('consent part: deciding', function () {
    const consent = loadPart('consent')();
    const vectors = load('decision');
    const all = policies(vectors);

    records(vectors, 'cases').forEach(function (vector, index) {
        const policy = named(all, string(vector, 'policy'));
        const method = oneOf(vector, 'method', METHODS);
        const chosen = strings(vector, 'chosen');
        const id = 'id' in vector ? string(vector, 'id') : DEFAULT_ID;
        const decidedAt = 'decidedAt' in vector ? int(vector, 'decidedAt') : DEFAULT_DECIDED_AT;

        it('decides case #' + index + ' (' + method + ')', function () {
            const result = consent.decide(policy, method, chosen, id, decidedAt);
            if ('error' in vector) {
                assert.deepEqual(plain(result), { ok: false, reason: string(vector, 'error') });

                return;
            }
            assert.deepEqual(plain(result), {
                ok: true,
                state: {
                    decided: true,
                    id: id,
                    revision: policy.revision,
                    decidedAt: decidedAt,
                    method: method,
                    codes: strings(vector, 'granted')
                }
            });
        });
    });

    it('refuses a method outside the five before anything else', function () {
        const policy = named(all, 'standard');
        assert.deepEqual(plain(consent.decide(policy, 'accept', [], 'not-a-uuid', 0)), {
            ok: false,
            reason: 'invalid_method'
        });
        assert.deepEqual(plain(consent.decide(policy, 'toString', [], DEFAULT_ID, DEFAULT_DECIDED_AT)), {
            ok: false,
            reason: 'invalid_method'
        });
    });

    it('decides a state that round-trips through the cookie value', function () {
        const result = consent.decide(named(all, 'standard'), 'custom', ['marketing'], DEFAULT_ID, DEFAULT_DECIDED_AT);
        assert.equal(result.ok, true);
        if (result.ok) {
            assert.deepEqual(plain(consent.decode(consent.encode(result.state))), plain(result.state));
        }
    });
});

describe('consent part: judging', function () {
    const consent = loadPart('consent')();
    const vectors = load('judgement');
    const all = policies(vectors);

    records(vectors, 'cases').forEach(function (vector, index) {
        const policy = named(all, string(vector, 'policy'));
        const raw = present(vector, 'state');
        /** @type {ConsentState} */
        const given = raw === null ? { decided: false } : state(map(raw, 'state'));
        const now = int(vector, 'now');
        const privacySignal = bool(vector, 'privacySignal');
        const decided = bool(vector, 'decided');
        const allowed = strings(vector, 'allowed');

        it('judges case #' + index, function () {
            const judgement = consent.judge(policy, given, now, privacySignal);
            assert.deepEqual(plain(judgement), {
                decided: decided,
                allowed: allowed,
                id: decided && given.decided ? given.id : null,
                method: decided && given.decided ? given.method : null,
                decidedAt: decided && given.decided ? given.decidedAt : null
            });
            assert.equal(consent.validates(policy, given, now), decided);
            policy.categories.forEach(function (category) {
                assert.equal(
                    consent.allows(judgement, policy, category.code),
                    allowed.indexOf(category.code) !== -1,
                    category.code
                );
            });
        });
    });

    it('never allows a code the policy does not hold, whatever the state granted', function () {
        const policy = named(all, 'opt_in_trimmed');
        const judgement = consent.judge(policy, {
            decided: true,
            id: DEFAULT_ID,
            revision: 7,
            decidedAt: DEFAULT_DECIDED_AT,
            method: 'accept_all',
            codes: ['necessary', 'statistics', 'marketing']
        }, DEFAULT_DECIDED_AT + 60, false);

        assert.equal(consent.allows(judgement, policy, 'marketing'), false);
        assert.equal(consent.allows(judgement, policy, 'statistics'), true);
        assert.equal(consent.allows(judgement, policy, 'necessary'), true);
    });

    it('always allows the essential code', function () {
        const policy = named(all, 'opt_in');
        const judgement = consent.judge(policy, { decided: false }, DEFAULT_DECIDED_AT, true);
        assert.equal(consent.allows(judgement, policy, 'necessary'), true);
        assert.equal(consent.allows(judgement, policy, 'statistics'), false);
    });
});

describe('consent part: category codes', function () {
    const consent = loadPart('consent')();

    it('accepts the grammar and nothing else', function () {
        ['a', 'necessary', 'my_shop_2', 'abcdefghijklmnopqrstuvwxyz012345'].forEach(function (code) {
            assert.equal(consent.isCode(code), true, code);
        });
        ['', '1st', 'Necessary', 'a-b', 'abcdefghijklmnopqrstuvwxyz0123456', 'necessary\n'].forEach(function (code) {
            assert.equal(consent.isCode(code), false, JSON.stringify(code));
        });
    });
});
