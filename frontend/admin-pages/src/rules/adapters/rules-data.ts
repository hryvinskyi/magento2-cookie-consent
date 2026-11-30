/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Reads the Blocking rules page's data — the first state the page prints and what its endpoints answer — into the
 * page's model. Every field is read; the first wrong one throws a `ContractError` naming its path. Counts are whole
 * numbers of zero or more, a share is a number from 0 to 1, and a word the server names from a closed set (a kind, an
 * origin, a refusal's reason) is one of that set.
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
} from '@hryvinskyi/admin-ui';
import {
    BASES,
    FLAGS,
    KINDS,
    ORIGINS,
    PATTERN_REASONS,
    REFUSAL_REASONS,
    STATUSES,
    type Basis,
    type CategoryOption,
    type ContributedRow,
    type Flag,
    type Holder,
    type Kind,
    type Links,
    type Listing,
    type Origin,
    type PatternReason,
    type Refusal,
    type RefusalReason,
    type Rule,
    type RulesData,
    type SeenAddress,
    type Status,
    type UncoveredHost,
    type WriteAnswer,
} from '../domain/model.ts';

/** A guard for a closed set of words. */
const oneOf = <T extends string>(words: readonly T[]) => (raw: string): raw is T => words.some((word) => word === raw);

const isKind = oneOf<Kind>(KINDS);
const isOrigin = oneOf<Origin>(ORIGINS);
const isBasis = oneOf<Basis>(BASES);
const isStatus = oneOf<Status>(STATUSES);
const isFlag = oneOf<Flag>(FLAGS);
const isReason = oneOf<RefusalReason>(REFUSAL_REASONS);
const isPatternReason = oneOf<PatternReason>(PATTERN_REASONS);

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

/** A share: a number from 0 to 1. */
function share(value: unknown, path: string): number {
    const number = finite(value, path);
    if (number < 0 || number > 1) {
        throw new ContractError(path, 'a share from 0 to 1');
    }
    return number;
}

const texts = (value: unknown, path: string): readonly string[] => items(value, path, text);

function seenAddress(value: unknown, path: string): SeenAddress {
    const fields = record(value, path);
    return {
        address: filledText(fields['address'], at(path, 'address')),
        paths: texts(fields['paths'], at(path, 'paths')),
        morePaths: count(fields['morePaths'], at(path, 'morePaths')),
    };
}

export function parseRule(value: unknown, path: string): Rule {
    const fields = record(value, path);
    return {
        id: positive(fields['id'], at(path, 'id')),
        kind: branded(isKind, fields['kind'], at(path, 'kind'), 'a rule kind'),
        label: text(fields['label'], at(path, 'label')),
        patterns: items(fields['patterns'], at(path, 'patterns'), filledText),
        category: filledText(fields['category'], at(path, 'category')),
        active: bool(fields['active'], at(path, 'active')),
        placeholder: bool(fields['placeholder'], at(path, 'placeholder')),
        placeholderTitle: text(fields['placeholderTitle'], at(path, 'placeholderTitle')),
        origin: branded(isOrigin, fields['origin'], at(path, 'origin'), 'a rule origin'),
        createdAt: optional(fields, 'createdAt', at(path, 'createdAt'), count) ?? null,
        heldBack: count(fields['heldBack'], at(path, 'heldBack')),
        share: share(fields['share'], at(path, 'share')),
        basis: branded(isBasis, fields['basis'], at(path, 'basis'), 'a share basis'),
        stale: bool(fields['stale'], at(path, 'stale')),
        replacement: optional(fields, 'replacement', at(path, 'replacement'), filledText) ?? null,
        seen: items(fields['seen'], at(path, 'seen'), seenAddress),
    };
}

