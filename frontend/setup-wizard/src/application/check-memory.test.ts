/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { checkRun, runWith } from '../test/check-runs.ts';
import type { CheckRun } from '../domain/check-result.ts';
import { createCheckMemory } from './check-memory.ts';

describe('the page\'s memory of storefront checks', () => {
    it('starts from the run the page was built with', () => {
        const memory = createCheckMemory();
        const seed = checkRun('passed');
        assert.deepEqual(memory.entry('store:1', seed), { latest: seed, finished: seed, savedSince: false });
        assert.deepEqual(memory.entry('store:2', null), { latest: null, finished: null, savedSince: false });
    });

    it('keeps the latest run seen, and the latest one that finished', () => {
        const memory = createCheckMemory();
        const finished = checkRun('passed');
        memory.record('store:1', finished);
        const running = runWith('running', ['run_id'], 8);
        memory.record('store:1', running);
        assert.equal(memory.entry('store:1', null).latest, running);
        assert.equal(memory.entry('store:1', null).finished, finished);
    });

    it('a save after a finished run marks it, seeded or seen, until a new run finishes', () => {
        const memory = createCheckMemory();
        memory.record('store:1', checkRun('passed'));
        memory.noteSave();
        assert.equal(memory.entry('store:1', null).savedSince, true);
        assert.equal(memory.entry('store:2', checkRun('failed')).savedSince, true, 'a seeded run too');
        assert.equal(memory.entry('store:3', null).savedSince, false, 'nothing finished, nothing outdated');
        memory.record('store:1', checkRun('passed'));
        assert.equal(memory.entry('store:1', null).savedSince, true, 'the same run, asked again');
        memory.record('store:1', runWith('passed', ['run_id'], 9));
        assert.equal(memory.entry('store:1', null).savedSince, false, 'a new run');
    });

    it('lists every store view\'s last finished run, seeded or seen', () => {
        const memory = createCheckMemory();
        const seeds = new Map<string, CheckRun | null>([['store:1', null], ['store:2', checkRun('failed')]]);
        assert.deepEqual(memory.lastFinished(seeds).map((run) => run.runId), [7]);
        memory.record('store:1', runWith('passed', ['run_id'], 9));
        assert.deepEqual(memory.lastFinished(seeds).map((run) => run.runId), [9, 7]);
        memory.record('store:3', checkRun('running'));
        assert.equal(memory.lastFinished(seeds).length, 2, 'a run still going has nothing finished');
    });

    it('tells its listeners of every change until they leave', () => {
        const memory = createCheckMemory();
        let calls = 0;
        const leave = memory.subscribe(() => {
            calls += 1;
        });
        memory.record('store:1', checkRun('passed'));
        memory.noteSave();
        leave();
        memory.noteSave();
        assert.equal(calls, 2);
    });
});
