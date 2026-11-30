/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The phrase key and the glyph of every code the Records page words: each method, source, period, kind of asking
 * again and address mode has exactly one, so a code added on the server and not here fails the type check rather than
 * showing nothing. No choice is drawn as good or bad: every method has its own glyph and the same badge.
 */
import type { AddressMode, AskAgain, Method, Period, Source } from '../domain/model.ts';
import type { WhenKind } from '../domain/records-view.ts';

export const METHOD_PHRASES = {
    accept_all: 'records.method.accept_all',
    custom: 'records.method.custom',
    reject_all: 'records.method.reject_all',
    gpc: 'records.method.gpc',
    withdraw: 'records.method.withdraw',
} as const satisfies Record<Method, string>;

export const METHOD_ICONS = {
    accept_all: 'done_all',
    custom: 'tune',
    reject_all: 'block',
    gpc: 'visibility_off',
    withdraw: 'arrow_back',
} as const satisfies Record<Method, string>;

export const SOURCE_PHRASES = {
    banner: 'records.source.banner',
    preferences: 'records.source.preferences',
    declaration: 'records.source.declaration',
    embed: 'records.source.embed',
    signal: 'records.source.signal',
    api: 'records.source.api',
    unknown: 'records.source.unknown',
} as const satisfies Record<Source, string>;

/** Where a decision was made, with the page it was made on (`%1`). */
export const WHERE_PHRASES = {
    banner: 'records.where.banner',
    preferences: 'records.where.preferences',
    declaration: 'records.where.declaration',
    embed: 'records.where.embed',
    signal: 'records.where.signal',
    api: 'records.where.api',
    unknown: 'records.where.unknown',
} as const satisfies Record<Source, string>;

/** Where a decision was made, on a page not known. */
export const WHERE_NO_PAGE_PHRASES = {
    banner: 'records.whereNoPage.banner',
    preferences: 'records.whereNoPage.preferences',
    declaration: 'records.whereNoPage.declaration',
    embed: 'records.whereNoPage.embed',
    signal: 'records.whereNoPage.signal',
    api: 'records.whereNoPage.api',
    unknown: 'records.whereNoPage.unknown',
} as const satisfies Record<Source, string>;

export const PERIOD_PHRASES = {
    all: 'records.filter.period.all',
    '7d': 'records.filter.period.7d',
    today: 'records.filter.period.today',
} as const satisfies Record<Period, string>;

export const WHEN_PHRASES = {
    chosen: 'records.when.chosen',
    applied: 'records.when.applied',
    withdrawn: 'records.when.withdrawn',
} as const satisfies Record<WhenKind, string>;

/** When the visitor is asked again; `records.askAgain.at` takes the day (`%1`). */
export const ASK_AGAIN_PHRASES = {
    at: 'records.askAgain.at',
    next_visit: 'records.askAgain.next_visit',
    while_signal: 'records.askAgain.while_signal',
    unknown: 'records.askAgain.unknown',
} as const satisfies Record<AskAgain, string>;

/** What the notice says a record keeps of the visitor's address. */
export const ADDRESS_PHRASES = {
    anonymised: 'records.notice.address.anonymised',
    nothing: 'records.notice.address.nothing',
    depends: 'records.notice.address.depends',
} as const satisfies Record<AddressMode | 'depends', string>;
