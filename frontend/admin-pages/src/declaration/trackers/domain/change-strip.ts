/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the change strip counts: the trackers added, edited and removed since the revision visitors last agreed to,
 * each kind named only while it has a tracker. The server nets the changes (a tracker added and then edited is one
 * addition), so the counts here are the page's to show, not to work out.
 */
import type { TrackerChanges } from './tracker-model.ts';

export const CHANGE_KINDS = ['added', 'edited', 'removed'] as const;
export type ChangeKind = (typeof CHANGE_KINDS)[number];

export interface ChangePart {
    readonly kind: ChangeKind;
    readonly count: number;
}

/** The kinds that have a tracker, in the order added, edited, removed. */
export const partsOf = (changes: TrackerChanges): readonly ChangePart[] =>
    CHANGE_KINDS.map((kind) => ({ kind, count: changes[kind] })).filter((part) => part.count > 0);

/** How many trackers changed. */
export const totalOf = (changes: TrackerChanges): number => changes.added + changes.edited + changes.removed;
