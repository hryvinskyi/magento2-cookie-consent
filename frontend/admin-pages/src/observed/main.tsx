/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page's entry module and composition root: it starts the island the page host printed as
 * `cookie-consent-observed`, reads the page's part of its document, and builds the page's one JSON client, its
 * endpoints, its wording, its formatting, its timer and the clock — the only place that touches the browser's
 * `fetch`, timers, the page's address and the time.
 */
import { startIsland, type Logger } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../shared/page-client.ts';
import { parseObservedDocument } from './adapters/observed-document.ts';
import { httpObservedEndpoints } from './adapters/observed-endpoints.ts';
import type { Scheduler } from './application/ports.ts';
import { ObservedIsland } from './ui/ObservedIsland.tsx';

export const ISLAND = 'cookie-consent-observed';

const logger: Logger = { error: (message: string, detail?: unknown): void => console.error(message, detail) };

const scheduler: Scheduler = {
    after(ms: number, work: () => void): () => void {
        const timer = window.setTimeout(work, ms);
        return () => window.clearTimeout(timer);
    },
};

startIsland({
    name: ISLAND,
    logger,
    mount: (_root, page) => {
        const parsed = parseObservedDocument(page);
        const client = createPageClient({
            formKey: parsed.formKey,
            baseUrl: window.location.href,
            fetch: (url, init) => window.fetch(url, init),
        });
        return (
            <ObservedIsland
                document={parsed}
                endpoints={httpObservedEndpoints(client, parsed.url)}
                scheduler={scheduler}
                logger={logger}
                clock={{ now: () => Math.floor(Date.now() / 1000) }}
                base={window.location.href}
            />
        );
    },
});
