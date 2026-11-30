/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads the `rows` section of the plug-in's data: the blocking rule sources other modules contribute, keyed by source
 * code, in the server's order. A server with no row sends an empty list.
 *
 * Each row stands alone: one of the wrong shape is left out with a fault to log, and the others are shown. A row's
 * read-only reason decides how it may be changed: none (editable), `managed` (another module loads its tags) or
 * `switched_off` (one of its module's switches is off); a reason this page does not know leaves the row out.
 */
import { at, bool, filledText, items, list, optional, record, text } from '@hryvinskyi/admin-setup-wizard';
import type { ContributedRow, RowAccess } from '../domain/contributed-row.ts';
import type { DataFault } from './consent-data.ts';

const nullableText = (fields: Readonly<Record<string, unknown>>, key: string, path: string): string | null =>
    optional(fields, key, path, text) ?? null;

type AccessReader = (fields: Readonly<Record<string, unknown>>, path: string) => RowAccess;

/** How each read-only reason the server sends makes a row's access. */
const ACCESS: ReadonlyMap<string, AccessReader> = new Map<string, AccessReader>([
    ['managed', (fields, path) => ({
        kind: 'managed',
        by: filledText(fields['managedBy'], at(path, 'managedBy')),
        note: nullableText(fields, 'managedNote', path) ?? '',
    })],
    ['switched_off', () => ({ kind: 'switchedOff' })],
]);

function readAccess(fields: Readonly<Record<string, unknown>>, path: string): RowAccess {
    const readOnly = bool(fields['readOnly'], at(path, 'readOnly'));
    const reason = nullableText(fields, 'readOnlyReason', path);
    if (reason === null) {
        if (readOnly) {
            throw new RangeError(`${at(path, 'readOnlyReason')}: a read-only row needs a reason`);
        }
        return { kind: 'editable' };
    }
    const reader = ACCESS.get(reason);
    if (reader === undefined || !readOnly) {
        throw new RangeError(`${at(path, 'readOnlyReason')}: expected managed or switched_off on a read-only row`);
    }
    return reader(fields, path);
}

function readRow(value: unknown, path: string): ContributedRow {
    const fields = record(value, path);
    return {
        source: filledText(fields['source'], at(path, 'source')),
        title: filledText(fields['title'], at(path, 'title')),
        provider: text(fields['provider'], at(path, 'provider')),
        kind: filledText(fields['kind'], at(path, 'kind')),
        addresses: items(fields['addresses'], at(path, 'addresses'), text),
        status: nullableText(fields, 'status', path),
        reason: nullableText(fields, 'reason', path),
        switchSetting: filledText(fields['switchSetting'], at(path, 'switchSetting')),
        onValue: text(fields['onValue'], at(path, 'onValue')),
        offValue: text(fields['offValue'], at(path, 'offValue')),
        offNote: text(fields['offNote'], at(path, 'offNote')),
        categorySetting: filledText(fields['categorySetting'], at(path, 'categorySetting')),
        switchFallback: nullableText(fields, 'switchFallback', path),
        categoryFallback: nullableText(fields, 'categoryFallback', path),
        access: readAccess(fields, path),
    };
}

/** The rows that could be read, in the server's order; each one that could not is reported in `faults`. */
export function readContributedRows(value: unknown, path: string, faults: DataFault[]): readonly ContributedRow[] {
    if (Array.isArray(value) && list(value, path).length === 0) {
        return [];
    }
    const fields = record(value, path);
    const rows: ContributedRow[] = [];
    for (const [source, row] of Object.entries(fields)) {
        try {
            rows.push(readRow(row, at(path, source)));
        } catch (error) {
            faults.push({
                message: `The contributed blocking row ${source} could not be read; the Blocking step goes without it`,
                detail: error,
            });
        }
    }
    return rows;
}
