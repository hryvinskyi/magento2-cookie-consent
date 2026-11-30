/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { codeFromName, MAX_CODE_LENGTH } from './code-from-name.ts';

describe('the code a new category gets from its name', () => {
    it('folds accents and spells the letters without one, as the server does', () => {
        assert.equal(codeFromName('Support chat', []), 'support_chat');
        assert.equal(codeFromName('Préférences étendues', []), 'preferences_etendues');
        assert.equal(codeFromName('Straße & Größe', []), 'strasse_grosse');
        assert.equal(codeFromName('Ærø Łódź', []), 'aero_lodz');
    });

    it('turns every run of symbols into one underscore and drops them at either end', () => {
        assert.equal(codeFromName('  --A/B   testing!! ', []), 'a_b_testing');
    });

    it('starts with a letter, and a name of nothing but symbols has the fallback code', () => {
        assert.equal(codeFromName('2026 offers', []), 'category_2026_offers');
        assert.equal(codeFromName('★ ☆ !!', []), 'category');
        assert.equal(codeFromName('', []), 'category');
    });

    it('is cut to the grammar\'s length without an underscore at its end', () => {
        const code = codeFromName('Recommendations based on recently viewed products', []);
        assert.ok(code.length <= MAX_CODE_LENGTH);
        assert.equal(code, 'recommendations_based_on_recentl');
        assert.equal(codeFromName('abcdefghijklmnopqrstuvwxyz abcde fgh', []), 'abcdefghijklmnopqrstuvwxyz_abcde');
    });

    it('a taken code gets the first free suffix, the name cut shorter so it fits', () => {
        assert.equal(codeFromName('Marketing', ['marketing']), 'marketing_2');
        assert.equal(codeFromName('Marketing', ['marketing', 'marketing_2']), 'marketing_3');
        const long = 'abcdefghijklmnopqrstuvwxyzabcdefghij';
        assert.equal(codeFromName(long, ['abcdefghijklmnopqrstuvwxyzabcdef']), 'abcdefghijklmnopqrstuvwxyzabcd_2');
    });
});
