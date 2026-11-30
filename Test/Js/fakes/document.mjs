/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A document with what the runtime touches: a `cookie` accessor on its prototype, as browsers define it, backed by
 * a small cookie store that keeps one cookie per name, domain and path and drops an expired one; an element by id;
 * listeners; the visibility state; the location; the script running synchronously, none unless a test sets one.
 */

/**
 * @typedef {{name: string, value: string, path: string, domain: string, expires: number | null}} StoredCookie
 */

/**
 * What each attribute of a written cookie sets, by its lower-cased name
 *
 * @type {Readonly<Record<string, (cookie: StoredCookie, value: string) => void>>}
 */
const ATTRIBUTES = Object.freeze({
    path: function (cookie, value) {
        cookie.path = value;
    },
    domain: function (cookie, value) {
        cookie.domain = value.replace(/^\./, '');
    },
    expires: function (cookie, value) {
        cookie.expires = Date.parse(value);
    },
    'max-age': function (cookie, value) {
        cookie.expires = Number(value) <= 0 ? 0 : cookie.expires;
    }
});

/** A document whose `cookie` accessor sits on its prototype */
export class FakeDocument {
    /**
     * @param {{hostname?: string, now?: number, refuse?: boolean, elements?: Record<string, {textContent: string}>}}
     *     [options] `now` in milliseconds decides which cookies have expired; `refuse` drops every write
     */
    constructor(options = {}) {
        const hostname = options.hostname ?? 'shop.example';
        this.location = { hostname: hostname, origin: 'https://' + hostname };
        this.now = options.now ?? Date.UTC(2026, 10, 13);
        this.refuse = options.refuse ?? false;
        /** @type {Record<string, {textContent: string}>} */
        this.elements = options.elements ?? {};
        /** @type {Map<string, StoredCookie>} */
        this.jar = new Map();
        /** @type {string[]} every text written to `cookie`, in order */
        this.writes = [];
        /** @type {Map<string, (() => void)[]>} */
        this.listeners = new Map();
        this.visibilityState = 'visible';
        /** @type {{src: string} | null} the script running synchronously, if any */
        this.currentScript = null;
    }

    get cookie() {
        return Array.from(this.jar.values()).map(function (cookie) {
            return cookie.name + '=' + cookie.value;
        }).join('; ');
    }

    set cookie(text) {
        this.writes.push(text);
        if (this.refuse) {
            return;
        }
        const pieces = String(text).split(';');
        const pair = pieces[0] ?? '';
        const at = pair.indexOf('=');
        /** @type {StoredCookie} */
        const cookie = {
            name: pair.slice(0, at).trim(),
            value: pair.slice(at + 1).trim(),
            path: '/',
            domain: '',
            expires: null
        };
        pieces.slice(1).forEach(function (piece) {
            const separator = piece.indexOf('=');
            const name = (separator === -1 ? piece : piece.slice(0, separator)).trim().toLowerCase();
            const value = separator === -1 ? '' : piece.slice(separator + 1).trim();
            const apply = ATTRIBUTES[name];
            if (apply !== undefined) {
                apply(cookie, value);
            }
        });
        const key = cookie.name + '|' + cookie.domain + '|' + cookie.path;
        if (cookie.expires !== null && cookie.expires <= this.now) {
            this.jar.delete(key);
        } else {
            this.jar.set(key, cookie);
        }
    }

    /**
     * Sets a cookie as another script or another tab would
     *
     * @param {string} name
     * @param {string} value
     * @param {string} [domain]
     * @returns {void}
     */
    put(name, value, domain = '') {
        const cookie = { name: name, value: value, path: '/', domain: domain, expires: null };
        this.jar.set(name + '|' + domain + '|/', cookie);
    }

    /**
     * @param {string} id
     * @returns {{textContent: string} | null}
     */
    getElementById(id) {
        return this.elements[id] ?? null;
    }

    /**
     * A page with no elements of its own: nothing matches
     *
     * @param {string} _selector
     * @returns {unknown[]}
     */
    querySelectorAll(_selector) {
        return [];
    }

    /**
     * @param {string} type
     * @param {() => void} listener
     * @returns {void}
     */
    addEventListener(type, listener) {
        this.listeners.set(type, (this.listeners.get(type) ?? []).concat([listener]));
    }

    /**
     * @param {string} type
     * @returns {void}
     */
    dispatch(type) {
        (this.listeners.get(type) ?? []).forEach(function (listener) {
            listener();
        });
    }
}
