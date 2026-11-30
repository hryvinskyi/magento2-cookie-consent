/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers step's summary line and attention check: "3 need a category" while waiting names have none, else
 * "17 trackers" — the declaration once everything is saved.
 */
import type { StepSummaryContext } from '@hryvinskyi/admin-setup-wizard';
import { declaredAfter, needingCategory, type TrackersState } from '../../domain/tracker-draft.ts';

export function trackersSummary(context: StepSummaryContext, state: TrackersState): string {
    const needs = needingCategory(state).length;
    return needs > 0
        ? context.t.tn('cookie_consent.trackers.summary.need', needs)
        : context.t.tn('cookie_consent.trackers.summary.trackers', declaredAfter(state));
}

export const trackersNeedAttention = (state: TrackersState): boolean => needingCategory(state).length > 0;
