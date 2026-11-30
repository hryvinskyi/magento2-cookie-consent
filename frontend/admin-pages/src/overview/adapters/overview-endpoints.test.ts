/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isRequestError, type Fetch } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../../shared/page-client.ts';
import { contractData } from '../../test/fixtures.ts';
import { httpOverviewEndpoints } from './overview-endpoints.ts';

const URLS = {
    choices: 'https://admin.test/admin/cookieconsent/overview/choices/key/0a1b2c/',
    status: 'https://admin.test/admin/cookieconsent/overview/status/key/0a1b2c/',
};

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

const endpointsOver = (fake: { readonly fetch: Fetch }) => httpOverviewEndpoints(
    createPageClient({ formKey: 'form-key', baseUrl: 'https://admin.test/admin/', fetch: fake.fetch }),
    URLS,
);

describe('the Overview\'s endpoints', () => {
    it('ask for the choices of a period and a store view, with the caller\'s signal, and read the answer', async () => {
        const data = contractData();
        const fake = network(200, { choices: data['choices'] });
        const caller = new AbortController();

        const choices = await endpointsOver(fake).choices(30, 2, caller.signal);

        assert.equal(choices.split.total, 15480);
        const [request] = fake.sent;
        assert.ok(request !== undefined);
        assert.equal(request.init.method, 'GET');
        assert.deepEqual(
            [request.url.searchParams.get('days'), request.url.searchParams.get('store'), request.url.searchParams.get('isAjax')],
            ['30', '2', 'true'],
        );
        assert.equal(request.url.pathname, '/admin/cookieconsent/overview/choices/key/0a1b2c/', 'the server\'s address');
        assert.equal(request.url.searchParams.has('form_key'), false, 'a read carries no form key');
        const signal = request.init.signal;
        assert.ok(signal instanceof AbortSignal);
        caller.abort();
        assert.equal(signal.aborted, true, 'the caller\'s signal reaches the request');
    });

    it('ask for the status of every store view with an empty store, and read the answer', async () => {
        const data = contractData();
        const fake = network(200, { status: data['status'], attention: data['attention'] });

        const answer = await endpointsOver(fake).status(null, new AbortController().signal);

        assert.equal(answer.attention.length, 4);
        assert.equal(fake.sent[0]?.url.searchParams.get('store'), '');
    });

    it('turn a refusal into the kit\'s request failure with the server\'s reason', async () => {
        const fake = network(400, { error: 'unknown_store' });

        await assert.rejects(
            endpointsOver(fake).status(77, new AbortController().signal),
            (error: unknown) => isRequestError(error) && error.kind === 'rejected' && error.reason === 'unknown_store',
        );
    });
});
