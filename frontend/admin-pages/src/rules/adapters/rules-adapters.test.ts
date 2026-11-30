/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking rules page's document and answers are read field by field — the first wrong field names its path — and
 * its endpoints send what the server reads: a read with the caller's signal, a write with its fields as JSON and the
 * form key.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { isContractError, isRequestError, type Fetch } from '@hryvinskyi/admin-ui';
import { createPageClient } from '../../shared/page-client.ts';
import { bodyOf, draftOf } from '../domain/rule-draft.ts';
import { contractData, dataWith, listing, pageDocument, rawRows, ruleWith } from '../test/rules-fixtures.ts';
import { rulesPhrases } from '../test/rules-harness.tsx';
import { parseRulesData } from './rules-data.ts';
import { parseRulesDocument, rulesUrls } from './rules-document.ts';
import { httpRulesEndpoints } from './rules-endpoints.ts';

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

const document = () => parseRulesDocument(pageDocument(contractData(), rulesPhrases()));

const endpointsOver = (fake: { readonly fetch: Fetch }) => httpRulesEndpoints(
    createPageClient({ formKey: 'form-key', baseUrl: 'https://admin.test/admin/', fetch: fake.fetch }),
    rulesUrls(document()),
);

const signal = (): AbortSignal => new AbortController().signal;

const firstRule = () => {
    const [rule] = listing().rules;
    if (rule === undefined) {
        throw new Error('The fixture lists no rule');
    }
    return rule;
};

const secondRule = () => {
    const rule = listing().rules[1];
    if (rule === undefined) {
        throw new Error('The fixture lists no second rule');
    }
    return rule;
};

const answerBody = { ...contractData(), id: null, refused: null };

describe('the Blocking rules page\'s document', () => {
    it('reads every field of the first state', () => {
        const { data } = document();

        assert.deepEqual(data.rules.map((rule) => rule.id), [3, 5, 6, 8, 9]);
        assert.deepEqual(data.rules.map((rule) => rule.kind), ['script', 'embed', 'embed', 'script', 'inline']);
        assert.deepEqual(data.rules.map((rule) => rule.origin), ['setup', 'observed', 'hand', 'hand', 'hand']);
        assert.equal(data.rules[0]?.createdAt, 1_772_539_200);
        assert.equal(data.rules[0]?.share, 0.31);
        assert.equal(data.rules[1]?.basis, 'reports');
        assert.deepEqual(data.rules[1]?.seen[0], {
            address: 'https://www.video.example.net/embed/abc123',
            paths: ['/journal/how-we-wax-canvas', '/bags/field-satchel.html', '/about'],
            morePaths: 4,
        });
        assert.equal(data.rules[3]?.replacement, 'snippets.example.net');
        assert.equal(data.rules[0]?.replacement, null);
        assert.deepEqual(data.contributed.map((row) => [row.source, row.status, row.managedBy, row.stores]), [
            ['tag_manager', 'passed_through', 'Example data layer', []],
            ['chat', 'held_back', '', ['German']],
            ['beta', 'off', '', []],
        ]);
        assert.deepEqual(data.uncovered.map((host) => [host.host, host.flag, host.basis, host.suggestedCategory]), [
            ['snippets.example.net', 'before', 'visits', 'statistics'],
            ['pixel.example.com', 'refused', 'reports', null],
        ]);
        assert.deepEqual(data.categories.map((category) => [category.code, category.essential]), [
            ['necessary', true],
            ['preferences', false],
            ['statistics', false],
            ['marketing', false],
        ]);
        assert.equal(data.howItWorks.length, 2);
        assert.deepEqual([data.days, data.staleDays], [7, 30]);
        assert.deepEqual(data.links, {
            setup: 'https://admin.test/admin/hryvinskyi_setup_wizard/wizard/index/id/cookie_consent/key/k/',
            observed: 'https://admin.test/admin/cookieconsent/observed/index/key/k/',
        });
    });

    it('takes a link that is null as one the admin may not open', () => {
        const data = parseRulesData(dataWith({ links: { setup: null, observed: null } }), '$.data');

        assert.deepEqual(data.links, { setup: null, observed: null });
    });

    it('names the first wrong field', () => {
        assert.throws(
            () => parseRulesData(dataWith({ rules: rawRows('rules').map((rule, index) => (index === 1 ? { ...rule, share: 1.5 } : rule)) }), '$.data'),
            (error: unknown) => isContractError(error) && error.path.includes('share') && error.path.includes('[1]'),
        );
        assert.throws(
            () => parseRulesData(dataWith({ rules: [ruleWith(3, { kind: 'iframe' })] }), '$.data'),
            (error: unknown) => isContractError(error) && error.path.includes('kind'),
        );
        assert.throws(
            () => parseRulesData(dataWith({ rules: [ruleWith(3, { origin: 'import' })] }), '$.data'),
            (error: unknown) => isContractError(error) && error.path.includes('origin'),
        );
        assert.throws(
            () => parseRulesData(dataWith({ uncovered: [{ ...rawRows('uncovered')[0], flag: 'allowed' }] }), '$.data'),
            (error: unknown) => isContractError(error) && error.path.includes('flag'),
        );
        assert.throws(
            () => parseRulesDocument({ ...pageDocument(contractData(), {}), urls: { list: 'x' } }),
            (error: unknown) => isContractError(error) && error.path.includes('save'),
        );
        assert.throws(
            () => parseRulesData({ ...contractData(), staleDays: 0 }, '$.data'),
            (error: unknown) => isContractError(error) && error.path.includes('staleDays'),
        );
    });
});

