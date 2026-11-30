/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Records page's data as the server prints and answers it, for tests: the shared contract fixture
 * (`Test/_contract/admin-pages/records-data.json`, which the server's presenter tests write the same way) — a
 * withdrawn record with its history of three, its detail, a ready export and the notice's facts — and around it a
 * first page of twelve records of every method and source. Each call returns a fresh copy.
 */
import { readFileSync } from 'node:fs';

const CONTRACT = new URL('../../../../../Test/_contract/admin-pages/records-data.json', import.meta.url);

export type Raw = Record<string, unknown>;

function isObject(value: unknown): value is Raw {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/** A part of the contract fixture, as an object. */
export function contractPart(name: 'row' | 'opened' | 'export' | 'notice'): Raw {
    const value: unknown = JSON.parse(readFileSync(CONTRACT, 'utf8'));
    const part = isObject(value) ? value[name] : undefined;
    if (!isObject(part)) {
        throw new Error(`records-data.json: expected an object under "${name}"`);
    }
    return part;
}

/** 14 November 2026, 12:58:12 UTC, the newest record's time. */
export const NEWEST = 1_794_661_092;

/** The id the design's first row carries. */
export const OWN_CHOICE_ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
/** The withdrawn record of the contract fixture, the second row. */
export const WITHDRAWN_ID = '8d41c0f7-52ab-4c3e-9a6d-71e0b3f5c2a8';
/** A privacy-signal record, the fifth row. */
export const SIGNAL_ID = 'e2b7146d-93c8-4a05-a7f2-08d4b61c3e59';
/** A test-mode record, listed only with the test filter on. */
export const TEST_ID = 'c0ffee00-1234-4abc-9def-0123456789ab';

/** A row with its fields as the server writes them. */
export function row(fields: Readonly<Raw>): Raw {
    return {
        consentId: OWN_CHOICE_ID,
        recordedAt: NEWEST,
        decidedAt: NEWEST,
        method: 'accept_all',
        allowed: ['Preferences', 'Statistics', 'Marketing'],
        revision: 4,
        storeId: 1,
        source: 'banner',
        page: '/',
        test: false,
        ...fields,
    };
}

/** An id of the list's tail, valid and distinct for each index. */
const tailId = (index: number): string => `${String(index).padStart(8, '0')}-0000-4000-8000-${String(index).padStart(12, '0')}`;

/** The twelve newest records, one after another, every method and source among them. */
export function firstRows(): Raw[] {
    const withdrawn = contractPart('row');
    return [
        row({ consentId: OWN_CHOICE_ID, method: 'custom', allowed: ['Preferences', 'Statistics'], page: '/bags.html' }),
        { ...withdrawn, recordedAt: NEWEST - 32, decidedAt: NEWEST - 32 },
        row({ consentId: tailId(3), recordedAt: NEWEST - 70, storeId: 2 }),
        row({ consentId: tailId(4), recordedAt: NEWEST - 101, method: 'reject_all', allowed: [], page: '/sale.html' }),
        row({ consentId: SIGNAL_ID, recordedAt: NEWEST - 144, method: 'gpc', allowed: [], storeId: 3, source: 'signal' }),
        row({ consentId: tailId(6), recordedAt: NEWEST - 182, source: 'embed', page: '/journal' }),
        row({ consentId: tailId(7), recordedAt: NEWEST - 225, method: 'custom', allowed: [], storeId: 2, source: 'preferences' }),
        row({ consentId: tailId(8), recordedAt: NEWEST - 253, source: 'api' }),
        row({ consentId: tailId(9), recordedAt: NEWEST - 300, method: 'reject_all', allowed: [], storeId: 2 }),
        row({ consentId: tailId(10), recordedAt: NEWEST - 332, storeId: 3, source: 'unknown', page: '' }),
        row({ consentId: tailId(11), recordedAt: NEWEST - 377, storeId: 9 }),
        row({ consentId: tailId(12), recordedAt: NEWEST - 412, method: 'reject_all', allowed: [] }),
    ];
}

/** A page of the list as the search answers it. */
export function listOf(records: readonly Raw[], next: number | null, total: number, capped = false): Raw {
    return { records, next, total, capped };
}

/** The page's data as the server prints it: all 48,210 records, the first twelve shown. */
export function recordsData(overrides: Readonly<Raw> = {}): Raw {
    return {
        stores: [
            { id: 1, name: 'English', website: 'Main Website', locale: 'en_GB' },
            { id: 2, name: 'Deutsch', website: 'Main Website', locale: 'de_DE' },
            { id: 3, name: 'Trade', website: 'Wholesale', locale: 'en_GB' },
        ],
        methods: ['accept_all', 'custom', 'reject_all', 'gpc', 'withdraw'],
        page: listOf(firstRows(), 801, 48_210),
        pageSize: 12,
        notice: contractPart('notice'),
        live: true,
        permissions: { export: true, delete: true },
        export: null,
        links: { rules: 'https://admin.test/admin/hryvinskyi_setup_wizard/wizard/index/id/cookie_consent/key/0a1b2c/' },
        ...overrides,
    };
}

/** The withdrawn record's answer as the find and detail endpoints give it. */
export const openedWithdrawn = (): Raw => contractPart('opened');

/** The answer for the privacy-signal record: no banner, the notice shown instead, asked again never while it lasts. */
export function openedSignal(): Raw {
    const opened = contractPart('opened');
    const detail = isObject(opened['detail']) ? opened['detail'] : {};
    const signal = row({ consentId: SIGNAL_ID, method: 'gpc', allowed: [], storeId: 3, source: 'signal', recordedAt: NEWEST - 144 });
    return {
        detail: {
            ...detail,
            record: signal,
            askAgain: 'while_signal',
            shown: {
                hasWording: true,
                signalNotice: true,
                title: '',
                message: 'Your browser asked us not to track you, so only necessary cookies are in use.',
                buttons: [],
                hasDeclaration: true,
                trackers: 17,
                categories: 4,
            },
            history: [signal],
        },
        erase: { count: 1, tooLong: false },
    };
}

/** An export as it stands, from the contract's ready one. */
export function exportAt(fields: Readonly<Raw>): Raw {
    return { ...contractPart('export'), ...fields };
}

/** The page's part of the island's document around some data. */
export function recordsDocument(data: unknown, phrases: Readonly<Record<string, string>>): Raw {
    const url = (action: string): string => `https://admin.test/admin/cookieconsent/records/${action}/key/0a1b2c/`;
    return {
        phrases,
        urls: {
            search: url('search'),
            find: url('find'),
            detail: url('detail'),
            pdf: url('pdf'),
            delete: url('delete'),
            exportStart: url('exportStart'),
            exportStatus: url('exportStatus'),
            exportCancel: url('exportCancel'),
            exportDownload: url('exportDownload'),
        },
        timezone: 'Europe/Berlin',
        formKey: 'form-key-fixture',
        data,
    };
}
