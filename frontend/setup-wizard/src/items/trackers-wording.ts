/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How the trackers item words itself: its one review row ("Trackers · 14 declared → 17 declared · 2 moved to another
 * category · 3 without a category"), its issues (a classified name without a category or a purpose), and the reason
 * a row was refused.
 */
import type { ItemIssue, ItemReviewRow, Translator } from '@hryvinskyi/admin-setup-wizard';
import { trackersReview, type TrackerProblem, type TrackersState } from '../domain/tracker-draft.ts';
import { TRACKERS_STEP } from '../steps/step-ids.ts';

export const TRACKERS_ROW = 'trackers';

/** Joins the parts of one review value; each part is a phrase of its own. */
const SEPARATOR = ' · ';

export function trackerReviewRows(state: TrackersState, t: Translator): readonly ItemReviewRow[] {
    const review = trackersReview(state);
    if (review === null) {
        return [];
    }
    const next = [
        t.t('cookie_consent.review.trackers.declared', t.n(review.after)),
        ...(review.moved > 0 ? [t.tn('cookie_consent.review.trackers.moved', review.moved)] : []),
        ...(review.withoutCategory > 0
            ? [t.t('cookie_consent.review.trackers.without_category', t.n(review.withoutCategory))]
            : []),
    ];
    return [{
        key: TRACKERS_ROW,
        step: TRACKERS_STEP,
        label: t.t('cookie_consent.review.trackers'),
        current: t.t('cookie_consent.review.trackers.declared', t.n(review.before)),
        next: next.join(SEPARATOR),
    }];
}

type ProblemKind = TrackerProblem['kind'];

const ISSUES: { readonly [K in ProblemKind]: string } = {
    category_missing: 'cookie_consent.trackers.issue.category',
    purpose_missing: 'cookie_consent.trackers.issue.purpose',
};

export const trackerIssues = (problems: readonly TrackerProblem[], t: Translator): readonly ItemIssue[] =>
    problems.map((problem) => ({
        step: TRACKERS_STEP,
        row: TRACKERS_ROW,
        message: t.t(ISSUES[problem.kind], problem.waiting.name),
    }));

/** The phrase of each reason the save endpoint gives for refusing a row. */
const REFUSALS: Readonly<Record<string, string>> = Object.freeze({
    unknown_tracker: 'cookie_consent.trackers.refusal.unknown_tracker',
    unknown_entry: 'cookie_consent.trackers.refusal.unknown_entry',
    required_locked: 'cookie_consent.trackers.refusal.required_locked',
    category_unknown: 'cookie_consent.refusal.category_missing',
    pattern_taken: 'cookie_consent.trackers.refusal.pattern_taken',
    purpose_invalid: 'cookie_consent.trackers.refusal.purpose_invalid',
    retention_invalid: 'cookie_consent.trackers.refusal.retention_invalid',
    provider_invalid: 'cookie_consent.trackers.refusal.provider_invalid',
});

/** "_track_ses was not saved. <reason>"; a reason this page does not know reads as a general refusal. */
export const trackerRefusal = (name: string, reason: string, t: Translator): string =>
    t.t('cookie_consent.trackers.refused', name, t.t(REFUSALS[reason] ?? 'cookie_consent.trackers.refusal.other'));
