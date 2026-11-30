/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The outcome the trackers and blocking endpoints answer for each row they were sent: stored now (`saved`), held
 * already (`already`), or refused with the reason's code. The reason is null unless the row was refused.
 */
import { at, filledText, optional, text } from '@hryvinskyi/admin-setup-wizard';

export type Outcome = 'saved' | 'already' | 'refused';

const OUTCOMES: readonly Outcome[] = ['saved', 'already', 'refused'];
const isOutcome = (raw: string): raw is Outcome => OUTCOMES.some((outcome) => outcome === raw);

export interface OutcomeFields {
    readonly outcome: Outcome;
    readonly reason: string | null;
}

/** The outcome and reason of one row; a refusal always carries its reason. */
export function readOutcome(fields: Readonly<Record<string, unknown>>, path: string): OutcomeFields {
    const outcome = filledText(fields['outcome'], at(path, 'outcome'));
    if (!isOutcome(outcome)) {
        throw new RangeError(`${at(path, 'outcome')}: expected saved, already or refused`);
    }
    const reason = optional(fields, 'reason', path, text) ?? null;
    if (outcome === 'refused' && (reason === null || reason === '')) {
        throw new RangeError(`${at(path, 'reason')}: a refused row needs its reason`);
    }
    return { outcome, reason: outcome === 'refused' ? reason : null };
}
