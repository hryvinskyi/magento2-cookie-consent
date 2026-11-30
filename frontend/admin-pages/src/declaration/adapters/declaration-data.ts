/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads the Declaration's data — the first state the page prints and what its endpoints answer — into the page's
 * model. Every field is read; the first wrong one throws a `ContractError` naming its path. Counts are whole numbers
 * of zero or more; a revision's date arrives as ISO 8601 in UTC and becomes unix seconds.
 */
import {
    at,
    bool,
    branded,
    ContractError,
    filledText,
    finite,
    items,
    optional,
    record,
    text,
    type Fields,
} from '@hryvinskyi/admin-ui';
import { parseTextHelp } from '../../shared/text-help-data.ts';
import {
    REFUSAL_REASONS,
    type CategoryRow,
    type CategoryText,
    type DeclarationData,
    type Limits,
    type Listing,
    type RaiseAnswer,
    type Refusal,
    type RefusalReason,
    type Revision,
    type StoreView,
    type TextHelp,
    type WriteAnswer,
} from '../domain/model.ts';

const isReason = (raw: string): raw is RefusalReason => REFUSAL_REASONS.some((reason) => reason === raw);

/** A whole number of zero or more. */
function count(value: unknown, path: string): number {
    const number = finite(value, path);
    if (!Number.isInteger(number) || number < 0) {
        throw new ContractError(path, 'a whole number of zero or more');
    }
    return number;
}

/** A whole number of one or more. */
function positive(value: unknown, path: string): number {
    const number = count(value, path);
    if (number < 1) {
        throw new ContractError(path, 'a whole number of one or more');
    }
    return number;
}

/** An ISO 8601 moment as unix seconds. */
function isoMoment(value: unknown, path: string): number {
    const moment = Date.parse(filledText(value, path));
    if (Number.isNaN(moment)) {
        throw new ContractError(path, 'a moment, ISO 8601');
    }
    return Math.floor(moment / 1000);
}

function categoryText(value: unknown, path: string): CategoryText {
    const fields = record(value, path);
    return { name: text(fields['name'], at(path, 'name')), description: text(fields['description'], at(path, 'description')) };
}

const typedText = (fields: Fields, key: string, path: string): CategoryText | null =>
    optional(fields, key, at(path, key), categoryText) ?? null;

export function parseCategoryRow(value: unknown, path: string): CategoryRow {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        essential: bool(fields['essential'], at(path, 'essential')),
        offered: bool(fields['offered'], at(path, 'offered')),
        sortOrder: count(fields['sortOrder'], at(path, 'sortOrder')),
        namePhrase: text(fields['namePhrase'], at(path, 'namePhrase')),
        descriptionPhrase: text(fields['descriptionPhrase'], at(path, 'descriptionPhrase')),
        defaultText: typedText(fields, 'defaultText', path),
        storeText: typedText(fields, 'storeText', path),
        ownText: bool(fields['ownText'], at(path, 'ownText')),
        fallback: categoryText(fields['fallback'], at(path, 'fallback')),
        trackers: count(fields['trackers'], at(path, 'trackers')),
        rules: count(fields['rules'], at(path, 'rules')),
    };
}

export function parseRevision(value: unknown, path: string): Revision {
    const fields = record(value, path);
    return {
        current: positive(fields['current'], at(path, 'current')),
        since: optional(fields, 'since', at(path, 'since'), isoMoment) ?? null,
    };
}

/** The categories of a scope with the revision: `{"categories": [row], "revision": {…}}`. */
export function parseListing(value: unknown, path: string): Listing {
    const fields = record(value, path);
    return {
        categories: items(fields['categories'], at(path, 'categories'), parseCategoryRow),
        revision: parseRevision(fields['revision'], at(path, 'revision')),
    };
}

function refusal(value: unknown, path: string): Refusal {
    const fields = record(value, path);
    return {
        reason: branded(isReason, fields['reason'], at(path, 'reason'), 'a refusal reason'),
        trackers: count(fields['trackers'], at(path, 'trackers')),
        rules: count(fields['rules'], at(path, 'rules')),
    };
}

/** What a category write answers. */
export function parseWriteAnswer(value: unknown, path: string): WriteAnswer {
    const fields = record(value, path);
    return {
        ...parseListing(value, path),
        code: optional(fields, 'code', at(path, 'code'), filledText) ?? null,
        refused: optional(fields, 'refused', at(path, 'refused'), refusal) ?? null,
    };
}

/** What asking every visitor again answers: `{"current", "since", "raised"}`. */
export function parseRaiseAnswer(value: unknown, path: string): RaiseAnswer {
    const fields = record(value, path);
    return { revision: parseRevision(value, path), raised: bool(fields['raised'], at(path, 'raised')) };
}

function storeView(value: unknown, path: string): StoreView {
    const fields = record(value, path);
    return {
        id: positive(fields['id'], at(path, 'id')),
        name: text(fields['name'], at(path, 'name')),
        website: text(fields['website'], at(path, 'website')),
        locale: filledText(fields['locale'], at(path, 'locale')),
    };
}

function storefront(value: unknown, path: string): ReadonlyMap<number, string> {
    const links = items(value, path, (item, itemPath) => {
        const fields = record(item, itemPath);
        return [count(fields['store'], at(itemPath, 'store')), filledText(fields['url'], at(itemPath, 'url'))] as const;
    });
    return new Map(links);
}

function limits(value: unknown, path: string): Limits {
    const fields = record(value, path);
    return {
        name: positive(fields['name'], at(path, 'name')),
        description: positive(fields['description'], at(path, 'description')),
        descriptionHint: positive(fields['descriptionHint'], at(path, 'descriptionHint')),
    };
}

function textHelp(value: unknown, path: string): TextHelp {
    const help = parseTextHelp(value, path);
    return help.present ? { ...help, translate: filledText(record(value, path)['translate'], at(path, 'translate')) } : help;
}

/** The page's first state. */
export function parseDeclarationData(value: unknown, path: string): DeclarationData {
    const fields = record(value, path);
    return {
        ...parseListing(value, path),
        stores: items(fields['stores'], at(path, 'stores'), storeView),
        defaultLocale: filledText(fields['defaultLocale'], at(path, 'defaultLocale')),
        trackers: count(fields['trackers'], at(path, 'trackers')),
        storefront: storefront(fields['storefront'], at(path, 'storefront')),
        limits: limits(fields['limits'], at(path, 'limits')),
        textHelp: textHelp(fields['textHelp'], at(path, 'textHelp')),
    };
}
