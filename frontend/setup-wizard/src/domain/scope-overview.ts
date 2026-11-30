/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Scope step's picture of the shop: one card for the default scope and one per website, each website's store
 * views nested in it, and the cards each scope owns. A shop with a single website has nothing to choose: the default
 * scope covers it.
 */
import { ownedCards, type Card, type OwnershipFacts } from './card-ownership.ts';

export interface ScopePlace {
    readonly id: string;
    readonly type: 'default' | 'website' | 'store';
    readonly parent: string | null;
}

export interface StoreViewCard {
    readonly scope: string;
    readonly owned: readonly string[];
}

export interface ScopeCard {
    readonly scope: string;
    /** The cards the scope owns; the default scope's are its own by definition and are not listed. */
    readonly owned: readonly string[];
    readonly storeViews: readonly StoreViewCard[];
}

export interface ScopeOverview {
    /** The default scope first, then every website in the server's order. */
    readonly cards: readonly ScopeCard[];
    readonly websites: number;
    readonly storeViews: number;
    readonly singleWebsite: boolean;
}

export function scopeOverview(
    scopes: readonly ScopePlace[],
    cards: readonly Card[],
    facts: OwnershipFacts,
): ScopeOverview {
    const websites = scopes.filter((scope) => scope.type === 'website');
    const storeViews = scopes.filter((scope) => scope.type === 'store');
    const owned = (scope: string): readonly string[] => ownedCards(cards, scope, facts);
    return {
        cards: scopes
            .filter((scope) => scope.type !== 'store')
            .map((scope) => ({
                scope: scope.id,
                owned: scope.type === 'default' ? [] : owned(scope.id),
                storeViews: storeViews
                    .filter((view) => view.parent === scope.id)
                    .map((view) => ({ scope: view.id, owned: owned(view.id) })),
            })),
        websites: websites.length,
        storeViews: storeViews.length,
        singleWebsite: websites.length === 1,
    };
}
