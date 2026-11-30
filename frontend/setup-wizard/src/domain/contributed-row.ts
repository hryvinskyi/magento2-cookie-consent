/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * A blocking rule source another module contributes, as the Blocking step shows it: one row whose switch and category
 * select edit two settings of that module, with the values it declared. Its rules are not stored rules: they follow
 * those settings.
 *
 * - The switch's "on" value holds the source's scripts back until the category is allowed; its "off" value lets them
 *   load and tells them the visitor's choice.
 * - While a setting of the row holds no value of its own, the control shows the value of the row's fallback setting
 *   for it; a change always writes the row's own setting.
 * - A row is editable, managed (another module loads its tags and tells them the choice: no controls, and it counts
 *   nowhere), or switched off (one of the module's own switches is off: read-only).
 *
 * Pure: the settings' values are handed in.
 */

export interface RowAccessData {
    editable: Record<never, never>;
    managed: {
        /** The managing module's label, as it gives it. */
        readonly by: string;
        /** Its note, as it gives it. */
        readonly note: string;
    };
    switchedOff: Record<never, never>;
}

export type RowAccessKind = keyof RowAccessData;

export type RowAccess<K extends RowAccessKind = RowAccessKind> = {
    [P in K]: { readonly kind: P } & RowAccessData[P];
}[K];

export interface ContributedRow {
    /** The rule source's code. */
    readonly source: string;
    readonly title: string;
    readonly provider: string;
    /** `script` or `embed`. */
    readonly kind: string;
    readonly addresses: readonly string[];
    /** What the source does now, as it describes itself; null when it does not. */
    readonly status: string | null;
    /** The source's own sentence on its status; null when it gave none. */
    readonly reason: string | null;
    readonly switchSetting: string;
    readonly onValue: string;
    readonly offValue: string;
    /** What "off" means for this source; empty for nothing to say. */
    readonly offNote: string;
    readonly categorySetting: string;
    readonly switchFallback: string | null;
    readonly categoryFallback: string | null;
    readonly access: RowAccess;
}

/** The value a control shows: the row's own setting's, else its fallback's. */
export const shownValue = (own: string, fallback: string | null): string => (own !== '' ? own : fallback ?? '');

/** Whether a switch value holds the source's scripts back. */
export const isHeldBack = (row: ContributedRow, value: string): boolean => value === row.onValue;

/** Whether a row takes part in the step's counts: every row but a managed one. */
export const isCounted = (row: ContributedRow): boolean => row.access.kind !== 'managed';