describe('the Blocking rules page\'s endpoints', () => {
    it('read the listing with the caller\'s signal', async () => {
        const fake = network(200, contractData());
        const caller = new AbortController();

        const read = await endpointsOver(fake).list(caller.signal);

        assert.equal(read.rules.length, 5);
        const [request] = fake.sent;
        assert.equal(request?.init.method, 'GET');
        assert.equal(request?.url.pathname, '/cookieconsent/rules/list/key/k/');
        caller.abort();
        assert.equal(request?.init.signal?.aborted, true);
    });

    it('send each write with its fields and the form key, and read the listing it answers', async () => {
        const fake = network(200, answerBody);
        const endpoints = endpointsOver(fake);
        const draft = draftOf(secondRule());

        const answer = await endpoints.save(bodyOf(draft), signal());
        await endpoints.toggle(3, false, signal());
        await endpoints.changeCategory(3, 'marketing', signal());
        await endpoints.remove(5, signal());

        assert.equal(answer.rules.length, 5);
        assert.equal(answer.refused, null);
        assert.deepEqual(fake.sent.map((sent) => [sent.init.method, sent.url.pathname, JSON.parse(String(sent.init.body))]), [
            ['POST', '/cookieconsent/rules/save/key/k/', {
                id: 5,
                kind: 'embed',
                name: 'Embedded video',
                patterns: ['video.example.net/embed', 'www.video.example.net/embed'],
                category: 'marketing',
                placeholder: true,
                title: 'Example video',
                origin: 'hand',
            }],
            ['POST', '/cookieconsent/rules/toggle/key/k/', { id: 3, on: false }],
            ['POST', '/cookieconsent/rules/category/key/k/', { id: 3, category: 'marketing' }],
            ['POST', '/cookieconsent/rules/delete/key/k/', { id: 5 }],
        ]);
        assert.ok(fake.sent.every((sent) => sent.url.searchParams.get('form_key') === 'form-key'), 'every write carries the form key');
    });

    it('read the rule written and a refusal that names the address, its reason and the rule that has it', async () => {
        const refused = {
            reason: 'pattern_taken',
            pattern: 'static.example.net/js/analytics.js',
            patternReason: null,
            holder: { id: 3, name: 'Analytics script' },
        };

        const taken = await endpointsOver(network(200, { ...answerBody, id: null, refused })).toggle(3, true, signal());
        const saved = await endpointsOver(network(200, { ...answerBody, id: 12 })).toggle(3, true, signal());

        assert.deepEqual(taken.refused, refused);
        assert.equal(saved.id, 12);
        const invalid = await endpointsOver(network(200, {
            ...answerBody,
            refused: { reason: 'pattern_invalid', pattern: 'bad host', patternReason: 'host', holder: null },
        })).toggle(3, true, signal());
        assert.equal(invalid.refused?.patternReason, 'host');
    });

    it('turn a refusal of the request into the kit\'s failure with the server\'s reason', async () => {
        await assert.rejects(
            endpointsOver(network(400, { error: 'kind' })).save(bodyOf(draftOf(firstRule())), signal()),
            (error: unknown) => isRequestError(error) && error.kind === 'rejected' && error.reason === 'kind',
        );
    });

    it('refuse an answer with a reason the page does not know', async () => {
        await assert.rejects(
            endpointsOver(network(200, { ...answerBody, refused: { reason: 'mystery', pattern: '', patternReason: null, holder: null } }))
                .remove(3, signal()),
            (error: unknown) => isContractError(error) && error.path.includes('reason'),
        );
        await assert.rejects(
            endpointsOver(network(200, { ...answerBody, refused: { reason: 'pattern_invalid', pattern: 'x', patternReason: 'mystery', holder: null } }))
                .remove(3, signal()),
            (error: unknown) => isContractError(error) && error.path.includes('patternReason'),
        );
    });
});
