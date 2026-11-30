/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a declaration's outcome means for the page, read from the server's parts and never decided here:
 *
 * - `added`: a tracker now gives the name — the message says what was added, and what happened about the host that
 *   wrote it: held back by the rule just made, already held back by a rule (or by one that is switched off), or
 *   nothing; or that the declaration already listed the name;
 * - `decided`: someone else decided the name first, or it left the inbox — the row goes, nothing was added;
 * - `refused`: the rules refused, and the drawer stays open with the reason.
 */
import {
    RULE_REASONS,
    TRACKER_REASONS,
    type DeclareOutcome,
    type DeclareResult,
    type RuleReason,
    type TrackerReason,
} from './model.ts';

export type Place = 'added' | 'decided' | 'refused';

const PLACES = {
    declared: 'added',
    already_declared: 'added',
    gone: 'decided',
    not_waiting: 'decided',
    pattern_mismatch: 'refused',
    tracker_refused: 'refused',
    rule_refused: 'refused',
    failed: 'refused',
} as const satisfies Record<DeclareResult, Place>;

/** Where an outcome leaves the page. */
export const placeOf = (outcome: DeclareOutcome): Place => PLACES[outcome.result];

interface Addeds {
    /** The rule just made holds back the host until the category is allowed. */
    held: { readonly name: string; readonly category: string; readonly host: string };
    /** An active rule already holds back the host. */
    existing: {
        readonly name: string;
        readonly category: string;
        readonly host: string;
        readonly rule: string;
        readonly ruleCategory: string;
    };
    /** A rule has the host but is switched off. */
    existingOff: {
        readonly name: string;
        readonly category: string;
        readonly host: string;
        readonly rule: string;
        readonly ruleCategory: string;
    };
    /** Added; nothing was asked about the host, or it has none. */
    plain: { readonly name: string; readonly category: string };
    /** The declaration already listed the name: nothing was added. */
    already: { readonly name: string; readonly pattern: string };
}

export type AddedKind = keyof Addeds;

export type Added<K extends AddedKind = AddedKind> = { [P in K]: { readonly kind: P } & Addeds[P] }[K];

/** What the message after adding says; the category codes stay codes for the page to name. */
export function addedOf(outcome: DeclareOutcome): Added {
    if (outcome.result === 'already_declared') {
        return { kind: 'already', name: outcome.name, pattern: outcome.trackerPattern };
    }
    const rule = outcome.rule;
    if (rule === null || outcome.holdBack === 'none') {
        return { kind: 'plain', name: outcome.name, category: outcome.category };
    }
    if (outcome.holdBack === 'created') {
        return { kind: 'held', name: outcome.name, category: outcome.category, host: rule.host };
    }
    const parts = {
        name: outcome.name,
        category: outcome.category,
        host: rule.host,
        rule: rule.label === '' ? rule.host : rule.label,
        ruleCategory: rule.category,
    };
    return rule.active ? { kind: 'existing', ...parts } : { kind: 'existingOff', ...parts };
}

interface Refusals {
    /** The tracker rules refused; the reason is null when the page does not know it. */
    tracker: { readonly reason: TrackerReason | null };
    /** The blocking rule rules refused the rule for the host. */
    rule: { readonly reason: RuleReason | null };
    /** The pattern does not match the observed name. */
    pattern: Record<never, never>;
    /** It could not be stored. */
    failed: Record<never, never>;
}

export type RefusalKind = keyof Refusals;

export type Refusal<K extends RefusalKind = RefusalKind> = { [P in K]: { readonly kind: P } & Refusals[P] }[K];

const isTrackerReason = (raw: string): raw is TrackerReason => TRACKER_REASONS.some((reason) => reason === raw);
const isRuleReason = (raw: string): raw is RuleReason => RULE_REASONS.some((reason) => reason === raw);

/** Why the rules refused a declaration; a result that is no refusal reads as `failed`. */
export function refusalOf(outcome: DeclareOutcome): Refusal {
    const readers: { readonly [K in DeclareResult]: () => Refusal } = {
        declared: () => ({ kind: 'failed' }),
        already_declared: () => ({ kind: 'failed' }),
        gone: () => ({ kind: 'failed' }),
        not_waiting: () => ({ kind: 'failed' }),
        pattern_mismatch: () => ({ kind: 'pattern' }),
        tracker_refused: () => ({ kind: 'tracker', reason: isTrackerReason(outcome.detail) ? outcome.detail : null }),
        rule_refused: () => ({ kind: 'rule', reason: isRuleReason(outcome.detail) ? outcome.detail : null }),
        failed: () => ({ kind: 'failed' }),
    };
    return readers[outcome.result]();
}

/** What a bulk declaration came to: how many were added, and the refusals of those that stay selected. */
export interface ManyOutcome {
    readonly added: number;
    /** The rows that left the inbox: added, or decided by someone else first. */
    readonly gone: ReadonlySet<number>;
    readonly refused: ReadonlyMap<number, Refusal>;
}

export function manyOutcomeOf(outcomes: readonly DeclareOutcome[]): ManyOutcome {
    const gone = new Set<number>();
    const refused = new Map<number, Refusal>();
    let added = 0;
    for (const outcome of outcomes) {
        const place = placeOf(outcome);
        if (place === 'refused') {
            refused.set(outcome.id, refusalOf(outcome));
            continue;
        }
        gone.add(outcome.id);
        if (outcome.declared) {
            added += 1;
        }
    }
    return { added, gone, refused };
}
