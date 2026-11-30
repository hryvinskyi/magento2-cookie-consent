/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking rules page's words for what the domain and the server say: how much a rule held back, where it came
 * from, what a contributed source does, what a host without a rule sets, why a write was refused, and what a save or
 * a delete came to. Every case of a closed set has its words in a map typed over the set, so a case the server learns
 * is a compile error here and not a blank on the page.
 */
import type { RequestFailure, Translator } from '@hryvinskyi/admin-ui';
import { failureText } from '../../shared/failure.ts';
import type { Format } from '../../shared/format.ts';
import type { Problem, Toast, ToastKind } from '../application/rules-state.ts';
import type {
    Basis,
    CategoryOption,
    ContributedRow,
    Flag,
    Origin,
    PatternReason,
    Refusal,
    RefusalReason,
    Rule,
    Status,
    UncoveredHost,
} from '../domain/model.ts';
import type { Hit, HitKind } from '../domain/rule-view.ts';
import { categoryName, percentOf } from '../domain/rule-view.ts';

/** The most names of a host's trackers the panel lists; the rest are counted. */
const NAMES_SHOWN = 3;

/** A share as the page writes it: `31%`, or `under 1%` for a share that rounds to nothing. */
export function shareText(share: number, translator: Translator, format: Format): string {
    const { percent, under } = percentOf(share);
    return under ? translator.t('rules.share.under', format.percent(percent)) : format.percent(percent);
}

const HELD_PHRASES = {
    visits: 'rules.hit.visits',
    reports: 'rules.hit.reports',
} as const satisfies Record<Basis, string>;

/** The line about what a rule held back, in the last `days` days. */
export function hitText(hit: Hit, days: number, translator: Translator, format: Format): string {
    const { t } = translator;
    const words: { [K in HitKind]: (current: Hit<K>) => string } = {
        none: () => '',
        justNow: () => t('rules.hit.justNow'),
        held: (current) => t(HELD_PHRASES[current.basis], shareText(current.share, translator, format), days),
        off: (current) => (current.seenOn === null ? t('rules.hit.off') : t('rules.hit.offSeen', current.seenOn)),
    };
    return hitWords(words, hit);
}

function hitWords<K extends HitKind>(words: { [P in HitKind]: (current: Hit<P>) => string }, hit: Hit<K>): string {
    return words[hit.kind](hit);
}

const ORIGIN_PHRASES = {
    hand: 'rules.source.hand',
    observed: 'rules.source.observed',
    setup: 'rules.source.setup',
} as const satisfies Record<Origin, string>;

/** Where a rule came from and when; empty when the server holds no date. */
export function sourceText(rule: Pick<Rule, 'origin' | 'createdAt'>, translator: Translator, format: Format): string {
    return rule.createdAt === null ? '' : translator.t(ORIGIN_PHRASES[rule.origin], format.day(rule.createdAt));
}

/** What a contributed source does: it names the category only when it holds something back. */
const STATUS_WORDS: {
    [K in Status]: (row: ContributedRow, categories: readonly CategoryOption[], t: Translator['t']) => string;
} = {
    held_back: (row, categories, t) => t('rules.contributed.heldBack', categoryName(categories, row.category)),
    passed_through: (_row, _categories, t) => t('rules.contributed.passedThrough'),
    off: (_row, _categories, t) => t('rules.contributed.off'),
};

/** What a contributed source does, then why, then the store views it applies to when it is not every one. */
export function contributedText(
    row: ContributedRow,
    categories: readonly CategoryOption[],
    translator: Translator,
): string {
    const { t, list } = translator;
    const status = STATUS_WORDS[row.status](row, categories, t);
    const parts = [
        status,
        row.reason,
        row.stores.length === 0 ? '' : t('rules.contributed.stores', list(row.stores)),
    ];
    return parts.filter((part) => part !== '').join(' ');
}

const SETS_PHRASES = {
    before: { visits: 'rules.uncovered.before.visits', reports: 'rules.uncovered.before.reports' },
    refused: { visits: 'rules.uncovered.refused.visits', reports: 'rules.uncovered.refused.reports' },
} as const satisfies Record<Flag, Record<Basis, string>>;

