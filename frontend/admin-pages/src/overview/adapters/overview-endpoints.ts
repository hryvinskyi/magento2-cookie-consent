/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Overview's two reads, as the page needs them, and their adapter over the page's JSON client: each a GET with
 * the read deadline and the caller's signal, its answer parsed before anyone sees it.
 *
 * - `choices`: `?days=7|30|90&store=<id or empty>` → `{"choices": …}`;
 * - `status`: `?store=<id or empty>` → `{"status": …, "attention": […]}`.
 */
import type { JsonClient } from '@hryvinskyi/admin-ui';
import { READ_DEADLINE_MS } from '../../shared/page-client.ts';
import type { Choices, Period, StatusAnswer } from '../domain/model.ts';
import { parseChoicesAnswer, parseStatusAnswer } from './overview-data.ts';

export interface OverviewEndpoints {
    choices(period: Period, storeId: number | null, signal: AbortSignal): Promise<Choices>;
    status(storeId: number | null, signal: AbortSignal): Promise<StatusAnswer>;
}

export interface OverviewUrls {
    readonly choices: string;
    readonly status: string;
}

const storeParam = (storeId: number | null): string => (storeId === null ? '' : String(storeId));

export function httpOverviewEndpoints(client: JsonClient, urls: OverviewUrls): OverviewEndpoints {
    return Object.freeze({
        async choices(period: Period, storeId: number | null, signal: AbortSignal): Promise<Choices> {
            const answer = await client.get(urls.choices, {
                signal,
                timeoutMs: READ_DEADLINE_MS,
                query: { days: String(period), store: storeParam(storeId) },
            });
            return parseChoicesAnswer(answer);
        },
        async status(storeId: number | null, signal: AbortSignal): Promise<StatusAnswer> {
            const answer = await client.get(urls.status, {
                signal,
                timeoutMs: READ_DEADLINE_MS,
                query: { store: storeParam(storeId) },
            });
            return parseStatusAnswer(answer, '$');
        },
    });
}
