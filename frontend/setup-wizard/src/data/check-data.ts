/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The storefront check's documents, read from the server's shapes into the step's own:
 *
 * - a run, as the status, stop and latest endpoints answer it (`run_id`, `outcome`, `results` with each check's
 *   status, reason, facts and fix, `stale`, the times as ISO 8601);
 * - the start endpoint's answer: the test window's address and the run;
 * - the `check` data section: test mode, the configuration page's fragment that opens the group holding Test Mode,
 *   each store view's test address, the store view each scope stands for;
 * - the `links` data section: the addresses of the pages the wizard links to, null for one that is not there.
 *
 * A wrong shape throws an error naming the first wrong path. The server's results carry no wording.
 */
import {
    at,
    bool,
    filledText,
    finite,
    isScopeId,
    items,
    optional,
    record,
    text,
    type ScopeId,
} from '@hryvinskyi/admin-setup-wizard';
import {
    CHECK_CODES,
    isResultStatus,
    isRunOutcome,
    type CheckCode,
    type CheckResult,
    type CheckRun,
    type FactValue,
    type Facts,
} from '../domain/check-result.ts';

function readFact(value: unknown, path: string): FactValue {
    if (typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') {
        return value;
    }
    return items(value, path, text);
}

/** The facts of a result: an object of facts, or an empty list for none (how the server writes no facts). */
function readFacts(value: unknown, path: string): Facts {
    if (Array.isArray(value) && value.length === 0) {
        return new Map();
    }
    const fields = record(value, path);
    return new Map(Object.keys(fields).map((key): [string, FactValue] => [key, readFact(fields[key], at(path, key))]));
}

function readResult(value: unknown, path: string): CheckResult {
    const fields = record(value, path);
    const status = filledText(fields['status'], at(path, 'status'));
    if (!isResultStatus(status)) {
        throw new RangeError(`${at(path, 'status')}: expected passed, failed, skipped or not_run`);
    }
    return {
        status,
        reason: text(fields['reason'], at(path, 'reason')),
        facts: readFacts(fields['facts'], at(path, 'facts')),
        fix: text(fields['fix'], at(path, 'fix')),
    };
}

/** A check run as the server presents it. */
export function readCheckRun(value: unknown, path: string): CheckRun {
    const fields = record(value, path);
    const outcome = filledText(fields['outcome'], at(path, 'outcome'));
    if (!isRunOutcome(outcome)) {
        throw new RangeError(`${at(path, 'outcome')}: expected running, finished, stopped or timed_out`);
    }
    const resultsPath = at(path, 'results');
    const results = record(fields['results'], resultsPath);
    return {
        runId: finite(fields['run_id'], at(path, 'run_id')),
        storeId: finite(fields['store_id'], at(path, 'store_id')),
        outcome,
        stage: text(fields['stage'], at(path, 'stage')),
        step: finite(fields['step'], at(path, 'step')),
        steps: finite(fields['steps'], at(path, 'steps')),
        visited: items(fields['visited'], at(path, 'visited'), text),
        results: new Map(CHECK_CODES.map((code): [CheckCode, CheckResult] => [
            code,
            readResult(results[code], at(resultsPath, code)),
        ])),
        stale: bool(fields['stale'], at(path, 'stale')),
        error: text(fields['error'], at(path, 'error')),
        finishedAt: optional(fields, 'finished_at', path, text) ?? null,
    };
}

export interface StartAnswer {
    /** Where the test window goes: the store's address, test mode, and the run's token in the fragment. */
    readonly address: string;
    readonly run: CheckRun;
}

export function readStartAnswer(value: unknown): StartAnswer {
    const fields = record(value, '$');
    return { address: filledText(fields['address'], at('$', 'address')), run: readCheckRun(fields['run'], at('$', 'run')) };
}

/** The scope id of a field, refusing anything that is not one. */
function scopeOf(value: unknown, path: string): ScopeId {
    const raw = filledText(value, path);
    if (!isScopeId(raw)) {
        throw new RangeError(`${path}: expected a scope id`);
    }
    return raw;
}

export interface CheckData {
    readonly testMode: boolean;
    /** The configuration page's fragment that expands the group Test Mode sits in. */
    readonly testModeAnchor: string;
    /** Each store view's test address. */
    readonly addresses: ReadonlyMap<ScopeId, string>;
    /** The store view the default scope and each website stand for. */
    readonly resolve: ReadonlyMap<ScopeId, ScopeId>;
}

export const NO_CHECK_DATA: CheckData = Object.freeze({
    testMode: false,
    testModeAnchor: '',
    addresses: new Map<ScopeId, string>(),
    resolve: new Map<ScopeId, ScopeId>(),
});

export function readCheckData(value: unknown, path: string): CheckData {
    const fields = record(value, path);
    return {
        testMode: bool(fields['testMode'], at(path, 'testMode')),
        testModeAnchor: filledText(fields['testModeAnchor'], at(path, 'testModeAnchor')),
        addresses: new Map(items(fields['stores'], at(path, 'stores'), (item, itemPath): [ScopeId, string] => {
            const store = record(item, itemPath);
            return [scopeOf(store['scope'], at(itemPath, 'scope')), filledText(store['address'], at(itemPath, 'address'))];
        })),
        resolve: new Map(items(fields['resolve'], at(path, 'resolve'), (item, itemPath): [ScopeId, ScopeId] => {
            const entry = record(item, itemPath);
            return [scopeOf(entry['scope'], at(itemPath, 'scope')), scopeOf(entry['store'], at(itemPath, 'store'))];
        })),
    };
}

/** The pages the wizard links to; null for one that is not there or that the admin may not open. */
export interface AdminLinks {
    readonly declaration: string | null;
    readonly observed: string | null;
    readonly overview: string | null;
}

export const NO_LINKS: AdminLinks = Object.freeze({ declaration: null, observed: null, overview: null });

export function readLinks(value: unknown, path: string): AdminLinks {
    const fields = record(value, path);
    const link = (key: string): string | null => optional(fields, key, path, filledText) ?? null;
    return { declaration: link('declaration'), observed: link('observed'), overview: link('overview') };
}

/** The check item's slice: whether the admin may run the check, and each store view's newest finished run. */
export interface CheckSlice {
    readonly allowed: boolean;
    readonly runs: ReadonlyMap<ScopeId, CheckRun | null>;
}

export function readCheckSlice(value: unknown, path: string): CheckSlice {
    const fields = record(value, path);
    return {
        allowed: bool(fields['allowed'], at(path, 'allowed')),
        runs: new Map(items(fields['runs'], at(path, 'runs'), (item, itemPath): [ScopeId, CheckRun | null] => {
            const entry = record(item, itemPath);
            const run = entry['run'];
            return [
                scopeOf(entry['store'], at(itemPath, 'store')),
                run === null ? null : readCheckRun(run, at(itemPath, 'run')),
            ];
        })),
    };
}
