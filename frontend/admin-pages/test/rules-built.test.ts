/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The built Blocking rules page, run as the page runs it (see `built-page.ts`): its output started on the printed
 * island root, its components reading the built kit, and a broken document shown as the page's failure line.
 */
import assert from 'node:assert/strict';
import { it, mock } from 'node:test';
import { waitFor } from '@testing-library/preact';
import { builtPage } from './built-page.ts';
import { contractData } from '../src/rules/test/rules-fixtures.ts';
import { rulesPhrases } from '../src/rules/test/rules-harness.tsx';

const ISLAND = 'cookie-consent-rules';
const OUTPUT = 'rules.js';
const ADMIN = 'https://admin.test/admin/cookieconsent';

const page = builtPage({ island: ISLAND, output: OUTPUT });

/** The Blocking rules page part as the admin prints it, over the contract's data. */
function rulesDocument(): Record<string, unknown> {
    const endpoint = (path: string): string => `${ADMIN}/${path}/key/0a1b2c/`;
    return {
        phrases: rulesPhrases(),
        urls: {
            list: endpoint('rules/list'),
            save: endpoint('rules/save'),
            toggle: endpoint('rules/toggle'),
            category: endpoint('rules/category'),
            delete: endpoint('rules/delete'),
        },
        timezone: 'Europe/Berlin',
        formKey: 'form-key-fixture',
        data: contractData(),
    };
}

it('the built entry starts the Blocking rules page on the printed root, its components reading the built kit', async () => {
    const errors = mock.method(console, 'error', () => undefined);
    const root = page.place(rulesDocument());

    await import(page.entry());

    await waitFor(() => assert.ok(root.querySelector('.cc-rules__row')));
    assert.equal(root.querySelector(`[data-role="${ISLAND}-loading"]`), null, 'the loading line is gone');
    assert.equal(root.querySelectorAll('.cc-rules__list > .cc-rules__row').length, 8, 'every rule and every contributed row');
    assert.ok((root.textContent ?? '').includes('rules.title'), 'the page\'s wording from its document');
    assert.ok(root.querySelector('[role="switch"]') instanceof HTMLElement, 'the kit\'s switch, drawn by the built kit');
    assert.deepEqual(errors.mock.calls.map((call) => call.arguments.map(String).join(' ')), []);
    errors.mock.restore();
});

it('a broken document shows the page\'s failure line in place of the loading line', async () => {
    const errors = mock.method(console, 'error', () => undefined);
    const root = page.place({ ...rulesDocument(), timezone: 'Mars/Olympus' });
    const failed = root.getAttribute('data-failed-text') ?? '';

    await import(page.entry('again'));

    await waitFor(() => assert.ok(failed !== '' && (root.textContent ?? '').includes(failed)));
    assert.equal(root.querySelector('.cc-rules__row'), null, 'nothing half-read reaches the screen');
    assert.ok(errors.mock.calls.length > 0, 'the fault is logged');
    errors.mock.restore();
});
