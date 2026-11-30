/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The phrase key of every code the Observed page words: each tab, kind, flag, basis, refusal and message has exactly
 * one, so a code added on the server and not here fails the type check rather than showing nothing.
 */
import type { PillTone, Translator } from '@hryvinskyi/admin-ui';
import type { ActReason, Basis, Flag, Kind, RuleReason, Status, TrackerReason } from '../domain/model.ts';
import type { AddedKind, Refusal, RefusalKind } from '../domain/outcome-view.ts';
import type { FailedAct } from '../application/observed-state.ts';

export const TAB_PHRASES = {
    waiting: 'observed.tab.waiting',
    declared: 'observed.tab.declared',
    ignored: 'observed.tab.ignored',
} as const satisfies Record<Status, string>;

export const KIND_PHRASES = {
    cookie: 'observed.kind.cookie',
    local_storage: 'observed.kind.local_storage',
    session_storage: 'observed.kind.session_storage',
    indexed_db: 'observed.kind.indexed_db',
    pixel: 'observed.kind.pixel',
} as const satisfies Record<Kind, string>;

/** The state pill: when the name is set, in words, with the tone of a name that needs action or not. */
export const FLAG_PILLS = {
    before: { phrase: 'observed.flag.before', tone: 'error' },
    refused: { phrase: 'observed.flag.refused', tone: 'error' },
    allowed: { phrase: 'observed.flag.allowed', tone: 'ok' },
    unknown: { phrase: 'observed.flag.unknown', tone: 'muted' },
} as const satisfies Record<Flag, { readonly phrase: string; readonly tone: PillTone }>;

/** The share after the visits: a bare percent of every visit, or a percent of the visits that reported. */
export const SHARE_PHRASES = {
    visits: 'observed.share.visits',
    reports: 'observed.share.reports',
} as const satisfies Record<Basis, string>;

/** The drawer's sentence about a name set without consent, by its flag and the basis of its share. */
export const FLAG_SENTENCES = {
    before: { visits: 'observed.drawer.flag.before.visits', reports: 'observed.drawer.flag.before.reports' },
    refused: { visits: 'observed.drawer.flag.refused.visits', reports: 'observed.drawer.flag.refused.reports' },
    allowed: null,
    unknown: null,
} as const satisfies Record<Flag, Record<Basis, string> | null>;

/** The message after one name was added, by what happened about its host. */
export const ADDED_PHRASES = {
    held: 'observed.added.held',
    existing: 'observed.added.existing',
    existingOff: 'observed.added.existingOff',
    plain: 'observed.added.plain',
    already: 'observed.added.already',
} as const satisfies Record<AddedKind, string>;

export const TRACKER_REFUSALS = {
    pattern_invalid: 'observed.refused.tracker.pattern_invalid',
    kind_changed: 'observed.refused.tracker.kind_changed',
    origin_changed: 'observed.refused.tracker.origin_changed',
    required_changed: 'observed.refused.tracker.required_changed',
    pattern_taken: 'observed.refused.tracker.pattern_taken',
    category_unknown: 'observed.refused.tracker.category_unknown',
    required_locked: 'observed.refused.tracker.required_locked',
    origin_invalid: 'observed.refused.tracker.origin_invalid',
    confidence_invalid: 'observed.refused.tracker.confidence_invalid',
    provider_invalid: 'observed.refused.tracker.provider_invalid',
    provider_url_invalid: 'observed.refused.tracker.provider_url_invalid',
    text_store: 'observed.refused.tracker.text_store',
    purpose_invalid: 'observed.refused.tracker.purpose_invalid',
    retention_invalid: 'observed.refused.tracker.retention_invalid',
} as const satisfies Record<TrackerReason, string>;

