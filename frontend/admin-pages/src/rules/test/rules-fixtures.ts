/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking rules page's data as the server prints and answers it, for tests: the shared contract fixture
 * (`Test/_contract/admin-pages/rules-data.json`: five rules of every kind and basis, a stale one, an off one, an inline
 * script rule, three contributed rows — one of them managed by another module — two hosts without a rule, the four
 * shipped categories) and the answers of the endpoints built from it. Each call returns a fresh copy.
 */
import { readFileSync } from 'node:fs';
import { parseListing, parseRulesData, parseWriteAnswer } from '../adapters/rules-data.ts';
import type { Listing, RulesData, WriteAnswer } from '../domain/model.ts';

const CONTRACT = new URL('../../../../../Test/_contract/admin-pages/rules-data.json', import.meta.url);

export type JsonObject = Record<string, unknown>;

const isObject = (value: unknown): value is JsonObject => typeof value === 'object' && value !== null && !Array.isArray(value);

/** The contract fixture's data, as printed. */
export function contractData(): JsonObject {
    const value: unknown = JSON.parse(readFileSync(CONTRACT, 'utf8'));
    if (!isObject(value) || !isObject(value['data'])) {
        throw new Error('Test/_contract/admin-pages/rules-data.json: expected {"data": {…}}');
    }
    return value['data'];
}

/** One part of the data, as raw rows. */
export function rawRows(part: 'rules' | 'contributed' | 'uncovered' | 'categories'): JsonObject[] {
    const rows = contractData()[part];
    if (!Array.isArray(rows)) {
        throw new Error(`The fixture has ${part}`);
    }
    return rows.filter(isObject);
}

/** The raw data with parts replaced. */
export const dataWith = (fields: JsonObject): JsonObject => ({ ...contractData(), ...fields });

/** The raw data of a page that holds only these rules. */
export const dataOf = (rules: readonly JsonObject[], fields: JsonObject = {}): JsonObject => dataWith({ rules, ...fields });

/** A raw rule with fields changed. */
export const ruleWith = (id: number, fields: JsonObject): JsonObject => {
    const rule = rawRows('rules').find((candidate) => candidate['id'] === id);
    if (rule === undefined) {
        throw new Error(`The fixture has no rule ${id}`);
    }
    return { ...rule, ...fields };
};

/** The raw rules with one changed. */
export const rulesWith = (id: number, fields: JsonObject): JsonObject[] =>
    rawRows('rules').map((rule) => (rule['id'] === id ? { ...rule, ...fields } : rule));

/** The raw rules without one. */
export const rulesWithout = (id: number): JsonObject[] => rawRows('rules').filter((rule) => rule['id'] !== id);

export const parsedData = (raw: unknown = contractData()): RulesData => parseRulesData(raw, '$.data');

/** A listing answer of this raw data. */
export const listing = (raw: JsonObject = contractData()): Listing => parseListing(raw, '$');

/** A write answer of this raw data, with the rule written and the refusal. */
export function written(
    raw: JsonObject,
    fields: { readonly id?: number | null; readonly refused?: JsonObject | null } = {},
): WriteAnswer {
    return parseWriteAnswer({ ...raw, id: fields.id ?? null, refused: fields.refused ?? null }, '$');
}

/** A refusal as the server answers it. */
export const refusal = (reason: string, fields: JsonObject = {}): JsonObject => ({
    reason,
    pattern: '',
    patternReason: null,
    holder: null,
    ...fields,
});

/** The page's document as printed, around raw data and phrases. */
export const pageDocument = (data: unknown, phrases: Readonly<Record<string, string>>): JsonObject => ({
    phrases,
    urls: {
        list: 'https://admin.test/cookieconsent/rules/list/key/k/',
        save: 'https://admin.test/cookieconsent/rules/save/key/k/',
        toggle: 'https://admin.test/cookieconsent/rules/toggle/key/k/',
        category: 'https://admin.test/cookieconsent/rules/category/key/k/',
        delete: 'https://admin.test/cookieconsent/rules/delete/key/k/',
    },
    timezone: 'Europe/Berlin',
    formKey: 'form-key',
    data,
});
