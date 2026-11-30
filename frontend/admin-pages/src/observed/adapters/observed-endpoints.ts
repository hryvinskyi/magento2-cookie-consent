/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page's endpoints over the page's JSON client: each request with a deadline and the caller's signal,
 * its answer parsed before anyone sees it.
 *
 * - `list`: GET `?tab=&q=&flagged=0|1&offset=` → a page of the tab and the counts;
 * - `declare`: POST the drawer's declaration → the outcome and the counts;
 * - `declareMany`: POST `{"ids", "category"}` → an outcome for each and the counts;
 * - `ignore`: POST `{"ids"}`; `restore`: POST `{"id"}`; `undo`, `review`: POST `{"tracker"}` → the counts;
 * - `startCollecting`: POST `{}` → how collection stands;
 * - `suggest`: POST `{"store": 0, "name", "kind", "provider", "initiatorHost", "category", "purpose"}` → text help's answer;
 * - `raise`: POST `{"seen"}` → the revision after it.
 *
 * Nothing is retried here: a read that failed is tried again by the person, and a write is never repeated by itself.
 */
import type { JsonClient } from '@hryvinskyi/admin-ui';
import { READ_DEADLINE_MS } from '../../shared/page-client.ts';
import type { ListQuery, ObservedEndpoints } from '../application/ports.ts';
import type { DeclareCommand } from '../domain/declare-draft.ts';
import type { SuggestRequest } from '../domain/model.ts';
import {
    parseCountsAnswer,
    parseDeclareAnswer,
    parseHelpAnswer,
    parseListAnswer,
    parseManyAnswer,
    parseRaiseAnswer,
    parseStartAnswer,
} from './observed-data.ts';
import type { ObservedEndpointName } from './observed-document.ts';

/** How long a write may take: a bulk declaration runs one transaction per name. */
export const WRITE_DEADLINE_MS = 30_000;

/** How long a suggestion may take: text help may ask a service that answers slowly. */
export const SUGGEST_DEADLINE_MS = 30_000;

/** The default texts: a suggestion is written in the default language. */
const DEFAULT_TEXTS = 0;

/** The list's query as the endpoint reads it. */
export function listParams(query: ListQuery): Readonly<Record<string, string>> {
    return {
        tab: query.tab,
        q: query.search.trim(),
        flagged: query.flagged ? '1' : '0',
        offset: String(query.offset),
    };
}

export function httpObservedEndpoints(client: JsonClient, url: (name: ObservedEndpointName) => string): ObservedEndpoints {
    const write = (name: ObservedEndpointName, body: unknown, signal: AbortSignal, timeoutMs = WRITE_DEADLINE_MS): Promise<unknown> =>
        client.post(url(name), body, { signal, timeoutMs });

    return Object.freeze({
        async list(query: ListQuery, signal: AbortSignal) {
            return parseListAnswer(await client.get(url('list'), { signal, timeoutMs: READ_DEADLINE_MS, query: listParams(query) }));
        },
        async declare(command: DeclareCommand, signal: AbortSignal) {
            return parseDeclareAnswer(await write('declare', command, signal));
        },
        async declareMany(ids: readonly number[], category: string, signal: AbortSignal) {
            return parseManyAnswer(await write('declareMany', { ids, category }, signal));
        },
        async ignore(ids: readonly number[], signal: AbortSignal) {
            return parseCountsAnswer(await write('ignore', { ids }, signal));
        },
        async restore(id: number, signal: AbortSignal) {
            return parseCountsAnswer(await write('restore', { id }, signal));
        },
        async undo(trackerId: number, signal: AbortSignal) {
            return parseCountsAnswer(await write('undo', { tracker: trackerId }, signal));
        },
        async review(trackerId: number, signal: AbortSignal) {
            return parseCountsAnswer(await write('review', { tracker: trackerId }, signal));
        },
        async startCollecting(signal: AbortSignal) {
            return parseStartAnswer(await write('startCollecting', {}, signal));
        },
        async suggest(request: SuggestRequest, signal: AbortSignal) {
            const body = {
                store: DEFAULT_TEXTS,
                name: request.name,
                kind: request.kind,
                provider: request.provider,
                initiatorHost: request.host,
                category: request.category,
                purpose: request.purpose,
            };
            return parseHelpAnswer(await write('suggest', body, signal, SUGGEST_DEADLINE_MS));
        },
        async raise(seen: number, signal: AbortSignal) {
            return parseRaiseAnswer(await write('raise', { seen }, signal));
        },
    });
}
