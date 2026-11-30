/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { parseCategoryRow } from '../../adapters/declaration-data.ts';
import type { CategoryRow } from '../../domain/model.ts';
import { contractData } from '../../../test/declaration-fixtures.ts';
import { germanTrackers, listingOf, rawTrackers } from '../../../test/tracker-fixtures.ts';
import { countsOf, groupsOf, shownPurpose, shownRetention, statusOf, visibleRows, warningOf } from './tracker-listing.ts';

const trackers = listingOf(rawTrackers()).trackers;
const german = listingOf(germanTrackers()).trackers;
const categories: readonly CategoryRow[] = (contractData()['categories'] as unknown[]).map((row, index) =>
    parseCategoryRow(row, `$.categories[${index}]`),
);
const view = { filter: 'all', query: '', category: null, scope: 0 } as const;
const patterns = (rows: readonly { readonly pattern: string }[]): string[] => rows.map((row) => row.pattern);

describe('what the Trackers tab lists', () => {
    it('counts every tracker, those that need text and those that changed', () => {
        assert.deepEqual(countsOf(trackers), { all: 19, text: 1, changed: 3 });
        assert.deepEqual(countsOf(german), { all: 19, text: 14, changed: 3 });
    });

    it('leaves the trackers of a chip, a category and a search', () => {
        assert.deepEqual(patterns(visibleRows(trackers, { ...view, filter: 'text' })), ['_uetmsclkid']);
        assert.deepEqual(patterns(visibleRows(trackers, { ...view, filter: 'changed' })), ['_ga', '_clsk', '_uetmsclkid']);
        assert.equal(visibleRows(trackers, { ...view, category: 'marketing' }).length, 5);
        assert.deepEqual(patterns(visibleRows(trackers, { ...view, query: ' MICROSOFT ', category: 'statistics' })), ['_clck', '_clsk']);
    });

    it('searches the name, the provider and the purpose of the scope, in any case', () => {
        assert.deepEqual(patterns(visibleRows(trackers, { ...view, query: 'form_k' })), ['form_key']);
        assert.deepEqual(patterns(visibleRows(trackers, { ...view, query: 'helpdesk' })), ['chat_session']);
        assert.deepEqual(patterns(visibleRows(trackers, { ...view, query: 'support chat' })), ['chat_session']);
        assert.deepEqual(visibleRows(trackers, { ...view, query: 'no such thing' }), []);
        assert.deepEqual(patterns(visibleRows(german, { ...view, scope: 2, query: 'besucher' })).slice(0, 2), ['_ga', '_clck']);
    });

    it('groups the trackers under the categories in order, leaving out an empty group only while the list is narrowed', () => {
        const all = groupsOf(trackers, categories, false);
        assert.deepEqual(all.map((group) => [group.code, group.rows.length]), [['necessary', 5], ['preferences', 4], ['statistics', 5], ['marketing', 5]]);

        const narrowed = groupsOf(visibleRows(trackers, { ...view, filter: 'text' }), categories, true);
        assert.deepEqual(narrowed.map((group) => group.code), ['marketing']);
        assert.equal(groupsOf([], categories, false).length, 4, 'a group of no tracker is drawn while nothing narrows the list');
    });

    it('puts the trackers of a category the page does not list after the others', () => {
        const strays = trackers.map((row) => (row.pattern === '_fbp' ? { ...row, category: 'dormant' } : row));

        const groups = groupsOf(strays, categories, false);

        assert.equal(groups.at(-1)?.code, 'dormant');
        assert.equal(groups.at(-1)?.category, null);
        assert.deepEqual(patterns(groups.at(-1)?.rows ?? []), ['_fbp']);
    });

    it('tells how a category is offered', () => {
        const [necessary, preferences] = categories;
        assert.equal(statusOf(necessary ?? null), 'alwaysOn');
        assert.equal(statusOf(preferences ?? null), 'offered');
        assert.equal(statusOf(preferences === undefined ? null : { ...preferences, offered: false }), 'notOffered');
        assert.equal(statusOf(null), 'notOffered');
    });
});

describe('what a row says in the scope', () => {
    const row = (pattern: string, rows = trackers): (typeof trackers)[number] => {
        const found = rows.find((candidate) => candidate.pattern === pattern);
        if (found === undefined) {
            throw new Error(pattern);
        }
        return found;
    };

    it('shows the typed text, else what the scope falls back to', () => {
        assert.deepEqual(shownPurpose(row('_ga'), 0), { text: 'Tells visitors apart to count visits and returning visitors.', falling: false });
        assert.equal(shownPurpose(row('store'), 0).text, 'Remembers the language and store you picked.');
        assert.deepEqual(shownPurpose(row('_uetmsclkid'), 0), { text: '', falling: false });
    });

    it('marks a store view that shows another language\'s text, and not one that has its own', () => {
        assert.deepEqual(shownPurpose(row('_ga', german), 2), {
            text: 'Unterscheidet Besucher, um Besuche und wiederkehrende Besucher zu zählen.',
            falling: false,
        });
        assert.deepEqual(shownPurpose(row('_clsk', german), 2), {
            text: 'Joins the page views of one visit into a single recording.',
            falling: true,
        });
    });

    it('warns of a purpose that is missing, and of the default text a store view shows instead of its own', () => {
        assert.equal(warningOf(row('_uetmsclkid'), 0), 'noPurpose');
        assert.equal(warningOf(row('_ga'), 0), null);
        assert.equal(warningOf(row('_clsk', german), 2), 'showsDefault');
        assert.equal(warningOf(row('_ga', german), 2), null);
        assert.equal(warningOf(row('_uetmsclkid', german), 2), 'noPurpose');
    });

    it('shows how long a tracker is kept as the scope\'s text or its phrase', () => {
        assert.equal(shownRetention(row('_ga'), 0), '2 years');
        assert.equal(shownRetention(row('_ga', german), 2), '2 years');
    });
});
