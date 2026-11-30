/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The runtime config document, version 1: parsed field by field into a deeply frozen config, or refused with the
 * path of the first field that broke. Nothing is cast; each part's own slice is copied as plain data and left for
 * that part to parse.
 *
 * A test request's document also carries what the storefront check needs: `endpoints.check`, `ui.check` and the
 * agent's module under `ui.modules.check`. Only the module's address is parsed here, as the UI loader imports it; the
 * other two are the agent's to read, and an ordinary document carries none of the three.
 */
parts['config'] = function (deps) {
    'use strict';

    const MODELS = Object.freeze(/** @type {const} */ (['opt_in', 'opt_out', 'notice']));
    const SAME_SITES = Object.freeze(/** @type {const} */ (['Lax', 'Strict', 'None']));
    const TRIGGERS = Object.freeze(/** @type {const} */ (['float', 'footer']));

    /** The cookie spells a revision in at most nine digits */
    const MAX_REVISION = 999999999;
    const MAX_CATEGORIES = 32;
    const MAX_DOMAIN = 254;
    const MAX_ADDRESS = 2048;

    /** How deep a part's slice may nest */
    const MAX_DEPTH = 32;

    const POLICY_HASH = /^(?:[0-9a-f]{64})?$/;

    /** A cookie-name token: letters, digits and the punctuation a token allows */
    const COOKIE_NAME = /^[!#$%&'*+\-.^_`|~0-9A-Za-z]+$/;

    /** A slash, then printable ASCII and spaces without `;`, which would end the attribute */
    const COOKIE_PATH = /^\/[\x20-\x3A\x3C-\x7E]*$/;

    /** A host with an optional leading dot */
    const COOKIE_DOMAIN = /^\.?[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*$/;

    /** What an origin the caller names must look like to own an address */
    const ORIGIN = /^https?:\/\/[a-z0-9-]+(?:\.[a-z0-9-]+)*(?::[0-9]{1,5})?$/;

    /** An absolute `https` address on any host */
    const HTTPS_ADDRESS = /^https:\/\/[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*(?::[0-9]{1,5})?\/[\x21-\x7E]*$/;

    /** Printable ASCII without spaces */
    const ADDRESS_CHARACTERS = /^[\x21-\x7E]+$/;

    /** A part code: a lower-case letter, then lower-case letters, digits, `_` and `-` */
    const PART_CODE = /^[a-z][a-z0-9_-]{0,63}$/;

    const DOCUMENT_KEYS = Object.freeze([
        'v', 'model', 'revision', 'lifetime', 'policyHash', 'privacySignal', 'reloadOnWithdraw', 'log', 'test',
        'categories', 'cookie', 'endpoints', 'ui', 'parts'
    ]);
    const CATEGORY_KEYS = Object.freeze(['code', 'essential']);
    const COOKIE_KEYS = Object.freeze(['name', 'path', 'domain', 'secure', 'sameSite']);
    const ENDPOINT_KEYS = Object.freeze(['decisions', 'observations', 'declaration', 'check']);
    const UI_KEYS = Object.freeze(['modules', 'styles', 'trigger', 'options', 'check']);
    const MODULE_KEYS = Object.freeze(['banner', 'preferences', 'declaration', 'embed', 'trigger', 'check']);

    /** The path of the first field that broke, carried out of the nested readers */
    class Refusal extends Error {
        /**
         * @param {string} path
         */
        constructor(path) {
            super(path);
            this.path = path;
        }
    }

    /**
     * @param {string} path
     * @returns {never}
     */
    function refuse(path) {
        throw new Refusal(path);
    }

    /**
     * @param {unknown} value
     * @returns {value is Readonly<Record<string, unknown>>}
     */
    function isRecord(value) {
        return typeof value === 'object' && value !== null && !Array.isArray(value);
    }

    /**
     * @param {unknown} value
     * @param {string} path
     * @returns {Readonly<Record<string, unknown>>}
     */
    function record(value, path) {
        return isRecord(value) ? value : refuse(path);
    }

    /**
     * @param {unknown} value
     * @param {string} path
     * @returns {readonly unknown[]}
     */
    function list(value, path) {
        return Array.isArray(value) ? value : refuse(path);
    }

    /**
     * An own field of the object; an inherited one counts as missing
     *
     * @param {Readonly<Record<string, unknown>>} object
     * @param {string} key
     * @returns {unknown}
     */
    function own(object, key) {
        return Object.prototype.hasOwnProperty.call(object, key) ? object[key] : undefined;
    }

    /**
     * Refuses the first field the object holds beyond the known ones
     *
     * @param {Readonly<Record<string, unknown>>} object
     * @param {readonly string[]} keys
     * @param {string} path
     * @returns {void}
     */
    function onlyKeys(object, keys, path) {
        const extra = Object.keys(object).find(function (key) {
            return keys.indexOf(key) === -1;
        });
        if (extra !== undefined) {
            refuse(path + '.' + extra);
        }
    }

    /**
     * @param {unknown} value
     * @param {string} path
     * @param {number} min
     * @param {number} max
     * @returns {number}
     */
    function integer(value, path, min, max) {
        return typeof value === 'number' && Number.isSafeInteger(value) && value >= min && value <= max
            ? value
            : refuse(path);
    }

    /**
     * @param {unknown} value
     * @param {string} path
     * @returns {boolean}
     */
    function flag(value, path) {
        return typeof value === 'boolean' ? value : refuse(path);
    }

    /**
     * @param {unknown} value
     * @param {string} path
     * @param {(text: string) => boolean} accepts
     * @returns {string}
     */
    function text(value, path, accepts) {
        return typeof value === 'string' && accepts(value) ? value : refuse(path);
    }

    /**
     * @template {string} T
     * @param {unknown} value
     * @param {string} path
     * @param {readonly T[]} allowed
     * @returns {T}
     */
    function oneOf(value, path, allowed) {
        const found = allowed.find(function (candidate) {
            return candidate === value;
        });

        return found === undefined ? refuse(path) : found;
    }

    /**
     * @param {RegExp} pattern
     * @returns {(value: string) => boolean}
     */
    function matching(pattern) {
        return function (value) {
            return pattern.test(value);
        };
    }

    /**
     * The active categories: one to 32, codes in the grammar and unique, exactly one essential
     *
     * @param {unknown} value
     * @param {string} path
     * @returns {readonly PolicyCategory[]}
     */
    function categories(value, path) {
        const items = list(value, path);
        if (items.length === 0 || items.length > MAX_CATEGORIES) {
            refuse(path);
        }

        /** @type {string[]} */
        const codes = [];
        let essentials = 0;
        const parsed = items.map(function (item, index) {
            const at = path + '[' + index + ']';
            const category = record(item, at);
            const code = text(own(category, 'code'), at + '.code', deps.consent.isCode);
            if (codes.indexOf(code) !== -1) {
                refuse(at + '.code');
            }
            codes.push(code);
            const essential = flag(own(category, 'essential'), at + '.essential');
            if (essential) {
                essentials++;
            }
            if (essentials > 1) {
                refuse(at + '.essential');
            }
            onlyKeys(category, CATEGORY_KEYS, at);

            return Object.freeze({ code: code, essential: essential });
        });
        if (essentials !== 1) {
            refuse(path);
        }

        return Object.freeze(parsed);
    }

    /**
     * The consent cookie's name, path, domain, `Secure` and `SameSite`; `SameSite=None` needs `Secure`, as
     * browsers drop such a cookie otherwise
     *
     * @param {unknown} value
     * @param {string} path
     * @returns {CookieSettings}
     */
    function cookie(value, path) {
        const settings = record(value, path);
        const name = text(own(settings, 'name'), path + '.name', matching(COOKIE_NAME));
        const cookiePath = text(own(settings, 'path'), path + '.path', matching(COOKIE_PATH));
        const domain = text(own(settings, 'domain'), path + '.domain', function (candidate) {
            return candidate === '' || (candidate.length <= MAX_DOMAIN && COOKIE_DOMAIN.test(candidate));
        });
        const secure = flag(own(settings, 'secure'), path + '.secure');
        const sameSite = oneOf(own(settings, 'sameSite'), path + '.sameSite', SAME_SITES);
        if (sameSite === 'None' && !secure) {
            refuse(path + '.sameSite');
        }
        onlyKeys(settings, COOKIE_KEYS, path);

        return Object.freeze({ name: name, path: cookiePath, domain: domain, secure: secure, sameSite: sameSite });
    }

    /**
     * The checks of the two kinds of address against the origins the caller names
     *
     * @param {readonly string[]} origins
     * @returns {{own: (address: string) => boolean, served: (address: string) => boolean}}
     */
    function addresses(origins) {
        const owners = origins.filter(matching(ORIGIN));

        /**
         * @param {string} address
         * @returns {boolean}
         */
        function wellFormed(address) {
            return address.length <= MAX_ADDRESS && ADDRESS_CHARACTERS.test(address);
        }

        /**
         * An absolute address of one of the origins: the runtime sends a visitor's choice there
         *
         * @param {string} address
         * @returns {boolean}
         */
        function ownAddress(address) {
            return wellFormed(address) && owners.some(function (origin) {
                return address.startsWith(origin + '/');
            });
        }

        /**
         * An address of one of the origins or any `https` address: which hosts may serve a static file is the
         * page's content security policy's to say
         *
         * @param {string} address
         * @returns {boolean}
         */
        function servedAddress(address) {
            return ownAddress(address) || (wellFormed(address) && HTTPS_ADDRESS.test(address));
        }

        return { own: ownAddress, served: servedAddress };
    }

    /**
     * @param {unknown} value
     * @param {string} path
     * @param {(address: string) => boolean} ownAddress
     * @returns {Endpoints}
     */
    function endpoints(value, path, ownAddress) {
        const all = record(value, path);
        const parsed = {
            decisions: text(own(all, 'decisions'), path + '.decisions', ownAddress),
            observations: text(own(all, 'observations'), path + '.observations', ownAddress),
            declaration: text(own(all, 'declaration'), path + '.declaration', ownAddress)
        };
        onlyKeys(all, ENDPOINT_KEYS, path);

        return Object.freeze(parsed);
    }

    /**
     * @param {unknown} value
     * @param {string} path
     * @param {(address: string) => boolean} served
     * @returns {UiSettings}
     */
    function ui(value, path, served) {
        const settings = record(value, path);
        const modulesPath = path + '.modules';
        const modules = record(own(settings, 'modules'), modulesPath);

        /**
         * @param {string} key
         * @returns {string}
         */
        function module(key) {
            return text(own(modules, key), modulesPath + '.' + key, served);
        }
        const parsedModules = Object.freeze({
            banner: module('banner'),
            preferences: module('preferences'),
            declaration: module('declaration'),
            embed: module('embed'),
            trigger: module('trigger'),
            check: own(modules, 'check') === undefined ? undefined : module('check')
        });
        onlyKeys(modules, MODULE_KEYS, modulesPath);
        const styles = text(own(settings, 'styles'), path + '.styles', served);
        const trigger = oneOf(own(settings, 'trigger'), path + '.trigger', TRIGGERS);
        const options = flatOptions(own(settings, 'options'), path + '.options');
        onlyKeys(settings, UI_KEYS, path);

        return Object.freeze({ modules: parsedModules, styles: styles, trigger: trigger, options: options });
    }

    /**
     * A flat record of strings, finite numbers and booleans
     *
     * @param {unknown} value
     * @param {string} path
     * @returns {Readonly<Record<string, string | number | boolean>>}
     */
    function flatOptions(value, path) {
        const options = record(value, path);

        return Object.freeze(Object.fromEntries(Object.keys(options).map(function (key) {
            const option = options[key];
            if (typeof option === 'string'
                || typeof option === 'boolean'
                || (typeof option === 'number' && Number.isFinite(option))
            ) {
                return [key, option];
            }

            return refuse(path + '.' + key);
        })));
    }

    /**
     * One slice per part code, each copied as frozen plain data
     *
     * @param {unknown} value
     * @param {string} path
     * @returns {Readonly<Record<string, unknown>>}
     */
    function slices(value, path) {
        const all = record(value, path);

        return Object.freeze(Object.fromEntries(Object.keys(all).map(function (code) {
            const at = path + '.' + code;
            if (!PART_CODE.test(code)) {
                refuse(at);
            }

            return [code, frozenData(all[code], at, 0)];
        })));
    }

    /**
     * A frozen copy of plain data: null, strings, booleans, finite numbers, lists and records of them
     *
     * @param {unknown} value
     * @param {string} path
     * @param {number} depth
     * @returns {unknown}
     */
    function frozenData(value, path, depth) {
        if (value === null || typeof value === 'string' || typeof value === 'boolean') {
            return value;
        }
        if (typeof value === 'number' && Number.isFinite(value)) {
            return value;
        }
        if (depth >= MAX_DEPTH) {
            return refuse(path);
        }
        if (Array.isArray(value)) {
            return Object.freeze(list(value, path).map(function (item, index) {
                return frozenData(item, path + '[' + index + ']', depth + 1);
            }));
        }
        if (isRecord(value)) {
            return Object.freeze(Object.fromEntries(Object.keys(value).map(function (key) {
                return [key, frozenData(value[key], path + '.' + key, depth + 1)];
            })));
        }

        return refuse(path);
    }

    /**
     * @param {unknown} raw
     * @param {readonly string[]} origins
     * @returns {RuntimeConfig}
     */
    function documentOf(raw, origins) {
        const doc = record(raw, '$');
        if (own(doc, 'v') !== 1) {
            refuse('$.v');
        }
        const model = oneOf(own(doc, 'model'), '$.model', MODELS);
        const revision = integer(own(doc, 'revision'), '$.revision', 1, MAX_REVISION);
        const lifetime = integer(own(doc, 'lifetime'), '$.lifetime', 1, Number.MAX_SAFE_INTEGER);
        const policyHash = text(own(doc, 'policyHash'), '$.policyHash', matching(POLICY_HASH));
        const privacySignal = flag(own(doc, 'privacySignal'), '$.privacySignal');
        const reloadOnWithdraw = flag(own(doc, 'reloadOnWithdraw'), '$.reloadOnWithdraw');
        const log = flag(own(doc, 'log'), '$.log');
        const test = flag(own(doc, 'test'), '$.test');
        const parsedCategories = categories(own(doc, 'categories'), '$.categories');
        const parsedCookie = cookie(own(doc, 'cookie'), '$.cookie');
        const check = addresses(origins);
        const parsedEndpoints = endpoints(own(doc, 'endpoints'), '$.endpoints', check.own);
        const parsedUi = ui(own(doc, 'ui'), '$.ui', check.served);
        const parsedParts = slices(own(doc, 'parts'), '$.parts');
        onlyKeys(doc, DOCUMENT_KEYS, '$');

        return Object.freeze({
            v: /** @type {const} */ (1),
            model: model,
            revision: revision,
            lifetime: lifetime,
            policyHash: policyHash,
            privacySignal: privacySignal,
            reloadOnWithdraw: reloadOnWithdraw,
            log: log,
            test: test,
            categories: parsedCategories,
            cookie: parsedCookie,
            endpoints: parsedEndpoints,
            ui: parsedUi,
            parts: parsedParts
        });
    }

    /**
     * The config the document describes, or the path of the first field that broke
     *
     * Addresses are checked against the origins the caller names, the page's own at least: every endpoint is an
     * address of one of them, every static file one of theirs or any `https` address.
     *
     * @param {unknown} raw what `JSON.parse` returned
     * @param {ConfigOptions} options
     * @returns {ConfigResult}
     */
    function parse(raw, options) {
        try {
            return Object.freeze({ ok: /** @type {const} */ (true), config: documentOf(raw, options.origins) });
        } catch (error) {
            if (error instanceof Refusal) {
                return Object.freeze({ ok: /** @type {const} */ (false), reason: error.path });
            }
            throw error;
        }
    }

    return Object.freeze({ parse: parse });
};
