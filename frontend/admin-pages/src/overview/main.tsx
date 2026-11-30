/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Overview's entry module and composition root: it starts the island the page host printed as
 * `cookie-consent-overview`, reads the page's part of its document, and builds the page's one JSON client, its
 * endpoints, its wording, its formatting and its clock — the only place that touches the browser's `fetch`, the
 * page's address and the time.
 */
import { startIsland, type Logger } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../shared/page-client.ts';
import { OverviewIsland } from './ui/OverviewIsland.tsx';
import { httpOverviewEndpoints } from './adapters/overview-endpoints.ts';
import { parseOverviewDocument } from './adapters/overview-document.ts';

export const ISLAND = 'cookie-consent-overview';

const logger: Logger = { error: (message: string, detail?: unknown): void => console.error(message, detail) };

startIsland({
    name: ISLAND,
    logger,
    mount: (_root, page) => {
        const document = parseOverviewDocument(page);
        const client = createPageClient({
            formKey: document.formKey,
            baseUrl: window.location.href,
            fetch: (url, init) => window.fetch(url, init),
        });
        const endpoints = httpOverviewEndpoints(client, { choices: document.url('choices'), status: document.url('status') });
        return (
            <OverviewIsland
                document={document}
                endpoints={endpoints}
                logger={logger}
                clock={{ now: () => Math.floor(Date.now() / 1000) }}
            />
        );
    },
});
