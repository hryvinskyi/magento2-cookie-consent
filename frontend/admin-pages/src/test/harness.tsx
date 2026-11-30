/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Overview for tests: drawn inside the providers the page gives it, with every phrase of the page's contract
 * (`Test/_contract/admin-pages/overview-phrases.json`) worded as its own key followed by its placeholders, a
 * translator that records each phrase it reads and each one it lacks, an admin in British English in Berlin, a fixed
 * clock (14 November 2026, 16:00 in Berlin) and endpoints a test scripts.
 */
import { readFileSync } from 'node:fs';
import { render, type RenderResult } from '@testing-library/preact';
import { createTranslator, KitProvider, type Kit, type Logger } from '@hryvinskyi/admin-ui';
import { createFormat } from '../shared/format.ts';
import { PageProvider, type Page } from '../shared/ui/page-context.tsx';
import type { OverviewEndpoints } from '../overview/adapters/overview-endpoints.ts';
import { parseOverviewData } from '../overview/adapters/overview-data.ts';
import { OverviewPage } from '../overview/ui/OverviewPage.tsx';

const PHRASES = new URL('../../../../Test/_contract/admin-pages/overview-phrases.json', import.meta.url);

/** 14 November 2026, 15:00 UTC: 16:00 in Berlin. */
export const NOW = 1_794_668_400;
export const LOCALE = 'en_GB';
export const TIME_ZONE = 'Europe/Berlin';

/** The page's phrase keys, as its contract lists them. */
export function contractKeys(): readonly string[] {
    const value: unknown = JSON.parse(readFileSync(PHRASES, 'utf8'));
    const keys: unknown = typeof value === 'object' && value !== null ? Reflect.get(value, 'keys') : undefined;
    if (!Array.isArray(keys) || !keys.every((key: unknown): key is string => typeof key === 'string')) {
        throw new Error('overview-phrases.json: expected {"keys": [string, …]}');
    }
    return keys;
}

/** A phrase as tests word it: its key, then its placeholders, so a filled value shows after the key. */
export const wording = (key: string): string => `${key} %1 %2 %3`;

/** Every phrase of the contract, worded as tests word them. */
export const contractPhrases = (): Readonly<Record<string, string>> =>
    Object.fromEntries(contractKeys().map((key) => [key, wording(key)]));

/** Which phrases the page read, and which it asked for that the document lacked. */
export interface PhraseLog {
    readonly read: Set<string>;
    readonly missing: Set<string>;
}

export const phraseLog = (): PhraseLog => ({ read: new Set(), missing: new Set() });

/** The contract's phrases, recording each one read. */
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
}

/** The kit as a test provides it: its chart share worded, its other phrases read as their keys. */
export function testKit(): Kit {
    return {
        locale: LOCALE,
        translator: createTranslator({
            locale: LOCALE,
            phrases: new Map([['kit.chart.share', '%1%'], ['kit.state.retry', 'Try again']]),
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

/** Endpoints that fail the test when called, for a state that must not ask the server anything. */
export const silentEndpoints: OverviewEndpoints = Object.freeze({
    choices: () => Promise.reject(new Error('The choices endpoint was not to be called')),
    status: () => Promise.reject(new Error('The status endpoint was not to be called')),
});

export interface DrawOptions {
    readonly log?: PhraseLog;
    readonly endpoints?: OverviewEndpoints;
    readonly logger?: Logger;
}

/** The Overview drawn from raw data as the server prints it. */
export function drawOverview(data: unknown, options: DrawOptions = {}): RenderResult {
    const log = options.log ?? phraseLog();
    return render(
        <KitProvider kit={testKit()}>
            <PageProvider page={testPage(log)}>
                <OverviewPage
                    data={parseOverviewData(data, '$.data')}
                    endpoints={options.endpoints ?? silentEndpoints}
                    logger={options.logger ?? { error: () => undefined }}
                />
            </PageProvider>
        </KitProvider>,
    );
}
