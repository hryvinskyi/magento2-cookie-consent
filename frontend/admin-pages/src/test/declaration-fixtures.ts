/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration's data as the server prints and answers it, for tests: the shared contract fixture
 * (`Test/_contract/admin-pages/declaration-data.json`, the four categories the module ships, in the default texts),
 * a German store view's listing of them, a merchant's own category, and the answers of the endpoints built from them.
 * Each call returns a fresh copy.
 */
import { readFileSync } from 'node:fs';
import { parseDeclarationData, parseListing, parseWriteAnswer } from '../declaration/adapters/declaration-data.ts';
import type { DeclarationData, Listing, WriteAnswer } from '../declaration/domain/model.ts';

const CONTRACT = new URL('../../../../Test/_contract/admin-pages/declaration-data.json', import.meta.url);

type JsonObject = Record<string, unknown>;

const isObject = (value: unknown): value is JsonObject => typeof value === 'object' && value !== null && !Array.isArray(value);

/** The contract fixture's data, as printed. */
export function contractData(): JsonObject {
    const value: unknown = JSON.parse(readFileSync(CONTRACT, 'utf8'));
    if (!isObject(value) || !isObject(value['data'])) {
        throw new Error('Test/_contract/admin-pages/declaration-data.json: expected {"data": {…}}');
    }
    return value['data'];
}

/** The printed categories, as raw rows. */
export function rawRows(): JsonObject[] {
    const rows = contractData()['categories'];
    if (!Array.isArray(rows)) {
        throw new Error('The fixture has categories');
    }
    return rows.filter(isObject);
}

/** A merchant's own category, offered, last, with the trackers given. */
export function ownRow(code: string, name: string, trackers = 0, rules = 0): JsonObject {
    return {
        code,
        essential: false,
        offered: true,
        sortOrder: 40,
        namePhrase: '',
        descriptionPhrase: '',
        defaultText: { name, description: `${name} description.` },
        storeText: null,
        ownText: true,
        fallback: { name: '', description: '' },
        trackers,
        rules,
    };
}

/** The German store view's rows: its own text for statistics, the phrases translated for the others but marketing. */
export function germanRows(): JsonObject[] {
    const german: Readonly<Record<string, JsonObject>> = {
        necessary: { fallback: { name: 'Notwendig', description: 'Für den Betrieb des Shops erforderlich.' } },
        preferences: { fallback: { name: 'Präferenzen', description: 'Merken sich Ihre Auswahl.' } },
        statistics: {
            storeText: { name: 'Statistik', description: 'Helfen uns zu verstehen, wie der Shop genutzt wird.' },
            fallback: { name: 'Statistics', description: 'Help us understand how the shop is used, so we can improve it.' },
        },
        marketing: {
            ownText: false,
            fallback: { name: 'Marketing', description: 'Used to show you relevant offers here and on other sites.' },
        },
    };
    return rawRows().map((row) => ({ ...row, ...(german[String(row['code'])] ?? {}) }));
}

/** The raw data with other rows. */
export const dataWith = (rows: readonly JsonObject[], fields: JsonObject = {}): JsonObject =>
    ({ ...contractData(), categories: rows, ...fields });

export const parsedData = (raw: unknown = contractData()): DeclarationData => parseDeclarationData(raw, '$.data');

/** A listing answer of these rows under a revision. */
export function listing(rows: readonly JsonObject[], revision = 4): Listing {
    return parseListing({ categories: rows, revision: { current: revision, since: '2026-11-02T08:15:00Z' } }, '$');
}

/** A write answer of these rows. */
export function written(
    rows: readonly JsonObject[],
    fields: { readonly revision?: number; readonly code?: string | null; readonly refused?: JsonObject | null } = {},
): WriteAnswer {
    return parseWriteAnswer({
        categories: rows,
        revision: { current: fields.revision ?? 4, since: '2026-11-02T08:15:00Z' },
        code: fields.code ?? null,
        refused: fields.refused ?? null,
    }, '$');
}

/** The rows with one changed. */
export const withRow = (rows: readonly JsonObject[], code: string, fields: JsonObject): JsonObject[] =>
    rows.map((row) => (row['code'] === code ? { ...row, ...fields } : row));

/** The rows in the order of the codes given. */
export const ordered = (rows: readonly JsonObject[], codes: readonly string[]): JsonObject[] =>
    codes.map((code) => rows.find((row) => row['code'] === code)).filter(isObject);

/** The page's document as printed, around raw data and phrases. */
export const pageDocument = (data: unknown, phrases: Readonly<Record<string, string>>): JsonObject => ({
    phrases,
    urls: {
        categories: 'https://admin.test/cookieconsent/declaration/categories/key/k/',
        add: 'https://admin.test/cookieconsent/category/add/key/k/',
        texts: 'https://admin.test/cookieconsent/category/texts/key/k/',
        offered: 'https://admin.test/cookieconsent/category/offered/key/k/',
        reorder: 'https://admin.test/cookieconsent/category/reorder/key/k/',
        delete: 'https://admin.test/cookieconsent/category/delete/key/k/',
        raise: 'https://admin.test/cookieconsent/revision/raise/key/k/',
    },
    timezone: 'Europe/Berlin',
    formKey: 'form-key',
    data,
});
