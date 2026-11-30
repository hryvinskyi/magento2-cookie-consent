/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads the Observed page's data — the first state the page prints and what its endpoints answer — into the page's
 * model. Every field is read; the first wrong one throws a `ContractError` naming its path, so a half-read answer
 * never reaches the screen. Counts, ids and times are whole numbers; a code must be one the page knows.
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
    BASES,
    FLAGS,
    HOLD_BACKS,
    KINDS,
    RESULTS,
    STATUSES,
    type Basis,
    type Category,
    type Collection,
    type Counts,
    type DeclareOutcome,
    type DeclareResult,
    type Flag,
    type HelpAnswer,
    type HoldBack,
    type Kind,
    type ListAnswer,
    type Listing,
    type ObservedData,
    type ObservedRow,
    type RuleRef,
    type SightingPage,
    type StartAnswer,
    type Status,
    type StoreView,
    type Suggestion,
    type TrackerRef,
} from '../domain/model.ts';

const isStatus = (raw: string): raw is Status => STATUSES.some((status) => status === raw);
const isFlag = (raw: string): raw is Flag => FLAGS.some((flag) => flag === raw);
const isBasis = (raw: string): raw is Basis => BASES.some((basis) => basis === raw);
const isKind = (raw: string): raw is Kind => KINDS.some((kind) => kind === raw);
const isResult = (raw: string): raw is DeclareResult => RESULTS.some((result) => result === raw);
const isHoldBack = (raw: string): raw is HoldBack => HOLD_BACKS.some((holdBack) => holdBack === raw);

/** A whole number of zero or more. */
function count(value: unknown, path: string): number {
    const number = finite(value, path);
    if (!Number.isInteger(number) || number < 0) {
        throw new ContractError(path, 'a whole number of zero or more');
    }
    return number;
}

/** A row id: a whole number of 1 or more. */
function id(value: unknown, path: string): number {
    const number = count(value, path);
    if (number < 1) {
        throw new ContractError(path, 'an id of 1 or more');
    }
    return number;
}

/** A share from 0 to 1. */
function share(value: unknown, path: string): number {
    const number = finite(value, path);
    if (number < 0 || number > 1) {
        throw new ContractError(path, 'a share from 0 to 1');
    }
    return number;
}

/** A calendar day, `YYYY-MM-DD`. */
function day(value: unknown, path: string): string {
    const raw = text(value, path);
    if (!/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
        throw new ContractError(path, 'a day as YYYY-MM-DD');
    }
    return raw;
}

export const status = (value: unknown, path: string): Status => branded(isStatus, value, path, 'an observation status');

function page(value: unknown, path: string): SightingPage {
    const fields = record(value, path);
    return { path: text(fields['path'], at(path, 'path')), sightings: count(fields['sightings'], at(path, 'sightings')) };
}

function suggestion(value: unknown, path: string): Suggestion {
    const fields = record(value, path);
    return {
        category: text(fields['category'], at(path, 'category')),
        pattern: text(fields['pattern'], at(path, 'pattern')),
        provider: text(fields['provider'], at(path, 'provider')),
        providerUrl: text(fields['providerUrl'], at(path, 'providerUrl')),
        purpose: text(fields['purpose'], at(path, 'purpose')),
        retention: text(fields['retention'], at(path, 'retention')),
    };
}

function tracker(value: unknown, path: string): TrackerRef {
    const fields = record(value, path);
    return {
        id: id(fields['id'], at(path, 'id')),
        pattern: text(fields['pattern'], at(path, 'pattern')),
        category: text(fields['category'], at(path, 'category')),
        provider: text(fields['provider'], at(path, 'provider')),
        automatic: bool(fields['automatic'], at(path, 'automatic')),
    };
}

