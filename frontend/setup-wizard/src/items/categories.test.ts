/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { jsonObject, type ItemCell, type ItemTransport } from '@hryvinskyi/admin-setup-wizard';
import type { CategoryEdit, CategoryRules } from '../domain/category-draft.ts';
import { fixture } from '../test/contract.ts';
import { contractTranslator } from '../test/translator.ts';
import { categoriesBody, createCategoriesItem } from './categories.ts';

const RULES: CategoryRules = {
    acceptsCode: (code) => /^[a-z][a-z0-9_]{0,31}$/.test(code),
    nameLimit: 100,
    descriptionLimit: 1000,
};

const item = createCategoriesItem(contractTranslator(), RULES);
const slice = (): ItemCell => item.read(jsonObject(fixture('items', 'categories', 'state'), '$'), '$.state.items.categories');

function edited(cell: ItemCell, ...edits: readonly CategoryEdit[]): ItemCell {
    return edits.reduce((current, edit) => {
        const result = item.edit(current, edit);
        assert.ok(result.ok, `${edit.type} was refused: ${result.ok ? '' : result.error}`);
        return result.value;
    }, cell);
}

/** The edits behind the fixture's save body. */
const FIXTURE_EDITS: readonly CategoryEdit[] = [
    { type: 'setOffered', category: 'marketing', offered: false },
    { type: 'setText', store: 2, category: 'marketing', name: 'Werbung' },
    { type: 'setOffered', category: 'loyalty', offered: true },
    { type: 'removeText', store: 2, category: 'loyalty' },
    { type: 'add', name: 'Partners' },
    { type: 'setText', store: 0, category: '+1', description: 'Lets partner shops know that you came from them.' },
];

/** A transport that answers the save with `answer` and keeps what it was sent. */
function transport(answer: unknown): ItemTransport & { readonly sent: unknown[] } {
    const sent: unknown[] = [];
    return {
        sent,
        post: async (endpoint, body) => {
            assert.equal(endpoint, 'save');
            sent.push(body);
            return answer;
        },
    };
}

