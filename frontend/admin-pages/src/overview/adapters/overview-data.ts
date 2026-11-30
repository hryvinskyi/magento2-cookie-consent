/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads the Overview's data — the first state the page prints and what its two endpoints answer — into the page's
 * model. Every field is read; the first wrong one throws a `ContractError` naming its path. Counts are whole numbers
 * of zero or more, shares whole percents; a time is unix seconds or null.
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
import {
    BASES,
    PERIODS,
    SEVERITIES,
    type AttentionItem,
    type Basis,
    type Bucket,
    type CategoryShare,
    type Choices,
    type Fact,
    type Links,
    type OverviewData,
    type Period,
    type Severity,
    type Split,
    type Status,
    type StatusAnswer,
    type StoreChoices,
    type StoreView,
} from '../domain/model.ts';

const isBasis = (raw: string): raw is Basis => BASES.some((basis) => basis === raw);
const isSeverity = (raw: string): raw is Severity => SEVERITIES.some((severity) => severity === raw);
const isDay = (raw: string): raw is string => /^\d{4}-\d{2}-\d{2}$/.test(raw);

/** A whole number of zero or more. */
function count(value: unknown, path: string): number {
    const number = finite(value, path);
    if (!Number.isInteger(number) || number < 0) {
        throw new ContractError(path, 'a whole number of zero or more');
    }
    return number;
}

/** A whole percent. */
function share(value: unknown, path: string): number {
    const number = count(value, path);
    if (number > 100) {
        throw new ContractError(path, 'a whole percent from 0 to 100');
    }
    return number;
}

/** A moment in unix seconds, or null. */
const moment = (fields: Fields, key: string, path: string): number | null =>
    optional(fields, key, path, count) ?? null;

const day = (value: unknown, path: string): string => branded(isDay, value, path, 'a day, YYYY-MM-DD');

function period(value: unknown, path: string): Period {
    const days = finite(value, path);
    const found = PERIODS.find((offered) => offered === days);
    if (found === undefined) {
        throw new ContractError(path, '7, 30 or 90');
    }
    return found;
}

function storeId(value: unknown, path: string): number {
    const id = count(value, path);
    if (id < 1) {
        throw new ContractError(path, 'a store view id');
    }
    return id;
}

export function parseSplit(value: unknown, path: string): Split {
    const fields = record(value, path);
    return {
        total: count(fields['total'], at(path, 'total')),
        acceptAll: count(fields['acceptAll'], at(path, 'acceptAll')),
        custom: count(fields['custom'], at(path, 'custom')),
        rejectAll: count(fields['rejectAll'], at(path, 'rejectAll')),
        noChoice: count(fields['noChoice'], at(path, 'noChoice')),
        acceptAllShare: share(fields['acceptAllShare'], at(path, 'acceptAllShare')),
        customShare: share(fields['customShare'], at(path, 'customShare')),
        rejectAllShare: share(fields['rejectAllShare'], at(path, 'rejectAllShare')),
        noChoiceShare: share(fields['noChoiceShare'], at(path, 'noChoiceShare')),
        privacySignal: count(fields['privacySignal'], at(path, 'privacySignal')),
        privacySignalShare: share(fields['privacySignalShare'], at(path, 'privacySignalShare')),
        hasNumbers: bool(fields['hasNumbers'], at(path, 'hasNumbers')),
    };
}

function parseCategory(value: unknown, path: string): CategoryShare {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        name: filledText(fields['name'], at(path, 'name')),
        granted: count(fields['granted'], at(path, 'granted')),
        share: share(fields['share'], at(path, 'share')),
    };
}

function parseBucket(value: unknown, path: string): Bucket {
    const fields = record(value, path);
    return {
        day: day(fields['day'], at(path, 'day')),
        lastDay: day(fields['lastDay'], at(path, 'lastDay')),
        split: parseSplit(fields['split'], at(path, 'split')),
    };
}

function parseStoreChoices(value: unknown, path: string): StoreChoices {
    const fields = record(value, path);
    return {
        storeId: storeId(fields['storeId'], at(path, 'storeId')),
        split: parseSplit(fields['split'], at(path, 'split')),
    };
}

