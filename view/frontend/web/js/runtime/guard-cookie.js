/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The browser's cookie guard: a cookie or a local or session storage key a script writes is not written when the
 * visitor has not allowed its category. It stands in front of `document.cookie` with an accessor on the document
 * itself, shadowing the one it finds on the document or its prototype chain: reading is that getter, unchanged; a
 * write that passes reaches that setter with the very value the script wrote. Where the browser has the
 * asynchronous cookie store, its `set` is wrapped the same way and its `delete` is left alone. The runtime's own
 * cookie jar captured the prototype's accessor before, so the guard never stands in front of the runtime's cookie.
 *
 * Storage writes are judged in `setItem`, wrapped where the page's local and session storage find it, which in a
 * browser is the prototype both share: a call on either is judged by the kind of the storage it was made on, and
 * a call on any other storage passes as it was made. `removeItem` and `clear` are left alone. A write made by
 * assigning a property of the storage never reaches `setItem` and is not judged. The runtime's own storage keys
 * pass because the store declares them in the essential category.
 *
 * The slice is exactly `{"mode": "declared" | "strict", "unknown": "<category code>", "own": [[kind, prefix], …]}`:
 * `own` lists the prefixes of the module's own names only a tester's browser holds, which the store never declares.
 *
 * The decision, made with the consent in force at the moment of the write: a name under one of the module's own
 * prefixes for its kind passes, unreported; a write that removes the cookie passes; else the declared tracker of the write's storage kind that wins for the name decides, by whether the
 * consent allows its category; else the name is reported with its kind and the guard's mode decides — `declared`
 * lets it through, `strict` treats it as the category the settings name. A refused write is silently not made, as
 * a browser drops a cookie it rejects; the script writes it again after a decision. A write the guard cannot read
 * — no name, a name with spaces, a value that is not a string, a storage key that is not a string — passes
 * untouched: the browser decides what it means. Nothing here throws into a script that writes: a decision that
 * fails lets the write through and is logged once, and a surface that cannot be wrapped or reached is logged and
 * left as it was. Only the name is read; a value is never kept, logged or reported.
 */
