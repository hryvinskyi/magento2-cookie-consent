/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Keeps the platform's own cookie of its restriction mode in step with the visitor's consent, so that the
 * platform's modules follow this banner. The cookie holds a JSON object from website id to a flag, percent-encoded
 * the way the platform's own script writes it, and serves every website on the cookie domain. When every listed
 * category is allowed this website's key is set to 1, otherwise it is removed; the other websites' keys stay as
 * they are, an object left empty removes the cookie, and a value that is not such an object counts as empty.
 *
 * The cookie has no default of its own: it mirrors the consent in force. An update judges the consent it is told.
 * The default is told the model's view before any decision, which for a decided visitor is not what holds, so it
 * judges what the consent reader holds when it is called, the stored consent in that case; judging the view it is
 * told would set or remove the cookie on every page view only to undo it at once. The cookie is written only when
 * it would change, with the settings' path, domain, `Secure`, `SameSite` and a lifetime in seconds, so it is the
 * platform's cookie and not a second one. A settings slice that is not exactly the shape below registers nothing;
 * a cookie that cannot be read or written is logged once.
 */

/**
 * @typedef {object} NativeSettings
 * @property {string} name the cookie's name
 * @property {string} key this website's id, the key of its flag
 * @property {number} lifetime in seconds, at least one
 * @property {string} attributes the path, domain, `Secure` and `SameSite` of every write
 * @property {readonly string[]} required codes that must all be allowed; at least one
 */
parts['signal-native'] = function (deps) {
    'use strict';

    const doc = deps.doc;
    const logger = deps.logger;
    const NAME = /^[A-Za-z0-9_-]+$/;
    const DOMAIN = /^\.?[A-Za-z0-9.-]+$/;
    const PATH = /^\/[\x21-\x3A\x3C-\x7E]*$/;
    const SAME_SITE = /^(?:Lax|Strict|None)$/;
    let failed = false;

    /**
     * @param {unknown} value
     * @returns {value is Readonly<Record<string, unknown>>}
     */
    function isRecord(value) {
        return typeof value === 'object' && value !== null && !Array.isArray(value);
    }

    /**
     * @param {unknown} value
     * @returns {value is string}
     */
    function isCode(value) {
        return typeof value === 'string' && value !== '';
    }

    /**
     * @param {unknown} raw
     * @returns {NativeSettings | null}
     */
    function parse(raw) {
        if (!isRecord(raw)) {
            return null;
        }
        const { name, websiteId, lifetime, path, domain, secure, sameSite, required } = raw;

        if (typeof name === 'string' && NAME.test(name)
            && typeof websiteId === 'number' && Number.isSafeInteger(websiteId) && websiteId >= 0
            && typeof lifetime === 'number' && Number.isSafeInteger(lifetime) && lifetime > 0
            && typeof path === 'string' && PATH.test(path)
            && typeof domain === 'string' && (domain === '' || DOMAIN.test(domain))
            && typeof secure === 'boolean'
            && typeof sameSite === 'string' && SAME_SITE.test(sameSite)
            && Array.isArray(required) && required.length > 0
        ) {
            /** @type {readonly unknown[]} */
            const codes = required;

            if (codes.every(isCode)) {
                return {
                    name: name,
                    key: String(websiteId),
                    lifetime: lifetime,
                    attributes: '; Path=' + path + (domain === '' ? '' : '; Domain=' + domain)
                        + (secure ? '; Secure' : '') + '; SameSite=' + sameSite,
                    required: codes
                };
            }
        }

        return null;
    }

    const settings = parse(deps.settings);

    if (settings === null) {
        logger.warn('The native restriction signal has malformed settings and was not registered');

        return;
    }

    /**
     * @param {string} message
     * @param {unknown} [detail]
     * @returns {void}
     */
    function fail(message, detail) {
        if (!failed) {
            failed = true;
            logger.warn(message, detail);
        }
    }

    /**
     * The cookie's value as the browser holds it, or null when there is none
     *
     * @returns {string | null}
     */
    const read = function () {
        const prefix = settings.name + '=';
        const pair = doc.cookie.split(';').map(function (part) {
            return part.trim();
        }).find(function (part) {
            return part.startsWith(prefix);
        });

        return pair === undefined ? null : pair.slice(prefix.length);
    };

    /**
     * The website-to-flag object a cookie value holds; anything else, a value that is not valid text included,
     * holds nothing
     *
     * @param {string | null} text
     * @returns {Readonly<Record<string, unknown>>}
     */
    function flags(text) {
        if (text === null) {
            return {};
        }
        try {
            /** @type {unknown} */
            const value = JSON.parse(decodeURIComponent(text));

            return isRecord(value) ? value : {};
        } catch {
            return {};
        }
    }

    /**
     * @param {ConsentView} consent
     * @returns {void}
     */
    const apply = function (consent) {
        try {
            const allowed = settings.required.every(function (code) {
                return consent.allowed.includes(code);
            });
            const current = flags(read());

            if (allowed ? Boolean(current[settings.key]) : !(settings.key in current)) {
                return;
            }
            /** @type {[string, unknown][]} */
            const others = Object.entries(current).filter(function (entry) {
                return entry[0] !== settings.key;
            });
            if (allowed) {
                others.push([settings.key, 1]);
            }
            const text = others.length === 0 ? null : encodeURIComponent(JSON.stringify(Object.fromEntries(others)));

            doc.cookie = settings.name + '=' + (text === null ? '' : text)
                + '; Max-Age=' + (text === null ? 0 : settings.lifetime) + settings.attributes;
            if (read() !== text) {
                fail('The browser did not keep the platform restriction cookie as written', settings.name);
            }
        } catch (error) {
            fail('The platform restriction cookie could not be read or written', error);
        }
    };

    deps.signals.register({
        code: 'native',
        onDefault: function () {
            apply(deps.consent.current());
        },
        onUpdate: apply
    });
};
