/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { anyForeign, languageStatus, spokenLanguages, type TextFacts } from './language-status.ts';

const LANGUAGES: Readonly<Record<string, string>> = {
    default: 'English',
    'website:1': 'English',
    'store:1': 'English',
    'store:2': 'German',
};

function facts(owns: readonly string[], keeps: readonly string[] = [], languages = LANGUAGES): TextFacts {
    return {
        ownsTexts: (scope) => owns.includes(scope),
        keeps: (store) => keeps.includes(store),
        language: (scope) => languages[scope] ?? null,
    };
}

const ENGLISH = { store: 'store:1', website: 'website:1' };
const GERMAN = { store: 'store:2', website: 'website:1' };

describe('the language status of a store view', () => {
    it('own: the store view has texts of its own', () => {
        assert.deepEqual(languageStatus(GERMAN, facts(['store:2', 'default'])), { kind: 'own' });
    });

    it('own: its website has texts of its own, which the store view inherits', () => {
        assert.deepEqual(languageStatus(GERMAN, facts(['website:1', 'default'])), { kind: 'own' });
    });

    it('same: the default texts are in the store view\'s own language', () => {
        assert.deepEqual(languageStatus(ENGLISH, facts(['default'])), { kind: 'same' });
    });

    it('foreign: a German store view inheriting typed English default texts', () => {
        assert.deepEqual(languageStatus(GERMAN, facts(['default'])), { kind: 'foreign', language: 'English' });
    });

    it('kept: the merchant keeps the English texts for the German store view', () => {
        assert.deepEqual(languageStatus(GERMAN, facts(['default'], ['store:2'])), { kind: 'kept', language: 'English' });
    });

    it('phrases: nothing above is typed, so visitors read the built-in wording in their language', () => {
        assert.deepEqual(languageStatus(GERMAN, facts([])), { kind: 'phrases' });
    });

    it('a language nobody sent raises no warning', () => {
        assert.deepEqual(languageStatus(GERMAN, facts(['default'], [], { default: 'English' })), { kind: 'same' });
    });

    it('warns while any store view shows another language, and counts the languages the banner speaks', () => {
        assert.equal(anyForeign([ENGLISH, GERMAN], facts(['default'])), true);
        assert.equal(anyForeign([ENGLISH, GERMAN], facts(['default'], ['store:2'])), false);
        assert.deepEqual(spokenLanguages([ENGLISH, GERMAN], facts(['default'])), ['English']);
        assert.deepEqual(spokenLanguages([ENGLISH, GERMAN], facts(['default', 'store:2'])), ['English', 'German']);
        assert.deepEqual(spokenLanguages([ENGLISH, GERMAN], facts([])), ['English', 'German']);
    });
});
