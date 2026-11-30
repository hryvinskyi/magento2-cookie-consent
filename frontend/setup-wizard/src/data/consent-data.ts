/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The data the server sends the consent wizard's plug-in (`"v": 1`), read section by section:
 *
 * - `locales`: the locale and its language for each scope id;
 * - `limits`: the longest category name and description, the grammar of a category code, and per text setting the
 *   kind of text it holds and its longest length;
 * - `textHelp`: whether the shop offers help with texts, how it words itself, whether its translate action can be
 *   used now, and where it is asked;
 * - `rows`: the blocking rule sources other modules contribute, as the Blocking step shows them
 *   (`contributed-rows.ts`);
 * - `preview`: what the banner preview is drawn from (`preview-data.ts`); null without it, and the steps then show
 *   no preview;
 * - `links`: the addresses of the pages the wizard links to once saved (`check-data.ts`); none without it;
 * - `check`: test mode, each store view's test address and the store view each scope stands for, for the Check step
 *   (`check-data.ts`); without it test mode reads as off and nothing can be checked.
 *
 * Each section stands alone: a missing one, or one of the wrong shape, yields its empty value and a fault to log, so
 * a step works without the part it lacks rather than not at all. Nothing here casts: every value goes through the
 * SDK's readers.
 */
import {
    at,
    bool,
    createFormatPattern,
    filledText,
    finite,
    isRecord,
    isScopeId,
    isSettingKey,
    keyed,
    optional,
    record,
    text,
    type FormatPattern,
    type ScopeId,
    type SettingKey,
} from '@hryvinskyi/admin-setup-wizard';
import type { ContributedRow } from '../domain/contributed-row.ts';
import { NO_CHECK_DATA, NO_LINKS, readCheckData, readLinks, type AdminLinks, type CheckData } from './check-data.ts';
import { readContributedRows } from './contributed-rows.ts';
import { readPreview, type PreviewData } from './preview-data.ts';

export const DATA_VERSION = 1;

export interface ScopeLocale {
    /** The locale code (`de_DE`). */
    readonly locale: string;
    /** The locale's language, worded by the server (`German`). */
    readonly language: string;
}

export interface TextLimit {
    /** What the text is, as the text help names it (`banner_title`, `button_label` …). */
    readonly kind: string;
    readonly maxLength: number;
}

export interface Limits {
    readonly categoryName: number | null;
    readonly categoryDescription: number | null;
    /** The grammar the server checks a category code against; null when it sent none. */
    readonly code: FormatPattern | null;
    /** By setting key, in the server's order. */
    readonly texts: ReadonlyMap<SettingKey, TextLimit>;
}

export interface TextHelpPresentation {
    readonly translateLabel: string;
    readonly busyLabel: string;
    /** "%1 of %2". */
    readonly progressLabel: string;
    readonly attribution: string;
    readonly attributionNote: string;
    readonly notSetUpText: string;
    readonly setUpLabel: string;
}

export type TextHelpState = 'available' | 'not_configured' | 'paused';

const TEXT_HELP_STATES: readonly TextHelpState[] = ['available', 'not_configured', 'paused'];
const isTextHelpState = (raw: string): raw is TextHelpState => TEXT_HELP_STATES.some((state) => state === raw);

/** A link the server prints: its label and the admin address, secret key included. */
export interface AdminLink {
    readonly label: string;
    readonly url: string;
}

export interface TextHelpAvailability {
    readonly state: TextHelpState;
    /** Why it cannot be used now, worded by the server; empty when it can. */
    readonly reason: string;
    readonly setUp: AdminLink | null;
    /** Where a paused help is switched back on, worded by the server; null when it offers no link. */
    readonly link: AdminLink | null;
}

export type TextHelp =
    | { readonly present: false }
    | {
        readonly present: true;
        readonly presentation: TextHelpPresentation;
        readonly availability: TextHelpAvailability;
        /** Where one text is sent to be translated. */
        readonly endpoint: string;
    };

export interface ConsentData {
    readonly locales: ReadonlyMap<ScopeId, ScopeLocale>;
    readonly limits: Limits;
    readonly textHelp: TextHelp;
    /** In the server's order. */
    readonly rows: readonly ContributedRow[];
    readonly preview: PreviewData | null;
    readonly links: AdminLinks;
    readonly check: CheckData;
}

/** A part of the data that could not be read, for the page's log. */
export interface DataFault {
    readonly message: string;
    readonly detail: unknown;
}

export interface ParsedData {
    readonly data: ConsentData;
    readonly faults: readonly DataFault[];
}

export const NO_LIMITS: Limits = Object.freeze({
    categoryName: null,
    categoryDescription: null,
    code: null,
    texts: new Map<SettingKey, TextLimit>(),
});

export const NO_TEXT_HELP: TextHelp = Object.freeze({ present: false });

const ROOT = '$.extensions.cookie_consent';

