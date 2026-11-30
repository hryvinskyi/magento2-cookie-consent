/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads the Records page's data — the first state the page prints and what its endpoints answer — into the page's
 * model. Every field is read; the first wrong one throws a `ContractError` naming its path, so a half-read answer
 * never reaches the screen. Counts and times are whole numbers of zero or more; a code must be one the page knows.
 */
import { at, bool, branded, ContractError, filledText, finite, items, optional, record, text, type Fields } from '@hryvinskyi/admin-ui';
import { isConsentId } from '../domain/consent-id.ts';
import {
    ADDRESS_MODES,
    ASK_AGAIN,
    EXPORT_STATUSES,
    METHODS,
    SOURCES,
    type AddressMode,
    type AskAgain,
    type CategoryState,
    type ConsentId,
    type EraseFacts,
    type ExportState,
    type ExportStatus,
    type Method,
    type NoticeFacts,
    type OpenedRecord,
    type RecordDetail,
    type RecordList,
    type RecordRow,
    type RecordsData,
    type Shown,
    type Source,
    type StoreView,
} from '../domain/model.ts';

const isMethod = (raw: string): raw is Method => METHODS.some((method) => method === raw);
const isSource = (raw: string): raw is Source => SOURCES.some((source) => source === raw);
const isAskAgain = (raw: string): raw is AskAgain => ASK_AGAIN.some((kind) => kind === raw);
const isExportStatus = (raw: string): raw is ExportStatus => EXPORT_STATUSES.some((status) => status === raw);
const isAddressMode = (raw: string): raw is AddressMode => ADDRESS_MODES.some((mode) => mode === raw);

/** A whole number of zero or more. */
function count(value: unknown, path: string): number {
    const number = finite(value, path);
    if (!Number.isInteger(number) || number < 0) {
        throw new ContractError(path, 'a whole number of zero or more');
    }
    return number;
}

/** A whole number of zero or more, or null. */
const countOrNull = (fields: Fields, key: string, path: string): number | null =>
    optional(fields, key, path, count) ?? null;

const method = (value: unknown, path: string): Method => branded(isMethod, value, path, 'a decision method');
const consentId = (value: unknown, path: string): ConsentId => branded(isConsentId, value, path, 'a lower-case UUID v4');

export function parseRow(value: unknown, path: string): RecordRow {
    const fields = record(value, path);
    return {
        consentId: consentId(fields['consentId'], at(path, 'consentId')),
        recordedAt: count(fields['recordedAt'], at(path, 'recordedAt')),
        decidedAt: count(fields['decidedAt'], at(path, 'decidedAt')),
        method: method(fields['method'], at(path, 'method')),
        allowed: items(fields['allowed'], at(path, 'allowed'), text),
        revision: count(fields['revision'], at(path, 'revision')),
        storeId: count(fields['storeId'], at(path, 'storeId')),
        source: branded(isSource, fields['source'], at(path, 'source'), 'a decision source'),
        page: text(fields['page'], at(path, 'page')),
        test: bool(fields['test'], at(path, 'test')),
    };
}

export function parseList(value: unknown, path: string): RecordList {
    const fields = record(value, path);
    return {
        records: items(fields['records'], at(path, 'records'), parseRow),
        next: countOrNull(fields, 'next', path),
        total: count(fields['total'], at(path, 'total')),
        capped: bool(fields['capped'], at(path, 'capped')),
    };
}

function parseCategory(value: unknown, path: string): CategoryState {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        name: text(fields['name'], at(path, 'name')),
        essential: bool(fields['essential'], at(path, 'essential')),
        allowed: bool(fields['allowed'], at(path, 'allowed')),
    };
}

function parseShown(value: unknown, path: string): Shown {
    const fields = record(value, path);
    return {
        hasWording: bool(fields['hasWording'], at(path, 'hasWording')),
        signalNotice: bool(fields['signalNotice'], at(path, 'signalNotice')),
        title: text(fields['title'], at(path, 'title')),
        message: text(fields['message'], at(path, 'message')),
        buttons: items(fields['buttons'], at(path, 'buttons'), text),
        hasDeclaration: bool(fields['hasDeclaration'], at(path, 'hasDeclaration')),
        trackers: count(fields['trackers'], at(path, 'trackers')),
        categories: count(fields['categories'], at(path, 'categories')),
    };
}

export function parseDetail(value: unknown, path: string): RecordDetail {
    const fields = record(value, path);
    return {
        record: parseRow(fields['record'], at(path, 'record')),
        hasSnapshot: bool(fields['hasSnapshot'], at(path, 'hasSnapshot')),
        categories: items(fields['categories'], at(path, 'categories'), parseCategory),
        revisionRaisedAt: countOrNull(fields, 'revisionRaisedAt', path),
        askAgain: branded(isAskAgain, fields['askAgain'], at(path, 'askAgain'), 'a kind of asking again'),
        askAgainAt: countOrNull(fields, 'askAgainAt', path),
        deletedAt: count(fields['deletedAt'], at(path, 'deletedAt')),
        shown: parseShown(fields['shown'], at(path, 'shown')),
        history: items(fields['history'], at(path, 'history'), parseRow),
    };
}

