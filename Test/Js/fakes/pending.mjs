/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A pending-receipts store in memory: the receipts in the order they were added, one per consent id. A store
 * that does nothing keeps nothing, as the real one does where storage is refused; a method named in `throwing`
 * throws instead.
 */

/**
 * @typedef {object} PendingOptions
 * @property {boolean} [inert] keeps nothing and answers an empty list
 * @property {('all' | 'add' | 'remove')[]} [throwing] the methods that throw
 */

/**
 * @param {readonly PendingReceipt[]} [initial]
 * @param {PendingOptions} [options]
 * @returns {PendingReceipts & {items: PendingReceipt[]}}
 */
export function fakePending(initial = [], options = {}) {
    const throwing = new Set(options.throwing ?? []);
    /** @type {PendingReceipt[]} */
    const items = options.inert === true ? [] : initial.slice();

    /**
     * @param {'all' | 'add' | 'remove'} method
     * @returns {void}
     */
    function call(method) {
        if (throwing.has(method)) {
            throw new Error('The pending store\'s ' + method + ' is broken');
        }
    }

    /**
     * @param {string} consentId
     * @returns {void}
     */
    function without(consentId) {
        const index = items.findIndex(function (item) {
            return item.consentId === consentId;
        });
        if (index !== -1) {
            items.splice(index, 1);
        }
    }

    return {
        items: items,
        all: function () {
            call('all');

            return items.slice();
        },
        add: function (receipt) {
            call('add');
            if (options.inert !== true) {
                without(receipt.consentId);
                items.push(receipt);
            }
        },
        remove: function (consentId) {
            call('remove');
            without(consentId);
        }
    };
}
