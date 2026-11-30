/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The settings of the Texts step by the keys the module's wizard declares them under, the length checks of its text
 * settings (the server's limits, mirrored so the step warns before the save refuses), and the facts its summary and
 * warning read from a step's view of the draft.
 *
 * A step's summary sees the draft only at the scope being edited and through its effective values, so there a scope
 * counts as having texts of its own when its texts differ from its parent's (at the default scope: when they are not
 * blank). The Languages panel, which sees the draft itself, uses the scope's own values.
 */
import { characterCount } from '@hryvinskyi/admin-ui';
import {
    flagOf,
    parseScopeId,
    requireSettingKey,
    stepIssues,
    textOf,
    type RequirementRegistry,
    type SettingIssue,
    type SettingKey,
    type SettingsView,
    type StepSummaryContext,
} from '@hryvinskyi/admin-setup-wizard';
import type { ConsentData } from '../../data/consent-data.ts';
import type { CategoriesState } from '../../domain/category-draft.ts';
import { anyForeign, spokenLanguages, type StoreViewPlace, type TextFacts } from '../../domain/language-status.ts';
import { hasCategoryTexts, KEEP_DEFAULT_TEXTS, textKeys } from '../shared/draft-facts.ts';
import { TEXTS_STEP } from '../step-ids.ts';

export const TEXT_TITLE = requireSettingKey('text_title');
export const TEXT_MESSAGE = requireSettingKey('text_message');
export const TEXT_ACCEPT = requireSettingKey('text_accept');
export const TEXT_REJECT = requireSettingKey('text_reject');
export const TEXT_CHOOSE = requireSettingKey('text_choose');
export const TEXT_LINK = requireSettingKey('text_link');
export const PRIVACY_PAGE = requireSettingKey('privacy_page');
export const KEEP_TEXTS = requireSettingKey(KEEP_DEFAULT_TEXTS);

/** The longest a text setting may be; null when the server sent no limit for it. */
export const limitOf = (data: ConsentData, key: SettingKey): number | null =>
    data.limits.texts.get(key)?.maxLength ?? null;

/** Whether a text is longer than its setting allows. */
export function isTooLong(data: ConsentData, key: SettingKey, text: string): boolean {
    const limit = limitOf(data, key);
    return limit !== null && characterCount(text) > limit;
}

/** What holds the step back: its settings' own issues, and a text longer than the store takes. */
export function textsIssues(
    data: ConsentData,
): (view: SettingsView, requirements: RequirementRegistry) => readonly SettingIssue[] {
    return (view: SettingsView, requirements: RequirementRegistry): readonly SettingIssue[] => [
        ...stepIssues(TEXTS_STEP, view, requirements),
        ...textKeys(data, view)
            .filter((key) => view.isEditable(key) && isTooLong(data, key, textOf(view.value(key))))
            .map((key): SettingIssue => ({ key, code: 'format' })),
    ];
}

/** Every store view of the tree, with its website. */
export const storeViewPlaces = (view: SettingsView): readonly StoreViewPlace[] => view.tree.scopes
    .filter((scope) => scope.type === 'store')
    .map((scope) => ({ store: scope.id, website: scope.parent }));

/** The language facts as a step's summary can read them: from effective values. */
export function viewTextFacts(view: SettingsView, categories: CategoriesState, data: ConsentData): TextFacts {
    const keys = textKeys(data, view);
    const valueAt = (key: SettingKey, scope: string): string => {
        const scopeId = parseScopeId(scope);
        return scopeId === null ? '' : textOf(view.valueAt(key, scopeId));
    };
    return {
        ownsTexts: (scope) => {
            const scopeId = parseScopeId(scope);
            if (scopeId === null || !view.tree.has(scopeId)) {
                return false;
            }
            const parent = view.tree.parentOf(scopeId);
            const typed = parent === null
                ? keys.some((key) => valueAt(key, scope).trim() !== '')
                : keys.some((key) => valueAt(key, scope) !== valueAt(key, parent));
            return typed || hasCategoryTexts(categories, scope);
        },
        keeps: (store) => {
            const scopeId = parseScopeId(store);
            return scopeId !== null && view.definition(KEEP_TEXTS) !== undefined && flagOf(view.valueAt(KEEP_TEXTS, scopeId));
        },
        language: (scope) => {
            const scopeId = parseScopeId(scope);
            return scopeId === null ? null : data.locales.get(scopeId)?.language ?? null;
        },
    };
}

/** Whether a store view shows texts in another language than its own. */
export const textsNeedAttention = (context: StepSummaryContext, categories: CategoriesState, data: ConsentData): boolean =>
    anyForeign(storeViewPlaces(context.view), viewTextFacts(context.view, categories, data));

/** "2 languages". */
export const textsSummary = (context: StepSummaryContext, categories: CategoriesState, data: ConsentData): string =>
    context.t.tn(
        'cookie_consent.texts.summary',
        Math.max(1, spokenLanguages(storeViewPlaces(context.view), viewTextFacts(context.view, categories, data)).length),
    );
