/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A storefront check run as the server reports it: where it stands, and what each of its six checks found.
 *
 * The results are the server's: a check passed, failed, was skipped for a reason (it does not apply to the shop) or
 * was not run (the run ended before it got there). Each carries the facts it found — names, pages, hosts, counts —
 * and a fix code when a step of the wizard fixes it. Nothing here judges the storefront; it only counts what the
 * server said.
 */

/** The six checks, in the order the step shows them. */
export const CHECK_CODES = ['banner', 'before', 'reject', 'accept', 'record', 'gpc'] as const;

export type CheckCode = (typeof CHECK_CODES)[number];

export const isCheckCode = (raw: string): raw is CheckCode => CHECK_CODES.some((code) => code === raw);

export type ResultStatus = 'passed' | 'failed' | 'skipped' | 'not_run';

const RESULT_STATUSES: readonly ResultStatus[] = ['passed', 'failed', 'skipped', 'not_run'];

export const isResultStatus = (raw: string): raw is ResultStatus => RESULT_STATUSES.some((status) => status === raw);

/** One fact of a result: a name, a count, a yes or no, or a list of names. */
export type FactValue = string | number | boolean | readonly string[];

export type Facts = ReadonlyMap<string, FactValue>;

export interface CheckResult {
    readonly status: ResultStatus;
    /** Why the check was skipped; empty otherwise. */
    readonly reason: string;
    readonly facts: Facts;
    /** The step that fixes a failure, by its code; empty when none does. */
    readonly fix: string;
}

export type RunOutcome = 'running' | 'finished' | 'stopped' | 'timed_out';

const RUN_OUTCOMES: readonly RunOutcome[] = ['running', 'finished', 'stopped', 'timed_out'];

export const isRunOutcome = (raw: string): raw is RunOutcome => RUN_OUTCOMES.some((outcome) => outcome === raw);

export interface CheckRun {
    readonly runId: number;
    readonly storeId: number;
    readonly outcome: RunOutcome;
    /** The stage the run waits for next. */
    readonly stage: string;
    /** The step it is at, counted from 1, out of `steps`. */
    readonly step: number;
    readonly steps: number;
    readonly visited: readonly string[];
    /** Every check, in `CHECK_CODES` order. */
    readonly results: ReadonlyMap<CheckCode, CheckResult>;
    /** The store's settings changed since a finished run started. */
    readonly stale: boolean;
    /** What the test window reported going wrong; empty when nothing did. */
    readonly error: string;
    /** ISO 8601, UTC. */
    readonly finishedAt: string | null;
}

/** How many checks passed and how many failed. */
export function tally(run: CheckRun): { readonly passed: number; readonly failed: number } {
    const results = [...run.results.values()];
    return {
        passed: results.filter((result) => result.status === 'passed').length,
        failed: results.filter((result) => result.status === 'failed').length,
    };
}

export const hasFailure = (run: CheckRun): boolean => tally(run).failed > 0;

/** The checks that failed, in `CHECK_CODES` order. */
export const failedChecks = (run: CheckRun): readonly CheckCode[] =>
    CHECK_CODES.filter((code) => run.results.get(code)?.status === 'failed');

/** A list of names among the facts; none when the fact is missing or is not a list. */
export function factList(facts: Facts, key: string): readonly string[] {
    const value = facts.get(key);
    return Array.isArray(value) ? value : [];
}

/** A count among the facts; 0 when the fact is missing or is not a number. */
export function factCount(facts: Facts, key: string): number {
    const value = facts.get(key);
    return typeof value === 'number' ? value : 0;
}

/** A name among the facts; empty when the fact is missing or is not text. */
export function factText(facts: Facts, key: string): string {
    const value = facts.get(key);
    return typeof value === 'string' ? value : '';
}

/** A yes or no among the facts; `fallback` when the fact is missing or is not one. */
export function factFlag(facts: Facts, key: string, fallback: boolean): boolean {
    const value = facts.get(key);
    return typeof value === 'boolean' ? value : fallback;
}
