/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import type { CheckCode, CheckResult } from '../../domain/check-result.ts';
import { ROW_TITLES, ROW_WORDS, rowStates, verdictOf } from '../../domain/check-verdict.ts';
import { checkRun, result } from '../../test/check-runs.ts';
import { contractTranslator } from '../../test/translator.ts';
import { verdictText, type VerdictWords } from './verdict-text.ts';

const words: VerdictWords = {
    t: contractTranslator(),
    categoryName: (code) => ({ marketing: 'Marketing', statistics: 'Statistics' }[code] ?? code),
    storeName: (code) => (code === 'en' ? 'English' : code),
    stepNumber: (step) => (step === 'rules' ? 2 : null),
};

const say = (code: CheckCode, read: CheckResult): string => verdictText(verdictOf(code, read).sentences, words);

describe('the wording of a check\'s result', () => {
    it('words every passed check from its facts', () => {
        assert.equal(say('banner', result('passed', { pages: ['/', '/gear.html'] })), 'Shown on / and /gear.html.');
        assert.equal(say('before', result('passed', { pages: ['/'] })), 'Only the necessary cookies were set.');
        assert.equal(say('reject', result('passed', { pages: ['/'] })), 'Checked on 1 page.');
        assert.equal(say('reject', result('passed', { pages: ['/', '/gear.html'] })), 'Checked on 2 pages.');
        assert.equal(say('accept', result('passed', { scripts: 2, embeds: 1, held: true })), '2 scripts and 1 embed started.');
        assert.equal(say('accept', result('passed', { scripts: 0, embeds: 0, held: false })), 'Nothing is held back, so nothing had to start.');
        assert.equal(
            say('record', result('passed', { consent_id: 'c-1', receipt: true, revision: 4, store: 'en', test: true })),
            'A record was written with its consent ID, revision 4 and store view English. It is marked as a test: '
                + 'statistics skip it and Records shows it only when asked.',
        );
        assert.equal(say('gpc', result('passed', { method: 'gpc', banner: false, notice: true })), 'With Global Privacy Control on, the notice replaced the banner.');
    });

    it('a "before" failure names the cookies, the pages, what holds nothing back and what is not declared', () => {
        assert.equal(
            say('before', result('failed', { names: ['_track_id'], undeclared: ['_track_id'], pages: ['/'], hosts: ['tags.example.net'] })),
            '_track_id was set before a choice on /. Nothing holds back tags.example.net. _track_id is not declared.',
        );
        assert.equal(
            say('before', result('failed', { names: ['_track_id', '_track_ses'], undeclared: [], pages: ['/', '/gear.html'], hosts: [] })),
            '_track_id and _track_ses were set before a choice on / and /gear.html.',
        );
        assert.equal(say('before', result('failed', {})), 'This check failed.', 'no names: the plain sentence');
    });

    it('words the other failures from their facts', () => {
        assert.equal(say('banner', result('failed', { missing: ['/gear.html'] })), 'Not shown on /gear.html.');
        assert.equal(
            say('reject', result('failed', { names: ['_track_id'], undeclared: [], where: ['/gear.html'] })),
            '_track_id is still set after “Reject all” on /gear.html.',
        );
        assert.equal(say('reject', result('failed', {})), 'This check failed.');
        assert.equal(
            say('accept', result('failed', { categories: ['marketing', 'statistics'] })),
            'Scripts or embeds of Marketing and Statistics stayed held back after “Accept all”.',
        );
        assert.equal(say('gpc', result('failed', { method: 'banner', banner: true, notice: false })), 'The page did not decide by the privacy signal. The banner still showed. The notice did not show.');
        assert.equal(say('gpc', result('failed', { method: 'gpc', banner: false, notice: true })), 'This check failed.');
    });

    it('words each problem of a stored record, and a problem it does not know as a plain failure', () => {
        const record = (problems: readonly string[], extra: Readonly<Record<string, unknown>> = {}): string =>
            say('record', result('failed', { consent_id: 'c-1', revision: 3, expected_revision: 4, store: 'en', problems, ...extra }));
        assert.equal(record(['missing']), 'No record was stored under the consent ID c-1.');
        assert.equal(record(['not_test']), 'The record is not marked as a test, so statistics would count it.');
        assert.equal(record(['revision']), 'The record holds revision 3, not the current 4.');
        assert.equal(record(['store']), 'The record belongs to the store view English, not to the one checked.');
        assert.equal(record(['policy']), 'The current revision could not be read.');
        assert.equal(record(['not_test', 'revision']), 'The record is not marked as a test, so statistics would count it. The record holds revision 3, not the current 4.');
        assert.equal(record(['unheard_of']), 'This check failed.');
    });

    it('words each skip reason, and a reason it does not know as not applying', () => {
        assert.equal(say('before', result('skipped', {}, 'model_grants')), 'The consent model allows every category before a choice, so nothing is held back.');
        assert.equal(say('reject', result('skipped', {}, 'model_notice')), 'The banner only informs, so there is nothing to reject.');
        assert.equal(say('gpc', result('skipped', {}, 'signal_off')), 'The privacy signal is switched off in step 2.');
        assert.equal(say('accept', result('skipped', {}, 'something_else')), 'This check does not apply to the shop.');
    });

    it('a check not run says nothing', () => {
        assert.deepEqual(verdictOf('banner', result('not_run')).sentences, []);
    });

    it('leads a failure to the step of its fix code, and nowhere for an unknown or missing one', () => {
        assert.equal(verdictOf('before', result('failed', { names: ['_track_id'] }, '', 'blocking')).fix, 'blocking');
        assert.equal(verdictOf('before', result('failed', { names: ['_track_id'] }, '', 'elsewhere')).fix, null);
        assert.equal(verdictOf('before', result('failed', { names: ['_track_id'] })).fix, null);
        assert.equal(verdictOf('before', result('passed', {}, '', 'blocking')).fix, null, 'only a failure leads to a fix');
    });

    it('a running run checks the first open check and waits with the ones after it', () => {
        const states = rowStates(checkRun('running'));
        assert.deepEqual([...states.values()], ['passed', 'checking', 'waiting', 'waiting', 'waiting', 'waiting']);
        assert.deepEqual([...rowStates(checkRun('stopped')).values()], ['passed', 'not_run', 'not_run', 'not_run', 'not_run', 'not_run']);
        assert.equal(ROW_WORDS.waiting, null);
        assert.equal(words.t.t(ROW_WORDS.checking), 'Checking…');
        assert.equal(words.t.t(ROW_TITLES.record), 'The choice is recorded');
    });
});
