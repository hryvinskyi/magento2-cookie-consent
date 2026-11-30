/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Check step's line in the stepper and its attention mark, for the store view the current scope stands for:
 * "n of 6 passed" for its last run, "Not run" while it has none; a look is needed while that run has a failure. Both
 * read the page's memory of checks, so they follow a run that ended while the person was on another step.
 */
import type { StepSummaryContext } from '@hryvinskyi/admin-setup-wizard';
import type { CheckRun } from '../../domain/check-result.ts';
import { needsAttention, summaryOf } from '../../domain/check-standing.ts';
import { checkedStore } from '../../domain/checked-store.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';

function lastRun(context: StepSummaryContext, plugin: ConsentPlugin): CheckRun | null {
    const store = checkedStore(context.view.scope, plugin.data.check.resolve);
    if (store === null) {
        return null;
    }
    return plugin.checks.entry(store, context.itemState(plugin.check).runs.get(store) ?? null).latest;
}

export function checkSummary(context: StepSummaryContext, plugin: ConsentPlugin): string {
    const summary = summaryOf(lastRun(context, plugin));
    return context.t.t(summary.key, ...summary.params);
}

export const checkNeedsAttention = (context: StepSummaryContext, plugin: ConsentPlugin): boolean =>
    needsAttention(lastRun(context, plugin));