export function parseRow(value: unknown, path: string): ObservedRow {
    const fields = record(value, path);
    return {
        id: id(fields['id'], at(path, 'id')),
        name: filledText(fields['name'], at(path, 'name')),
        kind: branded(isKind, fields['kind'], at(path, 'kind'), 'a storage kind'),
        status: status(fields['status'], at(path, 'status')),
        firstSeen: day(fields['firstSeen'], at(path, 'firstSeen')),
        lastSeen: day(fields['lastSeen'], at(path, 'lastSeen')),
        host: text(fields['host'], at(path, 'host')),
        flag: branded(isFlag, fields['flag'], at(path, 'flag'), 'a consent state'),
        sightings: count(fields['sightings'], at(path, 'sightings')),
        share: share(fields['share'], at(path, 'share')),
        basis: branded(isBasis, fields['basis'], at(path, 'basis'), 'a share basis'),
        pages: items(fields['pages'], at(path, 'pages'), page),
        storeIds: items(fields['storeIds'], at(path, 'storeIds'), count),
        suggestion: optional(fields, 'suggestion', path, suggestion) ?? null,
        decidedAt: optional(fields, 'decidedAt', path, count) ?? null,
        decidedBy: text(fields['decidedBy'], at(path, 'decidedBy')),
        tracker: optional(fields, 'tracker', path, tracker) ?? null,
    };
}

export function parseListing(value: unknown, path: string): Listing {
    const fields = record(value, path);
    return {
        rows: items(fields['rows'], at(path, 'rows'), parseRow),
        total: count(fields['total'], at(path, 'total')),
        more: bool(fields['more'], at(path, 'more')),
    };
}

export function parseCounts(value: unknown, path: string): Counts {
    const fields = record(value, path);
    return {
        waiting: count(fields['waiting'], at(path, 'waiting')),
        declared: count(fields['declared'], at(path, 'declared')),
        ignored: count(fields['ignored'], at(path, 'ignored')),
        flagged: count(fields['flagged'], at(path, 'flagged')),
    };
}

function category(value: unknown, path: string): Category {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        name: text(fields['name'], at(path, 'name')),
        essential: bool(fields['essential'], at(path, 'essential')),
    };
}

export function parseCollection(value: unknown, path: string): Collection {
    const fields = record(value, path);
    return {
        on: bool(fields['on'], at(path, 'on')),
        sampleEvery: count(fields['sampleEvery'], at(path, 'sampleEvery')),
        keepDays: count(fields['keepDays'], at(path, 'keepDays')),
    };
}

function store(value: unknown, path: string): StoreView {
    const fields = record(value, path);
    return { id: count(fields['id'], at(path, 'id')), name: text(fields['name'], at(path, 'name')) };
}

/** An address, or null where the admin may not open the page. */
const link = (fields: Fields, key: string, path: string): string | null => optional(fields, key, path, filledText) ?? null;

export function parseObservedData(value: unknown, path: string): ObservedData {
    const fields = record(value, path);
    const permissions = record(fields['permissions'], at(path, 'permissions'));
    const links = record(fields['links'], at(path, 'links'));
    const pageSize = count(fields['pageSize'], at(path, 'pageSize'));
    if (pageSize === 0) {
        throw new ContractError(at(path, 'pageSize'), 'a page size of 1 or more');
    }
    return {
        tab: status(fields['tab'], at(path, 'tab')),
        flagged: bool(fields['flagged'], at(path, 'flagged')),
        listing: parseListing(fields['listing'], at(path, 'listing')),
        counts: parseCounts(fields['counts'], at(path, 'counts')),
        categories: items(fields['categories'], at(path, 'categories'), category),
        collection: parseCollection(fields['collection'], at(path, 'collection')),
        stores: items(fields['stores'], at(path, 'stores'), store),
        textHelp: parseTextHelp(fields['textHelp'], at(path, 'textHelp')),
        permissions: {
            startCollecting: bool(permissions['startCollecting'], at(at(path, 'permissions'), 'startCollecting')),
            raise: bool(permissions['raise'], at(at(path, 'permissions'), 'raise')),
        },
        links: { settings: link(links, 'settings', at(path, 'links')), declaration: link(links, 'declaration', at(path, 'links')) },
        revision: count(fields['revision'], at(path, 'revision')),
        pageSize,
    };
}

