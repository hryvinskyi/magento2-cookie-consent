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
import { BLOCKING_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

const rowOf = (id: string): HTMLElement => {
    const row = document.querySelector<HTMLElement>(`[data-rule="${id}"]`);
    assert.ok(row !== null, `no row ${id}`);
    return row;
};
const pending = (): string => screen.getByTestId('pending').textContent ?? '';
/** The card's own "Add a rule", in its head; a suggestion's row has one of its own. */
const addRule = (): HTMLButtonElement => {
    const [first] = screen.getAllByRole<HTMLButtonElement>('button', { name: 'Add a rule' });
    assert.ok(first !== undefined);
    return first;
};

describe('the Blocking step', () => {
    it('a contributed row\'s switch writes its own setting with the declared on and off values', async () => {
        render(<StepPage runtime={createRuntime()} step={BLOCKING_STEP} />);
        const row = rowOf('source:sample');
        const toggle = within(row).getByRole<HTMLButtonElement>('switch', { name: 'Sample tags' });
        assert.equal(toggle.getAttribute('aria-checked'), 'true', 'its own setting is empty: the fallback holds it back');
        assert.equal(pending(), '');
        fireEvent.click(toggle);
        await waitFor(() => assert.equal(pending(), 'default:sample_mode=told'));
        assert.equal(within(rowOf('source:sample')).getByRole('switch', { name: 'Sample tags' }).getAttribute('aria-checked'), 'false');
        assert.ok(within(rowOf('source:sample')).getByText('Loads on every page and is told the choice.'), 'the off note');
        fireEvent.click(within(rowOf('source:sample')).getByRole('switch', { name: 'Sample tags' }));
        await waitFor(() => assert.equal(pending(), 'default:sample_mode=held', 'the row\'s own setting, never the fallback'));
        assert.equal(screen.getByTestId('review').textContent, 'setting:sample_mode', 'the review lists it as a setting change');
    });

    it('a contributed row\'s select shows its fallback\'s category while its own is empty, and writes its own', async () => {
        render(<StepPage runtime={createRuntime()} step={BLOCKING_STEP} />);
        const select = within(rowOf('source:sample')).getByLabelText<HTMLSelectElement>('Sample tags waits for');
        assert.equal(select.value, 'marketing');
        fireEvent.change(select, { target: { value: 'loyalty' } });
        await waitFor(() => assert.equal(pending(), 'default:sample_category=loyalty'));
        assert.ok(within(rowOf('source:sample')).getByText('Held back until a visitor allows Marketing.'), 'its status line');
    });

    it('a row whose module is switched off is read-only', () => {
        render(<StepPage runtime={createRuntime()} step={BLOCKING_STEP} />);
        const row = rowOf('source:sample_paused');
        assert.equal(within(row).queryByRole('switch'), null);
        assert.equal(within(row).queryByRole('combobox'), null);
        assert.ok(within(row).getByText('Switched off in Advanced settings'));
    });

    it('a managed row shows the managing module\'s badge and no control, and counts nowhere', async () => {
        render(<StepPage runtime={createRuntime()} step={BLOCKING_STEP} />);
        const row = rowOf('source:sample_managed');
        assert.ok(within(row).getByText('Sample Tag Manager'));
        assert.match(row.textContent ?? '', /Its tags load through that module, which tells them the visitor's choice\./);
        assert.equal(within(row).queryByRole('switch'), null);
        assert.equal(within(row).queryByRole('combobox'), null);
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.match(screen.getByTestId('summaries').textContent ?? '', /blocking=2 on\|/));
    });

    it('own rules switch and move, and an off one is muted', async () => {
        render(<StepPage runtime={createRuntime()} step={BLOCKING_STEP} />);
        assert.equal(rowOf('own:4').getAttribute('data-muted'), 'true');
        assert.ok(within(rowOf('own:3')).getByText('Placeholder'));
        assert.ok(within(rowOf('own:4')).getByText('added from Observed', { exact: false }));
        fireEvent.click(within(rowOf('own:3')).getByRole('switch', { name: 'Sample videos' }));
        await waitFor(() => assert.equal(rowOf('own:3').getAttribute('data-muted'), 'true'));
        assert.equal(within(rowOf('own:3')).getByLabelText<HTMLSelectElement>('Sample videos waits for').value, 'marketing');
        assert.equal(
            [...within(rowOf('own:3')).getByLabelText<HTMLSelectElement>('Sample videos waits for').options].some((option) => option.value === 'necessary'),
            false,
            'a rule never waits for the essential category',
        );
    });

    it('a new rule without an address is refused under the address field', async () => {
        render(<StepPage runtime={createRuntime()} step={BLOCKING_STEP} />);
        fireEvent.click(addRule());
        const form = await waitFor(() => {
            const element = document.querySelector<HTMLElement>('[data-role="new-rule"]');
            assert.ok(element !== null);
            return element;
        });
        fireEvent.input(within(form).getByLabelText('Name'), { target: { value: 'Sample Ads' } });
        fireEvent.click(within(form).getByRole('button', { name: 'Add rule' }));
        await waitFor(() => assert.ok(within(form).getByText('Enter part of the address the script or embed is loaded from.')));
        fireEvent.input(within(form).getByLabelText('Address contains'), { target: { value: 'ads.example.com/tag.js' } });
        fireEvent.click(within(form).getByRole('button', { name: 'Add rule' }));
        await waitFor(() => assert.ok(rowOf('new:script:ads.example.com/tag.js')));
        assert.equal(document.querySelector('[data-role="new-rule"]'), null);
    });

    it('a suggestion\'s "Add a rule" opens the form with its name and category', async () => {
        render(<StepPage runtime={createRuntime()} step={BLOCKING_STEP} />);
        fireEvent.click(within(rowOf('suggested:provider:sample analytics')).getByRole('button', { name: 'Add a rule' }));
        const form = await waitFor(() => {
            const element = document.querySelector<HTMLElement>('[data-role="new-rule"]');
            assert.ok(element !== null);
            return element;
        });
        assert.equal(within(form).getByLabelText<HTMLInputElement>('Name').value, 'Sample Analytics');
        assert.equal(within(form).getByLabelText<HTMLSelectElement>('Waits for').value, 'statistics');
        fireEvent.input(within(form).getByLabelText('Address contains'), { target: { value: 'tags.example.com/analytics.js' } });
        fireEvent.click(within(form).getByRole('button', { name: 'Add rule' }));
        await waitFor(() => assert.ok(rowOf('new:script:tags.example.com/analytics.js')));
        assert.equal(document.querySelector('[data-rule="suggested:provider:sample analytics"]'), null);
    });

    it('without any rule it says so and leads to the Trackers step', async () => {
        const data = withField(fixture('extensionData', 'cookie_consent'), ['rows'], []);
        render(<StepPage runtime={createRuntime({ data, blocking: { own: [], suggested: [] } })} step={BLOCKING_STEP} />);
        assert.ok(screen.getByText('No rules yet'));
        assert.ok(screen.getByText('Declare trackers in step 4 to get suggestions, or add a rule by hand. Without rules nothing is held back.'));
        fireEvent.click(screen.getByRole('button', { name: 'Go to Trackers' }));
        await waitFor(() => assert.equal(screen.getByTestId('current').textContent, 'trackers'));
    });

    it('can be skipped', async () => {
        render(<StepPage runtime={createRuntime()} step={BLOCKING_STEP} />);
        fireEvent.click(screen.getByTestId('skip'));
        await waitFor(() => assert.match(screen.getByTestId('progress').textContent ?? '', /blocking=skipped/));
        assert.equal(screen.getByTestId('current').textContent, 'banner');
    });

    it('is locked at a website, under the note that says why', () => {
        render(<StepPage runtime={createRuntime({ initialScope: 'website:1' })} step={BLOCKING_STEP} />);
        assert.ok(screen.getByText(/Categories, trackers and blocking rules are the same for every website/));
        assert.equal(addRule().disabled, true);
        assert.equal(within(rowOf('own:3')).getByRole<HTMLButtonElement>('switch', { name: 'Sample videos' }).disabled, true);
        assert.equal(within(rowOf('source:sample')).getByRole<HTMLButtonElement>('switch', { name: 'Sample tags' }).disabled, true);
    });
});
