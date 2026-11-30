/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * In which language a store view's visitors read the banner, as the Texts step's Languages panel and its warning
 * say it. Checked in order, so each store view has exactly one status:
 *
 * 1. `own` — the store view, or its website, has texts of its own;
 * 2. `same` — its texts come from the default scope, whose language is the store view's own;
 * 3. `kept` — they come from the default scope in another language, and the merchant chose to keep them;
 * 4. `phrases` — no scope above has typed texts, so visitors get the built-in wording translated into their language;
 * 5. `foreign` — the default scope's typed texts, in another language: the warning.
 *
 * A website that has texts of its own makes all of its store views `own`, so a store view without texts of its own
 * takes them from the default scope. A language nobody sent cannot be compared, so the store view counts as `same`
 * rather than raising a warning the merchant cannot act on.
 */

export type LanguageStatus =
    | { readonly kind: 'own' }
    | { readonly kind: 'phrases' }
    | { readonly kind: 'same' }
    | { readonly kind: 'kept'; readonly language: string }
    | { readonly kind: 'foreign'; readonly language: string };

export type LanguageStatusKind = LanguageStatus['kind'];

/** Where a store view sits: its scope id and its website's. */
export interface StoreViewPlace {
    readonly store: string;
    readonly website: string | null;
}

export interface TextFacts {
    /** Whether the scope has banner texts of its own (or category texts typed at it). */
    ownsTexts(scope: string): boolean;
    /** Whether the merchant chose to keep the default texts at the store view. */
    keeps(store: string): boolean;
    /** The language of a scope's locale; null when nobody sent it. */
    language(scope: string): string | null;
}

export const DEFAULT_SCOPE_ID = 'default';

export function languageStatus(place: StoreViewPlace, facts: TextFacts): LanguageStatus {
    if (facts.ownsTexts(place.store) || (place.website !== null && facts.ownsTexts(place.website))) {
        return { kind: 'own' };
    }
    const source = facts.language(DEFAULT_SCOPE_ID);
    const own = facts.language(place.store);
    if (source === null || own === null || source === own) {
        return { kind: 'same' };
    }
    if (facts.keeps(place.store)) {
        return { kind: 'kept', language: source };
    }
    return facts.ownsTexts(DEFAULT_SCOPE_ID) ? { kind: 'foreign', language: source } : { kind: 'phrases' };
}

/** Whether any store view shows texts in another language than its own without the merchant keeping them. */
export const anyForeign = (places: readonly StoreViewPlace[], facts: TextFacts): boolean =>
    places.some((place) => languageStatus(place, facts).kind === 'foreign');

/** Whether a store view of a status shows its own language: its own texts, or the built-in wording translated. */
const SPEAKS_OWN_LANGUAGE = Object.freeze({
    own: true,
    same: false,
    kept: false,
    phrases: true,
    foreign: false,
} satisfies Record<LanguageStatusKind, boolean>);

/**
 * The languages the banner speaks across the store views: a store view with texts of its own, or with the built-in
 * wording, speaks its own language; one that takes the default texts speaks the default scope's.
 */
export function spokenLanguages(places: readonly StoreViewPlace[], facts: TextFacts): readonly string[] {
    const spoken = places.map((place) => facts.language(
        SPEAKS_OWN_LANGUAGE[languageStatus(place, facts).kind] ? place.store : DEFAULT_SCOPE_ID,
    ));
    return [...new Set(spoken.filter((language): language is string => language !== null))];
}
