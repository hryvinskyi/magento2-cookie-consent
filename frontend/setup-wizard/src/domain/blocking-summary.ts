/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How many rules the Blocking step shows and how many of them hold something back, as the draft stands: the own
 * rules, the new ones, and the contributed rows. A managed row is left out of both; a switched-off row is shown but
 * holds nothing back.
 */
import type { BlockingState } from './blocking-draft.ts';
import { isCounted, type ContributedRow } from './contributed-row.ts';

export interface BlockingCounts {
    readonly rules: number;
    readonly on: number;
}

/**
 * @param heldBack whether a contributed row's switch, as the draft stands, holds its scripts back
 */
export function blockingCounts(
    state: BlockingState,
    rows: readonly ContributedRow[],
    heldBack: (row: ContributedRow) => boolean,
): BlockingCounts {
    const own = [...state.own, ...state.added];
    const counted = rows.filter(isCounted);
    return {
        rules: own.length + counted.length,
        on: own.filter((rule) => rule.active).length
            + counted.filter((row) => row.access.kind === 'editable' && heldBack(row)).length,
    };
}
