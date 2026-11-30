/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isContractError, isRequestError, type Fetch } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../../../shared/page-client.ts';
import { contractListing, rawTrackers } from '../../../test/tracker-fixtures.ts';
import { newDraft } from '../domain/tracker-draft.ts';
import { deepLinkOf } from './deep-link.ts';
import { parseHelpAnswer, parseTrackerListing, parseTrackerWriteAnswer } from './tracker-data.ts';
import { trackerAddresses } from './tracker-document.ts';
import { httpTrackerEndpoints } from './tracker-endpoints.ts';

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

const addresses = {
    trackers: 'https://admin.test/cookieconsent/declaration/trackers/key/k/',
    saveTracker: 'https://admin.test/cookieconsent/tracker/save/key/k/',
    removeTracker: 'https://admin.test/cookieconsent/tracker/remove/key/k/',
    suggest: 'https://admin.test/cookieconsent/texthelp/suggest/key/k/',
    translate: 'https://admin.test/cookieconsent/texthelp/translate/key/k/',
} as const;

const endpointsOver = (fake: { readonly fetch: Fetch }, translate: string | null = addresses.translate) =>
    httpTrackerEndpoints(
        createPageClient({ formKey: 'form-key', baseUrl: 'https://admin.test/admin/', fetch: fake.fetch }),
        { ...addresses, translate },
    );

describe('what the Trackers endpoints answer', () => {
    it('reads every field of a listing', () => {
        const listing = parseTrackerListing(contractListing(), '$');

        assert.equal(listing.trackers.length, 19);
        const ga = listing.trackers.find((row) => row.pattern === '_ga');
        assert.equal(ga?.kind, 'cookie');
        assert.equal(ga?.source, 'known');
        assert.equal(ga?.change, 'edited');
        assert.deepEqual(ga?.defaultText, { purpose: 'Tells visitors apart to count visits and returning visitors.', retention: '2 years' });
        assert.equal(ga?.createdAt, Date.UTC(2026, 8, 1, 8, 0) / 1000);
        assert.equal(listing.trackers.find((row) => row.pattern === 'hryvinskyi_cookie_consent')?.followsLifetime, true);
        const formKey = listing.trackers.find((row) => row.pattern === 'form_key');
        assert.equal(formKey?.defaultText, null);
        assert.deepEqual(formKey?.reference, { purpose: 'Protects forms against forged requests.', retention: 'Session' });
        assert.deepEqual(listing.changes, { revision: 4, added: 2, edited: 1, removed: 0, since: Date.UTC(2026, 10, 2, 9, 0) / 1000 });
        assert.equal(listing.lifetimeDays, 365);
    });

    it('names the first wrong field', () => {
        const broken = rawTrackers().map((row, index) => (index === 3 ? { ...row, kind: 'beacon' } : row));

        assert.throws(
            () => parseTrackerListing({ ...contractListing(), trackers: broken }, '$'),
            (error: unknown) => isContractError(error) && error.path.includes('kind') && error.path.includes('[3]'),
        );
        const unreferenced = rawTrackers().map((row, index) => (index === 1 ? { ...row, reference: null } : row));
        assert.throws(
            () => parseTrackerListing({ ...contractListing(), trackers: unreferenced }, '$'),
            (error: unknown) => isContractError(error) && error.path.includes('reference') && error.path.includes('[1]'),
        );
        assert.throws(
            () => parseTrackerListing({ ...contractListing(), lifetimeDays: -1 }, '$'),
            (error: unknown) => isContractError(error) && error.path.includes('lifetimeDays'),
        );
        assert.throws(
            () => parseTrackerListing({ ...contractListing(), changes: { revision: 4 } }, '$'),
            (error: unknown) => isContractError(error) && error.path.includes('changes'),
        );
    });

    it('reads the id written and the refusal of a write', () => {
        const written = parseTrackerWriteAnswer({ ...contractListing(), id: 12, refused: null }, '$');
        const refused = parseTrackerWriteAnswer(
            { ...contractListing(), id: null, refused: { reason: 'pattern_invalid', patternReason: 'empty' } },
            '$',
        );

        assert.equal(written.id, 12);
        assert.equal(written.refused, null);
        assert.equal(refused.id, null);
        assert.deepEqual(refused.refused, { reason: 'pattern_invalid', patternReason: 'empty' });
        assert.throws(
            () => parseTrackerWriteAnswer({ ...contractListing(), id: null, refused: { reason: 'nonsense', patternReason: null } }, '$'),
            isContractError,
        );
    });

    it('reads what text help suggested, and what an unanswered request says', () => {
        assert.deepEqual(
            parseHelpAnswer({ outcome: 'answered', text: 'Counts visits.', category: 'statistics', retention: '1 year' }, '$'),
            { outcome: 'answered', text: 'Counts visits.', category: 'statistics', provider: '', providerUrl: '', retention: '1 year', reason: '' },
        );
        assert.deepEqual(parseHelpAnswer({ outcome: 'paused', reason: 'Limit reached.' }, '$').reason, 'Limit reached.');
        assert.throws(() => parseHelpAnswer({ outcome: 'maybe' }, '$'), isContractError);
    });
});

