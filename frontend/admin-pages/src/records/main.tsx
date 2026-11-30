/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Records page's entry module and composition root: it starts the island the page host printed as
 * `cookie-consent-records`, reads the page's part of its document, and builds the page's one JSON client, its
 * endpoints and download addresses, its wording, its formatting, its timer, the page's visibility, the clipboard and
 * the clock — the only place that touches the browser's `fetch`, timers, document, clipboard, the page's address and
 * the time.
 */
import { startIsland, type Logger } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../shared/page-client.ts';
import { parseRecordsDocument } from './adapters/records-document.ts';
import { httpRecordsEndpoints, recordsAddresses } from './adapters/records-endpoints.ts';
import type { Clipboard, Scheduler, Visibility } from './application/ports.ts';
import { RecordsIsland } from './ui/RecordsIsland.tsx';

export const ISLAND = 'cookie-consent-records';

const logger: Logger = { error: (message: string, detail?: unknown): void => console.error(message, detail) };

const scheduler: Scheduler = {
    after(ms: number, work: () => void): () => void {
        const timer = window.setTimeout(work, ms);
        return () => window.clearTimeout(timer);
    },
};

const visibility: Visibility = {
    visible: () => document.visibilityState === 'visible',
    subscribe(changed: () => void): () => void {
        const stop = new AbortController();
        document.addEventListener('visibilitychange', changed, { signal: stop.signal });
        return () => stop.abort();
    },
};

const clipboard: Clipboard = {
    // An insecure page has no clipboard: the call then fails as a rejection, never as a throw.
    write: async (text: string): Promise<void> => {
        await window.navigator.clipboard.writeText(text);
    },
};

startIsland({
    name: ISLAND,
    logger,
    mount: (_root, page) => {
        const parsed = parseRecordsDocument(page);
        const client = createPageClient({
            formKey: parsed.formKey,
            baseUrl: window.location.href,
            fetch: (url, init) => window.fetch(url, init),
        });
        return (
            <RecordsIsland
                document={parsed}
                endpoints={httpRecordsEndpoints(client, parsed.url)}
                addresses={recordsAddresses(parsed.url, window.location.href)}
                clipboard={clipboard}
                scheduler={scheduler}
                visibility={visibility}
                logger={logger}
                clock={{ now: () => Math.floor(Date.now() / 1000) }}
            />
        );
    },
});
