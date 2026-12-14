/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { loadPart } from './load-part.mjs';
import { load, map, plain, records, string, strings } from './vectors.mjs';

/**
 * Whether the value and everything it holds is frozen
 *
 * @param {unknown} value
 * @returns {boolean}
 */
function deeplyFrozen(value) {
    if (typeof value !== 'object' || value === null) {
        return true;
    }

    return Object.isFrozen(value) && Object.values(value).every(deeplyFrozen);
}

describe('config part: the runtime config document', function () {
    const config = loadPart('config')({ consent: loadPart('consent')() });
    const vectors = load('config');
    const options = { origins: strings(vectors, 'origins') };
    const canonical = map(vectors['document'], 'document');

    it('accepts the canonical document as it is', function () {
        const result = config.parse(canonical, options);

        assert.deepEqual(plain(result), { ok: true, config: canonical });
    });

    records(vectors, 'accepted').forEach(function (vector) {
        it('accepts ' + string(vector, 'change'), function () {
            const document = map(vector['document'], 'document');

            assert.deepEqual(plain(config.parse(document, options)), { ok: true, config: document });
        });
    });

    records(vectors, 'invalid').forEach(function (vector) {
        it('refuses ' + string(vector, 'change') + ' at ' + string(vector, 'reason'), function () {
            assert.deepEqual(plain(config.parse(vector['document'], options)), {
                ok: false,
                reason: string(vector, 'reason')
            });
        });
    });

    it('reads a document printed before the granted key existed as granting nothing', function () {
        const printedBefore = Object.fromEntries(Object.entries(canonical).filter(function ([key]) {
            return key !== 'grantedBeforeDecision';
        }));
        const result = config.parse(printedBefore, options);

        assert.equal(result.ok, true);
        assert.deepEqual(result.ok ? [...result.config.grantedBeforeDecision] : null, []);
    });

    it('returns a config frozen all the way down, the part slices included', function () {
        const result = config.parse(canonical, options);

        assert.equal(result.ok, true);
        assert.equal(deeplyFrozen(result), true);
    });

    it('leaves the document it was given unfrozen', function () {
        config.parse(canonical, options);

        assert.equal(deeplyFrozen(canonical), false);
        assert.equal(Object.isFrozen(canonical['parts']), false);
    });

    it('owns no address without an origin to own it', function () {
        assert.deepEqual(plain(config.parse(canonical, { origins: [] })), {
            ok: false,
            reason: '$.endpoints.decisions'
        });
        assert.deepEqual(plain(config.parse(canonical, { origins: ['https://shop.example/'] })), {
            ok: false,
            reason: '$.endpoints.decisions'
        });
    });

    it('refuses what is not a document at all', function () {
        [null, 'text', 1, true, undefined].forEach(function (raw) {
            assert.deepEqual(plain(config.parse(raw, options)), { ok: false, reason: '$' });
        });
    });

    it('keeps a part slice it cannot read as data out', function () {
        const document = { ...canonical, parts: { 'guard-cookie': { limit: Infinity } } };

        assert.deepEqual(plain(config.parse(document, options)), {
            ok: false,
            reason: '$.parts.guard-cookie.limit'
        });
    });

    it('reads an inherited field as missing', function () {
        /** @type {unknown} */
        const document = Object.create(canonical);

        assert.deepEqual(plain(config.parse(document, options)), { ok: false, reason: '$.v' });
    });
});
