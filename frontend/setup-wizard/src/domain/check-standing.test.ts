/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { checkRun, runWith } from '../test/check-runs.ts';
import { STRIPS, isStale, needsAttention, pollDelay, stripOf, summaryOf } from './check-standing.ts';

describe('where the last check of a store view leaves the merchant', () => {
    it('a finished run is stale once the server says the settings changed, or once the page saved since', () => {
        assert.equal(isStale(checkRun('passed'), false), false);
        assert.equal(isStale(checkRun('stale'), false), true);
        assert.equal(isStale(checkRun('passed'), true), true);
        assert.equal(isStale(checkRun('stopped'), true), false, 'only a finished run has results to go stale');
    });

    it('says what each ending means in its strip', () => {
        assert.equal(stripOf(checkRun('running'), false), null);
        assert.equal(stripOf(checkRun('passed'), false), 'passed');
        assert.equal(stripOf(checkRun('failed'), false), 'leak', 'an optional cookie without consent');
        assert.equal(
            stripOf(runWith('passed', ['results', 'gpc', 'status'], 'failed'), false),
            'failed',
            'a failure that sets nothing without consent',
        );
        assert.equal(stripOf(checkRun('failed'), true), 'stale', 'outdated results say so before what they found');
        assert.equal(stripOf(checkRun('stopped'), false), 'stopped');
        assert.equal(stripOf(runWith('stopped', ['error'], 'script_error'), false), 'error');
        assert.equal(stripOf(runWith('stopped', ['error'], 'other_store'), false), 'other_store');
        assert.equal(stripOf(runWith('stopped', ['outcome'], 'timed_out'), false), 'timed_out');
        assert.equal(stripOf(runWith('running', ['outcome'], 'timed_out'), false), 'timed_out');
        assert.equal(
            stripOf(readTimedOutAtStart(), false),
            'not_reached',
            'a window that never reported back',
        );
        assert.equal(STRIPS.leak.tone, 'error');
        assert.equal(STRIPS.stale.tone, 'warning');
        assert.equal(STRIPS.passed.tone, 'success');
    });

    it('sums the step up as "n of 6 passed", or "Not run" while there is nothing to count', () => {
        assert.deepEqual(summaryOf(null), { key: 'cookie_consent.check.summary.not_run', params: [] });
        assert.deepEqual(summaryOf(checkRun('running')), { key: 'cookie_consent.check.summary.not_run', params: [] });
        assert.deepEqual(summaryOf(checkRun('passed')), { key: 'cookie_consent.check.summary.passed', params: [6, 6] });
        assert.deepEqual(summaryOf(checkRun('failed')), { key: 'cookie_consent.check.summary.passed', params: [4, 6] });
    });

    it('needs a look while the last run has a failure', () => {
        assert.equal(needsAttention(null), false);
        assert.equal(needsAttention(checkRun('passed')), false);
        assert.equal(needsAttention(checkRun('failed')), true);
    });

    it('asks every second for 20 seconds, then every three', () => {
        assert.equal(pollDelay(0), 1000);
        assert.equal(pollDelay(19_999), 1000);
        assert.equal(pollDelay(20_000), 3000);
        assert.equal(pollDelay(90_000), 3000);
    });
});

function readTimedOutAtStart(): ReturnType<typeof checkRun> {
    const run = runWith('running', ['outcome'], 'timed_out');
    return { ...run, step: 1 };
}
