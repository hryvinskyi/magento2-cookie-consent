/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page's data as the server prints and answers it, for tests: the shared contract fixture
 * (`Test/_contract/admin-pages/observed-data.json`, which the server's presenter tests write the same way) — a
 * waiting name of a known tracker seen before consent, a declared name an advising run added, a declaration that
 * held the host back, one the tracker rules refused, the collection and the counts — and around it the seven waiting
 * names of the inbox, four of them set without consent, and the decided ones of the other two tabs. Each call
 * returns a fresh copy.
 */
import { readFileSync } from 'node:fs';

const CONTRACT = new URL('../../../../../Test/_contract/admin-pages/observed-data.json', import.meta.url);

export type Raw = Record<string, unknown>;

type Part = 'row' | 'declaredRow' | 'outcome' | 'refusedOutcome' | 'collection' | 'counts';

function isObject(value: unknown): value is Raw {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/** A part of the contract fixture, as an object. */
export function contractPart(name: Part): Raw {
    const value: unknown = JSON.parse(readFileSync(CONTRACT, 'utf8'));
    const part = isObject(value) ? value[name] : undefined;
    if (!isObject(part)) {
        throw new Error(`observed-data.json: expected an object under "${name}"`);
    }
    return part;
}

/** 15 November 2026, 10:00 UTC: the contract row's last day is today. */
export const NOW = 1_794_736_800;

/** The contract's waiting name: a known tracker, set before a choice by a script from another host. */
export const KNOWN_ID = 11;
/** A second name of the same tracker. */
export const SESSION_ID = 12;
/** A name set although the visitor refused, by a social script; recognised. */
export const REFUSED_ID = 13;
/** A name the shop's own pages set before a choice; not recognised. */
export const OWN_ID = 14;
/** A name set only after consent, by the shop's own pages. */
export const ALLOWED_ID = 15;
/** A pixel no sighting said the consent state of. */
export const PIXEL_ID = 16;
/** A session name set after consent. */
export const VARIANT_ID = 17;

/** A waiting row with its fields as the server writes them. */
export function row(fields: Readonly<Raw>): Raw {
    return {
        id: 99,
        name: 'name',
        kind: 'cookie',
        status: 'waiting',
        firstSeen: '2026-11-09',
        lastSeen: '2026-11-15',
        host: '',
        flag: 'allowed',
        sightings: 10,
        share: 0.01,
        basis: 'visits',
        pages: [],
        storeIds: [1],
        suggestion: null,
        decidedAt: null,
        decidedBy: '',
        tracker: null,
        ...fields,
    };
}

const suggestion = (fields: Readonly<Raw>): Raw => ({
    category: 'statistics',
    pattern: '',
    provider: '',
    providerUrl: '',
    purpose: '',
    retention: '',
    ...fields,
});

/** The seven waiting names, those set without consent first, then the most widely seen. */
export function waitingRows(basis: 'visits' | 'reports' = 'visits'): Raw[] {
    const known = contractPart('row');
    return [
        { ...known, basis },
        row({
            id: SESSION_ID,
            name: '_exa_session',
            host: 'static.analytics.example',
            flag: 'before',
            sightings: 3204,
            share: 0.2075,
            basis,
            pages: [{ path: '/', sightings: 1100 }],
            storeIds: [1, 2],
            suggestion: suggestion({
                pattern: '_exa_session',
                provider: 'Example Analytics',
                purpose: 'Holds one visit together.',
                retention: '30 minutes',
            }),
        }),
        row({
            id: REFUSED_ID,
            name: '_exc_visitor',
            firstSeen: '2025-12-30',
            host: 'px.social.example',
            flag: 'refused',
            sightings: 980,
            share: 0.0635,
            basis,
            storeIds: [2],
            suggestion: suggestion({ category: 'marketing', pattern: '_exc_*', provider: '', purpose: 'Measures adverts.' }),
        }),
        row({
            id: OWN_ID,
            name: 'promo_seen',
            host: '',
            flag: 'before',
            sightings: 410,
            share: 0.0266,
            basis,
            storeIds: [],
        }),
        row({ id: ALLOWED_ID, name: 'cart_hint', kind: 'local_storage', sightings: 7400, share: 0.48, basis }),
        row({
            id: PIXEL_ID,
            name: 'px_ads',
            kind: 'pixel',
            host: 'pixel.ads.example',
            flag: 'unknown',
            sightings: 120,
            share: 0.0078,
            basis,
            suggestion: suggestion({ category: 'marketing', pattern: 'px_ads', provider: 'Example Ads' }),
        }),
        row({ id: VARIANT_ID, name: 'ab_variant', kind: 'session_storage', sightings: 60, share: 0.0039, basis }),
    ];
}

/** A page of a tab as the list answers it. */
export function listingOf(rows: readonly Raw[], total = rows.length, more = false): Raw {
    return { rows, total, more };
}

export function counts(fields: Readonly<Raw> = {}): Raw {
    return { ...contractPart('counts'), ...fields };
}

/** The list's answer. */
export function listAnswer(rows: readonly Raw[], countFields: Readonly<Raw> = {}, total = rows.length, more = false): Raw {
    return { listing: listingOf(rows, total, more), counts: counts(countFields) };
}

/** The names added to the declaration: the contract's added automatically, and one a person added. */
export function declaredRows(): Raw[] {
    return [
        contractPart('declaredRow'),
        row({
            id: 22,
            name: 'store_lang',
            status: 'declared',
            host: '',
            flag: 'allowed',
            decidedAt: 1_794_316_800,
            decidedBy: 'jane',
            tracker: { id: 8, pattern: 'store_lang', category: 'preferences', provider: '', automatic: false },
        }),
    ];
}

/** The names ignored: one by a person, one by nobody named. */
export function ignoredRows(): Raw[] {
    return [
        row({ id: 31, name: 'debug_flag', status: 'ignored', decidedAt: 1_794_316_800, decidedBy: 'jane' }),
        row({ id: 32, name: 'old_test', status: 'ignored', host: 'cdn.example', decidedAt: 1_794_316_800 }),
    ];
}

/** What else a test words differently in text help: a paused action's link, and words of its own. */
export interface TextHelpVariant {
    readonly link?: { readonly label: string; readonly url: string } | null;
    readonly words?: Readonly<Record<string, string>>;
}

/** Text help as the server prints it, its suggest action in the state given. */
export function textHelp(state: 'available' | 'paused' | 'not_configured', reason = '', setUp = true, variant: TextHelpVariant = {}): Raw {
    return {
        present: true,
        presentation: {
            suggestLabel: 'Suggest with the helper',
            suggestAgainLabel: 'Suggest another',
            busyLabel: 'Suggesting…',
            attribution: 'Suggested by the helper',
            attributionNote: 'Check the text before you add it.',
            discardLabel: 'Discard',
            notSetUpText: 'Set up the helper to suggest purposes.',
            ...variant.words,
        },
        setUp: setUp ? { label: 'Set up the helper', url: 'https://admin.test/admin/helper/setup/' } : null,
        availability: { suggest: { state, reason, link: variant.link ?? null } },
    };
}

export const CATEGORIES: readonly Raw[] = [
    { code: 'necessary', name: 'Necessary', essential: true },
    { code: 'preferences', name: 'Preferences', essential: false },
    { code: 'statistics', name: 'Statistics', essential: false },
    { code: 'marketing', name: 'Marketing', essential: false },
];

export const SETTINGS_URL = 'https://admin.test/admin/admin/system_config/edit/section/hryvinskyi_cookie_consent/';
export const DECLARATION_URL = 'https://admin.test/admin/hryvinskyi_cookieconsent/declaration/index/key/0a1b2c/';

/** The page's data as the server prints it: the seven waiting names, collection on for one visit in ten. */
export function observedData(overrides: Readonly<Raw> = {}, basis: 'visits' | 'reports' = 'visits'): Raw {
    return {
        tab: 'waiting',
        flagged: false,
        listing: listingOf(waitingRows(basis)),
        counts: counts(),
        categories: CATEGORIES,
        collection: contractPart('collection'),
        stores: [{ id: 1, name: 'English' }, { id: 2, name: 'Deutsch' }],
        textHelp: textHelp('available'),
        permissions: { startCollecting: true, raise: true },
        links: { settings: SETTINGS_URL, declaration: DECLARATION_URL },
        revision: 4,
        pageSize: 50,
        ...overrides,
    };
}

/** An outcome as a declaration answers it, from the contract's declared one. */
export function outcome(fields: Readonly<Raw>): Raw {
    return { ...contractPart('outcome'), ...fields };
}

/** An outcome the rules refused, from the contract's refused one. */
export function refused(fields: Readonly<Raw>): Raw {
    return { ...contractPart('refusedOutcome'), ...fields };
}

/** The page's part of the island's document around some data. */
export function observedDocument(data: unknown, phrases: Readonly<Record<string, string>>): Raw {
    const url = (action: string): string => `https://admin.test/admin/hryvinskyi_cookieconsent/observed/${action}/key/0a1b2c/`;
    return {
        phrases,
        urls: {
            list: url('list'),
            declare: url('declare'),
            declareMany: url('declareMany'),
            ignore: url('ignore'),
            restore: url('restore'),
            undo: url('undo'),
            review: url('review'),
            startCollecting: url('startCollecting'),
            suggest: 'https://admin.test/admin/hryvinskyi_cookieconsent/texthelp/suggest/key/0a1b2c/',
            raise: 'https://admin.test/admin/hryvinskyi_cookieconsent/revision/raise/key/0a1b2c/',
        },
        timezone: 'Europe/Berlin',
        formKey: 'form-key-fixture',
        data,
    };
}
