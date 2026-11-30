/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { CODE_MAX_LENGTH, deriveCategoryCode } from './category-code.ts';

const GRAMMAR = /^[a-z][a-z0-9_]{0,31}$/;
const accepts = (code: string): boolean => GRAMMAR.test(code);
const derive = (name: string, taken: readonly string[] = []) => deriveCategoryCode(name, new Set(taken), accepts);

describe('a new category\'s code', () => {
    it('is the name in lower-case ASCII words joined by underscores, starting with a letter', () => {
        assert.deepEqual(derive('Partner shops'), { ok: true, value: 'partner_shops' });
        assert.deepEqual(derive('  2nd-party Analytics!  '), { ok: true, value: 'nd_party_analytics' });
    });

    it('loses the accents of non-ASCII letters', () => {
        assert.deepEqual(derive('Präferenzen'), { ok: true, value: 'praferenzen' });
        assert.deepEqual(derive('Café crème'), { ok: true, value: 'cafe_creme' });
    });

    it('has none when the name holds no ASCII letter', () => {
        assert.deepEqual(derive('Статистика'), { ok: false, error: 'no_letter' });
        assert.deepEqual(derive('2024'), { ok: false, error: 'no_letter' });
    });

    it('is cut to 32 characters', () => {
        const result = derive('A very long category name that goes on and on');
        assert.ok(result.ok);
        assert.equal(result.value, 'a_very_long_category_name_that_g');
        assert.equal(result.value.length, CODE_MAX_LENGTH);
    });

    it('takes a number while it is taken, and still fits', () => {
        assert.deepEqual(derive('Marketing', ['marketing']), { ok: true, value: 'marketing_2' });
        assert.deepEqual(derive('Marketing', ['marketing', 'marketing_2']), { ok: true, value: 'marketing_3' });
        const long = derive('A very long category name that goes on and on', ['a_very_long_category_name_that_g']);
        assert.deepEqual(long, { ok: true, value: 'a_very_long_category_name_that_2' });
    });

    it('is refused when the server\'s grammar refuses it', () => {
        assert.deepEqual(deriveCategoryCode('Partners', new Set(), () => false), { ok: false, error: 'invalid' });
    });
});
