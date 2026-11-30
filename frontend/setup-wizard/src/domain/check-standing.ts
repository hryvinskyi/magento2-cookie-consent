/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Where the last check of a store view leaves the merchant: whether its results still describe the storefront, the
 * strip over the rows, the line the stepper shows, and whether the step needs a look.
 *
 * A finished run stops describing the storefront once a change was saved after it: the server says so when the
 * store's settings differ from the ones the run started with, and the page knows it itself when it saved something
 * since. Either way the strip says to run it again.
 */
import { CHECK_CODES, failedChecks, hasFailure, tally, type CheckCode, type CheckRun } from './check-result.ts';

/** Whether a finished run's results no longer describe the storefront as stored. */
export const isStale = (run: CheckRun, savedSince: boolean): boolean =>
    run.outcome === 'finished' && (run.stale || savedSince);

export type StripKind =
    | 'passed'
    | 'leak'
    | 'failed'
    | 'stale'
    | 'timed_out'
    | 'not_reached'
    | 'stopped'
    | 'other_store'
    | 'error';

/**
 * The strip of a run the server stopped for a known reason, by the error it stopped with; any other error is the
 * generic one. `other_store`: the platform served the test window another store view than the one under check, so
 * nothing it saw is about this store view.
 */
const ERROR_STRIPS: Readonly<Record<string, StripKind>> = Object.freeze({ other_store: 'other_store' });

/** The checks whose failure means an optional cookie is set without consent. */
const LEAKS: readonly CheckCode[] = ['before', 'reject'];

/** Whether a run found an optional cookie set without consent. */
export const foundLeak = (run: CheckRun): boolean => failedChecks(run).some((code) => LEAKS.includes(code));

type Ended = (run: CheckRun, savedSince: boolean) => StripKind;

const BY_OUTCOME: { readonly [K in Exclude<CheckRun['outcome'], 'running'>]: Ended } = {
    finished: (run, savedSince) => {
        if (isStale(run, savedSince)) {
            return 'stale';
        }
        if (foundLeak(run)) {
            return 'leak';
        }
        return hasFailure(run) ? 'failed' : 'passed';
    },
    stopped: (run) => (run.error === '' ? 'stopped' : ERROR_STRIPS[run.error] ?? 'error'),
    timed_out: (run) => (run.step <= 1 ? 'not_reached' : 'timed_out'),
};

/** The strip over the rows; null while the run is going. */
export const stripOf = (run: CheckRun, savedSince: boolean): StripKind | null =>
    (run.outcome === 'running' ? null : BY_OUTCOME[run.outcome](run, savedSince));

export type StripTone = 'success' | 'warning' | 'error' | 'info';

/** How each strip reads: its tone, and its phrase key. */
export const STRIPS = {
    passed: { tone: 'success', key: 'cookie_consent.check.strip.passed' },
    leak: { tone: 'error', key: 'cookie_consent.check.strip.leak' },
    failed: { tone: 'error', key: 'cookie_consent.check.strip.failed' },
    stale: { tone: 'warning', key: 'cookie_consent.check.strip.stale' },
    timed_out: { tone: 'warning', key: 'cookie_consent.check.strip.timed_out' },
    not_reached: { tone: 'warning', key: 'cookie_consent.check.strip.not_reached' },
    stopped: { tone: 'info', key: 'cookie_consent.check.strip.stopped' },
    other_store: { tone: 'warning', key: 'cookie_consent.check.strip.other_store' },
    error: { tone: 'error', key: 'cookie_consent.check.strip.error' },
} as const satisfies Record<StripKind, { readonly tone: StripTone; readonly key: string }>;

/** The stepper's line for the step: "n of 6 passed", or "Not run" while no run has an outcome to count. */
export function summaryOf(run: CheckRun | null): { readonly key: string; readonly params: readonly number[] } {
    if (run === null || run.outcome === 'running') {
        return { key: 'cookie_consent.check.summary.not_run', params: [] };
    }
    return { key: 'cookie_consent.check.summary.passed', params: [tally(run).passed, CHECK_CODES.length] };
}

/** Whether the step needs a look: its last run has a failure. */
export const needsAttention = (run: CheckRun | null): boolean => run !== null && hasFailure(run);

/** How long to wait before asking for a running run's status again: every second, every three after 20 seconds. */
export const pollDelay = (elapsedMs: number): number => (elapsedMs < 20_000 ? 1_000 : 3_000);
