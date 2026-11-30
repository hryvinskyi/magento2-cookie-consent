/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Builds what the Declaration's slots need for the Trackers tab from the page's document, its JSON client and its
 * address: the tab's endpoints, the shared state started on what the address asked for, and the slots that read it.
 * Called by the entry module, the only place that reads the browser's address.
 */
import type { JsonClient, Logger } from '@hryvinskyi/admin-ui';
import type { DeclarationEndpoints } from '../adapters/declaration-endpoints.ts';
import type { DeclarationData } from '../domain/model.ts';
import type { DeclarationSlots } from '../ui/DeclarationPage.tsx';
import { trackerAddresses } from './adapters/tracker-document.ts';
import { httpTrackerEndpoints } from './adapters/tracker-endpoints.ts';
import { createTrackerStore } from './application/tracker-store.ts';
import { deepLinkOf } from './adapters/deep-link.ts';
import { trackerSlots } from './ui/tracker-slots.tsx';

export interface TrackersInput {
    /** The page part of the document as printed: the tab's addresses are read from it. */
    readonly page: unknown;
    readonly data: DeclarationData;
    readonly client: JsonClient;
    readonly endpoints: DeclarationEndpoints;
    readonly logger: Logger;
    /** The address's query string, `?tracker=12&filter=changed`. */
    readonly search: string;
}

export function composeTrackers(input: TrackersInput): DeclarationSlots {
    const { data } = input;
    const link = deepLinkOf(input.search);
    const startScope = link.store !== null && data.stores.some((view) => view.id === link.store) ? link.store : null;
    const store = createTrackerStore(
        {
            endpoints: httpTrackerEndpoints(input.client, {
                ...trackerAddresses(input.page),
                translate: data.textHelp.present ? data.textHelp.translate : null,
            }),
            raise: input.endpoints.raise,
            logger: input.logger,
        },
        { scope: 0, filter: link.filter ?? 'all', tracker: link.tracker },
    );
    return trackerSlots({ store, textHelp: data.textHelp, stores: data.stores, defaultLocale: data.defaultLocale, startScope });
}
