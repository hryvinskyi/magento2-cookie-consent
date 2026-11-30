/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The browser's asynchronous cookie store as far as the runtime touches it: `set` and `delete` live on the
 * prototype, as browsers define them, and write every call into the `calls` of the store they were called on —
 * the method, a plain copy of its arguments and how many there were.
 */

/**
 * @typedef {object} StoreCall
 * @property {'set' | 'delete'} method
 * @property {unknown} args
 * @property {number} count
 */

export class FakeCookieStore {
    constructor() {
        /** @type {StoreCall[]} */
        this.calls = [];
    }

    /**
     * @param {...unknown} args
     * @returns {Promise<void>}
     */
    set(...args) {
        return this.record('set', args);
    }

    /**
     * @param {...unknown} args
     * @returns {Promise<void>}
     */
    delete(...args) {
        return this.record('delete', args);
    }

    /**
     * @param {'set' | 'delete'} method
     * @param {unknown[]} args
     * @returns {Promise<void>}
     */
    record(method, args) {
        /** @type {unknown} */
        const copy = JSON.parse(JSON.stringify(args));
        this.calls.push({ method: method, args: copy, count: args.length });

        return Promise.resolve();
    }
}
