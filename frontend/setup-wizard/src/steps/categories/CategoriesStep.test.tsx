/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/preact';
import { createRuntime, StepPage } from '../../test/harness.tsx';
import { CATEGORIES_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

const order = (): readonly (string | null)[] =>
    [...document.querySelectorAll('[data-role="categories"] [data-category]')].map((row) => row.getAttribute('data-category'));
const preview = (): readonly (string | null)[] =>
    [...document.querySelectorAll('[data-role="category-preview"] [data-role="preview-name"]')].map((name) => name.textContent);
const button = (name: string): HTMLButtonElement => screen.getByRole<HTMLButtonElement>('button', { name });

describe('the Categories step', () => {
    it('moves a category with its arrows, and keeps the essential one first', async () => {
        render(<StepPage runtime={createRuntime()} step={CATEGORIES_STEP} />);
        assert.deepEqual(order(), ['necessary', 'marketing', 'loyalty']);
        assert.equal(button('Move Necessary up').disabled, true);
        assert.equal(button('Move Necessary down').disabled, true);
        assert.equal(button('Move Advertising up').disabled, true, 'nothing moves above the essential category');
        assert.equal(button('Move Loyalty down').disabled, true, 'the last one');
        fireEvent.click(button('Move Loyalty up'));
        await waitFor(() => assert.deepEqual(order(), ['necessary', 'loyalty', 'marketing']));
    });

    it('a category switched off says what stays blocked, and saving is said to ask everyone again', async () => {
        render(<StepPage runtime={createRuntime()} step={CATEGORIES_STEP} />);
        const note = (): string | null | undefined =>
            document.querySelector('[data-category="marketing"] [data-role="off-note"]')?.textContent;
        assert.equal(screen.queryByText(/saving raises the revision/), null);
        assert.equal(note(), undefined);
        fireEvent.click(screen.getByRole('switch', { name: 'Offer Advertising' }));
        await waitFor(() => assert.equal(note(), 'Not offered. Every script that waits for it stays blocked for all visitors.'));
        assert.ok(screen.getByText('The offered categories changed: saving raises the revision, and every visitor is asked again.'));
        assert.deepEqual(preview(), ['Necessary'], 'the cookie settings drop it');
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.match(screen.getByTestId('summaries').textContent ?? '', /categories=1 offered\|/));
    });

    it('counts the trackers each category will hold, and the essential one is always on', () => {
        render(<StepPage runtime={createRuntime()} step={CATEGORIES_STEP} />);
        const row = (code: string): string =>
            document.querySelector(`[data-role="categories"] [data-category="${code}"]`)?.textContent ?? '';
        assert.match(row('necessary'), /1 tracker/);
        assert.match(row('necessary'), /Always on/);
        assert.match(row('marketing'), /0 trackers/);
        assert.equal(screen.queryByRole('switch', { name: 'Offer Necessary' }), null);
    });

    it('a new row without a name holds Continue back and marks the step', async () => {
        render(<StepPage runtime={createRuntime()} step={CATEGORIES_STEP} />);
        fireEvent.click(button('Add category'));
        await waitFor(() => assert.deepEqual(order(), ['necessary', 'marketing', 'loyalty', '+1']));
        assert.equal(button('Add category').disabled, true, 'one unnamed row at a time');
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.equal(screen.getByTestId('attention').textContent, 'true'));
        assert.equal(screen.getByTestId('current').textContent, 'categories');
        fireEvent.click(button('Done'));
        await waitFor(() => assert.ok(screen.getByText('Enter a name. Visitors see it in the cookie settings.')));
        fireEvent.input(screen.getByLabelText('Name'), { target: { value: 'Partners' } });
        await waitFor(() => assert.ok(screen.getByText('Code: partners')));
        assert.equal(screen.getByTestId('attention').textContent, 'false');
        fireEvent.click(button('Remove category'));
        await waitFor(() => assert.deepEqual(order(), ['necessary', 'marketing', 'loyalty']));
    });

    it('the preview follows every keystroke of a name', async () => {
        render(<StepPage runtime={createRuntime()} step={CATEGORIES_STEP} />);
        assert.deepEqual(preview(), ['Necessary', 'Advertising']);
        const advertising = document.querySelector('[data-category="marketing"]');
        const edit = advertising?.querySelector<HTMLButtonElement>('button[aria-expanded]');
        assert.ok(edit !== null && edit !== undefined);
        fireEvent.click(edit);
        const name = await waitFor(() => screen.getByLabelText<HTMLInputElement>('Name'));
        fireEvent.input(name, { target: { value: 'Ads' } });
        await waitFor(() => assert.deepEqual(preview(), ['Necessary', 'Ads']));
        fireEvent.input(name, { target: { value: 'Ads and offers' } });
        await waitFor(() => assert.deepEqual(preview(), ['Necessary', 'Ads and offers']));
    });

    it('is locked at a website, under the note that says why', () => {
        render(<StepPage runtime={createRuntime({ initialScope: 'website:1' })} step={CATEGORIES_STEP} />);
        assert.ok(screen.getByText(/Categories, trackers and blocking rules are the same for every website/));
        assert.equal(screen.getByRole<HTMLButtonElement>('switch', { name: 'Offer Advertising' }).disabled, true);
        assert.equal(button('Add category').disabled, true);
        assert.equal(button('Move Loyalty up').disabled, true);
    });
});
