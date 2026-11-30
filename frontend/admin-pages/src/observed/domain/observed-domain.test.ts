/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page's rules, without a page: which names were set without consent and when a rule is offered for
 * their host; what the drawer starts from and what it sends; where an outcome leaves the page and what its message
 * says; what the drawer takes from text help's answer.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { parseOutcome, parseRow } from '../adapters/observed-data.ts';
import {
    CATEGORIES,
    contractPart,
    KNOWN_ID,
    OWN_ID,
    PIXEL_ID,
    refused,
    waitingRows,
    outcome,
} from '../test/observed-fixtures.ts';
import { commandOf, declaredAs, draftFor, keptForFromCatalogue, problemsOf } from './declare-draft.ts';
import type { Category, ObservedRow } from './model.ts';
import { addedOf, manyOutcomeOf, placeOf, refusalOf } from './outcome-view.ts';
import {
    barWidth,
    basisOf,
    blockOffered,
    isFlagged,
    MIN_BAR,
    positionOf,
    rowAfter,
    rowOf,
    sharePercent,
    withMore,
    withoutRows,
} from './observed-view.ts';
import { categoryAfter, isAnswered } from './help-answer.ts';

const categories: readonly Category[] = CATEGORIES.map((raw) => ({
    code: String(raw['code']),
    name: String(raw['name']),
    essential: raw['essential'] === true,
}));

const rows = (): readonly ObservedRow[] => waitingRows().map((raw, index) => parseRow(raw, `$[${index}]`));

function rowWith(id: number): ObservedRow {
    const found = rows().find((row) => row.id === id);
    assert.ok(found !== undefined, `row ${id}`);
    return found;
}

describe('names set without consent', () => {
    it('are the ones seen before a choice or after a refusal', () => {
        assert.deepEqual(
            (['before', 'refused', 'allowed', 'unknown'] as const).map(isFlagged),
            [true, true, false, false],
        );
    });

    it('offer a rule for their host only when a script from another host set them', () => {
        assert.equal(blockOffered(rowWith(KNOWN_ID)), true);
        assert.equal(blockOffered(rowWith(OWN_ID)), false, 'the shop\'s own pages have no host to hold back');
        assert.equal(blockOffered(rowWith(PIXEL_ID)), false, 'not set without consent');
    });

    it('show a share as a whole percent and a bar that never vanishes', () => {
        assert.equal(sharePercent(0.3117), 31);
        assert.equal(sharePercent(1.4), 100);
        assert.equal(barWidth(0.0039), MIN_BAR);
        assert.equal(barWidth(0.48), 48);
    });
});

describe('the list', () => {
    it('takes rows out and counts them out of the total', () => {
        const listing = { rows: rows(), total: 9, more: true };
        const after = withoutRows(listing, new Set([KNOWN_ID, OWN_ID]));
        assert.equal(after.rows.length, 5);
        assert.equal(after.total, 7);
        assert.equal(after.more, true);
    });

    it('adds more rows once each, with the total and the more of the later page', () => {
        const all = rows();
        const first = { rows: all.slice(0, 4), total: 7, more: true };
        const after = withMore(first, { rows: all.slice(3), total: 7, more: false });
        assert.deepEqual(after.rows.map((row) => row.id), all.map((row) => row.id));
        assert.equal(after.more, false);
    });

    it('names the row after one, its position and the basis of the page', () => {
        const all = rows();
        assert.equal(rowAfter(all, KNOWN_ID)?.id, 12);
        assert.equal(rowAfter(all, 17), null, 'the last row has none after it');
        assert.equal(rowAfter(all, 404), null);
        assert.equal(positionOf(all, OWN_ID), 4);
        assert.equal(positionOf(all, 404), 0);
        assert.equal(rowOf(all, 404), null);
        assert.equal(basisOf(all), 'visits');
        assert.equal(basisOf(waitingRows('reports').map((raw) => parseRow(raw, '$'))), 'reports');
        assert.equal(basisOf([]), 'visits');
    });
});

describe('the drawer\'s draft', () => {
    it('starts from the catalogue\'s suggestion, the rule ticked for a name set without consent by another host', () => {
        const draft = draftFor(rowWith(KNOWN_ID), categories);
        assert.deepEqual(draft, {
            category: 'statistics',
            pattern: '_exa_uid_*',
            provider: 'Example Analytics',
            providerUrl: 'https://analytics.example/privacy',
            purpose: 'Recognises a returning visitor in recordings and surveys.',
            retention: '1 year',
            block: true,
        });
        assert.equal(keptForFromCatalogue(rowWith(KNOWN_ID), draft), true);
        assert.equal(declaredAs(rowWith(KNOWN_ID), draft), '_exa_uid_*');
    });

    it('keeps the suggested category only when the shop has it', () => {
        const draft = draftFor(rowWith(KNOWN_ID), categories.filter((category) => category.code !== 'statistics'));
        assert.equal(draft.category, '');
        assert.deepEqual(problemsOf(draft), ['category']);
    });

    it('starts empty for a name the catalogue does not know, and has nothing to say about expiry', () => {
        const row = rowWith(OWN_ID);
        const draft = draftFor(row, categories);
        assert.deepEqual(draft, { category: '', pattern: '', provider: '', providerUrl: '', purpose: '', retention: '', block: false });
        assert.equal(keptForFromCatalogue(row, draft), false);
        assert.equal(declaredAs(row, draft), '');
        assert.deepEqual(commandOf(row, draft), { ok: false, problems: ['category'] });
    });

    it('says expiry is the catalogue\'s only while it holds the catalogue\'s value', () => {
        const row = rowWith(KNOWN_ID);
        assert.equal(keptForFromCatalogue(row, { ...draftFor(row, categories), retention: '2 years' }), false);
    });

    it('sends trimmed texts, and the rule only where it is offered', () => {
        const row = rowWith(KNOWN_ID);
        const result = commandOf(row, { ...draftFor(row, categories), provider: '  Example Analytics ', purpose: ' Counts. ' });
        assert.ok(result.ok);
        assert.deepEqual(result.command, {
            id: KNOWN_ID,
            category: 'statistics',
            pattern: '_exa_uid_*',
            provider: 'Example Analytics',
            providerUrl: 'https://analytics.example/privacy',
            purpose: 'Counts.',
            retention: '1 year',
            holdBackHost: true,
        });
        const own = rowWith(OWN_ID);
        const ownResult = commandOf(own, { ...draftFor(own, categories), category: 'marketing', block: true });
        assert.ok(ownResult.ok);
        assert.equal(ownResult.command.holdBackHost, false, 'a rule is never sent for the shop\'s own pages');
    });

    it('declares a name by its own name without saying so', () => {
        const row = rowWith(PIXEL_ID);
        assert.equal(declaredAs(row, draftFor(row, categories)), '');
    });
});