export const RULE_REFUSALS = {
    pattern_invalid: 'observed.refused.rule.pattern_invalid',
    target_changed: 'observed.refused.rule.target_changed',
    pattern_taken: 'observed.refused.rule.pattern_taken',
    category_unknown: 'observed.refused.rule.category_unknown',
    label_invalid: 'observed.refused.rule.label_invalid',
    patterns_empty: 'observed.refused.rule.patterns_empty',
    patterns_too_many: 'observed.refused.rule.patterns_too_many',
    pattern_duplicate: 'observed.refused.rule.pattern_duplicate',
    placeholder_title_invalid: 'observed.refused.rule.placeholder_title_invalid',
    provider_invalid: 'observed.refused.rule.provider_invalid',
} as const satisfies Record<RuleReason, string>;

/** Why the rules refused a declaration, in words. */
export function refusalText(refusal: Refusal, t: Translator['t']): string {
    const words: { readonly [K in RefusalKind]: (current: Refusal<K>) => string } = {
        tracker: (current) => t(current.reason === null ? 'observed.refused.tracker' : TRACKER_REFUSALS[current.reason]),
        rule: (current) => t(current.reason === null ? 'observed.refused.rule' : RULE_REFUSALS[current.reason]),
        pattern: () => t('observed.refused.pattern_mismatch'),
        failed: () => t('observed.refused.failed'),
    };
    return wordsOf(words, refusal);
}

function wordsOf<K extends RefusalKind>(
    words: { readonly [P in RefusalKind]: (current: Refusal<P>) => string },
    refusal: Refusal<K>,
): string {
    return words[refusal.kind](refusal);
}

export const ACT_REFUSALS = {
    unknown_observation: 'observed.rejected.unknown_observation',
    not_ignored: 'observed.rejected.not_ignored',
    unknown_tracker: 'observed.rejected.unknown_tracker',
    not_undoable: 'observed.rejected.not_undoable',
    tracker_refused: 'observed.rejected.tracker_refused',
} as const satisfies Record<ActReason, string>;

/** What failed, in the words of the place it failed at. */
export const FAILED_PHRASES = {
    declareMany: 'observed.failed.declareMany',
    ignoreMany: 'observed.failed.ignoreMany',
    start: 'observed.failed.start',
    restore: 'observed.failed.restore',
    undo: 'observed.failed.undo',
    review: 'observed.failed.review',
} as const satisfies Record<FailedAct, string>;

/** The empty state of each tab. */
export const EMPTY_PHRASES = {
    waiting: { title: 'observed.empty.waiting.title', text: 'observed.empty.waiting.text' },
    declared: { title: 'observed.empty.declared.title', text: 'observed.empty.declared.text' },
    ignored: { title: 'observed.empty.ignored.title', text: 'observed.empty.ignored.text' },
} as const satisfies Record<Status, { readonly title: string; readonly text: string }>;

/** When a name was decided, and by whom; a waiting name is never listed with these. */
export const DECIDED_PHRASES = {
    waiting: { by: 'observed.list.added', nobody: 'observed.list.addedNobody' },
    declared: { by: 'observed.list.added', nobody: 'observed.list.addedNobody' },
    ignored: { by: 'observed.list.ignored', nobody: 'observed.list.ignoredNobody' },
} as const satisfies Record<Status, { readonly by: string; readonly nobody: string }>;

/** The badge in the header and the line under the table, by how many visits report: none, every one, one in so many. */
export type SampleKind = 'none' | 'every' | 'oneIn';

export const sampleKindOf = (sampleEvery: number): SampleKind => (sampleEvery === 0 ? 'none' : sampleEvery === 1 ? 'every' : 'oneIn');

export const COLLECTING_PHRASES = {
    none: 'observed.collecting.none',
    every: 'observed.collecting.every',
    oneIn: 'observed.collecting.oneIn',
} as const satisfies Record<SampleKind, string>;

export const FOOTER_PHRASES = {
    none: 'observed.footer.none',
    every: 'observed.footer.every',
    oneIn: 'observed.footer.oneIn',
} as const satisfies Record<SampleKind, string>;