function contributedRow(value: unknown, path: string): ContributedRow {
    const fields = record(value, path);
    return {
        source: filledText(fields['source'], at(path, 'source')),
        label: filledText(fields['label'], at(path, 'label')),
        status: branded(isStatus, fields['status'], at(path, 'status'), 'a source status'),
        category: text(fields['category'], at(path, 'category')),
        reason: text(fields['reason'], at(path, 'reason')),
        addresses: texts(fields['addresses'], at(path, 'addresses')),
        managedBy: text(fields['managedBy'], at(path, 'managedBy')),
        stores: texts(fields['stores'], at(path, 'stores')),
    };
}

function uncoveredHost(value: unknown, path: string): UncoveredHost {
    const fields = record(value, path);
    return {
        host: filledText(fields['host'], at(path, 'host')),
        names: texts(fields['names'], at(path, 'names')),
        flag: branded(isFlag, fields['flag'], at(path, 'flag'), 'a flag'),
        share: share(fields['share'], at(path, 'share')),
        basis: branded(isBasis, fields['basis'], at(path, 'basis'), 'a share basis'),
        suggestedName: filledText(fields['suggestedName'], at(path, 'suggestedName')),
        suggestedCategory: optional(fields, 'suggestedCategory', at(path, 'suggestedCategory'), filledText) ?? null,
    };
}

function categoryOption(value: unknown, path: string): CategoryOption {
    const fields = record(value, path);
    return {
        code: filledText(fields['code'], at(path, 'code')),
        name: filledText(fields['name'], at(path, 'name')),
        essential: bool(fields['essential'], at(path, 'essential')),
    };
}

/** Everything the page lists: `{"rules", "contributed", "uncovered", "categories", "howItWorks", "days", "staleDays"}`. */
export function parseListing(value: unknown, path: string): Listing {
    const fields = record(value, path);
    return {
        rules: items(fields['rules'], at(path, 'rules'), parseRule),
        contributed: items(fields['contributed'], at(path, 'contributed'), contributedRow),
        uncovered: items(fields['uncovered'], at(path, 'uncovered'), uncoveredHost),
        categories: items(fields['categories'], at(path, 'categories'), categoryOption),
        howItWorks: texts(fields['howItWorks'], at(path, 'howItWorks')),
        days: positive(fields['days'], at(path, 'days')),
        staleDays: positive(fields['staleDays'], at(path, 'staleDays')),
    };
}

function holder(value: unknown, path: string): Holder {
    const fields = record(value, path);
    return { id: positive(fields['id'], at(path, 'id')), name: text(fields['name'], at(path, 'name')) };
}

function refusal(value: unknown, path: string): Refusal {
    const fields = record(value, path);
    return {
        reason: branded(isReason, fields['reason'], at(path, 'reason'), 'a refusal reason'),
        pattern: text(fields['pattern'], at(path, 'pattern')),
        patternReason: optional(fields, 'patternReason', at(path, 'patternReason'), (reason, reasonPath) =>
            branded(isPatternReason, reason, reasonPath, 'an address refusal reason')) ?? null,
        holder: optional(fields, 'holder', at(path, 'holder'), holder) ?? null,
    };
}

/** What a write answers: the listing after it, the id of the rule written and the refusal. */
export function parseWriteAnswer(value: unknown, path: string): WriteAnswer {
    const fields = record(value, path);
    return {
        ...parseListing(value, path),
        id: optional(fields, 'id', at(path, 'id'), positive) ?? null,
        refused: optional(fields, 'refused', at(path, 'refused'), refusal) ?? null,
    };
}

function links(value: unknown, path: string): Links {
    const fields = record(value, path);
    return {
        setup: optional(fields, 'setup', at(path, 'setup'), filledText) ?? null,
        observed: optional(fields, 'observed', at(path, 'observed'), filledText) ?? null,
    };
}

/** The page's first state. */
export function parseRulesData(value: unknown, path: string): RulesData {
    const fields = record(value, path);
    return { ...parseListing(value, path), links: links(fields['links'], at(path, 'links')) };
}
