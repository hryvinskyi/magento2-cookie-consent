/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent categories as a draft item: read from the item's slice, edited through the categories' own rules
 * (`domain/category-draft.ts`), saved through the item's `save` endpoint, which takes every changed category with
 * only the texts that changed and answers the categories it stores now. A category it refuses comes back in the
 * answer's `refused` list, and the review rows that category's changes sit on show the reason.
 */
import {
    at,
    bool,
    defineDraftItem,
    filledText,
    finite,
    isScopeId,
    items,
    keyed,
    list,
    optional,
    record,
    requireDraftItemId,
    text,
    type ItemRowRefusal,
    type JsonObject,
    type RegisteredDraftItem,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import {
    categoriesFrom,
    categoryChanges,
    categoryProblems,
    discardAll,
    discardRow,
    editCategories,
    isPending,
    rebaseCategories,
    rowsOfCategory,
    type CategoriesAnswer,
    type CategoriesState,
    type CategoryChange,
    type CategoryEdit,
    type CategoryRules,
    type CategoryText,
    type StoredCategory,
} from '../domain/category-draft.ts';
import { categoryIssues, categoryReviewRows, refusalMessage } from './categories-wording.ts';

export const CATEGORIES_ITEM = requireDraftItemId('categories');

/** A category the endpoint did not store, and why. */
export interface RefusedCategory {
    readonly code: string;
    /** The rule's code. */
    readonly reason: string;
    /** Written by the server; null when it gave none. */
    readonly message: string | null;
}

export interface CategoriesSaveAnswer extends CategoriesAnswer {
    readonly refused: readonly RefusedCategory[];
}

function readText(value: unknown, path: string): CategoryText {
    const fields = record(value, path);
    return {
        name: text(fields['name'], at(path, 'name')),
        description: text(fields['description'], at(path, 'description')),
    };
}

function readCategory(value: unknown, path: string): StoredCategory {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        essential: bool(fields['essential'], at(path, 'essential')),
        active: bool(fields['active'], at(path, 'active')),
        sortOrder: finite(fields['sortOrder'], at(path, 'sortOrder')),
        trackers: finite(fields['trackers'], at(path, 'trackers')),
        texts: new Map(items(fields['texts'], at(path, 'texts'), (item, itemPath): [number, CategoryText] => [
            finite(record(item, itemPath)['store'], at(itemPath, 'store')),
            readText(item, itemPath),
        ])),
        shown: keyed(fields['shown'], at(path, 'shown'), { guard: isScopeId, expected: 'a scope id' }, readText),
    };
}

function readCategories(value: unknown, path: string): { categories: readonly StoredCategory[]; revision: number } {
    const fields = record(value, path);
    return {
        categories: items(fields['categories'], at(path, 'categories'), readCategory),
        revision: finite(fields['revision'], at(path, 'revision')),
    };
}

function readRefused(value: unknown, path: string): RefusedCategory {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        reason: filledText(fields['reason'], at(path, 'reason')),
        message: optional(fields, 'message', path, text) ?? null,
    };
}

/** The endpoint's answer: the categories stored now, the revision, and the categories it refused. */
export function readCategoriesAnswer(value: unknown): CategoriesSaveAnswer {
    const fields = record(value, '$');
    const refused = fields['refused'] === undefined ? [] : list(fields['refused'], at('$', 'refused'));
    return {
        ...readCategories(value, '$'),
        refused: refused.map((item, index) => readRefused(item, `${at('$', 'refused')}[${index}]`)),
    };
}

/** The body of the save. */
export const categoriesBody = (state: CategoriesState): { readonly categories: readonly CategoryChange[] } => ({
    categories: categoryChanges(state),
});

export function createCategoriesItem(
    translator: Translator,
    rules: CategoryRules,
): RegisteredDraftItem<CategoriesState, CategoryEdit> {
    return defineDraftItem<CategoriesState, CategoryEdit, CategoriesSaveAnswer>({
        id: CATEGORIES_ITEM,
        read: (slice: JsonObject, path: string): CategoriesState => {
            const stored = readCategories(slice, path);
            return categoriesFrom(stored.categories, stored.revision);
        },
        edit: (state, edit) => editCategories(state, edit, rules),
        isPending,
        reviewRows: (state) => categoryReviewRows(state, translator),
        discard: discardAll,
        discardRow,
        issues: (state) => categoryIssues(categoryProblems(state, rules), translator),
        save: async (state, transport, signal) => readCategoriesAnswer(
            await transport.post('save', categoriesBody(state), signal),
        ),
        rebase: (current, sent, answer) => {
            const refused = new Map<string, ItemRowRefusal>();
            for (const category of answer.refused) {
                for (const row of rowsOfCategory(sent, category.code)) {
                    if (!refused.has(row)) {
                        refused.set(row, {
                            reason: category.reason,
                            message: category.message ?? refusalMessage(category.reason, translator),
                        });
                    }
                }
            }
            return { state: rebaseCategories(current, sent, answer), refused };
        },
    });
}