/** The list's answer: `{"listing", "counts"}`. */
export function parseListAnswer(value: unknown): ListAnswer {
    const fields = record(value, '$');
    return { listing: parseListing(fields['listing'], at('$', 'listing')), counts: parseCounts(fields['counts'], at('$', 'counts')) };
}

function rule(value: unknown, path: string): RuleRef {
    const fields = record(value, path);
    return {
        id: id(fields['id'], at(path, 'id')),
        host: text(fields['host'], at(path, 'host')),
        label: text(fields['label'], at(path, 'label')),
        category: text(fields['category'], at(path, 'category')),
        active: bool(fields['active'], at(path, 'active')),
    };
}

export function parseOutcome(value: unknown, path: string): DeclareOutcome {
    const fields = record(value, path);
    return {
        result: branded(isResult, fields['result'], at(path, 'result'), 'a declaration result'),
        declared: bool(fields['declared'], at(path, 'declared')),
        id: id(fields['id'], at(path, 'id')),
        name: text(fields['name'], at(path, 'name')),
        detail: text(fields['detail'], at(path, 'detail')),
        trackerId: optional(fields, 'trackerId', path, id) ?? null,
        trackerPattern: text(fields['trackerPattern'], at(path, 'trackerPattern')),
        category: text(fields['category'], at(path, 'category')),
        holdBack: branded(isHoldBack, fields['holdBack'], at(path, 'holdBack'), 'a hold-back result'),
        rule: optional(fields, 'rule', path, rule) ?? null,
    };
}

/** A declaration's answer: `{"outcome", "counts"}`. */
export function parseDeclareAnswer(value: unknown): { readonly outcome: DeclareOutcome; readonly counts: Counts } {
    const fields = record(value, '$');
    return { outcome: parseOutcome(fields['outcome'], at('$', 'outcome')), counts: parseCounts(fields['counts'], at('$', 'counts')) };
}

/** A bulk declaration's answer: `{"outcomes", "counts"}`. */
export function parseManyAnswer(value: unknown): { readonly outcomes: readonly DeclareOutcome[]; readonly counts: Counts } {
    const fields = record(value, '$');
    return {
        outcomes: items(fields['outcomes'], at('$', 'outcomes'), parseOutcome),
        counts: parseCounts(fields['counts'], at('$', 'counts')),
    };
}

/** The answer of an ignore, a restore, an undo or a review: the counts after it. */
export const parseCountsAnswer = (value: unknown): Counts => parseCounts(record(value, '$')['counts'], at('$', 'counts'));

/** Switching collection on: `{"collection", "offWebsites"}`. */
export function parseStartAnswer(value: unknown): StartAnswer {
    const fields = record(value, '$');
    return {
        collection: parseCollection(fields['collection'], at('$', 'collection')),
        offWebsites: items(fields['offWebsites'], at('$', 'offWebsites'), text),
    };
}

/** What text help answered: `{"outcome", "text"?, "category"?, "reason"?, …}`; the drawer reads these four. */
export function parseHelpAnswer(value: unknown): HelpAnswer {
    const fields = record(value, '$');
    const optionalText = (key: string): string => optional(fields, key, '$', text) ?? '';
    return {
        outcome: filledText(fields['outcome'], at('$', 'outcome')),
        text: optionalText('text'),
        category: optionalText('category'),
        reason: optionalText('reason'),
    };
}

/** The revision raise's answer: `{"current", "since", "raised"}`; the page reads the revision it is at now. */
export const parseRaiseAnswer = (value: unknown): number => count(record(value, '$')['current'], at('$', 'current'));