export function parseChoices(value: unknown, path: string): Choices {
    const fields = record(value, path);
    return {
        days: period(fields['days'], at(path, 'days')),
        from: day(fields['from'], at(path, 'from')),
        to: day(fields['to'], at(path, 'to')),
        storeId: optional(fields, 'storeId', at(path, 'storeId'), storeId) ?? null,
        basis: branded(isBasis, fields['basis'], at(path, 'basis'), 'visits or decisions'),
        countingSince: moment(fields, 'countingSince', at(path, 'countingSince')),
        hasNumbers: bool(fields['hasNumbers'], at(path, 'hasNumbers')),
        split: parseSplit(fields['split'], at(path, 'split')),
        categoryBase: count(fields['categoryBase'], at(path, 'categoryBase')),
        categories: items(fields['categories'], at(path, 'categories'), parseCategory),
        buckets: items(fields['buckets'], at(path, 'buckets'), parseBucket),
        stores: items(fields['stores'], at(path, 'stores'), parseStoreChoices),
    };
}

function parseFact(value: unknown, path: string): Fact {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        label: filledText(fields['label'], at(path, 'label')),
        value: filledText(fields['value'], at(path, 'value')),
    };
}

export function parseStatus(value: unknown, path: string): Status {
    const fields = record(value, path);
    return {
        live: bool(fields['live'], at(path, 'live')),
        liveStoreViews: count(fields['liveStoreViews'], at(path, 'liveStoreViews')),
        switchedOnAt: moment(fields, 'switchedOnAt', at(path, 'switchedOnAt')),
        setUp: bool(fields['setUp'], at(path, 'setUp')),
        setupFinishedAt: moment(fields, 'setupFinishedAt', at(path, 'setupFinishedAt')),
        revision: count(fields['revision'], at(path, 'revision')),
        revisionSince: moment(fields, 'revisionSince', at(path, 'revisionSince')),
        facts: items(fields['facts'], at(path, 'facts'), parseFact),
    };
}

function parseAction(value: unknown, path: string): AttentionItem['action'] {
    const fields = record(value, path);
    return {
        label: filledText(fields['label'], at(path, 'label')),
        url: filledText(fields['url'], at(path, 'url')),
    };
}

function parseAttentionItem(value: unknown, path: string): AttentionItem {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        severity: branded(isSeverity, fields['severity'], at(path, 'severity'), 'error, warning or info'),
        title: filledText(fields['title'], at(path, 'title')),
        detail: text(fields['detail'], at(path, 'detail')),
        action: parseAction(fields['action'], at(path, 'action')),
    };
}

export function parseStatusAnswer(value: unknown, path: string): StatusAnswer {
    const fields = record(value, path);
    return {
        status: parseStatus(fields['status'], at(path, 'status')),
        attention: items(fields['attention'], at(path, 'attention'), parseAttentionItem),
    };
}

function parseStoreView(value: unknown, path: string): StoreView {
    const fields = record(value, path);
    return {
        id: storeId(fields['id'], at(path, 'id')),
        name: filledText(fields['name'], at(path, 'name')),
        website: text(fields['website'], at(path, 'website')),
        locale: text(fields['locale'], at(path, 'locale')),
    };
}

function parseLinks(value: unknown, path: string): Links {
    const fields = record(value, path);
    const link = (key: string): string | null => optional(fields, key, at(path, key), filledText) ?? null;
    return { setup: link('setup'), observed: link('observed'), records: link('records'), settings: link('settings') };
}

/** The page's first state. */
export function parseOverviewData(value: unknown, path: string): OverviewData {
    const fields = record(value, path);
    return {
        stores: items(fields['stores'], at(path, 'stores'), parseStoreView),
        links: parseLinks(fields['links'], at(path, 'links')),
        ...parseStatusAnswer({ status: fields['status'], attention: fields['attention'] }, path),
        choices: parseChoices(fields['choices'], at(path, 'choices')),
    };
}

/** The choices endpoint's answer, `{"choices": …}`. */
export const parseChoicesAnswer = (value: unknown): Choices =>
    parseChoices(record(value, '$')['choices'], at('$', 'choices'));
