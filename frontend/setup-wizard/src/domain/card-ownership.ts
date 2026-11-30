/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Which scopes have a card of their own. A card is the group of settings one step edits together — Rules, Banner,
 * Texts — and is named after that step, so a card exists as soon as a step of that name registers settings: the
 * scope overview shows "Banner" once the banner's step is there, without this module changing.
 *
 * A scope owns a card when any setting of the card has a value of its own there. The Texts card also counts the
 * category names and descriptions typed at a store view, which are kept per store view rather than as settings.
 * Scopes are named by their ids (`default`, `website:1`, `store:2`); nothing here reads the draft itself: the facts
 * arrive as functions.
 */

/** A setting as the card grouping sees it: its key and the step that shows it. */
export interface SettingPlacement {
    readonly key: string;
    readonly step: string;
}

export interface CardSpec {
    /** The card's name: the id of the step that edits it. */
    readonly card: string;
    /** Settings of the step the card leaves out: the step shows them elsewhere, outside the card. */
    readonly outside: readonly string[];
    /** Whether category texts typed at a store view make the card that store view's own. */
    readonly categoryTexts: boolean;
}

/** The cards the scope overview reports, in the order it lists them. */
export const CONSENT_CARDS: readonly CardSpec[] = Object.freeze([
    { card: 'rules', outside: [], categoryTexts: false },
    { card: 'banner', outside: [], categoryTexts: false },
    { card: 'texts', outside: ['keep_default_texts'], categoryTexts: true },
]);

/** The spec of a card by its name; a card this module does not list owns no category texts and leaves nothing out. */
export const cardSpecOf = (card: string): CardSpec =>
    CONSENT_CARDS.find((spec) => spec.card === card) ?? { card, outside: [], categoryTexts: false };

export interface Card {
    readonly card: string;
    /** The settings of the card, in the server's order. */
    readonly keys: readonly string[];
    readonly categoryTexts: boolean;
}

export interface OwnershipFacts {
    /** Whether the setting has a value of its own at the scope (edits included). */
    ownsSetting(scope: string, key: string): boolean;
    /** Whether a category name or description is typed at the scope (only ever a store view, or the default text). */
    ownsCategoryText(scope: string): boolean;
}

/** The card a spec describes, with its settings taken from the settings the page holds. */
export function cardOf(spec: CardSpec, settings: readonly SettingPlacement[]): Card {
    return {
        card: spec.card,
        keys: settings
            .filter((setting) => setting.step === spec.card && !spec.outside.includes(setting.key))
            .map((setting) => setting.key),
        categoryTexts: spec.categoryTexts,
    };
}

export function ownsCard(card: Card, scope: string, facts: OwnershipFacts): boolean {
    return card.keys.some((key) => facts.ownsSetting(scope, key))
        || (card.categoryTexts && facts.ownsCategoryText(scope));
}

/** The names of the cards a scope owns, in the cards' order. */
export function ownedCards(cards: readonly Card[], scope: string, facts: OwnershipFacts): readonly string[] {
    return cards.filter((card) => ownsCard(card, scope, facts)).map((card) => card.card);
}

/**
 * Where a scope takes a card from while it does not own it: the nearest of its ancestors that owns the card, or
 * null when none does (the default scope's values and the built-in ones apply).
 *
 * @param ancestors the scope's ancestors, nearest first, the default scope last
 */
export function cardSource(card: Card, ancestors: readonly string[], facts: OwnershipFacts): string | null {
    return ancestors.find((scope) => ownsCard(card, scope, facts)) ?? null;
}
