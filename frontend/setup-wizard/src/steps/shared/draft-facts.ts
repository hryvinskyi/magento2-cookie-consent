/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The facts the card and language rules read, taken from the wizard's draft: which scope sets which setting itself,
 * which store view has category texts typed, which language each scope speaks, and whether a store view keeps the
 * default texts.
 */
import {
    flagOf,
    ownAt,
    parseScopeId,
    parseSettingKey,
    textOf,
    type Draft,
    type SettingKey,
    type SettingsView,
} from '@hryvinskyi/admin-setup-wizard';
import { cardOf, CONSENT_CARDS, type Card, type OwnershipFacts } from '../../domain/card-ownership.ts';
import type { CategoriesState } from '../../domain/category-draft.ts';
import { DEFAULT_SCOPE_ID, type TextFacts } from '../../domain/language-status.ts';
import type { ConsentData } from '../../data/consent-data.ts';
import { storeOf } from './scope-stores.ts';

export const KEEP_DEFAULT_TEXTS = 'keep_default_texts';

/** Whether a category name or description is typed at the scope's store view (store 0 for the default scope). */
export function hasCategoryTexts(categories: CategoriesState, scope: string): boolean {
    const store = storeOf(scope);
    return store !== null && categories.current.some((category) => category.texts.has(store));
}

export function draftOwnership(draft: Draft, categories: CategoriesState): OwnershipFacts {
    return {
        ownsSetting: (scope, key) => {
            const scopeId = parseScopeId(scope);
            const settingKey = parseSettingKey(key);
            return scopeId !== null && settingKey !== null && ownAt(draft, scopeId, settingKey) !== undefined;
        },
        ownsCategoryText: (scope) => hasCategoryTexts(categories, scope),
    };
}

/**
 * The language facts over the draft. A scope has texts of its own when a banner text is set there (at the default
 * scope: set and not blank, since a blank default text is what visitors get without one) or a category text is typed
 * there.
 */
export function draftTextFacts(
    draft: Draft,
    view: SettingsView,
    categories: CategoriesState,
    data: ConsentData,
): TextFacts {
    const ownText = (scope: string, key: SettingKey): boolean => {
        const scopeId = parseScopeId(scope);
        const value = scopeId === null ? undefined : ownAt(draft, scopeId, key);
        return value !== undefined && (scope !== DEFAULT_SCOPE_ID || textOf(value).trim() !== '');
    };
    const texts = textKeys(data, view);
    const keep = parseSettingKey(KEEP_DEFAULT_TEXTS);
    const keepHeld = keep !== null && view.definition(keep) !== undefined;
    return {
        ownsTexts: (scope) => texts.some((key) => ownText(scope, key)) || hasCategoryTexts(categories, scope),
        keeps: (store) => {
            const scopeId = parseScopeId(store);
            return keepHeld && keep !== null && scopeId !== null && flagOf(ownAt(draft, scopeId, keep));
        },
        language: (scope) => {
            const scopeId = parseScopeId(scope);
            return scopeId === null ? null : data.locales.get(scopeId)?.language ?? null;
        },
    };
}

/**
 * The text settings the language rules read: every text setting the server gave a length and a kind for, among the
 * settings the page holds.
 */
export const textKeys = (data: ConsentData, view: SettingsView): readonly SettingKey[] =>
    [...data.limits.texts.keys()].filter((key) => view.definition(key) !== undefined);

/** The cards of the consent wizard, with the settings the page holds for each. */
export const consentCards = (view: SettingsView): readonly Card[] => CONSENT_CARDS.map((spec) => cardOf(
    spec,
    view.definitions().map((definition) => ({ key: definition.key, step: definition.step })),
));
