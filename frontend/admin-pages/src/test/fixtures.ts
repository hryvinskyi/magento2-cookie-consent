/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Overview's data as the server prints and answers it, for tests: the shared contract fixture
 * (`Test/_contract/admin-pages/overview-data.json`, which the server's presenter tests write the same way) and
 * variants of it for every state the page draws — live with nothing to fix, live with things to fix, one store view,
 * not set up, set up and off, just switched on, and the decisions basis. Each call returns a fresh copy.
 */
import { readFileSync } from 'node:fs';
import { sharesOf } from '@hryvinskyi/admin-ui';

const CONTRACT = new URL('../../../../Test/_contract/admin-pages/overview-data.json', import.meta.url);

type Json = null | boolean | number | string | readonly Json[] | { readonly [key: string]: Json };

function isObject(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/** The contract fixture's data: live, every store view, the visits basis, four things to fix. */
export function contractData(): Record<string, unknown> {
    const value: unknown = JSON.parse(readFileSync(CONTRACT, 'utf8'));
    if (!isObject(value) || !isObject(value['data'])) {
        throw new Error('Test/_contract/admin-pages/overview-data.json: expected {"data": {…}}');
    }
    return value['data'];
}

/** A copy of a value with the fields at a path of keys merged in. */
export function merged(value: unknown, path: readonly string[], fields: Readonly<Record<string, unknown>>): Record<string, unknown> {
    if (!isObject(value)) {
        throw new Error(`Cannot merge into ${path.join('.')}: not an object`);
    }
    const [head, ...rest] = path;
    if (head === undefined) {
        return { ...value, ...fields };
    }
    return { ...value, [head]: merged(value[head], rest, fields) };
}

export const EMPTY_SPLIT: Readonly<Record<string, Json>> = Object.freeze({
    total: 0,
    acceptAll: 0,
    custom: 0,
    rejectAll: 0,
    noChoice: 0,
    acceptAllShare: 0,
    customShare: 0,
    rejectAllShare: 0,
    noChoiceShare: 0,
    privacySignal: 0,
    privacySignalShare: 0,
    hasNumbers: false,
});

/** The choices with nothing counted in the period. */
export function emptyChoices(choices: unknown): Record<string, unknown> {
    const base = merged(choices, [], { hasNumbers: false, split: EMPTY_SPLIT, categoryBase: 0, stores: [] });
    const buckets = Array.isArray(base['buckets']) ? base['buckets'] : [];
    return { ...base, buckets: buckets.map((bucket: unknown) => merged(bucket, [], { split: EMPTY_SPLIT })) };
}

/**
 * The same decisions counted against themselves: no "No choice", the shares those of the three choices, and visits
 * counted from a moment or not at all.
 */
export function decisionsChoices(choices: unknown, countingSince: number | null): Record<string, unknown> {
    const asDecisions = (split: unknown): Record<string, unknown> => {
        if (!isObject(split)) {
            throw new Error('A split is an object');
        }
        const parts = [Number(split['acceptAll']), Number(split['custom']), Number(split['rejectAll'])];
        const [acceptAllShare, customShare, rejectAllShare] = sharesOf(parts);
        const total = parts.reduce((sum, part) => sum + part, 0);
        const signal = Number(split['privacySignal']);
        return {
            ...split,
            total,
            noChoice: 0,
            noChoiceShare: 0,
            acceptAllShare,
            customShare,
            rejectAllShare,
            privacySignalShare: total + signal === 0 ? 0 : Math.round((signal * 100) / (total + signal)),
        };
    };
    const base = merged(choices, [], { basis: 'decisions', countingSince });
    const buckets = Array.isArray(base['buckets']) ? base['buckets'] : [];
    const stores = Array.isArray(base['stores']) ? base['stores'] : [];
    return {
        ...base,
        split: asDecisions(base['split']),
        buckets: buckets.map((bucket: unknown) => (isObject(bucket) ? { ...bucket, split: asDecisions(bucket['split']) } : bucket)),
        stores: stores.map((row: unknown) => (isObject(row) ? { ...row, split: asDecisions(row['split']) } : row)),
    };
}

export type StateName = 'healthy' | 'attention' | 'deutsch' | 'none' | 'off' | 'nodata' | 'decisions' | 'decisionsSince';

/** The data of each state the page draws. */
export function stateData(name: StateName): Record<string, unknown> {
    const data = contractData();
    const states: Readonly<Record<StateName, () => Record<string, unknown>>> = {
        attention: () => data,
        healthy: () => ({ ...data, attention: [] }),
        deutsch: () => merged(data, ['choices'], { storeId: 2, stores: [] }),
        none: () => ({
            ...merged(data, ['status'], { live: false, liveStoreViews: 0, switchedOnAt: null, setUp: false, setupFinishedAt: null }),
            attention: [],
            choices: emptyChoices(data['choices']),
        }),
        off: () => ({
            ...merged(data, ['status'], { live: false, liveStoreViews: 0, switchedOnAt: null, setupFinishedAt: 1_794_477_600 }),
            choices: emptyChoices(data['choices']),
        }),
        nodata: () => ({
            ...merged(data, ['status'], { switchedOnAt: 1_794_660_000 }),
            attention: [],
            choices: emptyChoices(data['choices']),
        }),
        decisions: () => ({ ...data, choices: decisionsChoices(data['choices'], null) }),
        decisionsSince: () => ({ ...data, choices: decisionsChoices(data['choices'], 1_794_384_000) }),
    };
    return states[name]();
}

/** The page's part of the island's document around some data. */
export function pageDocument(data: unknown, phrases: Readonly<Record<string, string>>): Record<string, unknown> {
    return {
        phrases,
        urls: {
            choices: 'https://admin.test/admin/cookieconsent/overview/choices/key/0a1b2c/',
            status: 'https://admin.test/admin/cookieconsent/overview/status/key/0a1b2c/',
        },
        timezone: 'Europe/Berlin',
        formKey: 'form-key-fixture',
        data,
    };
}
