/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { checkRun, runWith } from '../test/check-runs.ts';
import type { LiveState } from './live-switch.ts';
import { switchOnWarning } from './switch-on-warning.ts';

const choosing = (on: boolean, stored = false): LiveState => ({
    stored,
    setupFinished: true,
    scopes: [],
    target: 'default',
    on,
    finish: false,
});

describe('the warning beside "Show the banner to visitors"', () => {
    it('says the check has not run while no store view\'s check finished', () => {
        assert.equal(switchOnWarning(choosing(true), []), 'not_run');
    });

    it('says what the last finished checks found', () => {
        assert.equal(switchOnWarning(choosing(true), [checkRun('passed'), checkRun('failed')]), 'leak');
        assert.equal(switchOnWarning(choosing(true), [runWith('passed', ['results', 'record', 'status'], 'failed')]), 'failed');
        assert.equal(switchOnWarning(choosing(true), [checkRun('passed')]), null);
    });

    it('says nothing unless saving switches the banner on', () => {
        assert.equal(switchOnWarning(choosing(false), []), null);
        assert.equal(switchOnWarning(choosing(true, true), [checkRun('failed')]), null);
    });
});
