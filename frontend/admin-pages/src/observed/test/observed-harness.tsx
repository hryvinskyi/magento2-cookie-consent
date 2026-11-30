/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page for tests: drawn inside the providers the island gives it, with every phrase of the page's
 * contract (`Test/_contract/admin-pages/observed-phrases.json`) worded as its own key followed by its placeholders, a
 * translator that records each phrase it reads and each one it lacks, an admin in British English in Berlin, a fixed
 * clock, and endpoints and a timer a test scripts.
 */
import { readFileSync } from 'node:fs';
import { render, type RenderResult } from '@testing-library/preact';
import { createTranslator, KitProvider, type Kit } from '@hryvinskyi/admin-ui';
import { createFormat } from '../../shared/format.ts';
import { PageProvider, type Page } from '../../shared/ui/page-context.tsx';
import { parseObservedDocument } from '../adapters/observed-document.ts';
import type { ListQuery, ObservedEndpoints, Scheduler } from '../application/ports.ts';
import type { DeclareCommand } from '../domain/declare-draft.ts';
import type { Counts, DeclareOutcome, HelpAnswer, ListAnswer, StartAnswer, SuggestRequest } from '../domain/model.ts';
import { ObservedEnvProvider } from '../ui/observed-env.tsx';
import { observedEnv } from '../ui/ObservedIsland.tsx';
import { ObservedPage } from '../ui/ObservedPage.tsx';
import { NOW, observedDocument } from './observed-fixtures.ts';

const PHRASES = new URL('../../../../../Test/_contract/admin-pages/observed-phrases.json', import.meta.url);

export const LOCALE = 'en_GB';
export const TIME_ZONE = 'Europe/Berlin';
export const BASE = 'https://admin.test/admin/hryvinskyi_cookieconsent/observed/index/key/0a1b2c/';

/** The page's phrase keys, as its contract lists them. */
export function contractKeys(): readonly string[] {
    const value: unknown = JSON.parse(readFileSync(PHRASES, 'utf8'));
    const keys: unknown = typeof value === 'object' && value !== null ? Reflect.get(value, 'keys') : undefined;
    if (!Array.isArray(keys) || !keys.every((key: unknown): key is string => typeof key === 'string')) {
        throw new Error('observed-phrases.json: expected {"keys": [string, …]}');
    }
    return keys;
}

/** A phrase as tests word it: its key, then its placeholders, so a filled value shows after the key. */
export const wording = (key: string): string => `${key} %1 %2 %3 %4 %5`;

/** What a phrase reads as once filled: its key and the values, the unused placeholders left as they are. */
export function worded(key: string, ...values: readonly string[]): string {
    const filled = [1, 2, 3, 4, 5].map((place) => values[place - 1] ?? `%${place}`);
    return `${key} ${filled.join(' ')}`;
}

export const contractPhrases = (): Readonly<Record<string, string>> =>
    Object.fromEntries(contractKeys().map((key) => [key, wording(key)]));

export interface PhraseLog {
    readonly read: Set<string>;
    readonly missing: Set<string>;
}

export const phraseLog = (): PhraseLog => ({ read: new Set(), missing: new Set() });

class RecordingPhrases extends Map<string, string> {
    readonly #log: PhraseLog;

    constructor(log: PhraseLog) {
        super(Object.entries(contractPhrases()));
        this.#log = log;
    }

    override get(key: string): string | undefined {
        this.#log.read.add(key);
        return super.get(key);
    }

    override has(key: string): boolean {
        this.#log.read.add(key);
        return super.has(key);
    }
}

/** The kit as a test provides it: a row's checkbox named after the row, its other phrases read as their keys. */
export function testKit(): Kit {
    return {
        locale: LOCALE,
        translator: createTranslator({
            locale: LOCALE,
            phrases: new Map([['kit.state.retry', 'Try again'], ['kit.select.row', 'Select %1']]),
            onMissing: () => undefined,
        }),
    };
}

export function testPage(log: PhraseLog): Page {
    return {
        translator: createTranslator({
            locale: LOCALE,
            phrases: new RecordingPhrases(log),
            onMissing: (key: string): void => {
                log.missing.add(key);
            },
        }),
        format: createFormat(LOCALE, TIME_ZONE),
        clock: { now: () => NOW },
    };
}

interface Deferred<T> {
    readonly promise: Promise<T>;
    resolve(value: T): void;
    reject(error: unknown): void;
}

