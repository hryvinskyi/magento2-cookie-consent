/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The rule being added or edited in the drawer: a blank one, one started from a host, one of a stored rule; the
 * addresses (one always stays, a rule holds ten at most); what is wrong with a draft; the body a save sends; and what
 * an embed's placeholder is called.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { MAX_PATTERNS } from './model.ts';
import { listing } from '../test/rules-fixtures.ts';
import {
    blankDraft,
    bodyOf,
    canAddPattern,
    canRemovePattern,
    draftOf,
    hostDraft,
    placeholderName,
    problemOf,
    savedName,
    sentPatterns,
    withAnotherPattern,
    withKind,
    withLabel,
    withPattern,
    withPlaceholderTitle,
    withoutPattern,
} from './rule-draft.ts';

const { categories, rules, uncovered } = listing();
const stored = (id: number) => {
    const found = rules.find((rule) => rule.id === id);
    if (found === undefined) {
        throw new Error(`No rule ${id}`);
    }
    return found;
};

describe('a draft', () => {
    it('starts blank as a script by hand with one empty address and the first category that may be chosen', () => {
        assert.deepEqual(blankDraft(categories), {
            id: null,
            kind: 'script',
            label: '',
            patterns: [''],
            category: 'preferences',
            placeholder: true,
            placeholderTitle: '',
            origin: 'hand',
            host: null,
        });
    });

    it('starts from a host with its suggested name and category, the host as the address, and the observed origin', () => {
        const draft = hostDraft(uncovered[0] ?? never(), categories);

        assert.equal(draft.label, 'Example Snippets');
        assert.deepEqual(draft.patterns, ['snippets.example.net']);
        assert.equal(draft.category, 'statistics');
        assert.equal(draft.origin, 'observed');
        assert.equal(draft.host, 'snippets.example.net');
        assert.equal(draft.id, null);
        assert.equal(draft.kind, 'script');
    });

    it('takes the first category when the host suggests none', () => {
        assert.equal(hostDraft(uncovered[1] ?? never(), categories).category, 'preferences');
    });

    it('holds every field of a stored rule, an inline script\'s kind included', () => {
        const draft = draftOf(stored(9));

        assert.equal(draft.id, 9);
        assert.equal(draft.kind, 'inline');
        assert.deepEqual(draft.patterns, ['window.exampleLayer = [', 'exampleLayer.push(']);
        assert.equal(draftOf(stored(5)).placeholderTitle, 'Example video');
    });
});

describe('the addresses of a draft', () => {
    it('are changed one at a time and added one at a time', () => {
        const draft = withPattern(withAnotherPattern(blankDraft(categories)), 1, 'b.example.net');

        assert.deepEqual(draft.patterns, ['', 'b.example.net']);
        assert.deepEqual(withPattern(draft, 0, 'a.example.net').patterns, ['a.example.net', 'b.example.net']);
    });

    it('lose one on removal, and the last one never goes', () => {
        const two = withPattern(withAnotherPattern(blankDraft(categories)), 1, 'b.example.net');

        assert.equal(canRemovePattern(two), true);
        assert.deepEqual(withoutPattern(two, 0).patterns, ['b.example.net']);
        assert.equal(canRemovePattern(withoutPattern(two, 0)), false);
        assert.deepEqual(withoutPattern(withoutPattern(two, 0), 0).patterns, ['b.example.net']);
    });

    it('are ten at most', () => {
        let draft = blankDraft(categories);
        for (let added = 1; added < MAX_PATTERNS; added += 1) {
            draft = withAnotherPattern(draft);
        }

        assert.equal(draft.patterns.length, MAX_PATTERNS);
        assert.equal(canAddPattern(draft), false);
        assert.equal(withAnotherPattern(draft).patterns.length, MAX_PATTERNS);
    });
});

describe('what is wrong with a draft', () => {
    it('is that its first address is empty, spaces alone included', () => {
        assert.equal(problemOf(blankDraft(categories)), 'address');
        assert.equal(problemOf(withPattern(blankDraft(categories), 0, '   ')), 'address');
        assert.equal(problemOf(withPattern(blankDraft(categories), 0, 'a.example.net')), null);
        assert.equal(problemOf({ ...blankDraft(categories), patterns: [] }), 'address');
    });
});

describe('the body a save sends', () => {
    it('is the draft\'s fields, trimmed, without the empty addresses and without an id for a rule not yet added', () => {
        const draft = withLabel(
            { ...blankDraft(categories), patterns: ['  a.example.net ', '', 'b.example.net/js  '], origin: 'observed' },
            '  Analytics ',
        );

        assert.deepEqual(bodyOf(draft), {
            kind: 'script',
            name: 'Analytics',
            patterns: ['a.example.net', 'b.example.net/js'],
            category: 'preferences',
            placeholder: true,
            title: '',
            origin: 'observed',
        });
    });

    it('names the rule it changes', () => {
        assert.equal(bodyOf(draftOf(stored(5))).id, 5);
        assert.deepEqual(bodyOf(draftOf(stored(5))).patterns, ['video.example.net/embed', 'www.video.example.net/embed']);
    });

    it('sends the fragments of an inline script as typed, since a space may belong to one', () => {
        const draft = { ...draftOf(stored(9)), patterns: [' exampleTrack( ', ''] };

        assert.deepEqual(sentPatterns(draft), [' exampleTrack( ']);
        assert.deepEqual(bodyOf(draft).patterns, [' exampleTrack( ']);
    });

    it('carries the kind chosen when a rule is added', () => {
        assert.equal(bodyOf(withKind(blankDraft(categories), 'embed')).kind, 'embed');
    });
});

describe('what a placeholder is called', () => {
    it('is its title, else the rule\'s name, else nothing', () => {
        const draft = withLabel(withKind(blankDraft(categories), 'embed'), 'Video');

        assert.equal(placeholderName(draft), 'Video');
        assert.equal(placeholderName(withPlaceholderTitle(draft, '  Example video ')), 'Example video');
        assert.equal(placeholderName(withLabel(draft, '  ')), null);
    });

    it('names a saved rule by its name or its first address', () => {
        assert.equal(savedName(withLabel(blankDraft(categories), 'Analytics')), 'Analytics');
        assert.equal(savedName(withPattern(blankDraft(categories), 0, ' a.example.net ')), 'a.example.net');
    });
});

function never(): never {
    throw new Error('The fixture is missing a row');
}
