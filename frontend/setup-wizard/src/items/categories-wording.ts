/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How the categories item words itself in the review and on the steps: its review rows ("Categories · 4 offered →
 * 3 offered · Preferences not offered · every visitor is asked again", one "Category texts · N texts changed" row per
 * store view at that scope), its issues, and the reason a category was refused.
 *
 * An issue sits on the step that shows its field: the default text on the Categories step, a store view's text on
 * the Texts step.
 */
import {
    DEFAULT_SCOPE,
    parseScopeId,
    type ItemIssue,
    type ItemReviewRow,
    type ScopeId,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import {
    CATEGORIES_ROW,
    categoriesReview,
    DEFAULT_STORE,
    defaultName,
    textsRow,
    type CategoriesState,
    type CategoryProblem,
} from '../domain/category-draft.ts';
import { CATEGORIES_STEP, TEXTS_STEP } from '../steps/step-ids.ts';

/** The scope id of a store id: the default scope for store 0. */
export function scopeOfStore(store: number): ScopeId {
    return store === DEFAULT_STORE ? DEFAULT_SCOPE : parseScopeId(`store:${store}`) ?? DEFAULT_SCOPE;
}

/** Joins the parts of one review value; each part is a phrase of its own. */
const SEPARATOR = ' · ';

export function categoryReviewRows(state: CategoriesState, t: Translator): readonly ItemReviewRow[] {
    const review = categoriesReview(state);
    const rows: ItemReviewRow[] = [];
    if (review.offered !== null) {
        const offered = review.offered;
        const names = offered.notOffered.map((category) => defaultName(category) || t.t('cookie_consent.category.untitled'));
        const next = [
            t.t('cookie_consent.review.categories.offered', t.n(offered.after)),
            ...(names.length > 0 ? [t.t('cookie_consent.review.categories.not_offered', t.list(names))] : []),
            ...(offered.askedAgain ? [t.t('cookie_consent.review.categories.asked_again')] : []),
        ];
        rows.push({
            key: CATEGORIES_ROW,
            step: CATEGORIES_STEP,
            label: t.t('cookie_consent.review.categories'),
            current: t.t('cookie_consent.review.categories.offered', t.n(offered.before)),
            next: next.join(SEPARATOR),
            scope: DEFAULT_SCOPE,
        });
    }
    for (const change of review.texts) {
        rows.push({
            key: textsRow(change.store),
            step: TEXTS_STEP,
            label: t.t('cookie_consent.review.category_texts'),
            current: '',
            next: t.tn('cookie_consent.review.category_texts.changed', change.changed),
            scope: scopeOfStore(change.store),
        });
    }
    return rows;
}

const stepOfStore = (store: number): ItemIssue['step'] => (store === DEFAULT_STORE ? CATEGORIES_STEP : TEXTS_STEP);

type ProblemKind = CategoryProblem['kind'];
type Worder<K extends ProblemKind> = (problem: Extract<CategoryProblem, { readonly kind: K }>, t: Translator) => ItemIssue;

const ISSUES: { readonly [K in ProblemKind]: Worder<K> } = {
    name_missing: (problem, t) => ({
        step: CATEGORIES_STEP,
        row: problem.category.isNew ? CATEGORIES_ROW : textsRow(DEFAULT_STORE),
        message: t.t('cookie_consent.categories.name_missing'),
    }),
    code_invalid: (_problem, t) => ({
        step: CATEGORIES_STEP,
        row: CATEGORIES_ROW,
        message: t.t('cookie_consent.refusal.code_invalid'),
    }),
    name_too_long: (problem, t) => ({
        step: stepOfStore(problem.store),
        row: problem.category.isNew ? CATEGORIES_ROW : textsRow(problem.store),
        message: t.t('cookie_consent.texts.too_long', t.n(problem.limit)),
    }),
    description_too_long: (problem, t) => ({
        step: stepOfStore(problem.store),
        row: problem.category.isNew ? CATEGORIES_ROW : textsRow(problem.store),
        message: t.t('cookie_consent.texts.too_long', t.n(problem.limit)),
    }),
};

function wordIssue<K extends ProblemKind>(problem: Extract<CategoryProblem, { readonly kind: K }>, t: Translator): ItemIssue {
    const worder: Worder<K> = ISSUES[problem.kind];
    return worder(problem, t);
}

export const categoryIssues = (problems: readonly CategoryProblem[], t: Translator): readonly ItemIssue[] =>
    problems.map((problem) => wordIssue(problem, t));

/** The phrase of each reason the save endpoint gives for refusing a category. */
const REFUSALS: Readonly<Record<string, string>> = Object.freeze({
    code_invalid: 'cookie_consent.refusal.code_invalid',
    code_taken: 'cookie_consent.refusal.code_taken',
    name_invalid: 'cookie_consent.refusal.name_invalid',
    description_invalid: 'cookie_consent.refusal.description_invalid',
    name_required: 'cookie_consent.refusal.name_required',
    description_required: 'cookie_consent.refusal.description_required',
    essential_inactive: 'cookie_consent.refusal.essential_inactive',
    text_store: 'cookie_consent.refusal.text_store',
    sort_order: 'cookie_consent.refusal.sort_order',
    unknown_category: 'cookie_consent.refusal.unknown_category',
});

/** The reason a category was refused, worded; a reason this page does not know reads as a general refusal. */
export const refusalMessage = (reason: string, t: Translator): string =>
    t.t(REFUSALS[reason] ?? 'cookie_consent.refusal.other');
