/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the page's address asks the Trackers tab to open with: `?tracker=<id>` opens that tracker's drawer, `?filter=
 * changed|text` presets a chip, `?store=<id>` presets whose texts are shown. A value that is not what the tab knows
 * is left out, so a stale link opens the page as it stands.
 */
import { FILTERS, type Filter } from '../domain/tracker-listing.ts';

export interface DeepLink {
    readonly tracker: number | null;
    readonly filter: Filter | null;
    readonly store: number | null;
}

const isFilter = (raw: string): raw is Filter => FILTERS.some((filter) => filter === raw);

/** A whole number written in digits only, else null. */
const idOf = (raw: string | null, least: number): number | null => {
    if (raw === null || !/^\d+$/.test(raw)) {
        return null;
    }
    const id = Number(raw);
    return Number.isSafeInteger(id) && id >= least ? id : null;
};

export function deepLinkOf(search: string): DeepLink {
    const query = new URLSearchParams(search);
    const filter = query.get('filter');
    return {
        tracker: idOf(query.get('tracker'), 1),
        filter: filter !== null && isFilter(filter) && filter !== 'all' ? filter : null,
        store: idOf(query.get('store'), 1),
    };
}
