/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Records page's model: the consent records as the server lists and describes them, the filters the page offers,
 * what the notice under the list is worded from, and an export of what the filters match.
 *
 * Every value is a fact the server decided — a method, a source, an allowed category, a count. The page words them;
 * it never decides one. Times are unix seconds. The page path of a record and every text of its snapshot are what
 * the store or the visitor's browser wrote, and are only ever printed as text.
 */

declare const consentIdBrand: unique symbol;

/** What the visitor did, as the server records it. */
export const METHODS = ['accept_all', 'custom', 'reject_all', 'gpc', 'withdraw'] as const;
export type Method = (typeof METHODS)[number];

/** Where on the storefront a decision was made, as the visitor's browser said. */
export const SOURCES = ['banner', 'preferences', 'declaration', 'embed', 'signal', 'api', 'unknown'] as const;
export type Source = (typeof SOURCES)[number];

/** The periods the list offers. */
export const PERIODS = ['all', '7d', 'today'] as const;
export type Period = (typeof PERIODS)[number];

/** When the visitor behind a record is asked again; only `at` carries a time. */
export const ASK_AGAIN = ['at', 'next_visit', 'while_signal', 'unknown'] as const;
export type AskAgain = (typeof ASK_AGAIN)[number];

/** Where an export stands: queued and running are still being built. */
export const EXPORT_STATUSES = ['queued', 'running', 'ready', 'cancelled', 'failed'] as const;
export type ExportStatus = (typeof EXPORT_STATUSES)[number];

/** What a record keeps of the visitor's address in a store view. */
export const ADDRESS_MODES = ['anonymised', 'nothing'] as const;
export type AddressMode = (typeof ADDRESS_MODES)[number];

/** A lower-case UUID v4: the id a visitor's browser gave its consent. */
export type ConsentId = string & { readonly [consentIdBrand]: 'ConsentId' };

export interface RecordRow {
    readonly consentId: ConsentId;
    /** When the server recorded it: the list's order and its period. */
    readonly recordedAt: number;
    /** When the visitor's browser says the decision was made. */
    readonly decidedAt: number;
    readonly method: Method;
    /** The names of the granted categories beyond the essential one. */
    readonly allowed: readonly string[];
    readonly revision: number;
    readonly storeId: number;
    readonly source: Source;
    /** The page path the decision was made on; empty when not known. */
    readonly page: string;
    /** Made in test mode: never counted in the statistics. */
    readonly test: boolean;
}

/** One page of the list. */
export interface RecordList {
    readonly records: readonly RecordRow[];
    /** The cursor of the next, older page; null on the last page. */
    readonly next: number | null;
    /** How many records the filters match, exactly up to the count's cap. */
    readonly total: number;
    /** More records match than the total says. */
    readonly capped: boolean;
}

export interface CategoryState {
    readonly code: string;
    /** As the store view showed it. */
    readonly name: string;
    readonly essential: boolean;
    readonly allowed: boolean;
}

/** What the visitor was shown before the decision. */
export interface Shown {
    /** The snapshot holds the banner's wording at all. */
    readonly hasWording: boolean;
    /** The privacy-signal notice was shown instead of a banner. */
    readonly signalNotice: boolean;
    readonly title: string;
    readonly message: string;
    readonly buttons: readonly string[];
    readonly hasDeclaration: boolean;
    readonly trackers: number;
    readonly categories: number;
}

export interface RecordDetail {
    readonly record: RecordRow;
    /** The snapshot the record names still reads back: without it there are no categories. */
    readonly hasSnapshot: boolean;
    readonly categories: readonly CategoryState[];
    readonly revisionRaisedAt: number | null;
    readonly askAgain: AskAgain;
    readonly askAgainAt: number | null;
    /** When the retention purge deletes the record. */
    readonly deletedAt: number;
    readonly shown: Shown;
    /** The history of the record's consent id, oldest first, this record included. */
    readonly history: readonly RecordRow[];
}

/** How many records deleting the id's history would delete now, or that the history is too long to delete here. */
export interface EraseFacts {
    readonly count: number;
    readonly tooLong: boolean;
}

/** A record as the drawer opens it; `erase` only for an admin who may delete histories. */
export interface OpenedRecord {
    readonly detail: RecordDetail;
    readonly erase: EraseFacts | null;
}

export interface ExportState {
    readonly id: number;
    readonly status: ExportStatus;
    /** How many records matched when it started, at most the count's cap. */
    readonly total: number;
    readonly capped: boolean;
    /** How many records the file holds so far. */
    readonly done: number;
    readonly test: boolean;
    readonly fileName: string;
    readonly createdAt: number;
    readonly readyAt: number | null;
    readonly expiresAt: number | null;
}

export interface StoreView {
    readonly id: number;
    readonly name: string;
    readonly website: string;
    readonly locale: string;
}

/** The facts the notice under the list is worded from, as the settings say them now. */
export interface NoticeFacts {
    readonly retentionDays: number;
    /** The offered retention choice's own words for those days ("24 months"); null when none stores them. */
    readonly retentionPeriod: string | null;
    readonly address: {
        /** The mode every store view agrees on; null when they differ. */
        readonly all: AddressMode | null;
        readonly stores: ReadonlyMap<number, AddressMode | null>;
    };
    readonly userAgent: boolean;
}

export interface Permissions {
    readonly export: boolean;
    readonly delete: boolean;
}

export interface RecordsData {
    readonly stores: readonly StoreView[];
    /** The methods in the order the choice filter lists them. */
    readonly methods: readonly Method[];
    /** The newest records, every store view, test-mode records left out. */
    readonly page: RecordList;
    readonly pageSize: number;
    readonly notice: NoticeFacts;
    /** The banner is on in some store view. */
    readonly live: boolean;
    readonly permissions: Permissions;
    /** The admin's latest export that is neither cancelled nor expired. */
    readonly export: ExportState | null;
    readonly links: { readonly rules: string | null };
}

/** What the list is filtered by. */
export interface Filters {
    readonly period: Period;
    /** null for every store view. */
    readonly store: number | null;
    /** null for every method. */
    readonly method: Method | null;
    /** Test-mode records are listed too. */
    readonly test: boolean;
}