function readLocales(value: unknown, path: string): ReadonlyMap<ScopeId, ScopeLocale> {
    return keyed(value, path, { guard: isScopeId, expected: 'a scope id' }, (item, itemPath) => {
        const fields = record(item, itemPath);
        return {
            locale: filledText(fields['locale'], at(itemPath, 'locale')),
            language: filledText(fields['language'], at(itemPath, 'language')),
        };
    });
}

function readPattern(value: unknown, path: string): FormatPattern {
    const pattern = createFormatPattern(filledText(value, path), '');
    if (!pattern.ok) {
        throw new RangeError(`${path}: not a pattern the browser can read`);
    }
    return pattern.value;
}

function readLimits(value: unknown, path: string): Limits {
    const fields = record(value, path);
    const category = record(fields['category'], at(path, 'category'));
    const categoryPath = at(path, 'category');
    return {
        categoryName: finite(category['name'], at(categoryPath, 'name')),
        categoryDescription: finite(category['description'], at(categoryPath, 'description')),
        code: readPattern(category['code'], at(categoryPath, 'code')),
        texts: keyed(fields['texts'], at(path, 'texts'), { guard: isSettingKey, expected: 'a setting key' },
            (item, itemPath) => {
                const limit = record(item, itemPath);
                return {
                    kind: filledText(limit['kind'], at(itemPath, 'kind')),
                    maxLength: finite(limit['maxLength'], at(itemPath, 'maxLength')),
                };
            }),
    };
}

function readLink(value: unknown, path: string): AdminLink {
    const fields = record(value, path);
    return { label: filledText(fields['label'], at(path, 'label')), url: filledText(fields['url'], at(path, 'url')) };
}

function readTextHelp(value: unknown, path: string): TextHelp {
    const fields = record(value, path);
    if (!bool(fields['present'], at(path, 'present'))) {
        return NO_TEXT_HELP;
    }
    const presentationPath = at(path, 'presentation');
    const presentation = record(fields['presentation'], presentationPath);
    const label = (key: string): string => text(presentation[key], at(presentationPath, key));
    const availabilityPath = at(path, 'availability');
    const availability = record(fields['availability'], availabilityPath);
    const state = text(availability['state'], at(availabilityPath, 'state'));
    if (!isTextHelpState(state)) {
        throw new RangeError(`${at(availabilityPath, 'state')}: expected available, not_configured or paused`);
    }
    return {
        present: true,
        presentation: {
            translateLabel: label('translateLabel'),
            busyLabel: label('busyLabel'),
            progressLabel: label('progressLabel'),
            attribution: label('attribution'),
            attributionNote: label('attributionNote'),
            notSetUpText: label('notSetUpText'),
            setUpLabel: label('setUpLabel'),
        },
        availability: {
            state,
            reason: text(availability['reason'], at(availabilityPath, 'reason')),
            setUp: optional(availability, 'setUp', availabilityPath, readLink) ?? null,
            link: optional(availability, 'link', availabilityPath, readLink) ?? null,
        },
        endpoint: filledText(fields['endpoint'], at(path, 'endpoint')),
    };
}

/** Reads one section; a missing or broken one yields `empty` and a fault. */
function section<T>(
    fields: Readonly<Record<string, unknown>>,
    key: string,
    read: (value: unknown, path: string) => T,
    empty: T,
    faults: DataFault[],
): T {
    const path = at(ROOT, key);
    if (fields[key] === undefined) {
        faults.push({ message: `The consent wizard's data has no ${key} section; the steps go without it`, detail: path });
        return empty;
    }
    try {
        return read(fields[key], path);
    } catch (error) {
        faults.push({ message: `The consent wizard's ${key} section could not be read; the steps go without it`, detail: error });
        return empty;
    }
}

export function parseConsentData(raw: unknown): ParsedData {
    const faults: DataFault[] = [];
    const fields = isRecord(raw) ? raw : {};
    if (!isRecord(raw)) {
        faults.push({ message: 'The consent wizard received no data of its own; the steps go without it', detail: raw });
    } else if (fields['v'] !== DATA_VERSION) {
        faults.push({ message: `The consent wizard's data is of version ${String(fields['v'])}, not ${DATA_VERSION}`, detail: ROOT });
    }
    const data: ConsentData = {
        locales: section(fields, 'locales', readLocales, new Map<ScopeId, ScopeLocale>(), faults),
        limits: section(fields, 'limits', readLimits, NO_LIMITS, faults),
        textHelp: section(fields, 'textHelp', readTextHelp, NO_TEXT_HELP, faults),
        rows: section(fields, 'rows', (value, path) => readContributedRows(value, path, faults), [], faults),
        preview: section<PreviewData | null>(fields, 'preview', readPreview, null, faults),
        links: section(fields, 'links', readLinks, NO_LINKS, faults),
        check: section(fields, 'check', readCheckData, NO_CHECK_DATA, faults),
    };
    return { data, faults };
}
