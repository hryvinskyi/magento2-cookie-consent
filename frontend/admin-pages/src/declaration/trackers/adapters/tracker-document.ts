/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers tab's part of the Declaration's page document: the addresses of the tracker endpoints, which the page
 * prints beside the category ones. The text-help part of the document is read with the rest of the page's data.
 */
import { at, ContractError, filledText, keyed, record } from '@hryvinskyi/admin-ui';
import type { TrackerEndpointName } from './tracker-endpoints.ts';

const ENDPOINTS: readonly TrackerEndpointName[] = ['trackers', 'saveTracker', 'removeTracker', 'suggest'];

const anyKey = { guard: (raw: string): raw is string => raw !== '', expected: 'a non-empty key' } as const;

/** The address of each tracker endpoint, by name. */
export function trackerAddresses(page: unknown): Readonly<Record<TrackerEndpointName, string>> {
    const fields = record(page, '$');
    const urls = keyed(fields['urls'], at('$', 'urls'), anyKey, filledText);
    const address = (name: TrackerEndpointName): string => {
        const url = urls.get(name);
        if (url === undefined) {
            throw new ContractError(at(at('$', 'urls'), name), 'an address');
        }
        return url;
    };
    return {
        trackers: address('trackers'),
        saveTracker: address('saveTracker'),
        removeTracker: address('removeTracker'),
        suggest: address('suggest'),
    };
}

/** Every endpoint the tab calls, in the order the document lists them. */
export const TRACKER_ENDPOINT_NAMES = ENDPOINTS;
