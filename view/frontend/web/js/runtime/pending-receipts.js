/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The receipts the server has not acknowledged yet, under one storage key: at most five, the oldest dropped
 * first. Each is the body the server takes and, kept beside it, where the decision was made: its source and the
 * page's path, both or neither, as a receipt kept before they were stored has neither. What is read back is
 * parsed: a list that is not exactly receipts reads as empty and is overwritten by the next write. Storage that
 * refuses (a private mode, a quota, a blocked context) makes every method do nothing, logged once.
 */
parts['pending-receipts'] = function (deps) {
    'use strict';

    const KEY = 'hryvinskyi_cookie_consent_pending';
    const LIMIT = 5;
    const RECEIPT_KEYS = 7;

    /** The fields kept beside the body, both or neither */
    const ORIGIN_KEYS = 2;

    /** How long a kept page path may be */
    const MAX_PAGE = 255;

    /** @type {readonly PendingReceipt[]} */
    const NONE = Object.freeze([]);
    let usable = true;

    /**
     * Runs a task on the storage; the first failure turns the store off
     *
     * @template T
     * @param {(storage: KeyStorage) => T} task
     * @param {T} fallback
     * @returns {T}
     */
    function use(task, fallback) {
        if (!usable) {
            return fallback;
        }
        try {
            return task(deps.storage());
        } catch (error) {
            usable = false;
            deps.logger.warn('Pending receipts cannot be kept in this browser', error);

            return fallback;
        }
    }

    /**
     * @param {unknown} value
     * @returns {value is string}
     */
    function isString(value) {
        return typeof value === 'string';
    }

    /**
     * @param {unknown} value
     * @returns {value is number}
     */
    function isInteger(value) {
        return typeof value === 'number' && Number.isSafeInteger(value);
    }

    /**
     * @param {object} value
     * @param {string} key
     * @returns {unknown}
     */
    function field(value, key) {
        return Reflect.get(value, key);
    }

    /**
     * Where the decision of a stored receipt was made: both fields, none, or null when they are not exactly that
     *
     * @param {object} value
     * @returns {{readonly source?: ConsentSource, readonly page?: string} | null}
     */
    function origin(value) {
        const count = Object.keys(value).length;
        if (count === RECEIPT_KEYS) {
            return {};
        }
        const source = field(value, 'source');
        const page = field(value, 'page');

        return count === RECEIPT_KEYS + ORIGIN_KEYS && deps.sources.isSource(source) && isString(page)
            && page.length <= MAX_PAGE
            ? { source: source, page: page }
            : null;
    }

    /**
     * A stored receipt, or null for anything that is not exactly one
     *
     * @param {unknown} value
     * @returns {PendingReceipt | null}
     */
    function receipt(value) {
        if (typeof value !== 'object' || value === null) {
            return null;
        }
        const kept = origin(value);
        if (kept === null) {
            return null;
        }
        const consentId = field(value, 'consentId');
        const replacesId = field(value, 'replacesId');
        const method = field(value, 'method');
        const codes = field(value, 'codes');
        const revision = field(value, 'revision');
        const decidedAt = field(value, 'decidedAt');
        const policyHash = field(value, 'policyHash');
        if (!Array.isArray(codes)) {
            return null;
        }
        /** @type {readonly unknown[]} */
        const items = codes;
        const strings = items.filter(isString);

        return isString(consentId) && (replacesId === null || isString(replacesId)) && isString(method)
            && strings.length === items.length && isInteger(revision) && isInteger(decidedAt) && isString(policyHash)
            ? Object.freeze({
                consentId: consentId,
                replacesId: replacesId,
                method: method,
                codes: Object.freeze(strings),
                revision: revision,
                decidedAt: decidedAt,
                policyHash: policyHash,
                ...kept
            })
            : null;
    }

    /**
     * @param {KeyStorage} storage
     * @returns {readonly PendingReceipt[]}
     */
    function read(storage) {
        const text = storage.getItem(KEY);
        /** @type {unknown} */
        let value;
        try {
            value = JSON.parse(text || '[]');
        } catch {
            return NONE;
        }
        if (!Array.isArray(value)) {
            return NONE;
        }
        /** @type {readonly unknown[]} */
        const items = value;
        const receipts = items.map(receipt);

        return receipts.every(function (item) {
            return item !== null;
        }) ? Object.freeze(receipts.filter(isReceipt)) : NONE;
    }

    /**
     * @param {PendingReceipt | null} value
     * @returns {value is PendingReceipt}
     */
    function isReceipt(value) {
        return value !== null;
    }

    /**
     * Writes the list back without the receipt of the given id, the added one last, the newest five kept
     *
     * @param {string} consentId
     * @param {readonly PendingReceipt[]} added
     * @returns {void}
     */
    function replace(consentId, added) {
        use(function (storage) {
            const kept = read(storage).filter(function (item) {
                return item.consentId !== consentId;
            }).concat(added).slice(-LIMIT);
            if (kept.length === 0) {
                storage.removeItem(KEY);
            } else {
                storage.setItem(KEY, JSON.stringify(kept));
            }
        }, undefined);
    }

    return Object.freeze({
        all: function () {
            return use(read, NONE);
        },
        add: function (/** @type {PendingReceipt} */ item) {
            replace(item.consentId, [item]);
        },
        remove: function (/** @type {string} */ consentId) {
            replace(consentId, NONE);
        }
    });
};
