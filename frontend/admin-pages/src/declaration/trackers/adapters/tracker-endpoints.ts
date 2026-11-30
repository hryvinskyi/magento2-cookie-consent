/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers tab's endpoints, as the tab needs them, and their adapter over the page's JSON client: each request
 * with a deadline and the caller's signal, its answer parsed before anyone sees it. Every write names the scope whose
 * texts the page shows and answers that scope's trackers after it.
 *
 * - `list`: GET `?store=` → `{"trackers", "changes", "lifetimeDays"}`;
 * - `save`, `remove`: POST → `{"trackers", "changes", "lifetimeDays", "id", "refused"}`;
 * - `suggest`: POST `{"store", "name", "kind", "provider", "initiatorHost", "category", "purpose"}` → text help's answer;
 * - `translate`: POST `{"text", "kind", "from", "to"}` → text help's answer.
 */
import type { JsonClient } from '@hryvinskyi/admin-ui';
import { READ_DEADLINE_MS } from '../../../shared/page-client.ts';
import type { TrackerDraft } from '../domain/tracker-draft.ts';
import type {
    HelpAnswer,
    SuggestRequest,
    TrackerListing,
    TrackerWriteAnswer,
    TranslateRequest,
} from '../domain/tracker-model.ts';
import { parseHelpAnswer, parseTrackerListing, parseTrackerWriteAnswer } from './tracker-data.ts';

export interface TrackerEndpoints {
    list(scope: number, signal: AbortSignal): Promise<TrackerListing>;
    save(scope: number, draft: TrackerDraft, signal: AbortSignal): Promise<TrackerWriteAnswer>;
    remove(scope: number, id: number, signal: AbortSignal): Promise<TrackerWriteAnswer>;
    suggest(request: SuggestRequest, signal: AbortSignal): Promise<HelpAnswer>;
    translate(request: TranslateRequest, signal: AbortSignal): Promise<HelpAnswer>;
}

export type TrackerEndpointName = 'trackers' | 'saveTracker' | 'removeTracker' | 'suggest';

export type TrackerUrls = Readonly<Record<TrackerEndpointName, string>> & {
    /** The address of the translation endpoint text help answers at; absent without text help. */
    readonly translate: string | null;
};

export function httpTrackerEndpoints(client: JsonClient, urls: TrackerUrls): TrackerEndpoints {
    const write = async (url: string, body: Readonly<Record<string, unknown>>, signal: AbortSignal): Promise<TrackerWriteAnswer> =>
        parseTrackerWriteAnswer(await client.post(url, body, { signal }), '$');
    return Object.freeze({
        async list(scope: number, signal: AbortSignal): Promise<TrackerListing> {
            const answer = await client.get(urls.trackers, {
                signal,
                timeoutMs: READ_DEADLINE_MS,
                query: { store: String(scope) },
            });
            return parseTrackerListing(answer, '$');
        },
        save: (scope: number, draft: TrackerDraft, signal: AbortSignal): Promise<TrackerWriteAnswer> =>
            write(
                urls.saveTracker,
                {
                    store: scope,
                    id: draft.id,
                    pattern: draft.pattern.trim(),
                    kind: draft.kind,
                    category: draft.category,
                    provider: draft.provider.trim(),
                    providerUrl: draft.providerUrl.trim(),
                    purpose: draft.purpose.trim(),
                    retention: draft.retention.trim(),
                },
                signal,
            ),
        remove: (scope: number, id: number, signal: AbortSignal): Promise<TrackerWriteAnswer> =>
            write(urls.removeTracker, { store: scope, id }, signal),
        async suggest(request: SuggestRequest, signal: AbortSignal): Promise<HelpAnswer> {
            return parseHelpAnswer(
                await client.post(
                    urls.suggest,
                    {
                        store: request.scope,
                        name: request.name,
                        kind: request.kind,
                        provider: request.provider,
                        initiatorHost: '',
                        category: request.category,
                        purpose: request.purpose,
                    },
                    { signal },
                ),
                '$',
            );
        },
        async translate(request: TranslateRequest, signal: AbortSignal): Promise<HelpAnswer> {
            if (urls.translate === null) {
                return { outcome: 'not_configured', text: '', category: '', provider: '', providerUrl: '', retention: '', reason: '' };
            }
            return parseHelpAnswer(
                await client.post(
                    urls.translate,
                    { text: request.text, kind: request.kind, from: request.from, to: request.to },
                    { signal },
                ),
                '$',
            );
        },
    });
}
