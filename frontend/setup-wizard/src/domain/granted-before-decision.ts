/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The categories that run before a visitor's choice under "Ask first", as the setting stores them: their codes,
 * separated by commas. The store reads the codes trimmed, without empty or repeated ones, and grants only active
 * categories that are not essential, so the step offers exactly those, and writes the codes in the order visitors
 * see the categories. A stored code the step does not offer (a category since removed or switched off) is kept as it
 * is, after the others.
 */
import { codeOf, defaultName, type CategoriesState } from './category-draft.ts';

export interface GrantableCategory {
    readonly code: string;
    /** As visitors read it at the default scope; empty when the category has no name yet. */
    readonly name: string;
}

/** The codes the stored text names, trimmed, in their order, each once. */
export function grantedCodes(stored: string): readonly string[] {
    return [...new Set(stored.split(',').map((code) => code.trim()).filter((code) => code !== ''))];
}

/** The categories a store can run before a choice: active, not essential and with a code, in their order. */
export function grantableCategories(state: CategoriesState): readonly GrantableCategory[] {
    return state.current
        .filter((category) => category.active && !category.essential)
        .flatMap((category) => {
            const code = codeOf(category);
            return code === null ? [] : [{ code, name: defaultName(category) }];
        });
}

/**
 * The stored text once one category is switched on or off: the offered codes in their order, then the stored codes
 * the step does not offer.
 */
export function withGranted(
    stored: string,
    code: string,
    on: boolean,
    offered: readonly GrantableCategory[],
): string {
    const granted = new Set(grantedCodes(stored));
    if (on) {
        granted.add(code);
    } else {
        granted.delete(code);
    }
    const order = offered.map((category) => category.code);
    return [
        ...order.filter((each) => granted.has(each)),
        ...[...granted].filter((each) => !order.includes(each)),
    ].join(',');
}

/** The offered categories the stored text grants, in their order. */
export const grantedOf = (stored: string, offered: readonly GrantableCategory[]): readonly GrantableCategory[] => {
    const granted = grantedCodes(stored);
    return offered.filter((category) => granted.includes(category.code));
};
