/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { cardOf, cardSource, cardSpecOf, CONSENT_CARDS, ownedCards, ownsCard, type OwnershipFacts } from './card-ownership.ts';
import { scopeOverview } from './scope-overview.ts';

const SETTINGS = [
    { key: 'model', step: 'rules' },
    { key: 'lifetime', step: 'rules' },
    { key: 'text_title', step: 'texts' },
    { key: 'keep_default_texts', step: 'texts' },
    { key: 'layout', step: 'banner' },
];

const cards = CONSENT_CARDS.map((spec) => cardOf(spec, SETTINGS));

function facts(own: Readonly<Record<string, readonly string[]>>, typed: readonly string[] = []): OwnershipFacts {
    return {
        ownsSetting: (scope, key) => (own[scope] ?? []).includes(key),
        ownsCategoryText: (scope) => typed.includes(scope),
    };
}

describe('card ownership', () => {
    it('groups a step\'s settings into its card, leaving out what the step shows elsewhere', () => {
        assert.deepEqual(cards.map((card) => [card.card, card.keys]), [
            ['rules', ['model', 'lifetime']],
            ['banner', ['layout']],
            ['texts', ['text_title']],
        ]);
    });

    it('a scope owns a card when any of its settings has a value there', () => {
        const known = facts({ 'website:1': ['lifetime'], 'store:2': ['text_title', 'model'] });
        assert.deepEqual(ownedCards(cards, 'website:1', known), ['rules']);
        assert.deepEqual(ownedCards(cards, 'store:2', known), ['rules', 'texts']);
        assert.deepEqual(ownedCards(cards, 'store:1', known), []);
    });

    it('the keep flag alone does not make the Texts card a store view\'s own', () => {
        assert.deepEqual(ownedCards(cards, 'store:2', facts({ 'store:2': ['keep_default_texts'] })), []);
    });

    it('a category text typed at a store view makes the Texts card its own, and no other card', () => {
        assert.deepEqual(ownedCards(cards, 'store:2', facts({}, ['store:2'])), ['texts']);
    });

    it('the banner card works by its step\'s name, whatever settings that step holds', () => {
        const banner = cardOf(cardSpecOf('banner'), SETTINGS);
        assert.equal(ownsCard(banner, 'website:1', facts({ 'website:1': ['layout'] })), true);
    });

    it('an inherited card comes from the nearest ancestor that owns it', () => {
        const rules = cardOf(cardSpecOf('rules'), SETTINGS);
        const known = facts({ 'website:1': ['model'], default: ['model'] });
        assert.equal(cardSource(rules, ['website:1', 'default'], known), 'website:1');
        assert.equal(cardSource(rules, ['default'], known), 'default');
        assert.equal(cardSource(rules, ['website:2', 'default'], facts({})), null);
    });
});

describe('the scope overview', () => {
    const scopes = [
        { id: 'default', type: 'default' as const, parent: null },
        { id: 'website:1', type: 'website' as const, parent: 'default' },
        { id: 'store:1', type: 'store' as const, parent: 'website:1' },
        { id: 'store:2', type: 'store' as const, parent: 'website:1' },
        { id: 'website:2', type: 'website' as const, parent: 'default' },
        { id: 'store:3', type: 'store' as const, parent: 'website:2' },
    ];

    it('lists the default scope, then each website with its store views and the cards each owns', () => {
        const overview = scopeOverview(scopes, cards, facts({ 'website:2': ['layout'], 'store:2': ['text_title'] }));
        assert.deepEqual(overview.cards.map((card) => [card.scope, card.owned, card.storeViews.map((view) => [view.scope, view.owned])]), [
            ['default', [], []],
            ['website:1', [], [['store:1', []], ['store:2', ['texts']]]],
            ['website:2', ['banner'], [['store:3', []]]],
        ]);
        assert.deepEqual([overview.websites, overview.storeViews, overview.singleWebsite], [2, 3, false]);
    });

    it('a shop with one website has nothing to choose', () => {
        assert.equal(scopeOverview(scopes.slice(0, 4), cards, facts({})).singleWebsite, true);
    });
});
