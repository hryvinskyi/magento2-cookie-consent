/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers tab composed from the page's document, as the entry module composes it: the tab's addresses read from
 * the document, its requests sent through the page's JSON client to those addresses, the address's query string
 * deciding what opens first, and a document without the tab's addresses refused before anything is drawn.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { cleanup, fireEvent, screen, waitFor } from '@testing-library/preact';
import { isContractError, type Fetch } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../../shared/page-client.ts';
import { httpDeclarationEndpoints } from '../adapters/declaration-endpoints.ts';
import { declarationUrls, parseDeclarationDocument } from '../adapters/declaration-document.ts';
import { contractData, pageDocument } from '../../test/declaration-fixtures.ts';
import { declarationPhrases, scripted } from '../../test/declaration-harness.tsx';
import { phraseLog, wording } from '../../test/harness.tsx';
import { contractListing } from '../../test/tracker-fixtures.ts';
import { drawSlots } from '../../test/trackers-harness.tsx';
import { composeTrackers } from './compose.ts';

afterEach(cleanup);

const log = phraseLog();

interface Sent {
    readonly url: URL;
    readonly init: RequestInit;
}

function network(body: unknown): { readonly fetch: Fetch; readonly sent: Sent[] } {
    const sent: Sent[] = [];
    return {
        sent,
        fetch: (url, init) => {
            sent.push({ url: new URL(url), init });
            return Promise.resolve({ status: 200, redirected: false, text: async () => JSON.stringify(body) });
        },
    };
}

const urls = {
    categories: 'https://admin.test/cookieconsent/declaration/categories/key/k/',
    add: 'https://admin.test/cookieconsent/category/add/key/k/',
    texts: 'https://admin.test/cookieconsent/category/texts/key/k/',
    offered: 'https://admin.test/cookieconsent/category/offered/key/k/',
    reorder: 'https://admin.test/cookieconsent/category/reorder/key/k/',
    delete: 'https://admin.test/cookieconsent/category/delete/key/k/',
    raise: 'https://admin.test/cookieconsent/revision/raise/key/k/',
    trackers: 'https://admin.test/cookieconsent/declaration/trackers/key/k/',
    saveTracker: 'https://admin.test/cookieconsent/tracker/save/key/k/',
    removeTracker: 'https://admin.test/cookieconsent/tracker/remove/key/k/',
    suggest: 'https://admin.test/cookieconsent/texthelp/suggest/key/k/',
};

const page = (override: Record<string, string> = urls): Record<string, unknown> => ({
    ...pageDocument(contractData(), declarationPhrases()),
    urls: override,
});

function composed(fake: { readonly fetch: Fetch }, document: Record<string, unknown>, search: string) {
    const parsed = parseDeclarationDocument(document);
    const client = createPageClient({ formKey: 'form-key', baseUrl: 'https://admin.test/admin/', fetch: fake.fetch });
    const endpoints = httpDeclarationEndpoints(client, declarationUrls(parsed));
    return {
        parsed,
        slots: composeTrackers({ page: document, data: parsed.data, client, endpoints, logger: { error: () => undefined }, search }),
    };
}

describe('the Trackers tab as the entry module composes it', () => {
    it('reads the trackers from the address the document names, for the default texts', async () => {
        const fake = network(contractListing());
        const { parsed, slots } = composed(fake, page(), '');

        drawSlots(slots, { log, declaration: scripted(), data: parsed.data });

        await waitFor(() => assert.ok(document.querySelector('.hui-table__open') !== null));
        assert.equal(fake.sent[0]?.url.pathname, '/cookieconsent/declaration/trackers/key/k/');
        assert.equal(fake.sent[0]?.url.searchParams.get('store'), '0');
        assert.equal(document.querySelectorAll('.hui-table__open').length, 19);
    });

    it('reads a store view named in the address, and only that one', async () => {
        const fake = network(contractListing());
        const { parsed, slots } = composed(fake, page(), '?store=2&filter=changed');

        drawSlots(slots, { log, declaration: scripted(), data: parsed.data });

        await waitFor(() => assert.ok(document.querySelector('.hui-table__open') !== null));
        assert.deepEqual(fake.sent.map((request) => request.url.searchParams.get('store')), ['2']);
        assert.equal(document.querySelectorAll('.hui-table__open').length, 3, 'the chip from the address applies');
    });

    it('opens the tracker the address names', async () => {
        const fake = network(contractListing());
        const { parsed, slots } = composed(fake, page(), '?tracker=10');

        drawSlots(slots, { log, declaration: scripted(), data: parsed.data });

        await waitFor(() => assert.ok(screen.queryByRole('dialog') !== null));
        assert.equal((screen.getByLabelText(wording('declaration.trackers.drawer.name'), { exact: false }) as HTMLInputElement).value, '_ga');
        fireEvent.click(screen.getByRole('button', { name: wording('declaration.trackers.drawer.cancel') }));
    });

    it('sends a save to the address the document names', async () => {
        const fake = network({ ...contractListing(), id: 20, refused: null });
        const { parsed, slots } = composed(fake, page(), '');
        drawSlots(slots, { log, declaration: scripted(), data: parsed.data });
        await waitFor(() => assert.ok(document.querySelector('.hui-table__open') !== null));

        fireEvent.click(screen.getByRole('button', { name: wording('declaration.trackers.add') }));
        fireEvent.input(screen.getByLabelText(wording('declaration.trackers.drawer.name'), { exact: false }), { target: { value: '_z' } });
        fireEvent.change(screen.getByLabelText(wording('declaration.trackers.drawer.category'), { exact: false }), { target: { value: 'statistics' } });
        fireEvent.click(screen.getByRole('button', { name: wording('declaration.trackers.drawer.save.add') }));

        await waitFor(() => assert.ok(fake.sent.some((request) => request.url.pathname === '/cookieconsent/tracker/save/key/k/')));
    });

    it('refuses a document without the tab\'s addresses before anything is drawn', () => {
        const { suggest: _left, ...without } = urls;

        assert.throws(() => composed(network({}), page(without), ''), (error: unknown) => isContractError(error) && error.path.includes('suggest'));
    });
});
