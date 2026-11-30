/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/preact';
import type { HttpResponse } from '@hryvinskyi/admin-ui';
import { fixture, withField } from '../../test/contract.ts';
import {
    categoriesTypedAtDefaultOnly,
    createRuntime,
    fakeNetwork,
    json,
    StepPage,
    type Scripted,
} from '../../test/harness.tsx';
import { TEXTS_STEP } from '../step-ids.ts';

afterEach(() => cleanup());

const ENDPOINT = 'https://admin.test/admin/cookieconsent/texthelp/translate/key/1a2b3c/';

const row = (store: string): HTMLElement => {
    const found = document.querySelector(`[data-role="languages"] [data-store="${store}"]`);
    assert.ok(found instanceof HTMLElement, `a row for ${store}`);
    return found;
};

const answer = (body: unknown): Scripted => () => Promise.resolve(json(200, body));

describe('the Texts step', () => {
    it('shows "Shows English texts" for a German store view inheriting typed English Default texts, and needs a look', () => {
        render(<StepPage runtime={createRuntime({ categories: categoriesTypedAtDefaultOnly() })} step={TEXTS_STEP} />);
        assert.equal(row('store:1').dataset['status'], 'same');
        assert.match(row('store:1').textContent ?? '', /Uses the default/);
        assert.equal(row('store:2').dataset['status'], 'foreign');
        assert.match(row('store:2').textContent ?? '', /Shows English texts/);
        assert.match(row('store:2').textContent ?? '', /de_DE/);
        assert.equal(screen.getByTestId('attention').textContent, 'true');
    });

    it('"Keep English" accepts the English texts for the store view, and the warning goes', async () => {
        render(<StepPage runtime={createRuntime({ categories: categoriesTypedAtDefaultOnly() })} step={TEXTS_STEP} />);
        fireEvent.click(within(row('store:2')).getByRole('button', { name: 'Keep English' }));
        await waitFor(() => assert.equal(row('store:2').dataset['status'], 'kept'));
        assert.match(row('store:2').textContent ?? '', /English kept/);
        assert.equal(screen.getByTestId('attention').textContent, 'false');
    });

    it('"Translate" selects the store view and gives it texts of its own', async () => {
        render(<StepPage runtime={createRuntime({ categories: categoriesTypedAtDefaultOnly() })} step={TEXTS_STEP} />);
        fireEvent.click(within(row('store:2')).getByRole('button', { name: 'Translate' }));
        await waitFor(() => assert.equal(row('store:2').dataset['status'], 'own'));
        assert.equal(screen.getByLabelText<HTMLInputElement>('Title').disabled, false);
        assert.equal(screen.getByLabelText<HTMLInputElement>('Title').value, 'We use cookies');
    });

    it('a store view with a category text of its own has texts of its own', () => {
        render(<StepPage runtime={createRuntime()} step={TEXTS_STEP} />);
        assert.equal(row('store:2').dataset['status'], 'own');
    });

    it('the text help translates one text per request into the draft, marks the answers, and stops when paused', async () => {
        const network = fakeNetwork(
            answer(fixture('translate', 'answered', 'answer')),
            answer({ outcome: 'unanswered', reason: 'The text could not be used.' }),
            answer({ outcome: 'answered', text: 'Alle akzeptieren' }),
            answer(fixture('translate', 'paused', 'answer')),
        );
        render(<StepPage runtime={createRuntime({ network, categories: categoriesTypedAtDefaultOnly() })} step={TEXTS_STEP} />);
        fireEvent.click(within(row('store:2')).getByRole('button', { name: 'Translate the texts' }));
        await waitFor(() => assert.ok(document.querySelector('[data-role="text-help-report"]')));

        assert.deepEqual(network.sent.map((request) => [new URL(request.url).origin + new URL(request.url).pathname, request.body]), [
            [ENDPOINT, fixture('translate', 'answered', 'body')],
            [ENDPOINT, { text: 'Necessary cookies make the shop work.', kind: 'banner_message', from: 0, to: 2 }],
            [ENDPOINT, { text: 'Accept all', kind: 'button_label', from: 0, to: 2 }],
            [ENDPOINT, { text: 'Reject all', kind: 'button_label', from: 0, to: 2 }],
        ]);
        const report = document.querySelector('[data-role="text-help-report"]')?.textContent ?? '';
        assert.match(report, /Today’s limit is reached\./);
        assert.match(report, /Not every text was translated: The text could not be used\./);
        assert.equal(row('store:2').dataset['status'], 'own');

        fireEvent.click(within(row('store:2')).getByRole('button', { name: 'Deutsch' }));
        await waitFor(() => assert.equal(screen.getByLabelText<HTMLInputElement>('Title').value, 'Wir verwenden Cookies'));
        const title = screen.getByLabelText<HTMLInputElement>('Title').closest('.hui-field');
        assert.match(title?.textContent ?? '', /Suggested text Read it before you save\./);
        assert.equal(screen.getByLabelText<HTMLTextAreaElement>('Message').value, 'Necessary cookies make the shop work.', 'unanswered, kept');
        assert.equal(screen.getByLabelText<HTMLInputElement>('“Accept all” button').value, 'Alle akzeptieren');

        fireEvent.input(screen.getByLabelText<HTMLInputElement>('Title'), { target: { value: 'Cookies' } });
        await waitFor(() => assert.doesNotMatch(
            screen.getByLabelText<HTMLInputElement>('Title').closest('.hui-field')?.textContent ?? '',
            /Suggested text/,
        ));
    });

    it('stopping the run sends nothing more and drops the answer in flight', async () => {
        let release: (response: HttpResponse) => void = () => undefined;
        const held: Scripted = () => new Promise<HttpResponse>((resolve) => {
            release = resolve;
        });
        const network = fakeNetwork(held);
        render(<StepPage runtime={createRuntime({ network, categories: categoriesTypedAtDefaultOnly() })} step={TEXTS_STEP} />);
        fireEvent.click(within(row('store:2')).getByRole('button', { name: 'Translate the texts' }));
        await waitFor(() => assert.ok(screen.getByRole('button', { name: 'Stop' })));
        assert.match(document.querySelector('[data-role="text-help-progress"]')?.textContent ?? '', /^1 of 12/);
        fireEvent.click(screen.getByRole('button', { name: 'Stop' }));
        release(json(200, fixture('translate', 'answered', 'answer')));
        // The answer settles over a turn of the event loop; the polling below alone does not keep the loop running.
        await new Promise((resolve) => {
            setTimeout(resolve, 0);
        });
        await waitFor(() => assert.equal(screen.queryByRole('button', { name: 'Stop' }), null));
        assert.equal(network.sent.length, 1);
        assert.equal(row('store:2').dataset['status'], 'foreign', 'nothing went into the draft');
    });

    it('says why the text help is paused, with its link to where it is switched back on', () => {
        const availability = {
            state: 'paused',
            reason: 'The key was refused.',
            setUp: null,
            link: { label: 'Open usage', url: 'https://admin.test/admin/texthelp/usage/index/key/9b8c7d/' },
        };
        const data = withField(fixture('extensionData', 'cookie_consent'), ['textHelp', 'availability'], availability);
        render(<StepPage runtime={createRuntime({ data, categories: categoriesTypedAtDefaultOnly() })} step={TEXTS_STEP} />);
        assert.ok(screen.getByText(/The key was refused\./));
        assert.equal(screen.getByRole('link', { name: 'Open usage' }).getAttribute('href'), availability.link.url);
        assert.equal(within(row('store:2')).queryByRole('button', { name: 'Translate the texts' }), null);
    });

    it('offers no text help when the shop has none', () => {
        const data = withField(fixture('extensionData', 'cookie_consent'), ['textHelp'], fixture('textHelpAbsent'));
        render(<StepPage runtime={createRuntime({ data, categories: categoriesTypedAtDefaultOnly() })} step={TEXTS_STEP} />);
        assert.ok(within(row('store:2')).getByRole('button', { name: 'Translate' }));
        assert.equal(within(row('store:2')).queryByRole('button', { name: 'Translate the texts' }), null);
    });

    it('category texts are read-only at a website, and say they are kept per store view', () => {
        render(<StepPage runtime={createRuntime({ initialScope: 'website:1' })} step={TEXTS_STEP} />);
        fireEvent.click(screen.getByRole('button', { name: /Category names and descriptions/ }));
        assert.ok(screen.getByText('Category names are translated per store view.'));
        const inputs = [...document.querySelectorAll<HTMLInputElement>('[data-category] input')];
        assert.equal(inputs.length, 6);
        assert.ok(inputs.every((input) => input.disabled));
    });

    it('category texts are edited through the categories item at the store view', async () => {
        render(<StepPage runtime={createRuntime({ initialScope: 'store:2' })} step={TEXTS_STEP} />);
        fireEvent.click(screen.getByRole('button', { name: /Category names and descriptions/ }));
        const name = screen.getByLabelText<HTMLInputElement>('Name of marketing');
        assert.equal(name.disabled, false, 'the store view has category texts of its own');
        assert.equal(name.placeholder, 'Advertising');
        fireEvent.input(name, { target: { value: 'Werbung' } });
        await waitFor(() => assert.equal(screen.getByLabelText<HTMLInputElement>('Name of marketing').value, 'Werbung'));
    });

    it('warns of a text longer than the store takes', async () => {
        render(<StepPage runtime={createRuntime()} step={TEXTS_STEP} />);
        fireEvent.input(screen.getByLabelText<HTMLInputElement>('Title'), { target: { value: 'x'.repeat(121) } });
        await waitFor(() => assert.ok(screen.getByText('At most 120 characters.')));
    });
});
