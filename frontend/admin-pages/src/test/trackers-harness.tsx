/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration with its Trackers tab for tests: the page drawn inside the providers it is given, with every
 * phrase of the page's two contracts (the page's and the tab's) worded as its own key followed by its placeholders,
 * a translator that records each phrase it reads and each it lacks, an admin in British English in Berlin, endpoints
 * of the categories and of the trackers a test scripts (each call waits until the test answers it), and the tab's
 * shared state started on what an address would ask.
 */
import { readFileSync } from 'node:fs';
import { render, type RenderResult } from '@testing-library/preact';
import { createTranslator, KitProvider, type Logger } from '@hryvinskyi/admin-ui';
import { createFormat } from '../shared/format.ts';
import { PageProvider, type Page } from '../shared/ui/page-context.tsx';
import { createTrackerStore, type TrackerStore } from '../declaration/trackers/application/tracker-store.ts';
import type { TrackerEndpoints } from '../declaration/trackers/adapters/tracker-endpoints.ts';
import { deepLinkOf } from '../declaration/trackers/adapters/deep-link.ts';
import type {
    HelpAnswer,
    SuggestRequest,
    TrackerListing,
    TrackerWriteAnswer,
    TranslateRequest,
} from '../declaration/trackers/domain/tracker-model.ts';
import { trackerSlots } from '../declaration/trackers/ui/tracker-slots.tsx';
import type { DeclarationData } from '../declaration/domain/model.ts';
import { DeclarationPage, type DeclarationSlots } from '../declaration/ui/DeclarationPage.tsx';
import { declarationKeys, deferred, scripted as scriptedDeclaration, type Deferred, type Scripted } from './declaration-harness.tsx';
import { contractData, parsedData } from './declaration-fixtures.ts';
import { LOCALE, NOW, TIME_ZONE, testKit, wording, type PhraseLog } from './harness.tsx';

const PHRASES = new URL('../../../../Test/_contract/admin-pages/declaration-trackers-phrases.json', import.meta.url);

/** The Trackers tab's phrase keys, as its contract lists them. */
export function trackerKeys(): readonly string[] {
    const value: unknown = JSON.parse(readFileSync(PHRASES, 'utf8'));
    const keys: unknown = typeof value === 'object' && value !== null ? Reflect.get(value, 'keys') : undefined;
    if (!Array.isArray(keys) || !keys.every((key: unknown): key is string => typeof key === 'string')) {
        throw new Error('declaration-trackers-phrases.json: expected {"keys": [string, …]}');
    }
    return keys;
}

/**
 * The keys of the drawer's words and of what a write comes to, which `tracker-drawer.test.tsx` reads; the tab's
 * other words are read by `trackers-tab.test.tsx`. Each file runs in a process of its own, so each checks its part.
 */
const DRAWER_KEY = /^declaration\.trackers\.(drawer|error|help|refused|pattern)\.|^declaration\.trackers\.(done\.(added|saved|removed)|failed\.write)$/;

/** The phrase keys of the drawer's test, or of the tab's. */
export const trackerKeysOf = (part: 'drawer' | 'tab'): readonly string[] =>
    trackerKeys().filter((key) => DRAWER_KEY.test(key) === (part === 'drawer'));

const everyPhrase = (): Readonly<Record<string, string>> =>
    Object.fromEntries([...declarationKeys(), ...trackerKeys()].map((key) => [key, wording(key)]));

class RecordingPhrases extends Map<string, string> {
    readonly #log: PhraseLog;

    constructor(log: PhraseLog) {
        super(Object.entries(everyPhrase()));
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

type Answer = TrackerListing | TrackerWriteAnswer | HelpAnswer;

export interface TrackerCall {
    readonly name: string;
    readonly args: readonly unknown[];
    readonly signal: AbortSignal;
    readonly answer: Deferred<Answer>;
}

export interface ScriptedTrackers {
    readonly endpoints: TrackerEndpoints;
    readonly calls: TrackerCall[];
    /** The calls of one endpoint, in the order made. */
    of(name: string): TrackerCall[];
}

/** Tracker endpoints whose every call waits for the test to answer it. */
export function scriptedTrackers(): ScriptedTrackers {
    const calls: TrackerCall[] = [];
    function call<T extends Answer>(name: string, args: readonly unknown[], signal: AbortSignal): Promise<T> {
        const answer = deferred<T>();
        calls.push({
            name,
            args,
            signal,
            answer: {
                promise: answer.promise,
                resolve: (value) => answer.resolve(value as T),
                reject: answer.reject,
            },
        });
        return answer.promise;
    }
    return {
        calls,
        of: (name) => calls.filter((made) => made.name === name),
        endpoints: {
            list: (scope, signal) => call('list', [scope], signal),
            save: (scope, draft, signal) => call('save', [scope, { ...draft }], signal),
            remove: (scope, id, signal) => call('remove', [scope, id], signal),
            suggest: (request: SuggestRequest, signal) => call('suggest', [{ ...request }], signal),
            translate: (request: TranslateRequest, signal) => call('translate', [{ ...request }], signal),
        },
    };
}

export interface DrawTrackersOptions {
    readonly log: PhraseLog;
    readonly trackers?: ScriptedTrackers;
    readonly declaration?: Scripted;
    readonly logger?: Logger;
    /** The page's raw data; the contract's by default. */
    readonly data?: Record<string, unknown>;
    /** The address's query string. */
    readonly search?: string;
}

export interface DrawnTrackers {
    readonly result: RenderResult;
    readonly trackers: ScriptedTrackers;
    readonly declaration: Scripted;
    readonly store: TrackerStore;
}

export interface DrawSlotsOptions {
    readonly log: PhraseLog;
    readonly declaration: Scripted;
    readonly data: DeclarationData;
    readonly logger?: Logger;
}

/** The Declaration drawn with the slots it is given, inside the providers the page gives it. */
export function drawSlots(slots: DeclarationSlots, options: DrawSlotsOptions): RenderResult {
    return render(
        <KitProvider kit={testKit()}>
            <PageProvider page={testPage(options.log)}>
                <DeclarationPage
                    data={options.data}
                    endpoints={options.declaration.endpoints}
                    logger={options.logger ?? { error: () => undefined }}
                    slots={slots}
                    orderDelayMs={0}
                />
            </PageProvider>
        </KitProvider>,
    );
}

/** The Declaration drawn with its Trackers tab from raw data as the server prints it. */
export function drawTrackers(options: DrawTrackersOptions): DrawnTrackers {
    const trackers = options.trackers ?? scriptedTrackers();
    const declaration = options.declaration ?? scriptedDeclaration();
    const logger = options.logger ?? { error: () => undefined };
    const data = parsedData(options.data ?? contractData());
    const link = deepLinkOf(options.search ?? '');
    const startScope = link.store !== null && data.stores.some((view) => view.id === link.store) ? link.store : null;
    const store = createTrackerStore(
        { endpoints: trackers.endpoints, raise: declaration.endpoints.raise, logger },
        { scope: 0, filter: link.filter ?? 'all', tracker: link.tracker },
    );
    const slots = trackerSlots({ store, textHelp: data.textHelp, stores: data.stores, defaultLocale: data.defaultLocale, startScope });
    const result = drawSlots(slots, { log: options.log, declaration, data, logger });
    return { result, trackers, declaration, store };
}