describe('the categories item', () => {
    it('reads the slice in the stored order, with nothing pending', () => {
        const state = item.stateOf(slice());
        assert.deepEqual(state.current.map((category) => category.key), ['necessary', 'marketing', 'loyalty']);
        assert.equal(state.revision, 4);
        assert.equal(item.isPending(slice()), false);
        assert.deepEqual(item.reviewRows(slice()), []);
    });

    it('sends only what changed, with only the texts that changed: the fixture\'s save body', () => {
        const cell = edited(slice(), ...FIXTURE_EDITS);
        assert.deepEqual(categoriesBody(item.stateOf(cell)), fixture('items', 'categories', 'save', 'body'));
    });

    it('keeps the essential category offered and first', () => {
        const refused = (edit: CategoryEdit): string | null => {
            const result = item.edit(slice(), edit);
            return result.ok ? null : result.error;
        };
        assert.equal(refused({ type: 'setOffered', category: 'necessary', offered: false }), 'essential');
        assert.equal(refused({ type: 'move', category: 'necessary', direction: 'down' }), 'essential');
        assert.equal(refused({ type: 'move', category: 'marketing', direction: 'up' }), 'essential');
        assert.equal(refused({ type: 'move', category: 'loyalty', direction: 'down' }), 'at_edge');
        assert.equal(refused({ type: 'removeNew', category: 'marketing' }), 'not_new');
        assert.equal(refused({ type: 'setOffered', category: 'unknown', offered: true }), 'unknown_category');
    });

    it('moves a category and sends the new position only where the stored one no longer fits', () => {
        const cell = edited(slice(), { type: 'move', category: 'loyalty', direction: 'up' });
        assert.deepEqual(categoriesBody(item.stateOf(cell)), {
            categories: [{ code: 'marketing', active: true, sortOrder: 50, new: false, texts: [] }],
        });
    });

    it('a new category\'s code follows its name until it is saved, and a name with no letter is an issue', () => {
        const cell = edited(slice(), { type: 'add', name: 'Marketing' });
        assert.deepEqual(item.stateOf(cell).current.at(-1)?.code, { ok: true, value: 'marketing_2' });
        const renamed = edited(cell, { type: 'setText', store: 0, category: '+1', name: 'Статистика' });
        assert.deepEqual(item.issues(renamed).map((issue) => [issue.step, issue.row, issue.message]), [
            ['categories', 'categories', 'The code may hold only lower-case letters, digits and underscores, and starts with a letter.'],
        ]);
        const removed = edited(renamed, { type: 'removeNew', category: '+1' });
        assert.equal(item.isPending(removed), false);
    });

    it('reports a category without a name, and texts past the limits, on the step that shows them', () => {
        const long = 'x'.repeat(1001);
        const cell = edited(
            slice(),
            { type: 'removeText', store: 0, category: 'loyalty' },
            { type: 'setText', store: 2, category: 'marketing', name: 'y'.repeat(101), description: long },
        );
        assert.deepEqual(item.issues(cell).map((issue) => [issue.step, issue.row, issue.message]), [
            ['texts', 'texts:2', 'At most 100 characters.'],
            ['texts', 'texts:2', 'At most 1,000 characters.'],
            ['categories', 'texts:0', 'Enter a name. Visitors see it in the cookie settings.'],
        ]);
    });

    it('words its review rows from its state', () => {
        const cell = edited(slice(), ...FIXTURE_EDITS);
        assert.deepEqual(item.reviewRows(cell).map((row) => [row.key, row.step, row.label, row.current, row.next, row.scope]), [
            [
                'categories',
                'categories',
                'Categories',
                '2 offered',
                '3 offered · Advertising not offered · every visitor is asked again',
                'default',
            ],
            ['texts:2', 'texts', 'Category texts', '', '3 texts changed', 'store:2'],
        ]);
    });

    it('drops the change one review row names', () => {
        const cell = edited(slice(), ...FIXTURE_EDITS);
        const withoutTexts = item.discardRow(cell, 'texts:2');
        assert.deepEqual(item.reviewRows(withoutTexts).map((row) => row.key), ['categories']);
        const withoutOffer = item.discardRow(cell, 'categories');
        assert.deepEqual(item.reviewRows(withoutOffer).map((row) => row.key), ['texts:2']);
        assert.equal(item.isPending(item.discard(cell)), false);
    });

    it('rebases on the answer: what is stored now, nothing pending, the new revision', async () => {
        const cell = edited(slice(), ...FIXTURE_EDITS);
        const network = transport(fixture('items', 'categories', 'save', 'answer'));
        const settle = await item.send(cell, network, new AbortController().signal);
        const settled = settle(cell);
        assert.deepEqual(network.sent, [fixture('items', 'categories', 'save', 'body')]);
        assert.equal(settled.refused.size, 0);
        const state = item.stateOf(settled.cell);
        assert.equal(item.isPending(settled.cell), false);
        assert.deepEqual(state.current.map((category) => [category.key, category.active]), [
            ['necessary', true],
            ['marketing', false],
            ['loyalty', true],
            ['partners', true],
        ]);
        assert.equal(state.revision, 5);
    });

    it('turns a refused category into a refusal of its rows, worded, and keeps its change pending', async () => {
        const cell = edited(slice(), { type: 'add', name: 'Partners' });
        const settle = await item.send(cell, transport(fixture('items', 'categories', 'refused', 'answer')), new AbortController().signal);
        const settled = settle(cell);
        assert.deepEqual([...settled.refused], [
            ['categories', { reason: 'name_required', message: 'A category needs a name.' }],
        ]);
        assert.equal(item.isPending(settled.cell), true);
        assert.equal(item.stateOf(settled.cell).current.at(-1)?.key, '+1');
    });

    it('a change made while the save was out is kept over the answer', async () => {
        const sent = edited(slice(), { type: 'setOffered', category: 'marketing', offered: false });
        const settle = await item.send(sent, transport(fixture('items', 'categories', 'refused', 'answer')), new AbortController().signal);
        const later = edited(sent, { type: 'setOffered', category: 'loyalty', offered: true });
        const state = item.stateOf(settle(later).cell);
        assert.deepEqual(state.current.map((category) => [category.key, category.active]), [
            ['necessary', true],
            ['marketing', true],
            ['loyalty', true],
        ]);
        assert.equal(item.isPending(settle(later).cell), true);
    });
});
