/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Observed page derives from the server's rows, and nothing more: whether a name was set without consent,
 * its share as a whole percent, whether a blocking rule can be offered for it, the list after rows left it, and where
 * a row stands in it. The server ordered and counted everything; these only read.
 */
import type { Basis, Flag, Listing, ObservedRow } from './model.ts';

/** The narrowest share bar, in percent, so a share of almost nothing still shows a bar. */
export const MIN_BAR = 4;

const FLAGGED = {
    before: true,
    refused: true,
    allowed: false,
    unknown: false,
} as const satisfies Record<Flag, boolean>;

/** Whether a name seen in this state was set without consent. */
export const isFlagged = (flag: Flag): boolean => FLAGGED[flag];

/** A share from 0 to 1 as a whole percent from 0 to 100. */
export const sharePercent = (share: number): number => Math.min(100, Math.max(0, Math.round(share * 100)));

/** The width of a share's bar, in percent. */
export const barWidth = (share: number): number => Math.max(MIN_BAR, sharePercent(share));

/**
 * Whether the drawer offers to hold back the host that wrote the name: only for a name set without consent by a
 * script from another host. A name the shop's own pages set has no host a rule could hold back.
 */
export const blockOffered = (row: ObservedRow): boolean => isFlagged(row.flag) && row.host !== '';

/** What the shares of a page are shares of: the period is the same for every row, so the first row says. */
export const basisOf = (rows: readonly ObservedRow[]): Basis => rows[0]?.basis ?? 'visits';

/** The list after the rows of these ids left it; the total counts them out. */
export function withoutRows(listing: Listing, ids: ReadonlySet<number>): Listing {
    const rows = listing.rows.filter((row) => !ids.has(row.id));
    return { ...listing, rows, total: Math.max(0, listing.total - (listing.rows.length - rows.length)) };
}

/** The list with more rows after the ones it holds; a row already listed is not listed twice. */
export function withMore(listing: Listing, more: Listing): Listing {
    const listed = new Set(listing.rows.map((row) => row.id));
    return { rows: [...listing.rows, ...more.rows.filter((row) => !listed.has(row.id))], total: more.total, more: more.more };
}

/** The row after this one, or null when it is the last or not listed. */
export function rowAfter(rows: readonly ObservedRow[], id: number): ObservedRow | null {
    const index = rows.findIndex((row) => row.id === id);
    return index < 0 ? null : (rows[index + 1] ?? null);
}

/** Where a row stands in the list, from 1; 0 when it is not listed. */
export const positionOf = (rows: readonly ObservedRow[], id: number): number => rows.findIndex((row) => row.id === id) + 1;

/** The row of an id, or null when it is not listed. */
export const rowOf = (rows: readonly ObservedRow[], id: number): ObservedRow | null => rows.find((row) => row.id === id) ?? null;
