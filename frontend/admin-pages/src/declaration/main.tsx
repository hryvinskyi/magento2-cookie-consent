/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration's entry module and composition root: it starts the island the page host printed as
 * `cookie-consent-declaration`, reads the page's part of its document, and builds the page's one JSON client, its
 * endpoints, its wording, its formatting and its clock — the only place that touches the browser's `fetch`, the
 * page's address and the time.
 */
import { startIsland, type Logger } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../shared/page-client.ts';
import { declarationUrls, parseDeclarationDocument } from './adapters/declaration-document.ts';
import { httpDeclarationEndpoints } from './adapters/declaration-endpoints.ts';
import { composeTrackers } from './trackers/compose.ts';
import { DeclarationIsland } from './ui/DeclarationIsland.tsx';

export const ISLAND = 'cookie-consent-declaration';

const logger: Logger = { error: (message: string, detail?: unknown): void => console.error(message, detail) };

startIsland({
    name: ISLAND,
    logger,
    mount: (_root, page) => {
        const document = parseDeclarationDocument(page);
        const client = createPageClient({
            formKey: document.formKey,
            baseUrl: window.location.href,
            fetch: (url, init) => window.fetch(url, init),
        });
        const endpoints = httpDeclarationEndpoints(client, declarationUrls(document));
        const slots = composeTrackers({
            page,
            data: document.data,
            client,
            endpoints,
            logger,
            search: window.location.search,
        });
        return (
            <DeclarationIsland
                document={document}
                endpoints={endpoints}
                logger={logger}
                clock={{ now: () => Math.floor(Date.now() / 1000) }}
                slots={slots}
            />
        );
    },
});
