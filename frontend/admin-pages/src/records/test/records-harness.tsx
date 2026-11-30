/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Records page for tests: drawn inside the providers the page gives it, with every phrase of the page's contract
 * (`Test/_contract/admin-pages/records-phrases.json`) worded as its own key followed by its placeholders, a
 * translator that records each phrase it reads and each one it lacks, an admin in British English in Berlin, a fixed
 * clock, and endpoints, a timer, a page visibility and a clipboard a test scripts.
 */
import { readFileSync } from 'node:fs';
import { render, type RenderResult } from '@testing-library/preact';
import { createTranslator, KitProvider, type Kit } from '@hryvinskyi/admin-ui';
import { createFormat } from '../../shared/format.ts';
import { PageProvider, type Page } from '../../shared/ui/page-context.tsx';
import { createRecordTime } from '../adapters/record-time.ts';
import { parseRecordsData } from '../adapters/records-data.ts';
import { recordsAddresses, type RecordsEndpoints } from '../adapters/records-endpoints.ts';
import type { Clipboard, Scheduler, Visibility } from '../application/ports.ts';
import type { ConsentId, ExportState, Filters, OpenedRecord, RecordList } from '../domain/model.ts';
import { RecordsEnvProvider } from '../ui/records-context.tsx';
import { RecordsPage } from '../ui/RecordsPage.tsx';
import { recordsDocument } from './records-fixtures.ts';

const PHRASES = new URL('../../../../../Test/_contract/admin-pages/records-phrases.json', import.meta.url);

/** 14 November 2026, 15:00 UTC: 16:00 in Berlin. */
export const NOW = 1_794_668_400;
export const LOCALE = 'en_GB';
export const TIME_ZONE = 'Europe/Berlin';

/** The page's phrase keys, as its contract lists them. */
export function contractKeys(): readonly string[] {
    const value: unknown = JSON.parse(readFileSync(PHRASES, 'utf8'));
    const keys: unknown = typeof value === 'object' && value !== null ? Reflect.get(value, 'keys') : undefined;
    if (!Array.isArray(keys) || !keys.every((key: unknown): key is string => typeof key === 'string')) {
        throw new Error('records-phrases.json: expected {"keys": [string, …]}');
    }
    return keys;
}

/** A phrase as tests word it: its key, then its placeholders, so a filled value shows after the key. */
export const wording = (key: string): string => `${key} %1 %2 %3`;

/** Every phrase of the contract, worded as tests word them. */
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

/** The kit as a test provides it: its pager worded, its other phrases read as their keys. */
export function testKit(): Kit {
    return {
        locale: LOCALE,
        translator: createTranslator({
            locale: LOCALE,
            phrases: new Map([['kit.pager.range', '%1–%2 of %3'], ['kit.state.retry', 'Try again']]),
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

/** Endpoints whose every call waits for the test to answer it, each call kept in order. */
export interface Scripted {
    readonly endpoints: RecordsEndpoints;
    readonly search: Call<{ readonly filters: Filters; readonly before: number | null }, RecordList>[];
    readonly find: Call<ConsentId, OpenedRecord>[];
    readonly detail: Call<ConsentId, OpenedRecord>[];
    readonly erase: Call<ConsentId, number>[];
    readonly startExport: Call<Filters, ExportState>[];
    readonly exportStatus: Call<number, ExportState>[];
    readonly cancelExport: Call<number, ExportState>[];
}

export function scripted(): Scripted {
    const calls: Omit<Scripted, 'endpoints'> = {
        search: [],
        find: [],
        detail: [],
        erase: [],
        startExport: [],
        exportStatus: [],
        cancelExport: [],
    };
    const ask = <A, T>(list: Call<A, T>[], args: A, signal: AbortSignal): Promise<T> => {
        const answer = deferred<T>();
        list.push({ args, signal, answer });
        return answer.promise;
    };
    return {
        ...calls,
        endpoints: {
            search: (filters, before, signal) => ask(calls.search, { filters, before }, signal),
            find: (id, signal) => ask(calls.find, id, signal),
            detail: (id, signal) => ask(calls.detail, id, signal),
            erase: (id, signal) => ask(calls.erase, id, signal),
            startExport: (filters, signal) => ask(calls.startExport, filters, signal),
            exportStatus: (id, signal) => ask(calls.exportStatus, id, signal),
            cancelExport: (id, signal) => ask(calls.cancelExport, id, signal),
        },
    };
}

/** A timer the test runs by hand. */
export interface ManualScheduler extends Scheduler {
    /** The waits scheduled and not yet run nor cancelled. */
    pending(): readonly number[];
    /** Runs every wait scheduled now. */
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

/** A page visibility the test switches. */
export interface SwitchedVisibility extends Visibility {
    set(visible: boolean): void;
}

export function switchedVisibility(): SwitchedVisibility {
    let visible = true;
    const listeners = new Set<() => void>();
    return {
        visible: () => visible,
        subscribe(changed: () => void): () => void {
            listeners.add(changed);
            return () => listeners.delete(changed);
        },
        set(value: boolean): void {
            visible = value;
            listeners.forEach((listener) => listener());
        },
    };
}

export interface RecordingClipboard extends Clipboard {
    readonly written: string[];
}

export function recordingClipboard(refuse = false): RecordingClipboard {
    const written: string[] = [];
    return {
        written,
        write: (text: string): Promise<void> => {
            written.push(text);
            return refuse ? Promise.reject(new Error('refused')) : Promise.resolve();
        },
    };
}

export interface DrawOptions {
    readonly log?: PhraseLog;
    readonly calls?: Scripted;
    readonly scheduler?: Scheduler;
    readonly visibility?: Visibility;
    readonly clipboard?: Clipboard;
}

const DOCUMENT_URLS = recordsDocument({}, {});

const fixtureUrl = (name: string): string => {
    const urls = DOCUMENT_URLS['urls'];
    const address: unknown = typeof urls === 'object' && urls !== null ? Reflect.get(urls, name) : undefined;
    return typeof address === 'string' ? address : '';
};

/** The Records page drawn from raw data as the server prints it. */
export function drawRecords(data: unknown, options: DrawOptions = {}): RenderResult {
    const log = options.log ?? phraseLog();
    const parsed = parseRecordsData(data, '$.data');
    const env = {
        time: createRecordTime(LOCALE, TIME_ZONE),
        stores: new Map(parsed.stores.map((store) => [store.id, store])),
        addresses: recordsAddresses(fixtureUrl, 'https://admin.test/admin/cookieconsent/records/index/'),
        clipboard: options.clipboard ?? recordingClipboard(),
    };
    return render(
        <KitProvider kit={testKit()}>
            <PageProvider page={testPage(log)}>
                <RecordsEnvProvider env={env}>
                    <RecordsPage
                        data={parsed}
                        endpoints={(options.calls ?? scripted()).endpoints}
                        scheduler={options.scheduler ?? manualScheduler()}
                        visibility={options.visibility ?? switchedVisibility()}
                        logger={{ error: () => undefined }}
                    />
                </RecordsEnvProvider>
            </PageProvider>
        </KitProvider>,
    );
}
