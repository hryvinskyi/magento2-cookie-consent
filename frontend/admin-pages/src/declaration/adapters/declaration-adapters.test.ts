/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration's document and answers are read field by field — the first wrong field names its path — and its
 * endpoints send what the server reads: a read with its scope in the query, a write with the scope and its fields as
 * JSON and the form key, each with the caller's signal.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isContractError, isRequestError, type Fetch } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../../shared/page-client.ts';
import { contractData, dataWith, pageDocument, rawRows } from '../../test/declaration-fixtures.ts';
import { declarationPhrases } from '../../test/declaration-harness.tsx';
import { parseDeclarationData } from './declaration-data.ts';
import { declarationUrls, parseDeclarationDocument } from './declaration-document.ts';
import { httpDeclarationEndpoints } from './declaration-endpoints.ts';

interface Sent {
    readonly url: URL;
    readonly init: RequestInit;
}

function network(status: number, body: unknown): { readonly fetch: Fetch; readonly sent: Sent[] } {
    const sent: Sent[] = [];
    return {
        sent,
        fetch: (url, init) => {
            sent.push({ url: new URL(url), init });
            return Promise.resolve({ status, redirected: false, text: async () => JSON.stringify(body) });
        },
    };
}

const document = () => parseDeclarationDocument(pageDocument(contractData(), declarationPhrases()));

const endpointsOver = (fake: { readonly fetch: Fetch }) => httpDeclarationEndpoints(
    createPageClient({ formKey: 'form-key', baseUrl: 'https://admin.test/admin/', fetch: fake.fetch }),
    declarationUrls(document()),
);

const listingBody = { categories: rawRows(), revision: { current: 5, since: null } };

describe('the Declaration\'s document', () => {
    it('reads every field of the first state', () => {
        const { data } = document();

        assert.deepEqual(data.categories.map((row) => row.code), ['necessary', 'preferences', 'statistics', 'marketing']);
        assert.equal(data.categories[0]?.essential, true);
        assert.equal(data.categories[2]?.rules, 1);
        assert.deepEqual(data.revision, { current: 4, since: Date.UTC(2026, 10, 2, 8, 15) / 1000 });
        assert.equal(data.stores[1]?.locale, 'de_DE');
        assert.equal(data.storefront.get(2), 'https://shop.test/de/');
        assert.deepEqual(data.limits, { name: 100, description: 1000, descriptionHint: 200 });
        assert.deepEqual(data.textHelp, { present: false });
    });

    it('reads text help when it is there', () => {
        const textHelp = {
            present: true,
            presentation: { translateLabel: 'Translate' },
            setUp: null,
            availability: { translate: { state: 'available', reason: '' } },
            translate: 'https://admin.test/cookieconsent/texthelp/translate/key/k/',
        };
        const data = parseDeclarationData(dataWith(rawRows(), { textHelp }), '$.data');

        assert.equal(data.textHelp.present, true);
        assert.equal(data.textHelp.present && data.textHelp.presentation.get('translateLabel'), 'Translate');
    });

    it('names the first wrong field', () => {
        const broken = rawRows().map((row, index) => (index === 1 ? { ...row, trackers: -1 } : row));
        assert.throws(
            () => parseDeclarationData(dataWith(broken), '$.data'),
            (error: unknown) => isContractError(error) && error.path.includes('trackers') && error.path.includes('[1]'),
        );
        assert.throws(
            () => parseDeclarationData(dataWith(rawRows(), { revision: { current: 4, since: 'yesterday' } }), '$.data'),
            (error: unknown) => isContractError(error) && error.path.includes('since'),
        );
        assert.throws(
            () => parseDeclarationDocument({ ...pageDocument(contractData(), {}), urls: { categories: 'x' } }),
            (error: unknown) => isContractError(error) && error.path.includes('add'),
        );
    });
});

describe('the Declaration\'s endpoints', () => {
    it('read a scope\'s categories with the scope in the query and the caller\'s signal', async () => {
        const fake = network(200, listingBody);
        const caller = new AbortController();

        const listing = await endpointsOver(fake).categories(2, caller.signal);

        assert.equal(listing.revision.current, 5);
        assert.equal(listing.revision.since, null);
        const [request] = fake.sent;
        assert.equal(request?.init.method, 'GET');
        assert.equal(request?.url.searchParams.get('store'), '2');
        caller.abort();
        assert.equal(request?.init.signal?.aborted, true);
    });

    it('send each write with the scope and its fields, and read the refusal it answers', async () => {
        const fake = network(200, { ...listingBody, code: null, refused: { reason: 'in_use', trackers: 3, rules: 1 } });
        const endpoints = endpointsOver(fake);
        const signal = new AbortController().signal;

        const answer = await endpoints.remove(0, 'statistics', signal);
        await endpoints.offered(2, 'marketing', false, signal);
        await endpoints.reorder(0, ['necessary', 'marketing'], signal);
        await endpoints.texts(2, 'statistics', 'Statistik', 'Zählt.', signal);
        await endpoints.add(0, 'Support chat', 'Keeps the chat.', signal);

        assert.deepEqual(answer.refused, { reason: 'in_use', trackers: 3, rules: 1 });
        assert.deepEqual(fake.sent.map((sent) => [sent.init.method, sent.url.pathname, JSON.parse(String(sent.init.body))]), [
            ['POST', '/cookieconsent/category/delete/key/k/', { store: 0, code: 'statistics' }],
            ['POST', '/cookieconsent/category/offered/key/k/', { store: 2, code: 'marketing', offered: false }],
            ['POST', '/cookieconsent/category/reorder/key/k/', { store: 0, codes: ['necessary', 'marketing'] }],
            ['POST', '/cookieconsent/category/texts/key/k/', { store: 2, code: 'statistics', name: 'Statistik', description: 'Zählt.' }],
            ['POST', '/cookieconsent/category/add/key/k/', { store: 0, name: 'Support chat', description: 'Keeps the chat.' }],
        ]);
        assert.ok(fake.sent.every((sent) => sent.url.searchParams.get('form_key') === 'form-key'), 'every write carries the form key');
    });

    it('ask every visitor again from the revision seen, and read whether this request did it', async () => {
        const fake = network(200, { current: 5, since: '2026-11-15T09:00:00Z', raised: true });

        const answer = await endpointsOver(fake).raise(4, new AbortController().signal);

        assert.deepEqual(answer, { revision: { current: 5, since: Date.UTC(2026, 10, 15, 9) / 1000 }, raised: true });
        assert.deepEqual(JSON.parse(String(fake.sent[0]?.init.body)), { seen: 4 });
    });

    it('turn a refusal of the request into the kit\'s failure with the server\'s reason', async () => {
        await assert.rejects(
            endpointsOver(network(400, { error: 'unknown_revision' })).raise(9, new AbortController().signal),
            (error: unknown) => isRequestError(error) && error.kind === 'rejected' && error.reason === 'unknown_revision',
        );
    });

    it('refuse an answer with a reason the page does not know', async () => {
        await assert.rejects(
            endpointsOver(network(200, { ...listingBody, refused: { reason: 'mystery', trackers: 0, rules: 0 } }))
                .remove(0, 'statistics', new AbortController().signal),
            (error: unknown) => isContractError(error) && error.path.includes('reason'),
        );
    });
});