/** What a host without a rule sets, when, and on how many visits. */
export function uncoveredText(host: UncoveredHost, translator: Translator, format: Format): string {
    const { t, tn, list } = translator;
    const shown = host.names.slice(0, NAMES_SHOWN);
    const rest = host.names.length - shown.length;
    const names = list(rest > 0 ? [...shown, tn('rules.uncovered.more', rest)] : shown);
    return t(SETS_PHRASES[host.flag][host.basis], names, shareText(host.share, translator, format));
}

const REFUSAL_PHRASES = {
    pattern_invalid: 'rules.refused.pattern_invalid',
    target_changed: 'rules.refused.target_changed',
    pattern_taken: 'rules.refused.pattern_taken',
    category_unknown: 'rules.refused.category_unknown',
    label_invalid: 'rules.refused.label_invalid',
    patterns_empty: 'rules.refused.patterns_empty',
    patterns_too_many: 'rules.refused.patterns_too_many',
    pattern_duplicate: 'rules.refused.pattern_duplicate',
    placeholder_title_invalid: 'rules.refused.placeholder_title_invalid',
    provider_invalid: 'rules.refused.provider_invalid',
    unknown_rule: 'rules.refused.unknown_rule',
} as const satisfies Record<RefusalReason, string>;

const PATTERN_PHRASES = {
    empty: 'rules.pattern.empty',
    too_short: 'rules.pattern.too_short',
    too_long: 'rules.pattern.too_long',
    character: 'rules.pattern.character',
    wildcards: 'rules.pattern.wildcards',
    host: 'rules.pattern.host',
    path: 'rules.pattern.path',
    category_code: 'rules.pattern.category_code',
} as const satisfies Record<PatternReason, string>;

/**
 * The words for a refusal: an address another rule has names that rule, an address outside the grammar says what is
 * wrong with it, every other reason has its own sentence.
 */
export function refusalText(refusal: Refusal, translator: Translator): string {
    const { t } = translator;
    if (refusal.reason === 'pattern_taken' && refusal.holder !== null && refusal.pattern !== '') {
        return t('rules.refused.pattern_taken_by', refusal.pattern, refusal.holder.name);
    }
    if (refusal.reason === 'pattern_invalid' && refusal.patternReason !== null) {
        return t(PATTERN_PHRASES[refusal.patternReason]);
    }
    return t(REFUSAL_PHRASES[refusal.reason]);
}

/** The words for what went wrong with a change. */
export function problemText(problem: Problem, translator: Translator, failedKey: string): string {
    const { t } = translator;
    const words: { [K in Problem['kind']]: (current: Problem<K>) => string } = {
        refused: (current) => refusalText(current.refusal, translator),
        failed: (current) => failureWords(current.failure, t, failedKey),
    };
    return problemWords(words, problem);
}

function problemWords<K extends Problem['kind']>(
    words: { [P in Problem['kind']]: (current: Problem<P>) => string },
    problem: Problem<K>,
): string {
    return words[problem.kind](problem);
}

const failureWords = (failure: RequestFailure, t: Translator['t'], key: string): string => failureText(failure, t, t(key));

const TOAST_PHRASES = {
    added: 'rules.done.added',
    saved: 'rules.done.saved',
    savedInline: 'rules.done.savedInline',
    deleted: 'rules.done.deleted',
} as const satisfies Record<ToastKind, string>;

/** What a save or a delete says it came to. */
export function toastText(toast: Toast, translator: Translator): string {
    const { t, list } = translator;
    const words: { [K in ToastKind]: (current: Toast<K>) => string } = {
        added: (current) => t(TOAST_PHRASES.added, current.name, list(current.addresses), current.category),
        saved: (current) => t(TOAST_PHRASES.saved, current.name, list(current.addresses), current.category),
        savedInline: (current) => t(TOAST_PHRASES.savedInline, current.name, list(current.addresses), current.category),
        deleted: (current) => t(TOAST_PHRASES.deleted, current.name),
    };
    return toastWords(words, toast);
}

function toastWords<K extends ToastKind>(words: { [P in ToastKind]: (current: Toast<P>) => string }, toast: Toast<K>): string {
    return words[toast.kind](toast);
}
