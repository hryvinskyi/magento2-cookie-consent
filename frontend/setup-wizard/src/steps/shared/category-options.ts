/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The categories a select offers, as the draft stands: every category with a code, in the order visitors see them,
 * named as visitors read them at the default scope. A blocking rule never waits for the essential category, so its
 * selects leave it out. A value the list does not hold (a category since removed) is shown as itself, first.
 */
import type { SelectOption } from '@hryvinskyi/admin-setup-wizard';
import { codeOf, defaultName, type CategoriesState } from '../../domain/category-draft.ts';

export function categoryOptions(state: CategoriesState, withEssential: boolean, untitled: string): readonly SelectOption[] {
    return state.current
        .filter((category) => withEssential || !category.essential)
        .flatMap((category) => {
            const code = codeOf(category);
            return code === null ? [] : [{ value: code, label: defaultName(category) || untitled }];
        });
}

export const withValue = (options: readonly SelectOption[], value: string): readonly SelectOption[] =>
    value === '' || options.some((option) => option.value === value) ? options : [{ value, label: value }, ...options];

/** The name of the category a code names, as the select shows it; the code itself when no category has it. */
export const categoryLabel = (options: readonly SelectOption[], code: string): string =>
    options.find((option) => option.value === code)?.label ?? code;
