/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The sentences several parts of the Records page share, composed from the page's phrases: what a record allowed,
 * where it was made, which store view it belongs to, how long records are kept, and a record's time with the offset
 * of the clock it is read on.
 */
import type { Translator } from '@hryvinskyi/admin-ui';
import type { RecordTime } from '../adapters/record-time.ts';
import type { Method, NoticeFacts, RecordRow, StoreView } from '../domain/model.ts';
import { allowedOf, utcOffset, whenKindOf, type Allowed } from '../domain/records-view.ts';
import { WHEN_PHRASES, WHERE_NO_PAGE_PHRASES, WHERE_PHRASES } from './wording.ts';

const ALLOWED_WORDS = {
    everything: (_allowed, translator) => translator.t('records.allowed.everything'),
    necessary: (_allowed, translator) => translator.t('records.allowed.necessaryOnly'),
    names: (allowed, translator) => translator.list(allowed.kind === 'names' ? allowed.names : []),
} as const satisfies Record<Allowed['kind'], (allowed: Allowed, translator: Translator) => string>;

/** "Everything", "Necessary only", or the names of the categories allowed. */
export function allowedText(row: RecordRow, translator: Translator): string {
    const allowed = allowedOf(row);
    return ALLOWED_WORDS[allowed.kind](allowed, translator);
}

/** Where on the storefront the decision was made: "In the banner on /bags.html". */
export function whereText(row: RecordRow, t: Translator['t']): string {
    return row.page === '' ? t(WHERE_NO_PAGE_PHRASES[row.source]) : t(WHERE_PHRASES[row.source], row.page);
}

/** The store view's name, or its id when it no longer exists. */
export function storeName(storeId: number, stores: ReadonlyMap<number, StoreView>, t: Translator['t']): string {
    return stores.get(storeId)?.name ?? t('records.store.unknown', storeId);
}

/** How long a record is kept: the offered choice's own words, else a number of days. */
export function retentionText(notice: NoticeFacts, translator: Translator): string {
    return notice.retentionPeriod ?? translator.tn('records.retention.days', notice.retentionDays);
}

/** A moment with its clock: "14 November 2026, 13:58:12 (UTC+1)". */
export function timeWithOffset(at: number, time: RecordTime, t: Translator['t']): string {
    return t('records.time.withOffset', time.long(at), t('records.time.offset', utcOffset(time.offsetMinutes(at))));
}

/** How the drawer introduces a decision's time: "Chosen on …", "Applied on …", "Withdrawn on …". */
export function whenText(method: Method, at: number, time: RecordTime, t: Translator['t']): string {
    return t(WHEN_PHRASES[whenKindOf(method)], timeWithOffset(at, time, t));
}
