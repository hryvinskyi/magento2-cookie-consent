/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Removes what refused categories declared: every cookie and every local or session storage key whose winning
 * tracker, among all the page declares, belongs to one of them. A name no tracker matches is left alone, and so
 * is one an essential tracker wins. First-party and best effort: what it cannot reach, it leaves.
 */
parts['sweep'] = function (deps) {
    'use strict';

    /** @type {readonly (readonly [BrowserKind, NameStore])[]} */
    const STORES = Object.freeze([
        Object.freeze(/** @type {const} */ (['cookie', deps.cookieJar])),
        Object.freeze(/** @type {const} */ (['local_storage', keysOf(deps.storages.local_storage)])),
        Object.freeze(/** @type {const} */ (['session_storage', keysOf(deps.storages.session_storage)]))
    ]);

    /**
     * @param {() => KeyStorage} storage
     * @returns {NameStore}
     */
    function keysOf(storage) {
        return {
            names: function () {
                const keys = storage();
                /** @type {string[]} */
                const found = [];
                for (let index = 0; index < keys.length; index++) {
                    const key = keys.key(index);
                    if (key !== null) {
                        found.push(key);
                    }
                }

                return found;
            },
            remove: function (name) {
                storage().removeItem(name);
            }
        };
    }

    return Object.freeze({
        sweep: function (/** @type {readonly string[]} */ refusedCodes) {
            STORES.forEach(function (store) {
                try {
                    store[1].names().forEach(function (name) {
                        const winner = deps.declared.match(name, store[0]);
                        if (winner !== null && refusedCodes.indexOf(winner[2]) !== -1) {
                            store[1].remove(name);
                        }
                    });
                } catch (error) {
                    deps.logger.warn('Could not sweep ' + store[0], error);
                }
            });
        }
    });
};
