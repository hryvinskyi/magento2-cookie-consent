/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking rules page for tests: drawn inside the providers the page gives it, with every phrase of the page's
 * contract (`Test/_contract/admin-pages/rules-phrases.json`) worded as its own key followed by its placeholders, a
 * translator that records each phrase it reads and each one it lacks, an admin in British English in Berlin, a fixed
 * clock, and endpoints a test scripts: every call waits until the test answers it.
 */
import { readFileSync } from 'node:fs';
import { render, type RenderResult } from '@testing-library/preact';
import { createTranslator, KitProvider, type Logger } from '@hryvinskyi/admin-ui';
import { createFormat } from '../../shared/format.ts';
import { PageProvider, type Page } from '../../shared/ui/page-context.tsx';
import { LOCALE, NOW, TIME_ZONE, testKit, wording, type PhraseLog } from '../../test/harness.tsx';
import type { RulesEndpoints } from '../adapters/rules-endpoints.ts';
import type { Listing, WriteAnswer } from '../domain/model.ts';
import type { SaveBody } from '../domain/rule-draft.ts';
import { RulesPage } from '../ui/RulesPage.tsx';
import { parsedData } from './rules-fixtures.ts';

const PHRASES = new URL('../../../../../Test/_contract/admin-pages/rules-phrases.json', import.meta.url);

/** The page's phrase keys, as its contract lists them. */
export function rulesKeys(): readonly string[] {
    const value: unknown = JSON.parse(readFileSync(PHRASES, 'utf8'));
    const keys: unknown = typeof value === 'object' && value !== null ? Reflect.get(value, 'keys') : undefined;
    if (!Array.isArray(keys) || !keys.every((key: unknown): key is string => typeof key === 'string')) {
        throw new Error('rules-phrases.json: expected {"keys": [string, …]}');
    }
    return keys;
}

/** Every phrase of the contract, worded as tests word them. */
export const rulesPhrases = (): Readonly<Record<string, string>> =>
    Object.fromEntries(rulesKeys().map((key) => [key, wording(key)]));

class RecordingPhrases extends Map<string, string> {
    readonly #log: PhraseLog;

    constructor(log: PhraseLog) {
        super(Object.entries(rulesPhrases()));
        this.#log = log;
    }

    override get(key: string): string | undefined {
        this.#log.read.add(key);
        return super.get(key);
    }
}

function testPage(log: PhraseLog): Page {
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

export interface Deferred<T> {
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

export interface Call {
    readonly name: string;
    readonly args: readonly unknown[];
    readonly signal: AbortSignal;
    readonly answer: Deferred<Listing | WriteAnswer>;
}

export interface Scripted {
    readonly endpoints: RulesEndpoints;
    readonly calls: Call[];
    /** The calls of one endpoint, in the order made. */
    of(name: string): Call[];
}

/** Endpoints whose every call waits for the test to answer it. */
export function scripted(): Scripted {
    const calls: Call[] = [];
    function call<T extends Listing | WriteAnswer>(name: string, args: readonly unknown[], signal: AbortSignal): Promise<T> {
        const answer = deferred<T>();
        calls.push({
            name,
            args,
            signal,
            answer: { promise: answer.promise, resolve: (value) => answer.resolve(value as T), reject: answer.reject },
        });
        return answer.promise;
    }
    return {
        calls,
        of: (name) => calls.filter((made) => made.name === name),
        endpoints: {
            list: (signal) => call('list', [], signal),
            save: (body: SaveBody, signal) => call('save', [body], signal),
            toggle: (id, on, signal) => call('toggle', [id, on], signal),
            changeCategory: (id, category, signal) => call('category', [id, category], signal),
            remove: (id, signal) => call('delete', [id], signal),
        },
    };
}

export interface DrawOptions {
    readonly log: PhraseLog;
    readonly endpoints?: RulesEndpoints;
    readonly logger?: Logger;
}

/** The page drawn from raw data as the server prints it. */
export function drawRules(data: unknown, options: DrawOptions): RenderResult {
    return render(
        <KitProvider kit={testKit()}>
            <PageProvider page={testPage(options.log)}>
                <RulesPage
                    data={parsedData(data)}
                    endpoints={options.endpoints ?? scripted().endpoints}
                    logger={options.logger ?? { error: () => undefined }}
                />
            </PageProvider>
        </KitProvider>,
    );
}
