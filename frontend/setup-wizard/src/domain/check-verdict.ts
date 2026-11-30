/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Check step says about a run, as phrase keys and parameters: a sentence or two per check worded from the
 * result's facts, the word of each row, the strip over the rows, and the step a failure leads to. The results stay
 * the server's: nothing here decides whether a check passed, it only says what the server found.
 *
 * Parameters are kept as what they are — a name, a number, a list of names, a counted phrase, category codes, a store
 * view's code, a step — so the presentation formats each the admin's way (a list joined as the locale joins one, a
 * category by its name, a step by its number).
 */
import { CHECK_CODES, factCount, factFlag, factList, factText, type CheckCode, type CheckResult, type CheckRun, type Facts, type ResultStatus } from './check-result.ts';

export type VerdictParam =
    | { readonly kind: 'text'; readonly text: string }
    | { readonly kind: 'number'; readonly value: number }
    | { readonly kind: 'names'; readonly names: readonly string[] }
    | { readonly kind: 'count'; readonly key: string; readonly count: number }
    | { readonly kind: 'categories'; readonly codes: readonly string[] }
    | { readonly kind: 'store'; readonly code: string }
    | { readonly kind: 'step'; readonly step: string };

/** One sentence: its phrase key, the count that picks its plural form (filling `%1`), and its other parameters. */
export interface Sentence {
    readonly key: string;
    readonly count?: number;
    readonly params: readonly VerdictParam[];
}

/** The step that fixes a failure, by the server's fix code. */
export type FixCode = 'blocking';

const FIX_CODES: readonly FixCode[] = ['blocking'];

const isFixCode = (raw: string): raw is FixCode => FIX_CODES.some((code) => code === raw);

export interface Verdict {
    readonly sentences: readonly Sentence[];
    /** Shown only for a failed check; null when no step fixes it. */
    readonly fix: FixCode | null;
}

/** The step whose setting a skip reason names, by its id. */
const RULES_STEP = 'rules';

const KEY = 'cookie_consent.check';

const sentence = (key: string, ...params: readonly VerdictParam[]): Sentence => ({ key: `${KEY}.${key}`, params });
const counted = (key: string, count: number, ...params: readonly VerdictParam[]): Sentence =>
    ({ key: `${KEY}.${key}`, count, params });
const names = (list: readonly string[]): VerdictParam => ({ kind: 'names', names: list });
const number = (value: number): VerdictParam => ({ kind: 'number', value });
const text = (value: string): VerdictParam => ({ kind: 'text', text: value });

/** A sentence naming names that are not declared, when there are any. */
const undeclared = (facts: Facts): readonly Sentence[] => {
    const list = factList(facts, 'undeclared');
    return list.length === 0 ? [] : [counted('undeclared', list.length, names(list))];
};

type FactWording = (facts: Facts) => readonly Sentence[];

const PASSED: { readonly [K in CheckCode]: FactWording } = {
    banner: (facts) => [sentence('banner.passed', names(factList(facts, 'pages')))],
    before: () => [sentence('before.passed')],
    reject: (facts) => [counted('reject.passed', factList(facts, 'pages').length)],
    accept: (facts) => (factFlag(facts, 'held', false)
        ? [sentence(
            'accept.started',
            { kind: 'count', key: `${KEY}.accept.scripts`, count: factCount(facts, 'scripts') },
            { kind: 'count', key: `${KEY}.accept.embeds`, count: factCount(facts, 'embeds') },
        )]
        : [sentence('accept.nothing_held')]),
    record: (facts) => [sentence(
        'record.passed',
        number(factCount(facts, 'revision')),
        { kind: 'store', code: factText(facts, 'store') },
    )],
    gpc: () => [sentence('gpc.passed')],
};

/** What is wrong with a stored record, by the server's problem code. */
const RECORD_PROBLEMS: ReadonlyMap<string, FactWording> = new Map<string, FactWording>([
    ['missing', (facts) => [sentence('record.missing', text(factText(facts, 'consent_id')))]],
    ['not_test', () => [sentence('record.not_test')]],
    ['revision', (facts) => [sentence(
        'record.revision',
        number(factCount(facts, 'revision')),
        number(factCount(facts, 'expected_revision')),
    )]],
    ['store', (facts) => [sentence('record.store', { kind: 'store', code: factText(facts, 'store') })]],
    ['policy', () => [sentence('record.policy')]],
]);

