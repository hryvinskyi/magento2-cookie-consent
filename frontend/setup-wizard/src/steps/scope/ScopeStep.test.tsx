/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/preact';
import { createRuntime, StepPage } from '../../test/harness.tsx';
import { SCOPE_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

describe('the Scope step', () => {
    it('shows a card for Default and each website, with its store views and the cards each owns', () => {
        render(<StepPage runtime={createRuntime({ secondWebsite: true, values: { text_title: { 'store:2': 'Wir verwenden Cookies' } } })} step={SCOPE_STEP} />);
        const group = screen.getByRole('radiogroup', { name: 'Scope to configure' });
        const radios = within(group).getAllByRole<HTMLInputElement>('radio');
        assert.deepEqual(radios.map((radio) => radio.getAttribute('aria-label')), [
            'Default',
            'Main Website',
            'English',
            'Deutsch',
            'Wholesale',
            'Trade',
        ]);
        assert.equal(radios[0]?.checked, true);
        assert.match(group.textContent ?? '', /All websites · 2 websites, 3 store views/);
        assert.match(group.textContent ?? '', /www\.example\.com · 2 store views/);
        const german = radios[3]?.closest('label');
        assert.ok(german instanceof HTMLElement);
        assert.match(german.textContent ?? '', /de_DE/);
        assert.match(german.textContent ?? '', /Texts/, 'its own texts');
        const wholesale = radios[4]?.closest('.cookie-consent-scope__card');
        assert.ok(wholesale instanceof HTMLElement);
        assert.match(wholesale.textContent ?? '', /Inherits everything from Default/);
        assert.equal(screen.queryByText('Your shop has one website, so Default is selected.'), null);
    });

    it('picking a website card selects that scope', async () => {
        render(<StepPage runtime={createRuntime({ secondWebsite: true })} step={SCOPE_STEP} />);
        fireEvent.click(screen.getByRole('radio', { name: 'Wholesale' }));
        await waitFor(() => assert.equal(screen.getByRole<HTMLInputElement>('radio', { name: 'Wholesale' }).checked, true));
        assert.equal(screen.getByRole<HTMLInputElement>('radio', { name: 'Default' }).checked, false);
    });

    it('a shop with one website says Default is selected, and goes on from there', async () => {
        render(<StepPage runtime={createRuntime()} step={SCOPE_STEP} />);
        const strip = screen.getByText('Your shop has one website, so Default is selected.');
        assert.ok(strip);
        fireEvent.click(screen.getByRole('button', { name: 'Continue' }));
        await waitFor(() => assert.ok(screen.getByRole('radiogroup', { name: 'How visitors are asked' })));
    });
});
