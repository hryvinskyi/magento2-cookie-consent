/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers tab's words for what the server answered and the page decided: the kind of a tracker, where it came
 * from, how long it is kept, how a refusal reads, what the last change came to. Each phrase key is a literal here, so
 * a key the page's document lacks is found by the contract test, not on a person's screen.
 */
import type { RequestFailure, Translator } from '@hryvinskyi/admin-ui';
import { failureText } from '../../../shared/failure.ts';
import type { Format } from '../../../shared/format.ts';
import type { Outcome, OutcomeKind } from '../application/tracker-state.ts';
import { lifetimeOf } from '../domain/lifetime.ts';
import { shownRetention } from '../domain/tracker-listing.ts';
import type { GroupStatus } from '../domain/tracker-listing.ts';
import type { PatternReason, StorageKind, TrackerRefusal, TrackerRow } from '../domain/tracker-model.ts';

export const KIND_PHRASES = {
    cookie: 'declaration.trackers.kind.cookie',
    local_storage: 'declaration.trackers.kind.local_storage',
    session_storage: 'declaration.trackers.kind.session_storage',
    indexed_db: 'declaration.trackers.kind.indexed_db',
    pixel: 'declaration.trackers.kind.pixel',
} as const satisfies Record<StorageKind, string>;

export const STATUS_PHRASES = {
    alwaysOn: 'declaration.trackers.status.alwaysOn',
    offered: 'declaration.trackers.status.offered',
    notOffered: 'declaration.trackers.status.notOffered',
} as const satisfies Record<GroupStatus, string>;

const PATTERN_PHRASES = {
    empty: 'declaration.trackers.pattern.empty',
    too_short: 'declaration.trackers.pattern.too_short',
    too_long: 'declaration.trackers.pattern.too_long',
    character: 'declaration.trackers.pattern.character',
    wildcards: 'declaration.trackers.pattern.wildcards',
    host: 'declaration.trackers.pattern.host',
    path: 'declaration.trackers.pattern.path',
    category_code: 'declaration.trackers.pattern.category_code',
} as const satisfies Record<PatternReason, string>;

/** The words of a refusal: the grammar's own reason for a name outside it, else the reason's. */
export function refusalText(refusal: TrackerRefusal, t: Translator['t']): string {
    return refusal.reason === 'pattern_invalid' && refusal.patternReason !== null
        ? t(PATTERN_PHRASES[refusal.patternReason])
        : t(`declaration.trackers.refused.${refusal.reason}`);
}

/** Where a tracker came from: built in, recognised, or by whom and when it was added. */
export function sourceText(row: TrackerRow, translator: Translator, format: Format): string {
    const { t } = translator;
    if (row.required) {
        return t('declaration.trackers.source.builtIn');
    }
    const words: { readonly [S in TrackerRow['source']]: () => string } = {
        known: () => t('declaration.trackers.source.known'),
        observed: () => t('declaration.trackers.source.observed', format.day(row.createdAt)),
        hand: () => t('declaration.trackers.source.hand'),
    };
    return words[row.source]();
}

/** How long a tracker is kept in the scope: the consent lifetime for the shop's own cookie, else the text shown. */
export function keptForText(row: TrackerRow, scope: number, lifetimeDays: number, translator: Translator): string {
    if (!row.followsLifetime) {
        return shownRetention(row, scope);
    }
    const lifetime = lifetimeOf(lifetimeDays);
    return lifetime.unit === 'months'
        ? translator.tn('declaration.trackers.keptFor.months', lifetime.count)
        : translator.tn('declaration.trackers.keptFor.days', lifetime.count);
}

/** The tone each outcome is shown in. */
export const OUTCOME_TONES = {
    added: 'success',
    saved: 'success',
    removed: 'success',
    raised: 'success',
    writeFailed: 'error',
    raiseFailed: 'error',
} as const satisfies Record<OutcomeKind, 'success' | 'error'>;

const failed = (failure: RequestFailure, t: Translator['t'], key: string): string => failureText(failure, t, t(key));

/** The words of each outcome. */
export function outcomeText(outcome: Outcome, t: Translator['t']): string {
    const words: { [K in OutcomeKind]: (current: Outcome<K>) => string } = {
        added: (current) => t('declaration.trackers.done.added', current.pattern),
        saved: (current) => t('declaration.trackers.done.saved', current.pattern),
        removed: (current) => t('declaration.trackers.done.removed', current.pattern),
        raised: (current) => t('declaration.trackers.done.raised', current.revision),
        writeFailed: (current) => failed(current.failure, t, 'declaration.trackers.failed.write'),
        raiseFailed: (current) => failed(current.failure, t, 'declaration.trackers.failed.raise'),
    };
    return wordsOf(words, outcome);
}

function wordsOf<K extends OutcomeKind>(words: { [P in OutcomeKind]: (current: Outcome<P>) => string }, outcome: Outcome<K>): string {
    return words[outcome.kind](outcome);
}
