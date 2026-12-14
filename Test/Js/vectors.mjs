/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Reads the shared test vectors under Test/_vectors, which the server's tests run as well. Every reader checks
 * the shape it expects and fails loudly, so a vector written in a shape this side does not read breaks the run
 * instead of being skipped.
 */
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const DIRECTORY = fileURLToPath(new URL('../_vectors/', import.meta.url));

/**
 * @param {string} name file name without extension
 * @returns {Record<string, unknown>}
 */
export function load(name) {
    /** @type {unknown} */
    const data = JSON.parse(readFileSync(DIRECTORY + name + '.json', 'utf8'));

    return map(data, name);
}

/**
 * @param {unknown} value
 * @param {string} what
 * @returns {Record<string, unknown>}
 */
export function map(value, what) {
    if (typeof value !== 'object' || value === null || Array.isArray(value)) {
        throw new TypeError(what + ' is not an object');
    }

    return Object.fromEntries(Object.entries(value));
}

/**
 * @param {unknown} value
 * @param {string} what
 * @returns {readonly unknown[]}
 */
export function list(value, what) {
    if (!Array.isArray(value)) {
        throw new TypeError(what + ' is not a list');
    }

    return value;
}

/**
 * @param {Record<string, unknown>} data
 * @param {string} key
 * @returns {Record<string, unknown>[]}
 */
export function records(data, key) {
    return list(data[key], key).map(function (record, index) {
        return map(record, key + '[' + index + ']');
    });
}

/**
 * @param {Record<string, unknown>} data
 * @param {string} key
 * @returns {string}
 */
export function string(data, key) {
    const value = data[key];
    if (typeof value !== 'string') {
        throw new TypeError(key + ' is not a string');
    }

    return value;
}

/**
 * @param {Record<string, unknown>} data
 * @param {string} key
 * @returns {number}
 */
export function int(data, key) {
    const value = data[key];
    if (typeof value !== 'number' || !Number.isInteger(value)) {
        throw new TypeError(key + ' is not an integer');
    }

    return value;
}

/**
 * @param {Record<string, unknown>} data
 * @param {string} key
 * @returns {boolean}
 */
export function bool(data, key) {
    const value = data[key];
    if (typeof value !== 'boolean') {
        throw new TypeError(key + ' is not a boolean');
    }

    return value;
}

/**
 * @param {Record<string, unknown>} data
 * @param {string} key
 * @returns {string[]}
 */
export function strings(data, key) {
    return list(data[key], key).map(function (value) {
        if (typeof value !== 'string') {
            throw new TypeError(key + ' holds something other than strings');
        }

        return value;
    });
}

/**
 * A key that must be present
 *
 * @param {Record<string, unknown>} data
 * @param {string} key
 * @returns {unknown}
 */
export function present(data, key) {
    if (!Object.prototype.hasOwnProperty.call(data, key)) {
        throw new TypeError(key + ' is missing');
    }

    return data[key];
}

/**
 * @template {string} T
 * @param {Record<string, unknown>} data
 * @param {string} key
 * @param {readonly T[]} allowed
 * @returns {T}
 */
export function oneOf(data, key, allowed) {
    const value = data[key];
    const found = allowed.find(function (candidate) {
        return candidate === value;
    });
    if (found === undefined) {
        throw new TypeError(key + ' is not one of ' + allowed.join(', '));
    }

    return found;
}

/** @type {readonly ConsentModel[]} */
const MODELS = ['opt_in', 'opt_out', 'notice'];

/** @type {readonly DecisionMethod[]} */
export const METHODS = ['accept_all', 'reject_all', 'custom', 'withdraw', 'gpc'];

/** @type {readonly StorageKind[]} */
export const STORAGE_KINDS = ['cookie', 'local_storage', 'session_storage', 'indexed_db', 'pixel'];

/** @type {readonly RuleTarget[]} */
export const RULE_TARGETS = ['script_src', 'script_inline', 'embed_src'];

/**
 * A policy from the vectors' policy shape: model, revision, lifetime, categories of code and essential flag, and
 * the codes granted before a decision when the policy names any
 *
 * @param {Record<string, unknown>} data
 * @returns {Policy}
 */
export function policy(data) {
    return {
        model: oneOf(data, 'model', MODELS),
        revision: int(data, 'revision'),
        lifetime: int(data, 'lifetime'),
        categories: records(data, 'categories').map(function (category) {
            return { code: string(category, 'code'), essential: bool(category, 'essential') };
        }),
        grantedBeforeDecision: 'grantedBeforeDecision' in data ? strings(data, 'grantedBeforeDecision') : []
    };
}

/**
 * The named policies of a vector file
 *
 * @param {Record<string, unknown>} data
 * @returns {Map<string, Policy>}
 */
export function policies(data) {
    const all = map(data['policies'], 'policies');

    return new Map(Object.keys(all).map(function (name) {
        return [name, policy(map(all[name], 'policies.' + name))];
    }));
}

/**
 * A decided consent state from the vectors' state shape: id, revision, decidedAt, method, codes
 *
 * @param {Record<string, unknown>} data
 * @returns {DecidedState}
 */
export function state(data) {
    return {
        decided: true,
        id: string(data, 'id'),
        revision: int(data, 'revision'),
        decidedAt: int(data, 'decidedAt'),
        method: oneOf(data, 'method', METHODS),
        codes: strings(data, 'codes')
    };
}

/**
 * A value made in a part's own context, rebuilt as plain data of this one, so that deep equality compares the
 * values rather than the realms their prototypes come from
 *
 * @param {unknown} value
 * @returns {unknown}
 */
export function plain(value) {
    /** @type {unknown} */
    const copy = JSON.parse(JSON.stringify(value));

    return copy;
}

/**
 * The rows of the own-palette vector: a name, the options a store prints, and what every module that paints the
 * palette answers for them (`palette` null or a light and a dark variant, and the issues)
 *
 * @returns {readonly {name: string, options: Readonly<Record<string, unknown>>, answer: Readonly<Record<string, unknown>>}[]}
 */
export function paletteRows() {
    return records(load('banner-palette'), 'rows').map(function (row) {
        const palette = present(row, 'palette');

        return Object.freeze({
            name: string(row, 'name'),
            options: Object.freeze(map(row['options'], 'options')),
            answer: Object.freeze({
                palette: palette === null ? null : map(palette, 'palette'),
                issues: records(row, 'issues')
            })
        });
    });
}

/** @type {readonly BrowserKind[]} */
const BROWSER_KINDS = ['cookie', 'local_storage', 'session_storage'];

/**
 * @typedef {object} OwnName
 * @property {BrowserKind} storage
 * @property {string} name
 * @property {boolean} declared whether a visitor's browser may hold it, so the store declares it
 */

/**
 * Every name the module writes into a browser, from the own-names vector the server's tests hold its list to
 *
 * @returns {readonly OwnName[]}
 */
export function ownNames() {
    return records(load('own-names'), 'names').map(function (record) {
        return Object.freeze({
            storage: oneOf(record, 'storage', BROWSER_KINDS),
            name: string(record, 'name'),
            declared: bool(record, 'declared')
        });
    });
}

/**
 * The names of one storage the module writes, the declared ones or all
 *
 * @param {BrowserKind} storage
 * @param {boolean} declaredOnly
 * @returns {readonly string[]}
 */
export function ownNamesIn(storage, declaredOnly) {
    return ownNames().filter(function (own) {
        return own.storage === storage && (own.declared || !declaredOnly);
    }).map(function (own) {
        return own.name;
    });
}