describe('the Trackers endpoints', () => {
    it('read a scope\'s trackers with the scope in the query', async () => {
        const fake = network(200, contractListing());

        const listing = await endpointsOver(fake).list(2, new AbortController().signal);

        assert.equal(listing.trackers.length, 19);
        assert.equal(fake.sent[0]?.url.pathname, '/cookieconsent/declaration/trackers/key/k/');
        assert.equal(fake.sent[0]?.url.searchParams.get('store'), '2');
        assert.equal(fake.sent[0]?.init.method, 'GET');
    });

    it('save a draft as its trimmed fields with the scope and the id, and answer the listing after it', async () => {
        const fake = network(200, { ...contractListing(), id: 20, refused: null });
        const draft = { ...newDraft(), pattern: ' _x ', category: 'statistics', provider: ' Acme ', purpose: ' Counts. ', retention: '1 year' };

        const answer = await endpointsOver(fake).save(2, draft, new AbortController().signal);

        assert.equal(answer.id, 20);
        const request = fake.sent[0];
        assert.equal(request?.init.method, 'POST');
        assert.deepEqual(JSON.parse(String(request?.init.body)), {
            store: 2,
            id: null,
            pattern: '_x',
            kind: 'cookie',
            category: 'statistics',
            provider: 'Acme',
            providerUrl: '',
            purpose: 'Counts.',
            retention: '1 year',
        });
        assert.equal(request?.url.searchParams.get('form_key'), 'form-key');
    });

    it('remove a tracker by its id in a scope', async () => {
        const fake = network(200, { ...contractListing(), id: null, refused: null });

        await endpointsOver(fake).remove(0, 7, new AbortController().signal);

        assert.equal(fake.sent[0]?.url.pathname, '/cookieconsent/tracker/remove/key/k/');
        assert.deepEqual(JSON.parse(String(fake.sent[0]?.init.body)), { store: 0, id: 7 });
    });

    it('ask for a suggestion with what the drawer holds, and for a translation at the address text help gave', async () => {
        const suggest = network(200, { outcome: 'answered', text: 'Counts.' });
        const translate = network(200, { outcome: 'answered', text: 'Zählt.' });

        const suggested = await endpointsOver(suggest).suggest(
            { scope: 0, name: '_ga', kind: 'cookie', provider: 'Google', category: '', purpose: '' },
            new AbortController().signal,
        );
        const translated = await endpointsOver(translate).translate(
            { text: 'Counts.', kind: 'purpose', from: 0, to: 2 },
            new AbortController().signal,
        );

        assert.equal(suggested.text, 'Counts.');
        assert.deepEqual(JSON.parse(String(suggest.sent[0]?.init.body)), {
            store: 0,
            name: '_ga',
            kind: 'cookie',
            provider: 'Google',
            initiatorHost: '',
            category: '',
            purpose: '',
        });
        assert.equal(translated.text, 'Zählt.');
        assert.equal(translate.sent[0]?.url.pathname, '/cookieconsent/texthelp/translate/key/k/');
        assert.deepEqual(JSON.parse(String(translate.sent[0]?.init.body)), { text: 'Counts.', kind: 'purpose', from: 0, to: 2 });
    });

    it('answer "not configured" to a translation when text help gave no address', async () => {
        const fake = network(200, {});

        const answer = await endpointsOver(fake, null).translate({ text: 'x', kind: 'purpose', from: 0, to: 2 }, new AbortController().signal);

        assert.equal(answer.outcome, 'not_configured');
        assert.deepEqual(fake.sent, []);
    });

    it('fail with the request\'s failure and never hand on an answer they could not read', async () => {
        await assert.rejects(
            endpointsOver(network(403, {})).list(0, new AbortController().signal),
            (error: unknown) => isRequestError(error) && error.kind === 'forbidden',
        );
        await assert.rejects(
            endpointsOver(network(200, { trackers: 'many' })).list(0, new AbortController().signal),
            isContractError,
        );
    });
});

describe('the page document\'s tracker addresses', () => {
    const page = (urls: Record<string, string>): unknown => ({ urls });

    it('reads each address', () => {
        assert.deepEqual(trackerAddresses(page({ ...addresses, categories: 'https://admin.test/x/' })), {
            trackers: addresses.trackers,
            saveTracker: addresses.saveTracker,
            removeTracker: addresses.removeTracker,
            suggest: addresses.suggest,
        });
    });

    it('names an address the document lacks', () => {
        const { suggest: _left, ...rest } = addresses;

        assert.throws(() => trackerAddresses(page(rest)), (error: unknown) => isContractError(error) && error.path.includes('suggest'));
    });
});

describe('what the address asks the tab to open with', () => {
    it('reads a tracker, a chip and a store view', () => {
        assert.deepEqual(deepLinkOf('?tracker=12&filter=changed&store=2'), { tracker: 12, filter: 'changed', store: 2 });
        assert.deepEqual(deepLinkOf('?filter=text'), { tracker: null, filter: 'text', store: null });
        assert.deepEqual(deepLinkOf(''), { tracker: null, filter: null, store: null });
    });

    it('leaves out what the tab does not know', () => {
        assert.deepEqual(deepLinkOf('?tracker=abc&filter=all&store=0'), { tracker: null, filter: null, store: null });
        assert.deepEqual(deepLinkOf('?tracker=-3&filter=%00&store=1.5'), { tracker: null, filter: null, store: null });
        assert.deepEqual(deepLinkOf('?tracker=99999999999999999999'), { tracker: null, filter: null, store: null });
    });
});
