/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { jsonObject } from '@hryvinskyi/admin-setup-wizard';
import { createCategoriesItem } from '../items/categories.ts';
import { fixture } from '../test/contract.ts';
import { contractTranslator } from '../test/translator.ts';
import { editCategories, type CategoriesState, type CategoryEdit, type CategoryRules } from './category-draft.ts';
import { previewCategories } from './category-preview.ts';

const RULES: CategoryRules = { acceptsCode: () => true, nameLimit: null, descriptionLimit: null };
const item = createCategoriesItem(contractTranslator(), RULES);
const start = (): CategoriesState =>
    item.stateOf(item.read(jsonObject(fixture('items', 'categories', 'state'), '$'), '$'));

function edited(state: CategoriesState, ...edits: readonly CategoryEdit[]): CategoriesState {
    return edits.reduce((current, edit) => {
        const result = editCategories(current, edit, RULES);
        assert.ok(result.ok);
        return result.value;
    }, state);
}

describe('the cookie settings preview', () => {
    it('lists the offered categories in order, as visitors of the scope read them', () => {
        assert.deepEqual(previewCategories(start(), 0, 'default').map((category) => [category.key, category.name, category.essential]), [
            ['necessary', 'Necessary', true],
            ['marketing', 'Advertising', false],
        ]);
        const marketing = previewCategories(start(), 0, 'default')[1];
        assert.match(marketing?.description ?? '', /^Used to show you relevant offers/, 'no typed description: the built-in one');
        assert.deepEqual(previewCategories(start(), 2, 'store:2').map((category) => category.name), ['Notwendig', 'Advertising']);
    });

    it('follows a typed name and description at once, and drops a category not offered', () => {
        const state = edited(
            start(),
            { type: 'setText', store: 0, category: 'marketing', name: 'Ads', description: 'Shows ads.' },
            { type: 'setOffered', category: 'loyalty', offered: true },
            { type: 'move', category: 'loyalty', direction: 'up' },
        );
        assert.deepEqual(previewCategories(state, 0, 'default').map((category) => [category.key, category.name, category.description])
            .slice(1, 3), [
            ['loyalty', 'Loyalty', 'Remembers your loyalty level, so the right prices are shown.'],
            ['marketing', 'Ads', 'Shows ads.'],
        ]);
        const off = edited(state, { type: 'setOffered', category: 'marketing', offered: false });
        assert.deepEqual(previewCategories(off, 0, 'default').map((category) => category.key), ['necessary', 'loyalty']);
    });

    it('a store view reads its own text, else the default text', () => {
        const state = edited(start(), { type: 'setText', store: 0, category: 'marketing', name: 'Ads' });
        const at = (store: number, scope: string): string | undefined =>
            previewCategories(state, store, scope).find((category) => category.key === 'marketing')?.name;
        assert.equal(at(1, 'store:1'), 'Ads');
        const typed = edited(state, { type: 'setText', store: 2, category: 'marketing', name: 'Werbung' });
        assert.equal(previewCategories(typed, 2, 'store:2').find((category) => category.key === 'marketing')?.name, 'Werbung');
    });
});