function parseErase(value: unknown, path: string): EraseFacts {
    const fields = record(value, path);
    return { count: count(fields['count'], at(path, 'count')), tooLong: bool(fields['tooLong'], at(path, 'tooLong')) };
}

/** A find's or a detail's answer: `{"detail": …, "erase"?: {…}}`. */
export function parseOpened(value: unknown, path: string): OpenedRecord {
    const fields = record(value, path);
    return {
        detail: parseDetail(fields['detail'], at(path, 'detail')),
        erase: optional(fields, 'erase', path, parseErase) ?? null,
    };
}

export function parseExport(value: unknown, path: string): ExportState {
    const fields = record(value, path);
    return {
        id: count(fields['id'], at(path, 'id')),
        status: branded(isExportStatus, fields['status'], at(path, 'status'), 'an export status'),
        total: count(fields['total'], at(path, 'total')),
        capped: bool(fields['capped'], at(path, 'capped')),
        done: count(fields['done'], at(path, 'done')),
        test: bool(fields['test'], at(path, 'test')),
        fileName: filledText(fields['fileName'], at(path, 'fileName')),
        createdAt: count(fields['createdAt'], at(path, 'createdAt')),
        readyAt: countOrNull(fields, 'readyAt', path),
        expiresAt: countOrNull(fields, 'expiresAt', path),
    };
}

/** An export endpoint's answer: `{"export": …}`. */
export const parseExportAnswer = (value: unknown): ExportState => parseExport(record(value, '$')['export'], at('$', 'export'));

/** The search's answer: `{"page": …}`. */
export const parseSearchAnswer = (value: unknown): RecordList => parseList(record(value, '$')['page'], at('$', 'page'));

/** The delete's answer: `{"deleted": n}`. */
export const parseDeleteAnswer = (value: unknown): number => count(record(value, '$')['deleted'], at('$', 'deleted'));

function parseStore(value: unknown, path: string): StoreView {
    const fields = record(value, path);
    return {
        id: count(fields['id'], at(path, 'id')),
        name: text(fields['name'], at(path, 'name')),
        website: text(fields['website'], at(path, 'website')),
        locale: text(fields['locale'], at(path, 'locale')),
    };
}

/** A mode, or null where the store views differ. */
const modeOrNull = (fields: Fields, key: string, path: string): AddressMode | null =>
    optional(fields, key, path, (raw, where) => branded(isAddressMode, raw, where, 'an address mode')) ?? null;

function parseNotice(value: unknown, path: string): NoticeFacts {
    const fields = record(value, path);
    const address = record(fields['address'], at(path, 'address'));
    const addressPath = at(path, 'address');
    const stores = items(address['stores'], at(addressPath, 'stores'), (entry, where) => {
        const store = record(entry, where);
        return [count(store['id'], at(where, 'id')), modeOrNull(store, 'mode', where)] as const;
    });
    return {
        retentionDays: count(fields['retentionDays'], at(path, 'retentionDays')),
        retentionPeriod: optional(fields, 'retentionPeriod', path, filledText) ?? null,
        address: { all: modeOrNull(address, 'all', addressPath), stores: new Map(stores) },
        userAgent: bool(fields['userAgent'], at(path, 'userAgent')),
    };
}

export function parseRecordsData(value: unknown, path: string): RecordsData {
    const fields = record(value, path);
    const permissions = record(fields['permissions'], at(path, 'permissions'));
    const links = record(fields['links'], at(path, 'links'));
    const pageSize = count(fields['pageSize'], at(path, 'pageSize'));
    if (pageSize === 0) {
        throw new ContractError(at(path, 'pageSize'), 'a page size of 1 or more');
    }
    return {
        stores: items(fields['stores'], at(path, 'stores'), parseStore),
        methods: items(fields['methods'], at(path, 'methods'), method),
        page: parseList(fields['page'], at(path, 'page')),
        pageSize,
        notice: parseNotice(fields['notice'], at(path, 'notice')),
        live: bool(fields['live'], at(path, 'live')),
        permissions: {
            export: bool(permissions['export'], at(at(path, 'permissions'), 'export')),
            delete: bool(permissions['delete'], at(at(path, 'permissions'), 'delete')),
        },
        export: optional(fields, 'export', path, parseExport) ?? null,
        links: { rules: optional(links, 'rules', at(path, 'links'), filledText) ?? null },
    };
}
