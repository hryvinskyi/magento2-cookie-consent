/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { canSend, draftOf, newDraft, problemsOf, type Draft } from './category-draft.ts';
import type { CategoryRow, Limits } from './model.ts';
import { previewOf, shownText } from './preview.ts';

const limits: Limits = { name: 100, description: 1000, descriptionHint: 200 };

const row = (fields: Partial<CategoryRow> = {}): CategoryRow => ({
    code: 'statistics',
    essential: false,
    offered: true,
    sortOrder: 20,
    namePhrase: 'Statistics',
    descriptionPhrase: 'Help us understand how the shop is used.',
    defaultText: null,
    storeText: null,
    ownText: true,
    fallback: { name: 'Statistics', description: 'Help us understand how the shop is used.' },
    trackers: 6,
    rules: 1,
    ...fields,
});

const edited = (draft: Draft, change: Partial<Draft>): Draft => ({ ...draft, ...change });

describe('the draft of a category', () => {
    it('in the default texts starts from the typed text, else the phrase; in a store view from its own text only', () => {
        assert.deepEqual(draftOf(row(), 0).name, 'Statistics');
        assert.equal(draftOf(row({ defaultText: { name: 'Analytics', description: '' } }), 0).name, 'Analytics');
        assert.equal(draftOf(row({ defaultText: { name: 'Analytics', description: '' } }), 0).description, 'Help us understand how the shop is used.');
        assert.equal(draftOf(row(), 2).name, '');
        assert.equal(draftOf(row({ storeText: { name: 'Statistik', description: 'Zählt.' } }), 2).description, 'Zählt.');
    });

    it('needs a name in the default texts, and in a store view may be left empty to show the default text', () => {
        const draft = edited(draftOf(row(), 0), { name: '  ' });
        assert.equal(problemsOf(draft, 0, limits).name, 'required');
        assert.equal(canSend(problemsOf(draft, 0, limits)), false);
        const store = edited(draftOf(row(), 2), { name: '', description: '' });
        assert.deepEqual(problemsOf(store, 2, limits), { name: null, description: null });
    });

    it('a new category needs a description, a shipped one falls back to its phrase', () => {
        assert.equal(problemsOf(edited(newDraft(), { name: 'Support' }), 0, limits).description, 'required');
        assert.equal(problemsOf(edited(draftOf(row(), 0), { description: '' }), 0, limits).description, null);
    });

    it('says a description past the hint is long but sendable, and refuses one past the limit', () => {
        const long = edited(draftOf(row(), 0), { description: 'é'.repeat(201) });
        assert.equal(problemsOf(long, 0, limits).description, 'long');
        assert.equal(canSend(problemsOf(long, 0, limits)), true);
        const tooLong = edited(draftOf(row(), 0), { description: 'x'.repeat(1001) });
        assert.equal(problemsOf(tooLong, 0, limits).description, 'tooLong');
        assert.equal(canSend(problemsOf(tooLong, 0, limits)), false);
        assert.equal(problemsOf(edited(draftOf(row(), 0), { name: 'n'.repeat(101) }), 0, limits).name, 'tooLong');
    });

    it('counts characters by code point, as the server does', () => {
        assert.equal(problemsOf(edited(draftOf(row(), 0), { description: '😀'.repeat(200) }), 0, limits).description, null);
    });
});

describe('the cookie settings preview', () => {
    const rows = [
        row({ code: 'necessary', essential: true, namePhrase: 'Necessary', fallback: { name: 'Necessary', description: 'Needed.' }, trackers: 5 }),
        row(),
        row({ code: 'marketing', offered: false, fallback: { name: 'Marketing', description: 'Ads.' } }),
    ];

    it('lists the offered categories in order, the essential one always on, with their counts', () => {
        assert.deepEqual(previewOf(rows, 0, null).map((category) => [category.code, category.essential, category.trackers]), [
            ['necessary', true, 5],
            ['statistics', false, 6],
        ]);
    });

    it('follows each keystroke of the draft, and a new category comes last', () => {
        const typing = edited(draftOf(rows[1] ?? row(), 0), { name: 'Statis', description: 'Counts visits' });
        assert.deepEqual(shownText(rows[1] ?? row(), 0, typing), { name: 'Statis', description: 'Counts visits' });
        const adding = edited(newDraft(), { name: 'Support chat ', description: 'Keeps the chat.' });
        const preview = previewOf(rows, 0, adding);
        assert.deepEqual(preview.at(-1), { code: '', name: 'Support chat', description: 'Keeps the chat.', trackers: 0, essential: false });
    });

    it('in a store view an emptied field shows what the store view falls back to', () => {
        const german = row({ storeText: { name: 'Statistik', description: 'Zählt.' }, fallback: { name: 'Statistics', description: 'Counts.' } });
        assert.deepEqual(shownText(german, 2, null), { name: 'Statistik', description: 'Zählt.' });
        const emptied = edited(draftOf(german, 2), { name: '' });
        assert.deepEqual(shownText(german, 2, emptied), { name: 'Statistics', description: 'Zählt.' });
    });
});
