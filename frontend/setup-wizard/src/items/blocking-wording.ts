/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How the blocking item words itself: its one review row over the own rules ("Blocking rules · None → 4 on · 1 off"),
 * its issue (a new rule without an address), and the reason a rule was refused.
 */
import type { ItemIssue, ItemReviewRow, Translator } from '@hryvinskyi/admin-setup-wizard';
import { blockingReview, type BlockingProblem, type BlockingState, type RuleCount } from '../domain/blocking-draft.ts';
import { BLOCKING_STEP } from '../steps/step-ids.ts';

export const BLOCKING_ROW = 'rules';

/** Joins the parts of one review value; each part is a phrase of its own. */
const SEPARATOR = ' · ';

/** "None" without rules, else "4 on · 1 off", each part left out at zero. */
export function ruleCountText(count: RuleCount, t: Translator): string {
    if (count.on + count.off === 0) {
        return t.t('cookie_consent.review.blocking.none');
    }
    return [
        ...(count.on > 0 ? [t.t('cookie_consent.review.blocking.on', t.n(count.on))] : []),
        ...(count.off > 0 ? [t.t('cookie_consent.review.blocking.off', t.n(count.off))] : []),
    ].join(SEPARATOR);
}

export function blockingReviewRows(state: BlockingState, t: Translator): readonly ItemReviewRow[] {
    const review = blockingReview(state);
    return review === null
        ? []
        : [{
            key: BLOCKING_ROW,
            step: BLOCKING_STEP,
            label: t.t('cookie_consent.review.blocking'),
            current: ruleCountText(review.before, t),
            next: ruleCountText(review.after, t),
        }];
}

const ISSUES: { readonly [K in BlockingProblem['kind']]: string } = {
    address_missing: 'cookie_consent.blocking.address_missing',
};

export const blockingIssues = (problems: readonly BlockingProblem[], t: Translator): readonly ItemIssue[] =>
    problems.map((problem) => ({ step: BLOCKING_STEP, row: BLOCKING_ROW, message: t.t(ISSUES[problem.kind]) }));

/** The phrase of each reason the save endpoint gives for refusing a rule. */
const REFUSALS: Readonly<Record<string, string>> = Object.freeze({
    unknown_rule: 'cookie_consent.blocking.refusal.unknown_rule',
    patterns_empty: 'cookie_consent.blocking.address_missing',
    pattern_invalid: 'cookie_consent.blocking.refusal.pattern_invalid',
    pattern_taken: 'cookie_consent.blocking.refusal.pattern_taken',
    pattern_duplicate: 'cookie_consent.blocking.refusal.pattern_duplicate',
    category_unknown: 'cookie_consent.refusal.category_missing',
    label_invalid: 'cookie_consent.blocking.refusal.label_invalid',
});

/** "Sample Ads was not saved. <reason>"; a reason this page does not know reads as a general refusal. */
export const blockingRefusal = (name: string, reason: string, t: Translator): string =>
    t.t('cookie_consent.blocking.refused', name, t.t(REFUSALS[reason] ?? 'cookie_consent.blocking.refusal.other'));
