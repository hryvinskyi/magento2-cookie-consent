/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/preact';
import { fixture, withField } from '../../test/contract.ts';
import { createRuntime, StepPage } from '../../test/harness.tsx';
import { CATEGORIES_STEP, TRACKERS_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

const table = (): HTMLElement => screen.getByRole('table', { name: 'Trackers' });
const names = (): readonly string[] => within(table()).getAllByRole('row').slice(1)
    .map((row) => row.querySelector('[role="cell"]')?.textContent ?? '');
const rowOf = (name: string): HTMLElement => {
    const row = within(table()).getAllByRole('row').find((item) => item.querySelector('[role="cell"]')?.textContent?.startsWith(name));
    assert.ok(row !== undefined, `no row ${name}`);
    return row;
};

describe('the Trackers step', () => {
    it('lists the three kinds of trackers with their source, and says what is waiting', () => {
        render(<StepPage runtime={createRuntime()} step={TRACKERS_STEP} />);
        assert.equal(
            document.querySelector('[data-role="trackers-subtitle"]')?.textContent,
            '3 declared · 2 known · 57 waiting in Observed',
        );
        assert.deepEqual(names(), [
            'form_keyBuilt in',
            '_track_idDeclared',
            'loyalty_tierDeclared',
            '_track_sesKnown · not declared',
            '_ads_clickKnown · not declared',
            'chat_sessionSeen on every page',
            'ab_bucketSeen on /checkout/cart',
        ]);
        assert.ok(screen.getByText('2 trackers need a category before they appear in the declaration.'));
        assert.equal(document.querySelector('[data-role="more-waiting"]')?.textContent, '55 more names wait in Observed. Open Observed');
        assert.equal(
            screen.getByRole('link', { name: 'Open Observed' }).getAttribute('href'),
            'https://admin.test/admin/cookieconsent/observed/index/key/0a1b2c/',
        );
    });

    it('says how many more names wait without a link while the Observed page is not there', () => {
        const data = withField(fixture('extensionData', 'cookie_consent'), ['links', 'observed'], null);
        render(<StepPage runtime={createRuntime({ data })} step={TRACKERS_STEP} />);
        assert.equal(document.querySelector('[data-role="more-waiting"]')?.textContent, '55 more names wait in Observed.');
        assert.equal(screen.queryByRole('link', { name: 'Open Observed' }), null);
    });

    it('"Needs a category" lists only the rows that need one', async () => {
        render(<StepPage runtime={createRuntime()} step={TRACKERS_STEP} />);
        fireEvent.click(screen.getByRole('button', { name: /^Needs a category/ }));
        await waitFor(() => assert.deepEqual(names(), ['chat_sessionSeen on every page', 'ab_bucketSeen on /checkout/cart']));
        assert.equal(rowOf('chat_session').getAttribute('data-flag'), 'warning');
    });

    it('classifying a waiting name clears its mark', async () => {
        render(<StepPage runtime={createRuntime()} step={TRACKERS_STEP} />);
        assert.equal(rowOf('chat_session').getAttribute('data-flag'), 'warning');
        fireEvent.input(screen.getByLabelText('Purpose of chat_session'), { target: { value: 'Keeps a support chat open.' } });
        fireEvent.change(screen.getByLabelText('Category of chat_session'), { target: { value: 'loyalty' } });
        await waitFor(() => assert.equal(rowOf('chat_session').getAttribute('data-flag'), null));
        assert.ok(screen.getByText('1 tracker needs a category before it appears in the declaration.'));
    });

    it('a suggestion pre-fills a waiting name, marked as one, until it is used', async () => {
        render(<StepPage runtime={createRuntime()} step={TRACKERS_STEP} />);
        const row = rowOf('ab_bucket');
        assert.equal(within(row).getByLabelText<HTMLInputElement>('Purpose of ab_bucket').value, 'Keeps the visitor in the same test group between visits.');
        assert.ok(within(row).getByText('Suggested'));
        assert.equal(row.getAttribute('data-flag'), 'warning', 'pre-filled is not classified');
        fireEvent.click(within(row).getByRole('button', { name: 'Use the suggestion' }));
        await waitFor(() => assert.equal(rowOf('ab_bucket').getAttribute('data-flag'), null));
        assert.ok(within(rowOf('ab_bucket')).getByText('Suggested'), 'still says what the suggestion says');
    });

    it('a built-in tracker cannot change category', () => {
        render(<StepPage runtime={createRuntime()} step={TRACKERS_STEP} />);
        assert.equal(within(rowOf('form_key')).queryByRole('combobox'), null);
        assert.ok(within(rowOf('form_key')).getByText('Necessary'));
        assert.ok(within(rowOf('_track_id')).getByLabelText('Category of _track_id'));
    });

    it('adds the known trackers one by one or all at once, as an edit', async () => {
        render(<StepPage runtime={createRuntime()} step={TRACKERS_STEP} />);
        fireEvent.click(within(rowOf('_track_ses')).getByRole('button', { name: 'Add' }));
        await waitFor(() => assert.ok(within(rowOf('_track_ses')).getByText('Added')));
        assert.ok(screen.getByText('1 known tracker is not declared yet.'));
        fireEvent.click(screen.getByRole('button', { name: 'Add all' }));
        await waitFor(() => assert.ok(within(rowOf('_ads_click')).getByText('Known · added when you save')));
        assert.equal(screen.queryByRole('button', { name: 'Add all' }), null);
    });

    it('the consent cookie\'s own row is kept as long as a choice lasts', () => {
        const trackers = withField(fixture('items', 'trackers', 'state'), ['declared', 0, 'followsLifetime'], true);
        render(<StepPage runtime={createRuntime({ trackers })} step={TRACKERS_STEP} />);
        assert.match(rowOf('form_key').textContent ?? '', /12 months/);
    });

    it('sums the step up, and marks it while names wait for a category', async () => {
        render(<StepPage runtime={createRuntime()} step={CATEGORIES_STEP} />);
        assert.match(screen.getByTestId('summaries').textContent ?? '', /trackers=2 need a category\|/);
        cleanup();
        render(<StepPage runtime={createRuntime()} step={TRACKERS_STEP} />);
        assert.equal(screen.getByTestId('attention').textContent, 'true');
        fireEvent.click(within(rowOf('ab_bucket')).getByRole('button', { name: 'Use the suggestion' }));
        fireEvent.input(screen.getByLabelText('Purpose of chat_session'), { target: { value: 'Chat.' } });
        fireEvent.change(screen.getByLabelText('Category of chat_session'), { target: { value: 'loyalty' } });
        await waitFor(() => assert.equal(screen.getByTestId('attention').textContent, 'false'));
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.match(screen.getByTestId('summaries').textContent ?? '', /trackers=5 trackers\|/));
        assert.equal(screen.getByTestId('current').textContent, 'blocking');
    });

    it('is locked at a store view, under the note that says why', () => {
        render(<StepPage runtime={createRuntime({ initialScope: 'store:1' })} step={TRACKERS_STEP} />);
        assert.ok(screen.getByText(/Categories, trackers and blocking rules are the same for every website/));
        assert.equal(screen.getByLabelText<HTMLSelectElement>('Category of _track_id').disabled, true);
        assert.equal(screen.queryByRole('button', { name: 'Add all' }), null);
    });
});
