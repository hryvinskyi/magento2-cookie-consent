/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Where a category may move in the list. The essential category heads it and never moves; the one under it cannot
 * go up, since only the essential one may be above it; the last cannot go down. The server checks the same order
 * again when it is saved.
 */

export interface Ordered {
    readonly code: string;
    readonly essential: boolean;
}

/** Up or down one place. */
export type Step = -1 | 1;

/** Whether the category at `index` may move one place by `step`. */
export function canMove(rows: readonly Ordered[], index: number, step: Step): boolean {
    const row = rows[index];
    const target = rows[index + step];
    return row !== undefined && target !== undefined && !row.essential && !target.essential;
}

/** The list with the category of `code` moved one place; the same list when it may not move. */
export function moved<T extends Ordered>(rows: readonly T[], code: string, step: Step): readonly T[] {
    const index = rows.findIndex((row) => row.code === code);
    const row = rows[index];
    const target = rows[index + step];
    if (row === undefined || target === undefined || !canMove(rows, index, step)) {
        return rows;
    }
    const next = [...rows];
    next[index] = target;
    next[index + step] = row;
    return next;
}

/** The codes, in the list's order. */
export const orderOf = (rows: readonly Ordered[]): readonly string[] => rows.map((row) => row.code);

/**
 * The list put back in the order the codes give; a category the codes do not name keeps its place after those they
 * do.
 */
export function inOrder<T extends Ordered>(rows: readonly T[], codes: readonly string[]): readonly T[] {
    const place = new Map(codes.map((code, index) => [code, index]));
    return rows
        .map((row, index) => ({ row, rank: place.get(row.code) ?? codes.length + index }))
        .sort((left, right) => left.rank - right.rank)
        .map((entry) => entry.row);
}