export function deferred<T>(): Deferred<T> {
    let resolve: (value: T) => void = () => undefined;
    let reject: (error: unknown) => void = () => undefined;
    const promise = new Promise<T>((done, fail) => {
        resolve = done;
        reject = fail;
    });
    return { promise, resolve, reject };
}

export interface Call<A, T> {
    readonly args: A;
    readonly signal: AbortSignal;
    readonly answer: Deferred<T>;
}

type Written = { readonly outcome: DeclareOutcome; readonly counts: Counts };
type WrittenMany = { readonly outcomes: readonly DeclareOutcome[]; readonly counts: Counts };

/** Endpoints whose every call waits for the test to answer it, each call kept in order. */
export interface Scripted {
    readonly endpoints: ObservedEndpoints;
    readonly list: Call<ListQuery, ListAnswer>[];
    readonly declare: Call<DeclareCommand, Written>[];
    readonly declareMany: Call<{ readonly ids: readonly number[]; readonly category: string }, WrittenMany>[];
    readonly ignore: Call<readonly number[], Counts>[];
    readonly restore: Call<number, Counts>[];
    readonly undo: Call<number, Counts>[];
    readonly review: Call<number, Counts>[];
    readonly startCollecting: Call<null, StartAnswer>[];
    readonly suggest: Call<SuggestRequest, HelpAnswer>[];
    readonly raise: Call<number, number>[];
}

export function scripted(): Scripted {
    const calls: Omit<Scripted, 'endpoints'> = {
        list: [],
        declare: [],
        declareMany: [],
        ignore: [],
        restore: [],
        undo: [],
        review: [],
        startCollecting: [],
        suggest: [],
        raise: [],
    };
    const ask = <A, T>(list: Call<A, T>[], args: A, signal: AbortSignal): Promise<T> => {
        const answer = deferred<T>();
        list.push({ args, signal, answer });
        return answer.promise;
    };
    return {
        ...calls,
        endpoints: {
            list: (query, signal) => ask(calls.list, query, signal),
            declare: (command, signal) => ask(calls.declare, command, signal),
            declareMany: (ids, category, signal) => ask(calls.declareMany, { ids, category }, signal),
            ignore: (ids, signal) => ask(calls.ignore, ids, signal),
            restore: (id, signal) => ask(calls.restore, id, signal),
            undo: (trackerId, signal) => ask(calls.undo, trackerId, signal),
            review: (trackerId, signal) => ask(calls.review, trackerId, signal),
            startCollecting: (signal) => ask(calls.startCollecting, null, signal),
            suggest: (request, signal) => ask(calls.suggest, request, signal),
            raise: (seen, signal) => ask(calls.raise, seen, signal),
        },
    };
}

/** The last call of a list, which a test expects to be there. */
export function last<A, T>(list: readonly Call<A, T>[]): Call<A, T> {
    const call = list[list.length - 1];
    if (call === undefined) {
        throw new Error('No call was made.');
    }
    return call;
}

/** A timer the test runs by hand. */
export interface ManualScheduler extends Scheduler {
    pending(): readonly number[];
    runAll(): void;
}

export function manualScheduler(): ManualScheduler {
    const waits = new Map<number, { readonly ms: number; readonly work: () => void }>();
    let next = 0;
    return {
        after(ms: number, work: () => void): () => void {
            const id = next;
            next += 1;
            waits.set(id, { ms, work });
            return () => {
                waits.delete(id);
            };
        },
        pending: () => [...waits.values()].map((wait) => wait.ms),
        runAll(): void {
            const due = [...waits.entries()];
            waits.clear();
            due.forEach(([, wait]) => wait.work());
        },
    };
}

export interface DrawOptions {
    readonly log?: PhraseLog;
    readonly calls?: Scripted;
    readonly scheduler?: Scheduler;
}

/** The Observed page drawn from raw data as the server prints it. */
export function drawObserved(data: unknown, options: DrawOptions = {}): RenderResult {
    const log = options.log ?? phraseLog();
    const document = parseObservedDocument(observedDocument(data, {}));
    return render(
        <KitProvider kit={testKit()}>
            <PageProvider page={testPage(log)}>
                <ObservedEnvProvider env={observedEnv(document, LOCALE, BASE)}>
                    <ObservedPage
                        data={document.data}
                        endpoints={(options.calls ?? scripted()).endpoints}
                        scheduler={options.scheduler ?? manualScheduler()}
                        logger={{ error: () => undefined }}
                    />
                </ObservedEnvProvider>
            </PageProvider>
        </KitProvider>,
    );
}