/** What the page did wrong with the privacy signal simulated: each fact that is not what it should be. */
const gpcFailures = (facts: Facts): readonly Sentence[] => [
    ...(factText(facts, 'method') === 'gpc' ? [] : [sentence('gpc.method')]),
    ...(factFlag(facts, 'banner', false) ? [sentence('gpc.banner')] : []),
    ...(factFlag(facts, 'notice', true) ? [] : [sentence('gpc.notice')]),
];

/** A failure the facts do not say more about. */
const GENERIC_FAILURE: readonly Sentence[] = [sentence('failed')];

const orGeneric = (sentences: readonly Sentence[]): readonly Sentence[] =>
    (sentences.length === 0 ? GENERIC_FAILURE : sentences);

const FAILED: { readonly [K in CheckCode]: FactWording } = {
    banner: (facts) => [sentence('banner.failed', names(factList(facts, 'missing')))],
    before: (facts) => {
        const found = factList(facts, 'names');
        const hosts = factList(facts, 'hosts');
        return found.length === 0
            ? GENERIC_FAILURE
            : [
                counted('before.failed', found.length, names(found), names(factList(facts, 'pages'))),
                ...(hosts.length === 0 ? [] : [sentence('before.hosts', names(hosts))]),
                ...undeclared(facts),
            ];
    },
    reject: (facts) => {
        const found = factList(facts, 'names');
        return found.length === 0
            ? GENERIC_FAILURE
            : [counted('reject.failed', found.length, names(found), names(factList(facts, 'where'))), ...undeclared(facts)];
    },
    accept: (facts) => [sentence('accept.failed', { kind: 'categories', codes: factList(facts, 'categories') })],
    record: (facts) => orGeneric(factList(facts, 'problems').flatMap((problem) => RECORD_PROBLEMS.get(problem)?.(facts) ?? [])),
    gpc: (facts) => orGeneric(gpcFailures(facts)),
};

/** Why a check does not apply, by the server's skip reason; a reason not listed reads as plainly not applying. */
const SKIPS: ReadonlyMap<string, Sentence> = new Map([
    ['model_grants', sentence('before.model_grants')],
    ['model_notice', sentence('reject.model_notice')],
    ['signal_off', sentence('gpc.signal_off', { kind: 'step', step: RULES_STEP })],
]);

type StatusWording = (code: CheckCode, result: CheckResult) => Verdict;

const BY_STATUS: { readonly [S in ResultStatus]: StatusWording } = {
    passed: (code, result) => ({ sentences: PASSED[code](result.facts), fix: null }),
    failed: (code, result) => ({
        sentences: FAILED[code](result.facts),
        fix: isFixCode(result.fix) ? result.fix : null,
    }),
    skipped: (_code, result) => ({ sentences: [SKIPS.get(result.reason) ?? sentence('skipped')], fix: null }),
    not_run: () => ({ sentences: [], fix: null }),
};

/** What the step says about one check's result. */
export const verdictOf = (code: CheckCode, result: CheckResult): Verdict => BY_STATUS[result.status](code, result);

/** How a row reads: the result's own status, or where a run that is still going stands with it. */
export type RowState = ResultStatus | 'checking' | 'waiting';

/** Each row's state: a running run is checking the first check without a result, and waits with the ones after. */
export function rowStates(run: CheckRun): ReadonlyMap<CheckCode, RowState> {
    const running = run.outcome === 'running';
    const firstOpen = CHECK_CODES.find((code) => run.results.get(code)?.status === 'not_run');
    return new Map(CHECK_CODES.map((code): [CheckCode, RowState] => {
        const status = run.results.get(code)?.status ?? 'not_run';
        if (!running || status !== 'not_run') {
            return [code, status];
        }
        return [code, code === firstOpen ? 'checking' : 'waiting'];
    }));
}

/** The word at the end of a row; null for a row still waiting. */
export const ROW_WORDS = {
    passed: `${KEY}.word.passed`,
    failed: `${KEY}.word.failed`,
    skipped: `${KEY}.word.skipped`,
    not_run: `${KEY}.word.not_run`,
    checking: `${KEY}.word.checking`,
    waiting: null,
} as const satisfies Record<RowState, string | null>;

/** The title of each row. */
export const ROW_TITLES = {
    banner: `${KEY}.row.banner`,
    before: `${KEY}.row.before`,
    reject: `${KEY}.row.reject`,
    accept: `${KEY}.row.accept`,
    record: `${KEY}.row.record`,
    gpc: `${KEY}.row.gpc`,
} as const satisfies Record<CheckCode, string>;
