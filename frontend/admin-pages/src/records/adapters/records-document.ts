/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The Records page's document: its nine endpoints and its first state. */
import { parsePageDocument, type PageDocument } from '../../shared/page-document.ts';
import type { RecordsData } from '../domain/model.ts';
import { parseRecordsData } from './records-data.ts';

export const RECORDS_ENDPOINTS = [
    'search',
    'find',
    'detail',
    'pdf',
    'delete',
    'exportStart',
    'exportStatus',
    'exportCancel',
    'exportDownload',
] as const;

export type RecordsEndpointName = (typeof RECORDS_ENDPOINTS)[number];

export type RecordsDocument = PageDocument<RecordsEndpointName, RecordsData>;

export const parseRecordsDocument = (value: unknown): RecordsDocument =>
    parsePageDocument(value, { urls: RECORDS_ENDPOINTS, data: parseRecordsData });
