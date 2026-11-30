/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What visitors of the scope read for each category, and the cookie settings they see: the offered categories in
 * order, each with its name, description and tracker count, the essential one always on. A category being edited
 * reads from its draft, keystroke by keystroke, before anything is saved; a new one is offered, so it comes last.
 *
 * A field reads as the scope's own text, else what the scope falls back to: for a store view the default text or
 * the translated phrase, for the default texts the phrase. An empty name stays empty here; the page words it.
 */
import type { Draft } from './category-draft.ts';
import { DEFAULT_SCOPE, type CategoryRow, type CategoryText } from './model.ts';

export interface PreviewCategory {
    readonly code: string;
    readonly name: string;
    readonly description: string;
    readonly trackers: number;
    readonly essential: boolean;
}

const either = (own: string, fallback: string): string => (own.trim() === '' ? fallback : own.trim());

/** What the scope shows for the category, reading the draft when it is the one being edited. */
export function shownText(row: CategoryRow, scope: number, draft: Draft | null): CategoryText {
    const typed = draft !== null && !draft.isNew && draft.code === row.code
        ? { name: draft.name, description: draft.description }
        : (scope === DEFAULT_SCOPE ? row.defaultText : row.storeText) ?? { name: '', description: '' };
    return {
        name: either(typed.name, row.fallback.name),
        description: either(typed.description, row.fallback.description),
    };
}

/** The cookie settings of the scope: every offered category in order, then a new one being added. */
export function previewOf(rows: readonly CategoryRow[], scope: number, draft: Draft | null): readonly PreviewCategory[] {
    const offered = rows
        .filter((row) => row.offered)
        .map((row) => ({ code: row.code, ...shownText(row, scope, draft), trackers: row.trackers, essential: row.essential }));
    return draft !== null && draft.isNew
        ? [...offered, { code: '', name: draft.name.trim(), description: draft.description.trim(), trackers: 0, essential: false }]
        : offered;
}
