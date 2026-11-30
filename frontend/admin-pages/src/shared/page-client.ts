/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The page's one JSON client, built at its composition root over the kit's client: the admin's request rules
 * (`isAjax`, the form key on every write, failures as a `RequestError`), the form key the page's document carries, and
 * addresses resolved against the page's own. Reads have a deadline of their own, shorter than the kit's default: a
 * page waits that long at most before it says the numbers could not be loaded.
 */
import { createJsonClient, type Fetch, type JsonClient } from '@hryvinskyi/admin-ui';

/** How long a read may take, in milliseconds. */
export const READ_DEADLINE_MS = 8_000;

export interface PageClientOptions {
    readonly formKey: string;
    /** The page's own address. */
    readonly baseUrl: string;
    readonly fetch: Fetch;
}

export function createPageClient(options: PageClientOptions): JsonClient {
    return createJsonClient({ formKey: () => options.formKey, baseUrl: options.baseUrl, fetch: options.fetch });
}
