/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration's endpoints, as the page needs them, and their adapter over the page's JSON client: each request
 * with a deadline and the caller's signal, its answer parsed before anyone sees it. Every write names the scope whose
 * texts the page shows, and answers that scope's categories after it.
 *
 * - `categories`: GET `?store=` → `{"categories", "revision"}`;
 * - `add`, `texts`, `offered`, `reorder`, `delete`: POST → `{"categories", "revision", "code", "refused"}`;
 * - `raise`: POST `{"seen"}` → `{"current", "since", "raised"}`.
 */
import type { JsonClient } from '@hryvinskyi/admin-ui';
import { READ_DEADLINE_MS } from '../../shared/page-client.ts';
import type { Listing, RaiseAnswer, WriteAnswer } from '../domain/model.ts';
import { parseListing, parseRaiseAnswer, parseWriteAnswer } from './declaration-data.ts';

export interface DeclarationEndpoints {
    categories(scope: number, signal: AbortSignal): Promise<Listing>;
    add(scope: number, name: string, description: string, signal: AbortSignal): Promise<WriteAnswer>;
    texts(scope: number, code: string, name: string, description: string, signal: AbortSignal): Promise<WriteAnswer>;
    offered(scope: number, code: string, offered: boolean, signal: AbortSignal): Promise<WriteAnswer>;
    reorder(scope: number, codes: readonly string[], signal: AbortSignal): Promise<WriteAnswer>;
    remove(scope: number, code: string, signal: AbortSignal): Promise<WriteAnswer>;
    raise(seen: number, signal: AbortSignal): Promise<RaiseAnswer>;
}

export type DeclarationEndpointName = 'categories' | 'add' | 'texts' | 'offered' | 'reorder' | 'delete' | 'raise';

export type DeclarationUrls = Readonly<Record<DeclarationEndpointName, string>>;

export function httpDeclarationEndpoints(client: JsonClient, urls: DeclarationUrls): DeclarationEndpoints {
    const write = async (url: string, body: Readonly<Record<string, unknown>>, signal: AbortSignal): Promise<WriteAnswer> =>
        parseWriteAnswer(await client.post(url, body, { signal }), '$');
    return Object.freeze({
        async categories(scope: number, signal: AbortSignal): Promise<Listing> {
            const answer = await client.get(urls.categories, { signal, timeoutMs: READ_DEADLINE_MS, query: { store: String(scope) } });
            return parseListing(answer, '$');
        },
        add: (scope: number, name: string, description: string, signal: AbortSignal): Promise<WriteAnswer> =>
            write(urls.add, { store: scope, name, description }, signal),
        texts: (scope: number, code: string, name: string, description: string, signal: AbortSignal): Promise<WriteAnswer> =>
            write(urls.texts, { store: scope, code, name, description }, signal),
        offered: (scope: number, code: string, offered: boolean, signal: AbortSignal): Promise<WriteAnswer> =>
            write(urls.offered, { store: scope, code, offered }, signal),
        reorder: (scope: number, codes: readonly string[], signal: AbortSignal): Promise<WriteAnswer> =>
            write(urls.reorder, { store: scope, codes }, signal),
        remove: (scope: number, code: string, signal: AbortSignal): Promise<WriteAnswer> =>
            write(urls.delete, { store: scope, code }, signal),
        async raise(seen: number, signal: AbortSignal): Promise<RaiseAnswer> {
            return parseRaiseAnswer(await client.post(urls.raise, { seen }, { signal }), '$');
        },
    });
}
