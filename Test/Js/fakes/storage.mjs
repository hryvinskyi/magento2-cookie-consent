/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/**
 * An in-memory web storage; a failing one throws from every member, as a browser's does in a private mode or a
 * blocked context
 *
 * @param {Record<string, string>} [initial]
 * @param {{failing?: boolean}} [options]
 * @returns {KeyStorage & {items: Map<string, string>, calls: number}}
 */
export function memoryStorage(initial = {}, options = {}) {
    const items = new Map(Object.entries(initial));
    const state = { calls: 0 };

    /**
     * @returns {void}
     */
    function touch() {
        state.calls++;
        if (options.failing === true) {
            throw new Error('SecurityError: storage is not available');
        }
    }

    return {
        items: items,
        get calls() {
            return state.calls;
        },
        get length() {
            touch();

            return items.size;
        },
        key: function (index) {
            touch();

            return Array.from(items.keys())[index] ?? null;
        },
        getItem: function (key) {
            touch();

            return items.get(key) ?? null;
        },
        setItem: function (key, value) {
            touch();
            items.set(key, value);
        },
        removeItem: function (key) {
            touch();
            items.delete(key);
        }
    };
}

/**
 * A page's web storages as a browser makes them: instances of one class whose members live on its prototype, so a
 * method wrapped there is called for each of them with the instance as `this`. Each call makes a new class, so a
 * wrapper installed on one page's prototype never reaches another test's storages.
 */
export function webStorages() {
    class WebStorage {
        constructor() {
            /** @type {Map<string, string>} */
            this.items = new Map();
        }

        get length() {
            return this.items.size;
        }

        /**
         * @param {number} index
         * @returns {string | null}
         */
        key(index) {
            return Array.from(this.items.keys())[index] ?? null;
        }

        /**
         * @param {string} key
         * @returns {string | null}
         */
        getItem(key) {
            return this.items.get(key) ?? null;
        }

        /**
         * @param {unknown} key
         * @param {unknown} value
         * @returns {void}
         */
        setItem(key, value) {
            this.items.set(String(key), String(value));
        }

        /**
         * @param {string} key
         * @returns {void}
         */
        removeItem(key) {
            this.items.delete(key);
        }
    }

    return {
        prototype: WebStorage.prototype,
        local: new WebStorage(),
        session: new WebStorage(),
        /** A storage of the same kind that is neither of the page's two */
        other: new WebStorage()
    };
}
