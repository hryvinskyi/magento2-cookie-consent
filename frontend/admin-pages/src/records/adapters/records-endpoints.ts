/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Records page's requests, as the page needs them, and their adapter over the page's JSON client: each with a
 * deadline and the caller's signal, its answer parsed before anyone sees it.
 *
 * - `search`: `?period=&store=&method=&test=0|1&before=` → one page of records;
 * - `find`, `detail`: `?id=` → the record as the drawer opens it;
 * - `erase`: POST `{"id"}` → how many records of the id's history were deleted;
 * - `startExport`: POST the filters → the admin's export; `exportStatus` (`?export=`), `cancelExport` (POST
 *   `{"export"}`) → the export as it stands.
 *
 * The two downloads are links the browser follows, built from the server's addresses with the record's or the
 * export's id added: `pdfUrl`, `downloadUrl`.
 *
 * Nothing is retried here: a read that failed is tried again by the person, and a write is never repeated by itself.
 */
import type { JsonClient } from '@hryvinskyi/admin-ui';
import { READ_DEADLINE_MS } from '../../shared/page-client.ts';
import type { ConsentId, ExportState, Filters, OpenedRecord, RecordList } from '../domain/model.ts';
import { parseDeleteAnswer, parseExportAnswer, parseOpened, parseSearchAnswer } from './records-data.ts';
import type { RecordsEndpointName } from './records-document.ts';

/** How long a write may take: deleting a long history runs in batches. */
export const WRITE_DEADLINE_MS = 30_000;

export interface RecordsEndpoints {
    search(filters: Filters, before: number | null, signal: AbortSignal): Promise<RecordList>;
    find(id: ConsentId, signal: AbortSignal): Promise<OpenedRecord>;
    detail(id: ConsentId, signal: AbortSignal): Promise<OpenedRecord>;
    erase(id: ConsentId, signal: AbortSignal): Promise<number>;
    startExport(filters: Filters, signal: AbortSignal): Promise<ExportState>;
    exportStatus(exportId: number, signal: AbortSignal): Promise<ExportState>;
    cancelExport(exportId: number, signal: AbortSignal): Promise<ExportState>;
}

/** The addresses the page's two downloads open. */
export interface RecordsAddresses {
    pdfUrl(id: ConsentId): string;
    downloadUrl(exportId: number): string;
}

/** The filters as the endpoints read them. */
export function filterParams(filters: Filters): Readonly<Record<string, string>> {
    return {
        period: filters.period,
        store: filters.store === null ? '' : String(filters.store),
        method: filters.method ?? '',
        test: filters.test ? '1' : '0',
    };
}

export function httpRecordsEndpoints(client: JsonClient, url: (name: RecordsEndpointName) => string): RecordsEndpoints {
    const read = (name: RecordsEndpointName, query: Readonly<Record<string, string>>, signal: AbortSignal): Promise<unknown> =>
        client.get(url(name), { signal, timeoutMs: READ_DEADLINE_MS, query });
    const write = (name: RecordsEndpointName, body: unknown, signal: AbortSignal): Promise<unknown> =>
        client.post(url(name), body, { signal, timeoutMs: WRITE_DEADLINE_MS });

    return Object.freeze({
        async search(filters: Filters, before: number | null, signal: AbortSignal): Promise<RecordList> {
            const query = { ...filterParams(filters), before: before === null ? '' : String(before) };
            return parseSearchAnswer(await read('search', query, signal));
        },
        async find(id: ConsentId, signal: AbortSignal): Promise<OpenedRecord> {
            return parseOpened(await read('find', { id }, signal), '$');
        },
        async detail(id: ConsentId, signal: AbortSignal): Promise<OpenedRecord> {
            return parseOpened(await read('detail', { id }, signal), '$');
        },
        async erase(id: ConsentId, signal: AbortSignal): Promise<number> {
            return parseDeleteAnswer(await write('delete', { id }, signal));
        },
        async startExport(filters: Filters, signal: AbortSignal): Promise<ExportState> {
            return parseExportAnswer(await write('exportStart', filterParams(filters), signal));
        },
        async exportStatus(exportId: number, signal: AbortSignal): Promise<ExportState> {
            return parseExportAnswer(await read('exportStatus', { export: String(exportId) }, signal));
        },
        async cancelExport(exportId: number, signal: AbortSignal): Promise<ExportState> {
            return parseExportAnswer(await write('exportCancel', { export: exportId }, signal));
        },
    });
}

/** An address with one query parameter set, the server's own parameters and secret key kept. */
function withParam(address: string, base: string, name: string, value: string): string {
    const target = new URL(address, base);
    target.searchParams.set(name, value);
    return target.href;
}

/** @param base what an address resolves against: the page's own address */
export function recordsAddresses(url: (name: RecordsEndpointName) => string, base: string): RecordsAddresses {
    return Object.freeze({
        pdfUrl: (id: ConsentId): string => withParam(url('pdf'), base, 'id', id),
        downloadUrl: (exportId: number): string => withParam(url('exportDownload'), base, 'export', String(exportId)),
    });
}
