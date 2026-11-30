/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Reads, writes and removes cookies through the document's original cookie accessor, taken from its prototype
 * chain when the jar is made: a wrapper installed on the document's cookie later neither sees nor stops the
 * runtime's own cookie.
 */
parts['cookie-jar'] = function (deps) {
    'use strict';

    const doc = deps.doc;
    const attributes = deps.attributes;
    const EXPIRED = '; Path=/; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Max-Age=0';
    const accessor = original();

    /**
     * @returns {{get: () => unknown, set: (text: string) => void}}
     */
    function original() {
        /** @type {unknown} */
        let target = Object.getPrototypeOf(doc);
        while (typeof target === 'object' && target !== null) {
            const found = Object.getOwnPropertyDescriptor(target, 'cookie');
            if (found !== undefined && found.get !== undefined && found.set !== undefined) {
                return { get: found.get, set: found.set };
            }
            target = Object.getPrototypeOf(target);
        }
        throw new Error('The document has no cookie accessor');
    }

    /**
     * @param {string} text
     * @returns {void}
     */
    function set(text) {
        accessor.set.call(doc, text);
    }

    /**
     * Name and value of every cookie the page can read, in the browser's order
     *
     * @returns {[string, string][]}
     */
    function entries() {
        /** @type {unknown} */
        const text = accessor.get.call(doc);

        return (typeof text === 'string' ? text : '').split(';').map(function (pair) {
            const at = pair.indexOf('=');

            return at === -1 ? ['', pair.trim()] : [pair.slice(0, at).trim(), pair.slice(at + 1).trim()];
        });
    }

    /**
     * @param {string} name
     * @returns {string | null}
     */
    function read(name) {
        const found = entries().find(function (entry) {
            return entry[0] === name;
        });

        return found === undefined ? null : found[1];
    }

    /**
     * Writes with the configured path, domain, `Secure` and `SameSite` and an absolute expiry, then reads the
     * cookie back: false when the browser did not keep it
     *
     * @param {string} name
     * @param {string} value
     * @param {number} expiresAt unix seconds
     * @returns {boolean}
     */
    function write(name, value, expiresAt) {
        set(name + '=' + value
            + '; Path=' + attributes.path
            + (attributes.domain === '' ? '' : '; Domain=' + attributes.domain)
            + '; Expires=' + new Date(expiresAt * 1000).toUTCString()
            + (attributes.secure ? '; Secure' : '')
            + '; SameSite=' + attributes.sameSite);

        return read(name) === value;
    }

    /**
     * @returns {string[]}
     */
    function names() {
        return entries().map(function (entry) {
            return entry[0];
        }).filter(function (name, index, all) {
            return name !== '' && all.indexOf(name) === index;
        });
    }

    /**
     * Expires a name for the path `/` with no domain, with the host and with each parent domain of it, each with
     * and without a leading dot: which of them set the cookie cannot be known
     *
     * @param {string} name
     * @returns {void}
     */
    function remove(name) {
        const labels = doc.location.hostname.split('.');
        set(name + '=' + EXPIRED);
        for (let index = 0; index < Math.max(1, labels.length - 1); index++) {
            const domain = labels.slice(index).join('.');
            set(name + '=' + EXPIRED + '; Domain=' + domain);
            set(name + '=' + EXPIRED + '; Domain=.' + domain);
        }
    }

    return Object.freeze({ read: read, write: write, names: names, remove: remove });
};
