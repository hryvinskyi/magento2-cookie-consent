/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The Blocking step's summary line: "4 on", or "No rules" while the step shows none. */
import type { StepSummaryContext } from '@hryvinskyi/admin-setup-wizard';
import type { BlockingState } from '../../domain/blocking-draft.ts';
import { blockingCounts } from '../../domain/blocking-summary.ts';
import type { ContributedRow } from '../../domain/contributed-row.ts';
import { heldBackIn } from './contributed-values.ts';

export function blockingSummary(context: StepSummaryContext, state: BlockingState, rows: readonly ContributedRow[]): string {
    const counts = blockingCounts(state, rows, heldBackIn(context.view));
    return counts.rules === 0
        ? context.t.t('cookie_consent.blocking.summary.none')
        : context.t.t('cookie_consent.blocking.summary.on', context.t.n(counts.on));
}
