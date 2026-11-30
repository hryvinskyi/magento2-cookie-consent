/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The pages of the list the person has walked through. The server pages by cursor, never by offset, so the next page
 * is asked for below the last record shown, and going back means asking again with a cursor already seen: the trail
 * keeps every cursor that opened a page, the first page's being none.
 *
 * Changing a filter starts a new trail: the cursors of one filter mean nothing under another.
 */

export interface CursorTrail {
    /** The cursor each page seen was asked with; the first page's is null. */
    readonly cursors: readonly (number | null)[];
    /** The page shown, from 0. */
    readonly index: number;
}

export const FIRST_PAGE: CursorTrail = Object.freeze({ cursors: Object.freeze([null]), index: 0 });

/** The cursor the page shown was asked with. */
export const cursorOf = (trail: CursorTrail): number | null => trail.cursors[trail.index] ?? null;

/** The page number shown, from 1. */
export const pageNumber = (trail: CursorTrail): number => trail.index + 1;

/** The trail one page on, below `next`; null on the last page, which has no next cursor. */
export function forward(trail: CursorTrail, next: number | null): CursorTrail | null {
    if (next === null) {
        return null;
    }
    const cursors = [...trail.cursors.slice(0, trail.index + 1), next];
    return { cursors, index: trail.index + 1 };
}

/** The trail one page back; null on the first page. */
export function back(trail: CursorTrail): CursorTrail | null {
    return trail.index === 0 ? null : { cursors: trail.cursors, index: trail.index - 1 };
}
