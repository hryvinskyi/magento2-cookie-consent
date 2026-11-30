/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration page's model, as the server stored and counted it. The server owns every rule: what may be saved,
 * which change asks every visitor again, which category may be deleted. The page mirrors a few of those rules for
 * feedback and shows what the server answered.
 *
 * A scope is whose texts the page shows: `0` for the default texts, else a store view's id.
 */

import type { PresentTextHelp } from '../../shared/domain/text-help.ts';

/** The scope of the default texts. */

export const DEFAULT_SCOPE = 0;

export interface CategoryText {
    readonly name: string;
    readonly description: string;
}

export interface CategoryRow {
    readonly code: string;
    readonly essential: boolean;
    readonly offered: boolean;
    readonly sortOrder: number;
    /** The untranslated source phrases; empty for a merchant's own category. */
    readonly namePhrase: string;
    readonly descriptionPhrase: string;
    /** The default text as typed; null when none is. */
    readonly defaultText: CategoryText | null;
    /** The store view's own text as typed; null when none is, and always for the default texts. */
    readonly storeText: CategoryText | null;
    /** Whether the scope shows the category in its own language. */
    readonly ownText: boolean;
    /** What the scope shows where its own text leaves a field empty. */
    readonly fallback: CategoryText;
    /** How many declared trackers and stored blocking rules name the category. */
    readonly trackers: number;
    readonly rules: number;
}

export interface Revision {
    readonly current: number;
    /** When it was written (unix seconds); null when the history holds no date for it. */
    readonly since: number | null;
}

export interface StoreView {
    readonly id: number;
    readonly name: string;
    readonly website: string;
    /** `de_DE`. */
    readonly locale: string;
}

export interface Limits {
    /** The longest name the server stores, in characters. */
    readonly name: number;
    /** The longest description the server stores. */
    readonly description: number;
    /** Past this, a description is long enough to say so. */
    readonly descriptionHint: number;
}

/** Text help on the page: absent, or the words and states the implementation gives, with the translate endpoint. */
export type TextHelp = { readonly present: false } | (PresentTextHelp & { readonly translate: string });

export interface Listing {
    readonly categories: readonly CategoryRow[];
    readonly revision: Revision;
}

export interface DeclarationData extends Listing {
    readonly stores: readonly StoreView[];
    /** The default texts' locale. */
    readonly defaultLocale: string;
    /** The number of declared trackers, for the Trackers tab. */
    readonly trackers: number;
    /** Where *View on the storefront* leads, by scope. */
    readonly storefront: ReadonlyMap<number, string>;
    readonly limits: Limits;
    readonly textHelp: TextHelp;
}

/** Every reason the server refuses a category write for. */
export const REFUSAL_REASONS = [
    'code_invalid',
    'essential_new',
    'code_taken',
    'code_changed',
    'essential_changed',
    'essential_inactive',
    'text_store',
    'name_invalid',
    'description_invalid',
    'name_required',
    'description_required',
    'sort_order',
    'too_many_active',
    'essential_deleted',
    'in_use',
    'order_duplicate',
    'order_unknown',
    'order_missing',
    'order_essential_first',
    'cause',
    'detail',
    'exhausted',
    'unknown_revision',
    'unknown_category',
] as const;
export type RefusalReason = (typeof REFUSAL_REASONS)[number];

export interface Refusal {
    readonly reason: RefusalReason;
    /** What still names a category a delete was refused for. */
    readonly trackers: number;
    readonly rules: number;
}

/** What a category write answers: the scope's categories after it, the revision, the code written or the refusal. */
export interface WriteAnswer extends Listing {
    readonly code: string | null;
    readonly refused: Refusal | null;
}

/** What asking every visitor again answers. */
export interface RaiseAnswer {
    readonly revision: Revision;
    /** Whether this request raised it; false when it was already past the revision seen. */
    readonly raised: boolean;
}
