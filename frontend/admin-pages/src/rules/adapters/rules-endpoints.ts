/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking rules page's requests, as the page needs them, and their adapter over the page's JSON client: each
 * with a deadline and the caller's signal, its answer parsed before anyone sees it.
 *
 * - `list`: GET → everything the page lists;
 * - `save`: POST the rule's fields → the listing after the write, the rule's id and the refusal, if any;
 * - `toggle`: POST `{"id", "on"}`, `changeCategory`: POST `{"id", "category"}`, `remove`: POST `{"id"}` → the same.
 *
 * A write the server's rules refuse is an answer with its refusal, not a failure. Nothing is retried here: a write is
 * never repeated by itself, and a read that failed is tried again by the person.
 */
import type { JsonClient } from '@hryvinskyi/admin-ui';
import { READ_DEADLINE_MS } from '../../shared/page-client.ts';
import type { Listing, WriteAnswer } from '../domain/model.ts';
import type { SaveBody } from '../domain/rule-draft.ts';
import { parseListing, parseWriteAnswer } from './rules-data.ts';

export interface RulesEndpoints {
    list(signal: AbortSignal): Promise<Listing>;
    save(body: SaveBody, signal: AbortSignal): Promise<WriteAnswer>;
    toggle(id: number, on: boolean, signal: AbortSignal): Promise<WriteAnswer>;
    changeCategory(id: number, category: string, signal: AbortSignal): Promise<WriteAnswer>;
    remove(id: number, signal: AbortSignal): Promise<WriteAnswer>;
}

export type RulesEndpointName = 'list' | 'save' | 'toggle' | 'category' | 'delete';

export type RulesUrls = Readonly<Record<RulesEndpointName, string>>;

export function httpRulesEndpoints(client: JsonClient, urls: RulesUrls): RulesEndpoints {
    const write = async (url: string, body: unknown, signal: AbortSignal): Promise<WriteAnswer> =>
        parseWriteAnswer(await client.post(url, body, { signal }), '$');
    return Object.freeze({
        async list(signal: AbortSignal): Promise<Listing> {
            return parseListing(await client.get(urls.list, { signal, timeoutMs: READ_DEADLINE_MS }), '$');
        },
        save: (body: SaveBody, signal: AbortSignal): Promise<WriteAnswer> => write(urls.save, body, signal),
        toggle: (id: number, on: boolean, signal: AbortSignal): Promise<WriteAnswer> => write(urls.toggle, { id, on }, signal),
        changeCategory: (id: number, category: string, signal: AbortSignal): Promise<WriteAnswer> =>
            write(urls.category, { id, category }, signal),
        remove: (id: number, signal: AbortSignal): Promise<WriteAnswer> => write(urls.delete, { id }, signal),
    });
}
