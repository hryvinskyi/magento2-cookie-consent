/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * One card of settings at the scope being edited, as its head shows it: where the card's values come from (the
 * scope's own, inherited from a wider scope, or the default scope with the scopes that override it), and the two
 * actions on the whole card — "Override here" gives the scope its own value of every setting of the card it can set,
 * starting from the inherited ones; "Use inherited value" removes them all again (and, for the Texts card, the
 * category texts typed at the store view).
 */
import {
    BUILT_IN,
    DEFAULT_SCOPE,
    itemEdit,
    ownAt,
    requireSettingKey,
    useDraftItem,
    useScope,
    useWizard,
    type FieldOrigin,
    type ScopeId,
    type SettingKey,
} from '@hryvinskyi/admin-setup-wizard';
import { cardSource, ownsCard, type Card } from '../../domain/card-ownership.ts';
import type { ConsentPlugin } from './plugin.ts';
import { draftOwnership } from './draft-facts.ts';
import { storeOf } from './scope-stores.ts';

export interface CardBinding {
    /** The card's settings among those the page holds. */
    readonly keys: readonly SettingKey[];
    readonly origin: FieldOrigin;
    /** Whether the scope owns the card. */
    readonly owned: boolean;
    /** Whether any setting of the card can be set at this scope at all. */
    readonly settable: boolean;
    override(): void;
    inherit(): void;
}

export function useCard(card: Card, plugin: ConsentPlugin): CardBinding {
    const { state, dispatch, view } = useWizard();
    const { scope, tree } = useScope();
    const categories = useDraftItem(plugin.categories);
    const facts = draftOwnership(state.draft, categories.state);
    const keys = card.keys.map(requireSettingKey);
    const owned = ownsCard(card, scope.id, facts);
    const settable = keys.some((key) => view.isWithinReach(key) && !view.isLocked(key));

    const originOf = (): FieldOrigin => {
        if (scope.type === 'default') {
            return {
                kind: 'default',
                own: keys.some((key) => ownAt(state.draft, DEFAULT_SCOPE, key) !== undefined),
                overriders: tree.scopes
                    .filter((item) => item.id !== DEFAULT_SCOPE && ownsCard(card, item.id, facts))
                    .map((item) => item.id),
            };
        }
        if (owned) {
            return { kind: 'own', scopeType: scope.type };
        }
        const source = cardSource(card, tree.chain(scope.id).slice(1), facts);
        const from: ScopeId | typeof BUILT_IN = source === null
            ? BUILT_IN
            : tree.scopes.find((item) => item.id === source)?.id ?? BUILT_IN;
        return { kind: 'inherited', from };
    };

    return {
        keys,
        origin: originOf(),
        owned,
        settable,
        override: () => keys
            .filter((key) => view.isWithinReach(key) && !view.isLocked(key) && !view.isOwn(key))
            .forEach((key) => dispatch({ type: 'override', scope: scope.id, key })),
        inherit: () => {
            keys.filter((key) => view.isOwn(key)).forEach((key) => dispatch({ type: 'inherit', scope: scope.id, key }));
            const store = card.categoryTexts && scope.type === 'store' ? storeOf(scope.id) : null;
            if (store === null) {
                return;
            }
            categories.state.current
                .filter((category) => category.texts.has(store))
                .forEach((category) => dispatch({
                    type: 'editItem',
                    edit: itemEdit(plugin.categories, { type: 'removeText', store, category: category.key }),
                }));
        },
    };
}
