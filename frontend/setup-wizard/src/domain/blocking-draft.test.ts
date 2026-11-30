/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { readBlockingAnswer, readBlockingSlice } from '../items/blocking.ts';
import { fixture } from '../test/contract.ts';
import {
    blockingFrom,
    blockingProblems,
    blockingReview,
    draftFrom,
    editBlocking,
    isBlockingPending,
    newRef,
    newRule,
    openSuggestions,
    ownRef,
    rebaseBlocking,
    ruleChanges,
    ruleKey,
    type BlockingEdit,
    type BlockingState,
} from './blocking-draft.ts';

const start = (): BlockingState => blockingFrom(readBlockingSlice(fixture('items', 'blocking', 'state'), '$'));
const suggestion = () => {
    const [first] = start().stored.suggested;
    assert.ok(first !== undefined);
    return first;
};

function edited(state: BlockingState, ...edits: readonly BlockingEdit[]): BlockingState {
    return edits.reduce((current, edit) => {
        const result = editBlocking(current, edit);
        assert.ok(result.ok, `${edit.type} was refused: ${result.ok ? '' : result.error}`);
        return result.value;
    }, state);
}

/** The new rules of the fixture's save body, with their keys. */
function sentKeys(): readonly { readonly key: string; readonly kind: string; readonly addresses: readonly string[] }[] {
    const body = fixture('items', 'blocking', 'save', 'body', 'rules');
    assert.ok(Array.isArray(body));
    return body.flatMap((rule: unknown) => {
        const key: unknown = Reflect.get(Object(rule), 'key');
        const kind: unknown = Reflect.get(Object(rule), 'kind');
        const addresses: unknown = Reflect.get(Object(rule), 'addresses');
        return typeof key === 'string' && typeof kind === 'string' && Array.isArray(addresses)
            ? [{ key, kind, addresses: addresses.filter((address: unknown): address is string => typeof address === 'string') }]
            : [];
    });
}

describe('the blocking draft', () => {
    it('derives a new rule\'s key as the server does: kind and first address, trimmed and lower-cased', () => {
        const keys = sentKeys();
        assert.equal(keys.length, 2);
        for (const sent of keys) {
            assert.equal(ruleKey(sent.kind, sent.addresses), sent.key);
        }
        assert.equal(
            newRule({ title: '', kind: 'script', address: '  Tags.Example.com/Analytics.js ', category: 'statistics' }).key,
            'script:tags.example.com/analytics.js',
        );
    });

    it('a suggestion pre-fills the form with its name and category, and gives the rule its provider', () => {
        const draft = draftFrom(suggestion(), 'marketing');
        assert.deepEqual([draft.title, draft.kind, draft.address, draft.category], ['Sample Analytics', 'script', '', 'statistics']);
        const rule = newRule({ ...draft, address: 'tags.example.com/analytics.js' });
        assert.equal(rule.provider, 'Sample Analytics');
        assert.equal(rule.suggestion, 'provider:sample analytics');
        assert.deepEqual(draftFrom(null, 'marketing'), { title: '', kind: 'script', address: '', category: 'marketing' });
    });

    it('a rule added from a suggestion leaves the suggestions', () => {
        const state = edited(start(), { type: 'add', draft: { ...draftFrom(suggestion(), ''), address: 'tags.example.com/a.js' } });
        assert.deepEqual(openSuggestions(state), []);
        assert.equal(openSuggestions(start()).length, 1);
    });

    it('a new rule is on, its name defaults to its address, and an embed shows a placeholder', () => {
        const rule = newRule({ title: ' ', kind: 'embed', address: 'video.example.org/embed', category: 'marketing' });
        assert.deepEqual([rule.title, rule.active, rule.placeholder, rule.provider], ['video.example.org/embed', true, true, null]);
    });

    it('refuses a second rule for an address held back already', () => {
        const draft = { title: 'Again', kind: 'embed' as const, address: 'VIDEO.example.net/embed', category: 'marketing' };
        assert.deepEqual(editBlocking(start(), { type: 'add', draft }), { ok: false, error: 'taken' });
        const added = edited(start(), { type: 'add', draft: { ...draft, kind: 'script' } });
        assert.deepEqual(editBlocking(added, { type: 'add', draft: { ...draft, kind: 'script' } }), { ok: false, error: 'taken' });
    });

    it('switches and moves own and new rules, and sends the own ones whole', () => {
        const state = edited(
            start(),
            { type: 'toggle', rule: ownRef(3) },
            { type: 'setCategory', rule: ownRef(4), category: 'statistics' },
            { type: 'add', draft: { title: 'Sample Ads', kind: 'script', address: '', category: 'marketing' } },
            { type: 'toggle', rule: newRef('script:') },
        );
        assert.deepEqual(ruleChanges(state), [
            {
                id: 3,
                title: 'Sample videos',
                kind: 'embed',
                addresses: ['video.example.net/embed', 'video-nocookie.example.net/embed'],
                category: 'marketing',
                active: false,
                placeholder: true,
            },
            {
                id: 4,
                title: 'Chat widget',
                kind: 'script',
                addresses: ['widget.example.net/loader.js'],
                category: 'statistics',
                active: false,
                placeholder: true,
            },
            { key: 'script:', title: 'Sample Ads', kind: 'script', addresses: [], category: 'marketing', active: false, placeholder: false },
        ]);
        assert.deepEqual(blockingProblems(state).map((problem) => problem.kind), ['address_missing']);
        assert.equal(isBlockingPending(edited(state, { type: 'removeNew', key: 'script:' }, { type: 'toggle', rule: ownRef(3) }, {
            type: 'setCategory',
            rule: ownRef(4),
            category: 'preferences',
        })), false);
        assert.deepEqual(editBlocking(start(), { type: 'toggle', rule: ownRef(99) }), { ok: false, error: 'unknown_rule' });
    });

    it('counts the own rules before and after for the review', () => {
        const state = edited(start(), { type: 'add', draft: { title: 'A', kind: 'script', address: 'a.example/x.js', category: 'marketing' } });
        assert.deepEqual(blockingReview(state), { before: { on: 1, off: 1 }, after: { on: 2, off: 1 } });
        assert.equal(blockingReview(start()), null);
    });

    it('rebases on the answer: stored changes are gone, a refused new rule stays, a later change is kept', () => {
        const sent = edited(
            start(),
            { type: 'toggle', rule: ownRef(3) },
            { type: 'add', draft: { ...draftFrom(suggestion(), ''), address: 'tags.example.com/analytics.js' } },
            { type: 'add', draft: { title: 'Sample Ads', kind: 'script', address: '', category: 'marketing' } },
        );
        const answer = readBlockingAnswer(fixture('items', 'blocking', 'save', 'answer'));
        const rebased = rebaseBlocking(sent, sent, answer.slice, answer.outcomes);
        assert.deepEqual(rebased.own.map((rule) => [rule.id, rule.active]), [[3, false], [4, false], [5, true]]);
        assert.deepEqual(rebased.added.map((rule) => rule.key), ['script:']);
        assert.equal(isBlockingPending(rebased), true);

        const later = edited(sent, { type: 'toggle', rule: newRef('script:tags.example.com/analytics.js') });
        const kept = rebaseBlocking(later, sent, answer.slice, answer.outcomes);
        assert.deepEqual(kept.own.map((rule) => [rule.id, rule.active]), [[3, false], [4, false], [5, false]]);
        assert.deepEqual(kept.stored.suggested, []);
    });
});
