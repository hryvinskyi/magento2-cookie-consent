/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What visitors read in the storefront's cookie settings at one scope, as the draft stands: the offered categories in
 * the order set, each with the name and description shown there.
 *
 * A text typed at the store view wins; without one a store view reads the default text, and without that the
 * category's built-in wording for the scope. At the default scope the default text wins over the built-in wording.
 * A website holds no texts of its own, so it reads what a store view without texts would read.
 */
import { DEFAULT_STORE, inheritedText, NO_TEXT, type CategoriesState, type CategoryText, type DraftCategory } from './category-draft.ts';

export interface PreviewCategory {
    readonly key: string;
    /** Empty when nothing is typed and there is no built-in wording. */
    readonly name: string;
    readonly description: string;
    /** Always on: visitors cannot switch it off. */
    readonly essential: boolean;
}

/** A store view's id that is not the default text's, for a scope that holds no texts of its own. */
const ANY_STORE_VIEW = DEFAULT_STORE + 1;

/** The text one category shows at the scope; `store` is null for a scope without texts of its own. */
export function shownText(category: DraftCategory, store: number | null, scope: string): CategoryText {
    const typed = store === null ? undefined : category.texts.get(store);
    const fallback = store === DEFAULT_STORE
        ? category.shown.get(scope) ?? NO_TEXT
        : inheritedText(category, store ?? ANY_STORE_VIEW, scope);
    return {
        name: typed !== undefined && typed.name !== '' ? typed.name : fallback.name,
        description: typed !== undefined && typed.description !== '' ? typed.description : fallback.description,
    };
}

export function previewCategories(state: CategoriesState, store: number | null, scope: string): readonly PreviewCategory[] {
    return state.current
        .filter((category) => category.active)
        .map((category) => ({ key: category.key, essential: category.essential, ...shownText(category, store, scope) }));
}
