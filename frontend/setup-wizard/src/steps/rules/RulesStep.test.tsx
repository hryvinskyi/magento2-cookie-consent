/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/preact';
import { createRuntime, StepPage } from '../../test/harness.tsx';
import { RULES_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

const status = (): string | null | undefined => document.querySelector('[data-role="model-status"]')?.textContent;
const builtIn = (holds: 'true' | 'false'): readonly (string | null)[] =>
    [...document.querySelectorAll(`[data-role="built-in"] [data-holds="${holds}"]`)].map((line) => line.textContent);

describe('the Rules step', () => {
    it('offers the consent model as three cards, and says what the chosen one means', async () => {
        render(<StepPage runtime={createRuntime()} step={RULES_STEP} />);
        const ask = screen.getByRole<HTMLInputElement>('radio', { name: /Ask first/ });
        assert.equal(ask.checked, true);
        assert.ok(screen.getByRole('radio', { name: /Allow until refused/ }));
        assert.ok(screen.getByRole('radio', { name: /Notice only/ }));
        assert.equal(status(), 'Visitors are asked before anything optional runs.');
        assert.equal(builtIn('false').length, 0);

        fireEvent.click(screen.getByRole('radio', { name: /Allow until refused/ }));
        await waitFor(() => assert.equal(status(), 'Optional trackers run before a choice, and stop once the visitor refuses them.'));
        assert.deepEqual(builtIn('true'), ['“Accept all” and “Reject all” look the same.', 'A visitor can refuse at any time.']);
        assert.deepEqual(builtIn('false'), ['Optional trackers run before a choice.']);
    });

    it('under "Ask first" switches on the categories run before a choice, and says what that gives up', async () => {
        render(<StepPage runtime={createRuntime()} step={RULES_STEP} />);
        const marketing = screen.getByRole<HTMLButtonElement>('switch', { name: 'Advertising' });
        assert.equal(marketing.getAttribute('aria-checked'), 'false');
        assert.equal(screen.queryByRole('switch', { name: /Loyalty/ }), null, 'A switched-off category is not offered.');

        fireEvent.click(marketing);
        await waitFor(() => assert.equal(
            status(),
            'Visitors are asked before anything optional runs, except Advertising, which runs until they refuse it.',
        ));
        assert.equal(screen.getByRole('switch', { name: 'Advertising' }).getAttribute('aria-checked'), 'true');
        assert.deepEqual(builtIn('true'), ['“Accept all” and “Reject all” look the same.', 'A visitor can refuse at any time.']);
        assert.deepEqual(builtIn('false'), ['Advertising runs before a choice.']);

        fireEvent.click(screen.getByRole('radio', { name: /Allow until refused/ }));
        await waitFor(() => assert.equal(screen.queryByRole('switch', { name: 'Advertising' }), null));
        assert.deepEqual(builtIn('false'), ['Optional trackers run before a choice.']);
    });

    it('sums the step up as the privacy signal and how long a choice lasts, once it is done', async () => {
        render(<StepPage runtime={createRuntime()} step={RULES_STEP} />);
        fireEvent.click(screen.getByTestId('continue'));
        await waitFor(() => assert.match(screen.getByTestId('summaries').textContent ?? '', /rules=Signal respected, 12 months\|/));
    });

    it('at a website the card is inherited until "Override here", which makes it editable', async () => {
        render(<StepPage runtime={createRuntime({ initialScope: 'website:1' })} step={RULES_STEP} />);
        const lifetime = (): HTMLSelectElement => screen.getByLabelText<HTMLSelectElement>('A choice lasts');
        assert.equal(lifetime().disabled, true);
        fireEvent.click(screen.getByRole('button', { name: 'frame.action.override' }));
        await waitFor(() => assert.equal(lifetime().disabled, false));
        assert.ok(screen.getByRole('button', { name: 'frame.action.inherit' }));
        const retention = screen.getByLabelText<HTMLSelectElement>('Keep consent records for');
        assert.equal(retention.disabled, true, 'records are kept alike for every website');
        assert.ok(screen.getByText('Records are kept alike for every website: change this at Default.'));
    });

    it('the revision notice asks everyone again and takes it back', async () => {
        render(<StepPage runtime={createRuntime()} step={RULES_STEP} />);
        const revision = (): string | null | undefined => document.querySelector('[data-role="revision"]')?.textContent;
        assert.match(revision() ?? '', /^Revision 4, since 2 September 2026\./);
        fireEvent.click(screen.getByRole('button', { name: 'Ask everyone again' }));
        await waitFor(() => assert.match(revision() ?? '', /^Revision 5 after saving\./));
        fireEvent.click(screen.getByRole('button', { name: 'Undo' }));
        await waitFor(() => assert.match(revision() ?? '', /^Revision 4, since/));
    });

    it('the revision cannot be raised away from Default, and says why', () => {
        render(<StepPage runtime={createRuntime({ initialScope: 'store:2' })} step={RULES_STEP} />);
        assert.equal(screen.getByRole<HTMLButtonElement>('button', { name: 'Ask everyone again' }).disabled, true);
        assert.ok(screen.getByText('The revision is the same for every website: change it at Default.'));
    });
});