describe('outcomes', () => {
    const contractOutcome = () => parseOutcome(contractPart('outcome'), '$');

    it('leave the inbox when added or decided by someone else, and stay when refused', () => {
        assert.equal(placeOf(contractOutcome()), 'added');
        assert.equal(placeOf(parseOutcome(outcome({ result: 'already_declared' }), '$')), 'added');
        assert.equal(placeOf(parseOutcome(refused({ result: 'gone' }), '$')), 'decided');
        assert.equal(placeOf(parseOutcome(refused({ result: 'not_waiting' }), '$')), 'decided');
        assert.equal(placeOf(parseOutcome(contractPart('refusedOutcome'), '$')), 'refused');
    });

    it('say what happened about the host: held back, already held, held by a rule that is off, or nothing', () => {
        assert.deepEqual(addedOf(contractOutcome()), {
            kind: 'held',
            name: '_exa_uid_3912',
            category: 'statistics',
            host: 'static.analytics.example',
        });
        const existingRule = { id: 4, host: 'static.analytics.example', label: '', category: 'marketing', active: true };
        assert.deepEqual(addedOf(parseOutcome(outcome({ holdBack: 'existing', rule: existingRule }), '$')), {
            kind: 'existing',
            name: '_exa_uid_3912',
            category: 'statistics',
            host: 'static.analytics.example',
            rule: 'static.analytics.example',
            ruleCategory: 'marketing',
        });
        assert.equal(
            addedOf(parseOutcome(outcome({ holdBack: 'existing', rule: { ...existingRule, label: 'Analytics', active: false } }), '$')).kind,
            'existingOff',
        );
        assert.equal(addedOf(parseOutcome(outcome({ holdBack: 'none', rule: null }), '$')).kind, 'plain');
        assert.deepEqual(addedOf(parseOutcome(outcome({ result: 'already_declared', holdBack: 'none', rule: null }), '$')), {
            kind: 'already',
            name: '_exa_uid_3912',
            pattern: '_exa_uid_*',
        });
    });

    it('read the rules\' reason of a refusal, and none for a reason the page does not know', () => {
        assert.deepEqual(refusalOf(parseOutcome(contractPart('refusedOutcome'), '$')), { kind: 'tracker', reason: 'pattern_taken' });
        assert.deepEqual(refusalOf(parseOutcome(refused({ detail: 'something_new' }), '$')), { kind: 'tracker', reason: null });
        assert.deepEqual(refusalOf(parseOutcome(refused({ result: 'rule_refused', detail: 'label_invalid' }), '$')), {
            kind: 'rule',
            reason: 'label_invalid',
        });
        assert.deepEqual(refusalOf(parseOutcome(refused({ result: 'pattern_mismatch', detail: '' }), '$')), { kind: 'pattern' });
        assert.deepEqual(refusalOf(parseOutcome(refused({ result: 'failed', detail: '' }), '$')), { kind: 'failed' });
    });

    it('of a bulk declaration count the added, take the decided out, and keep the refused with their reasons', () => {
        const many = manyOutcomeOf([
            contractOutcome(),
            parseOutcome(refused({ id: OWN_ID, result: 'gone' }), '$'),
            parseOutcome(contractPart('refusedOutcome'), '$'),
        ]);
        assert.equal(many.added, 1);
        assert.deepEqual([...many.gone], [KNOWN_ID, OWN_ID]);
        assert.deepEqual([...many.refused.entries()], [[12, { kind: 'tracker', reason: 'pattern_taken' }]]);
    });
});

describe('text help\'s answer', () => {
    it('takes an answer with a text, and its category only while none is chosen and the shop has it', () => {
        const answer = { outcome: 'answered', text: ' Counts visits. ', category: 'statistics', reason: '' };
        assert.equal(isAnswered(answer), true);
        assert.equal(isAnswered({ ...answer, text: '  ' }), false);
        assert.equal(isAnswered({ ...answer, outcome: 'no_answer' }), false);
        assert.equal(categoryAfter('', answer, categories), 'statistics');
        assert.equal(categoryAfter('marketing', answer, categories), 'marketing');
        assert.equal(categoryAfter('', { ...answer, category: 'unknown' }, categories), '');
    });
});
