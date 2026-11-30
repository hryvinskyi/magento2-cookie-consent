/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { germanTrackers, listingOf, rawTrackers } from '../../../test/tracker-fixtures.ts';
import { canSend, draftOf, fixedOf, isEdited, newDraft, problemsOf, referenceOf } from './tracker-draft.ts';

const trackers = listingOf(rawTrackers()).trackers;
const german = listingOf(germanTrackers()).trackers;
const row = (pattern: string, rows = trackers): (typeof trackers)[number] => {
    const found = rows.find((candidate) => candidate.pattern === pattern);
    if (found === undefined) {
        throw new Error(pattern);
    }
    return found;
};

describe('the draft of a tracker', () => {
    it('in the default texts starts from the typed text, else the phrase it falls back to', () => {
        assert.equal(draftOf(row('_ga'), 0).purpose, 'Tells visitors apart to count visits and returning visitors.');
        assert.equal(draftOf(row('store'), 0).purpose, 'Remembers the language and store you picked.');
        assert.equal(draftOf(row('store'), 0).retention, '1 year');
        assert.equal(draftOf(row('_uetmsclkid'), 0).purpose, '');
    });

    it('in a store view starts from its own text only', () => {
        assert.equal(draftOf(row('_ga', german), 2).purpose, 'Unterscheidet Besucher, um Besuche und wiederkehrende Besucher zu zählen.');
        assert.equal(draftOf(row('_clsk', german), 2).purpose, '');
        assert.equal(draftOf(row('_clsk', german), 2).retention, '');
    });

    it('leaves how long the shop\'s own cookie is kept to the lifetime', () => {
        assert.equal(draftOf(row('hryvinskyi_cookie_consent'), 0).retention, '');
        assert.deepEqual(fixedOf(row('hryvinskyi_cookie_consent')), { identity: true, kind: true, retention: true });
    });

    it('fixes the kind of a saved tracker, the identity of a built-in one and nothing of a new one', () => {
        assert.deepEqual(fixedOf(row('_ga')), { identity: false, kind: true, retention: false });
        assert.deepEqual(fixedOf(row('PHPSESSID')), { identity: true, kind: true, retention: false });
        assert.deepEqual(fixedOf(null), { identity: false, kind: false, retention: false });
    });

    it('reads what the default texts show as the reference a store view\'s text is written beside', () => {
        assert.deepEqual(referenceOf(row('_ga')), { purpose: 'Tells visitors apart to count visits and returning visitors.', retention: '2 years' });
        assert.deepEqual(
            referenceOf(row('store', german)),
            { purpose: 'Remembers the language and store you picked.', retention: '1 year' },
            'a tracker worded by its source phrase alone shows that phrase',
        );
        assert.deepEqual(referenceOf(row('_uetmsclkid', german)), { purpose: '', retention: '90 days' });
        assert.deepEqual(referenceOf(null), { purpose: '', retention: '' });
    });
});

describe('what is wrong with a draft', () => {
    it('needs a name and a category', () => {
        const problems = problemsOf(newDraft(), trackers);

        assert.deepEqual(problems, { pattern: 'required', category: 'required' });
        assert.equal(canSend(problems), false);
        assert.equal(canSend(problemsOf({ ...newDraft(), pattern: '  _x ', category: 'statistics' }, trackers)), true);
    });

    it('refuses a name another tracker of the kind has, and not the same name of another kind or its own', () => {
        const added = { ...newDraft(), category: 'statistics' };

        assert.equal(problemsOf({ ...added, pattern: '_ga' }, trackers).pattern, 'taken');
        assert.equal(problemsOf({ ...added, pattern: ' _ga ' }, trackers).pattern, 'taken');
        assert.equal(problemsOf({ ...added, pattern: '_ga', kind: 'pixel' }, trackers).pattern, null);
        assert.equal(problemsOf(draftOf(row('_ga'), 0), trackers).pattern, null, 'the tracker being edited is not another');
    });

    it('knows whether anything was typed since the drawer opened', () => {
        const stored = row('_ga');
        const draft = draftOf(stored, 0);

        assert.equal(isEdited(draft, stored, 0), false);
        assert.equal(isEdited({ ...draft, provider: 'Alphabet' }, stored, 0), true);
        assert.equal(isEdited(newDraft(), null, 0), false);
        assert.equal(isEdited({ ...newDraft(), pattern: '_x' }, null, 0), true);
    });
});