parts['guard-cookie'] = function (deps) {
    'use strict';

    const doc = deps.doc;
    const win = deps.win;
    const logger = deps.logger;
    const kernel = deps.kernel;
    const declared = deps.declared;

    /** The name of a `name=value` write, between optional spaces or tabs; a name with spaces does not match */
    const NAME = /^[ \t]*([^\s;=]+)[ \t]*=/;

    /** A Max-Age a browser reads: digits, with an optional leading minus */
    const SECONDS = /^-?[0-9]+$/;

    /** The host, port included, of an absolute address that has an authority */
    const HOST = /^[a-z][a-z0-9+.-]*:\/\/(?:[^/?#@]*@)?([^/?#]*)/i;

    /**
     * What a write of a name no tracker declares does, by the guard's mode; `off` installs nothing
     *
     * @type {Readonly<Record<'off' | 'declared' | 'strict', ((category: string) => boolean) | null>>}
     */
    const MODES = Object.freeze({
        off: null,
        declared: function () {
            return true;
        },
        strict: function (category) {
            return kernel.allows(category);
        }
    });

    /**
     * The expiry attributes by lower-cased name: the slot each fills, and whether its value removes the cookie, or
     * null when a browser ignores the value. A Max-Age a browser reads decides over any Expires.
     *
     * @type {Readonly<Record<'max-age' | 'expires', readonly [0 | 1, (value: string) => boolean | null]>>}
     */
    const EXPIRY = Object.freeze({
        'max-age': Object.freeze(/** @type {const} */ ([0, function (/** @type {string} */ value) {
            return SECONDS.test(value) ? Number(value) <= 0 : null;
        }])),
        expires: Object.freeze(/** @type {const} */ ([1, function (/** @type {string} */ value) {
            const time = Date.parse(value);

            return isNaN(time) ? null : time < now();
        }]))
    });

    /** @type {unknown} */
    const slice = deps.slice;
    const mode = typeof slice === 'object' && slice !== null && 'mode' in slice ? slice.mode : null;
    const field = typeof slice === 'object' && slice !== null && 'unknown' in slice ? slice.unknown : null;
    const category = typeof field === 'string' ? field : '';
    const listed = typeof slice === 'object' && slice !== null && 'own' in slice ? prefixes(slice.own) : null;
    const unknown = typeof mode === 'string' && owns(MODES, mode) && category !== '' && listed !== null
        ? MODES[mode]
        : undefined;
    let failing = false;

    if (unknown === undefined || listed === null) {
        logger.warn('The cookie guard settings are not a mode, an unknown-name category and the module\'s own '
            + 'prefixes; the guard is off');

        return;
    }
    if (unknown === null) {
        return;
    }
    const decide = unknown;
    const own = listed;

    /**
     * @template {object} M
     * @param {M} map
     * @param {string} key
     * @returns {key is Extract<keyof M, string>}
     */
    function owns(map, key) {
        return Object.prototype.hasOwnProperty.call(map, key);
    }

    /**
     * The module's own prefixes from the slice: a list of `[kind, prefix]` pairs, each prefix a non-empty string;
     * anything else is null
     *
     * @param {unknown} value
     * @returns {readonly (readonly [BrowserKind, string])[] | null}
     */
    function prefixes(value) {
        if (!Array.isArray(value)) {
            return null;
        }
        /** @type {(readonly [BrowserKind, string])[]} */
        const found = [];
        /** @type {readonly unknown[]} */
        const items = value;
        for (let index = 0; index < items.length; index++) {
            const item = items[index];
            /** @type {readonly unknown[]} */
            const pair = Array.isArray(item) && item.length === 2 ? item : [];
            const kind = pair[0];
            const prefix = pair[1];
            if ((kind !== 'cookie' && kind !== 'local_storage' && kind !== 'session_storage')
                || typeof prefix !== 'string' || prefix === '') {
                return null;
            }
            found.push(Object.freeze(/** @type {const} */ ([kind, prefix])));
        }

        return Object.freeze(found);
    }

    /**
     * Whether the module itself writes the name in a store of the kind, under a prefix the store never declares
     *
     * @param {string} name
     * @param {BrowserKind} kind
     * @returns {boolean}
     */
    function isOwn(name, kind) {
        return own.some(function (entry) {
            return entry[0] === kind && name.indexOf(entry[1]) === 0;
        });
    }

    /**
     * The time now in Unix milliseconds, from the page's own clock
     *
     * @returns {number}
     */
    function now() {
        return win.performance.timeOrigin + win.performance.now();
    }

    /**
     * Whether a write of the name to a store of the kind may be made; whether it removes the name is asked only when
     * that decides
     *
     * @template T
     * @param {string} name
     * @param {BrowserKind} kind
     * @param {(write: T) => boolean} removes
     * @param {T} write
     * @returns {boolean}
     */
    function passes(name, kind, removes, write) {
        if (isOwn(name, kind)) {
            return true;
        }
        const tracker = declared.match(name, kind);
        if (tracker !== null && kernel.allows(tracker[2])) {
            return true;
        }
        if (removes(write)) {
            return true;
        }
        if (tracker !== null) {
            return false;
        }
        const script = doc.currentScript;
        const host = script !== null && 'src' in script ? HOST.exec(script.src) : null;
        deps.report([name], kind, (host !== null && host[1]) || '');

        return decide(category);
    }

    /**
     * A storage write never removes its key: removal is `removeItem`, which the guard leaves alone
     *
     * @returns {boolean}
     */
    function keeps() {
        return false;
    }

    /**
     * Steps aside for a decision that threw: the write is made, and the first failure is logged
     *
     * @param {unknown} error
     * @returns {boolean}
     */
    function failed(error) {
        if (!failing) {
            failing = true;
            logger.error('The cookie guard failed; cookies are written unguarded', error);
        }

        return true;
    }

    /**
     * Whether a `document.cookie` write expires the cookie, read from its attributes as a browser reads them
     *
     * @param {string} text
     * @returns {boolean}
     */
    function removesText(text) {
        /** @type {[boolean | null, boolean | null]} */
        const found = [null, null];
        const attributes = text.split(';');
        for (let index = 1; index < attributes.length; index++) {
            const attribute = attributes[index] || '';
            const at = attribute.indexOf('=');
            const key = at === -1 ? '' : attribute.slice(0, at).trim().toLowerCase();
            const expiry = owns(EXPIRY, key) ? EXPIRY[key] : null;
            const removes = expiry === null ? null : expiry[1](attribute.slice(at + 1).trim());
            if (expiry !== null && removes !== null) {
                found[expiry[0]] = removes;
            }
        }

        return found[0] === null ? found[1] === true : found[0];
    }

    /**
     * Whether a cookie store write removes the cookie: an options object whose expiry is past
     *
     * @param {unknown} init
     * @returns {boolean}
     */
    function removesInit(init) {
        const expires = typeof init === 'object' && init !== null && 'expires' in init ? init.expires : null;

        return typeof expires === 'number' && expires < now();
    }

    /**
     * Defines a property, or logs that it cannot and leaves the target as it was
     *
     * @param {object} target
     * @param {string} key
     * @param {PropertyDescriptor} descriptor
     * @param {string} what
     * @returns {void}
     */
    function install(target, key, descriptor, what) {
        try {
            Object.defineProperty(target, key, descriptor);
        } catch (error) {
            logger.warn('The cookie guard cannot wrap ' + what + '; it is left unguarded', error);
        }
    }

    /** @type {PropertyDescriptor | undefined} */
    let accessor;

    /** @type {unknown} */
    let target = doc;
    while (accessor === undefined && typeof target === 'object' && target !== null) {
        accessor = Object.getOwnPropertyDescriptor(target, 'cookie');
        target = Object.getPrototypeOf(target);
    }
    const read = accessor === undefined ? undefined : accessor.get;
    const write = accessor === undefined ? undefined : accessor.set;
    if (accessor === undefined || read === undefined || write === undefined) {
        logger.warn('The cookie guard found no cookie accessor on the document; it is left unguarded');
    } else {
        install(doc, 'cookie', {
            configurable: true,
            enumerable: accessor.enumerable === true,
            get: read,
            /**
             * @this {unknown}
             * @param {unknown} value
             * @returns {void}
             */
            set: function (value) {
                let allowed = true;
                if (typeof value === 'string') {
                    try {
                        const found = NAME.exec(value);
                        const name = found === null ? undefined : found[1];
                        allowed = name === undefined || passes(name, 'cookie', removesText, value);
                    } catch (error) {
                        allowed = failed(error);
                    }
                }
                if (allowed) {
                    write.call(this, value);
                }
            }
        }, 'the document cookie');
    }

    /** @type {unknown} */
    const store = win.cookieStore;
    if (typeof store === 'object' && store !== null && 'set' in store && typeof store.set === 'function') {
        const set = store.set;
        install(store, 'set', {
            configurable: true,
            enumerable: true,
            writable: true,
            /**
             * `set(name, value)` writes a cookie for the session; `set(options)` may also expire one
             *
             * @this {unknown}
             * @returns {unknown}
             */
            value: function () {
                let allowed = true;
                try {
                    const first = arguments[0];
                    const name = arguments.length > 1
                        ? first
                        : (typeof first === 'object' && first !== null && 'name' in first ? first.name : null);
                    allowed = typeof name !== 'string' || name === '' || passes(name, 'cookie', removesInit, first);
                } catch (error) {
                    allowed = failed(error);
                }

                return allowed ? Reflect.apply(set, this, arguments) : Promise.resolve();
            }
        }, 'the cookie store');
    }

    /** The page's storages the guard judges: the kind each holds, and the window's name for it */
    const STORES = Object.freeze(/** @type {const} */ ([
        ['local_storage', 'localStorage'],
        ['session_storage', 'sessionStorage']
    ]));

    /**
     * The storages the page could reach, each to the kind of what it holds; a window without one has nothing to judge
     *
     * @type {Map<unknown, Exclude<BrowserKind, 'cookie'>>}
     */
    const kinds = new Map();
    STORES.forEach(function (entry) {
        try {
            /** @type {unknown} */
            const storage = win[entry[1]];
            if (typeof storage === 'object' && storage !== null) {
                kinds.set(storage, entry[0]);
            }
        } catch (error) {
            logger.warn('The cookie guard cannot reach ' + entry[1] + '; writes to it are left unguarded', error);
        }
    });

    /**
     * The object that holds the storage's `setItem` as a method, and that method: the storage itself or the first
     * of its prototypes that has one; a stored item named `setItem` is a string, not the method
     *
     * @param {unknown} storage
     * @returns {[object, Function] | null}
     */
    function setItemOf(storage) {
        /** @type {unknown} */
        let target = storage;
        while (typeof target === 'object' && target !== null) {
            const found = Object.getOwnPropertyDescriptor(target, 'setItem');
            const method = found === undefined ? undefined : found.value;
            if (typeof method === 'function') {
                return [target, method];
            }
            target = Object.getPrototypeOf(target);
        }

        return null;
    }

    /** @type {Set<object>} */
    const wrapped = new Set();
    kinds.forEach(function (_kind, storage) {
        const holder = setItemOf(storage);
        if (holder === null) {
            logger.warn('The cookie guard found no setItem on a storage; writes to it are left unguarded');

            return;
        }
        const owner = holder[0];
        const setItem = holder[1];
        if (wrapped.has(owner)) {
            return;
        }
        wrapped.add(owner);
        install(owner, 'setItem', {
            configurable: true,
            enumerable: true,
            writable: true,
            /**
             * `setItem(key, value)` on the storage it was called on
             *
             * @this {unknown}
             * @returns {unknown}
             */
            value: function () {
                let allowed = true;
                try {
                    const kind = kinds.get(this);
                    const key = arguments[0];
                    allowed = kind === undefined || typeof key !== 'string' || key === ''
                        || passes(key, kind, keeps, undefined);
                } catch (error) {
                    allowed = failed(error);
                }

                return allowed ? Reflect.apply(setItem, this, arguments) : undefined;
            }
        }, 'storage writes');
    });
};
