/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The built Declaration, run as the page runs it (see `built-page.ts`): its output started on the printed island root,
 * its components reading the built kit, and a broken document shown as the page's failure line.
 */
import assert from 'node:assert/strict';
import { it, mock } from 'node:test';
import { fireEvent, waitFor } from '@testing-library/preact';
import { builtPage } from './built-page.ts';
import { contractData } from '../src/test/declaration-fixtures.ts';
import { declarationPhrases } from '../src/test/declaration-harness.tsx';
import { contractListing } from '../src/test/tracker-fixtures.ts';
import { trackerKeys } from '../src/test/trackers-harness.tsx';

const ISLAND = 'cookie-consent-declaration';
const OUTPUT = 'declaration.js';
const ADMIN = 'https://admin.test/admin/cookieconsent';

const page = builtPage({ island: ISLAND, output: OUTPUT });

/** The Declaration's page part as the admin prints it, over the contract's data. */
function declarationDocument(): Record<string, unknown> {
    const endpoint = (path: string): string => `${ADMIN}/${path}/key/0a1b2c/`;
    return {
        phrases: { ...declarationPhrases(), ...Object.fromEntries(trackerKeys().map((key) => [key, `${key} %1 %2 %3`])) },
        urls: {
            categories: endpoint('declaration/categories'),
            add: endpoint('category/add'),
            texts: endpoint('category/texts'),
            offered: endpoint('category/offered'),
            reorder: endpoint('category/reorder'),
            delete: endpoint('category/delete'),
            raise: endpoint('revision/raise'),
            trackers: endpoint('declaration/trackers'),
            saveTracker: endpoint('tracker/save'),
            removeTracker: endpoint('tracker/remove'),
            suggest: endpoint('texthelp/suggest'),
        },
        timezone: 'Europe/Berlin',
        formKey: 'form-key-fixture',
        data: contractData(),
    };
}

it('the built entry starts the Declaration on the printed root, its components reading the built kit', async () => {
    const errors = mock.method(console, 'error', () => undefined);
    const requested: string[] = [];
    const network = mock.method(window, 'fetch', (url: string) => {
        requested.push(String(url));
        return Promise.resolve(new Response(JSON.stringify(contractListing()), { status: 200, headers: { 'Content-Type': 'application/json' } }));
    });
    const root = page.place(declarationDocument());

    await import(page.entry());

    await waitFor(() => assert.ok(root.querySelector('.hui-table__open')));
    assert.equal(root.querySelector(`[data-role="${ISLAND}-loading"]`), null, 'the loading line is gone');
    assert.equal(root.querySelectorAll('.hui-table__open').length, 19, 'the Trackers tab opens first, with every tracker it was answered');
    assert.ok(requested.some((url) => url.includes('/declaration/trackers/')), 'read from the address the document names');
    assert.ok(root.querySelector('[role="tablist"]') instanceof HTMLElement, 'the kit\'s tabs, drawn by the built kit');

    const categories = [...root.querySelectorAll<HTMLElement>('[role="tab"]')].find((tab) => (tab.textContent ?? '').includes('declaration.tabs.categories'));
    assert.ok(categories instanceof HTMLElement);
    fireEvent.click(categories);
    await waitFor(() => assert.ok(root.querySelector('.cc-declaration__cat')));
    assert.equal(root.querySelectorAll('.cc-declaration__cat').length, 4, 'every category of the document');
    assert.ok((root.textContent ?? '').includes('declaration.categories.add'), 'the page\'s wording from its document');
    assert.deepEqual(errors.mock.calls.map((call) => call.arguments.map(String).join(' ')), []);
    network.mock.restore();
    errors.mock.restore();
});

it('a broken document shows the page\'s failure line in place of the loading line', async () => {
    const errors = mock.method(console, 'error', () => undefined);
    const root = page.place({ ...declarationDocument(), timezone: 'Mars/Olympus' });
    const failed = root.getAttribute('data-failed-text') ?? '';

    await import(page.entry('again'));

    await waitFor(() => assert.ok(failed !== '' && (root.textContent ?? '').includes(failed)));
    assert.equal(root.querySelector('.cc-declaration__cat'), null, 'nothing half-read reaches the screen');
    assert.ok(errors.mock.calls.length > 0, 'the fault is logged');
    errors.mock.restore();
});
