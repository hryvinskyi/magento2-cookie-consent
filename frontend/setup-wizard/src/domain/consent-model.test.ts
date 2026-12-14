/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { CONSENT_MODELS, isConsentModel, meaningOf } from './consent-model.ts';

const BUILT_IN = 'cookie_consent.rules.built_in.';

describe('the consent model\'s meaning', () => {
    it('offers the three models the store accepts, in order, and nothing else', () => {
        assert.deepEqual(CONSENT_MODELS, ['opt_in', 'opt_out', 'notice']);
        assert.equal(isConsentModel('notice'), true);
        assert.equal(isConsentModel('opt_in_strict'), false);
    });

    it('under "Ask first" every guarantee holds', () => {
        const meaning = meaningOf('opt_in');
        assert.equal(meaning.label, 'cookie_consent.rules.model.opt_in.label');
        assert.equal(meaning.status, 'cookie_consent.rules.model.opt_in.status');
        assert.deepEqual(meaning.holds, [
            `${BUILT_IN}before_choice`,
            `${BUILT_IN}same_look`,
            `${BUILT_IN}nothing_preset`,
            `${BUILT_IN}refuse_anytime`,
        ]);
        assert.equal(meaning.breaks, null);
    });

    it('under "Allow until refused" the buttons look alike and a visitor can refuse, but trackers run first', () => {
        const meaning = meaningOf('opt_out');
        assert.equal(meaning.status, 'cookie_consent.rules.model.opt_out.status');
        assert.deepEqual(meaning.holds, [`${BUILT_IN}same_look`, `${BUILT_IN}refuse_anytime`]);
        assert.equal(meaning.breaks, `${BUILT_IN}runs_before_choice`);
    });

    it('under "Notice only" visitors cannot refuse a category', () => {
        const meaning = meaningOf('notice');
        assert.equal(meaning.status, 'cookie_consent.rules.model.notice.status');
        assert.deepEqual(meaning.holds, [`${BUILT_IN}same_look`]);
        assert.equal(meaning.breaks, `${BUILT_IN}cannot_refuse`);
    });

    it('under "Ask first" with categories run before a choice, nothing-before and nothing-preset give way', () => {
        const meaning = meaningOf('opt_in', true);
        assert.equal(meaning.label, 'cookie_consent.rules.model.opt_in.label');
        assert.equal(meaning.status, 'cookie_consent.rules.model.opt_in.status_granting');
        assert.deepEqual(meaning.holds, [`${BUILT_IN}same_look`, `${BUILT_IN}refuse_anytime`]);
        assert.equal(meaning.breaks, `${BUILT_IN}granted_before_choice`);
    });

    it('categories run before a choice change nothing under the models that already run them', () => {
        assert.deepEqual(meaningOf('opt_out', true), meaningOf('opt_out'));
        assert.deepEqual(meaningOf('notice', true), meaningOf('notice'));
    });
});
