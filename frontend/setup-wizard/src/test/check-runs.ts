/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The storefront check's runs from the contract fixture, read the way the page reads them, for tests. */
import { readCheckRun } from '../data/check-data.ts';
import type { CheckCode, CheckResult, CheckRun } from '../domain/check-result.ts';
import { fixture, withField } from './contract.ts';

export type FixtureRun = 'running' | 'passed' | 'failed' | 'stale' | 'stopped';

/** A run of the fixture, as the server answers it. */
export const wireRun = (name: FixtureRun): unknown => fixture('items', 'check', name);

/** A run of the fixture, read. */
export const checkRun = (name: FixtureRun): CheckRun => readCheckRun(wireRun(name), name);

/** A run of the fixture with fields of the server's answer replaced. */
export const runWith = (name: FixtureRun, path: readonly (string | number)[], value: unknown): CheckRun =>
    readCheckRun(withField(wireRun(name), path, value), name);

/** One result as the page reads it. */
export const result = (status: CheckResult['status'], facts: Readonly<Record<string, unknown>> = {}, reason = '', fix = ''): CheckResult => {
    const run = readCheckRun(withField(wireRun('passed'), ['results', 'banner'], { status, reason, facts, fix }), 'result');
    const read = run.results.get('banner');
    if (read === undefined) {
        throw new Error('The fixture run holds no banner result');
    }
    return read;
};

/** The code of a check, for tests that go through all of them. */
export const CODES: readonly CheckCode[] = ['banner', 'before', 'reject', 'accept', 'record', 'gpc'];
