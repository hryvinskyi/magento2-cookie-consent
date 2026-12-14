/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The runtime config document, version 2: parsed field by field into a deeply frozen config, or refused with the
 * path of the first field that broke. Nothing is cast; each part's own slice is copied as plain data and left for
 * that part to parse. `active` lists the codes of the parts the page starts, a part without a slice among them.
 *
 * Each record of the document states its fields once, as the key and the reader of its value, in the order they are
 * checked. One reader of records does what every record needs: it refuses a value that is not a record, reads each
 * field it is asked for as an own field (an inherited one counts as missing), and once the record is read refuses the
 * first field the record holds beyond the ones it was asked for. A rule across fields runs after the fields it joins
 * and before that check.
 *
 * A test request's document also carries what the storefront check needs: `endpoints.check`, `ui.check` and the
 * agent's module under `ui.modules.check`. Only the module's address is parsed here, as the UI loader imports it; the
 * other two are the agent's to read, so their records allow them without reading them, and an ordinary document
 * carries none of the three.
 */
parts['config'] = function (deps) {
    'use strict';

    const freeze = Object.freeze;

    const MODELS = freeze(/** @type {const} */ (['opt_in', 'opt_out', 'notice']));
    const SAME_SITES = freeze(/** @type {const} */ (['Lax', 'Strict', 'None']));
    const TRIGGERS = freeze(/** @type {const} */ (['float', 'footer']));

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
     * @returns {readonly unknown[]}
     */
    function list(value, path) {
        return Array.isArray(value) ? value : refuse(path);
    }

    /**
     * A string, a boolean or a finite number
     *
     * @param {unknown} value
     * @returns {value is string | number | boolean}
     */
    function isScalar(value) {
        return typeof value === 'string'
            || typeof value === 'boolean'
            || (typeof value === 'number' && Number.isFinite(value));
    }

    /**
     * The reader of a record whose fields `read` asks for, in the order it asks; the record is refused at the first
     * field it holds beyond those and the one it may hold unread
     *
     * @template T
     * @param {(at: FieldOf, path: string) => T} read
     * @param {string} [unread] a field the record may hold that is somebody else's to read
     * @returns {FieldReader<Readonly<T>>}
     */
    function record(read, unread) {
        return function (value, path) {
            const object = isRecord(value) ? value : refuse(path);
            const asked = [unread];
            const result = read(function (key, field) {
                asked.push(key);

                return field(Object.prototype.hasOwnProperty.call(object, key) ? object[key] : undefined, path + '.' + key);
            }, path);
            const extra = Object.keys(object).find(function (key) {
                return !asked.includes(key);
            });

            return extra === undefined ? freeze(result) : refuse(path + '.' + extra);
        };
    }

    /**
     * @param {number} min
     * @param {number} max
     * @returns {FieldReader<number>}
     */
    function integer(min, max) {
        return function (value, path) {
            return typeof value === 'number' && Number.isSafeInteger(value) && value >= min && value <= max
                ? value
                : refuse(path);
        };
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
     * @param {(text: string) => boolean} accepts
     * @returns {FieldReader<string>}
     */
    function text(accepts) {
        return function (value, path) {
            return typeof value === 'string' && accepts(value) ? value : refuse(path);
        };
    }

    /**
     * @template T
     * @param {readonly T[]} allowed
     * @returns {FieldReader<T>}
     */
    function oneOf(allowed) {
        return function (value, path) {
            const found = allowed.find(function (candidate) {
                return candidate === value;
            });

            return found === undefined ? refuse(path) : found;
        };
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
     * An address of one of the origins the caller names, the runtime sends a visitor's choice there; with `https`,
     * also any `https` address, as which hosts may serve a static file is the page's content security policy's to say
     *
     * @param {readonly string[]} origins
     * @param {boolean} https
     * @returns {FieldReader<string>}
     */
    function address(origins, https) {
        const owners = origins.filter(matching(ORIGIN));

        return text(function (candidate) {
            return candidate.length <= MAX_ADDRESS
                && ADDRESS_CHARACTERS.test(candidate)
                && (owners.some(function (origin) {
                    return candidate.startsWith(origin + '/');
                }) || (https && HTTPS_ADDRESS.test(candidate)));
        });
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
        const category = record(function (at) {
            return {
                code: at('code', function (candidate, codePath) {
                    const code = text(deps.consent.isCode)(candidate, codePath);
                    if (codes.includes(code)) {
                        refuse(codePath);
                    }
                    codes.push(code);

                    return code;
                }),
                essential: at('essential', function (candidate, essentialPath) {
                    const essential = flag(candidate, essentialPath);
                    if (essential && ++essentials > 1) {
                        refuse(essentialPath);
                    }

                    return essential;
                })
            };
        });
        const parsed = items.map(function (item, index) {
            return category(item, path + '[' + index + ']');
        });

        return essentials === 1 ? freeze(parsed) : refuse(path);
    }

    /**
     * The consent cookie's name, path, domain, `Secure` and `SameSite`; `SameSite=None` needs `Secure`, as
     * browsers drop such a cookie otherwise
     */
    const cookie = record(function (at, path) {
        const settings = {
            name: at('name', text(matching(COOKIE_NAME))),
            path: at('path', text(matching(COOKIE_PATH))),
            domain: at('domain', text(function (candidate) {
                return candidate === '' || (candidate.length <= MAX_DOMAIN && COOKIE_DOMAIN.test(candidate));
            })),
            secure: at('secure', flag),
            sameSite: at('sameSite', oneOf(SAME_SITES))
        };

        return settings.sameSite === 'None' && !settings.secure ? refuse(path + '.sameSite') : settings;
    });

    /**
     * The endpoints the runtime sends to, each an address of one of the origins
     *
     * @param {FieldReader<string>} own
     * @returns {FieldReader<Endpoints>}
     */
    function endpoints(own) {
        return record(function (at) {
            return {
                decisions: at('decisions', own),
                observations: at('observations', own),
                declaration: at('declaration', own)
            };
        }, 'check');
    }

    /**
     * The UI's modules, its stylesheet, its trigger style and its options; the storefront check's module only when a
     * test request's document names it
     *
     * @param {FieldReader<string>} served
     * @returns {FieldReader<UiSettings>}
     */
    function ui(served) {
        return record(function (at) {
            return {
                modules: at('modules', record(function (module) {
                    return {
                        banner: module('banner', served),
                        preferences: module('preferences', served),
                        declaration: module('declaration', served),
                        embed: module('embed', served),
                        trigger: module('trigger', served),
                        check: module('check', function (value, path) {
                            return value === undefined ? value : served(value, path);
                        })
                    };
                })),
                styles: at('styles', served),
                trigger: at('trigger', oneOf(TRIGGERS)),
                options: at('options', flatOptions)
            };
        }, 'check');
    }

    /**
     * A flat record of strings, finite numbers and booleans
     *
     * @param {unknown} value
     * @param {string} path
     * @returns {Readonly<Record<string, string | number | boolean>>}
     */
    function flatOptions(value, path) {
        const options = isRecord(value) ? value : refuse(path);

        return freeze(Object.fromEntries(Object.keys(options).map(function (key) {
            const option = options[key];

            return isScalar(option) ? [key, option] : refuse(path + '.' + key);
        })));
    }

    const partCode = text(matching(PART_CODE));

    /**
     * The codes of the parts the page starts
     *
     * @param {unknown} value
     * @param {string} path
     * @returns {readonly string[]}
     */
    function codes(value, path) {
        return freeze(list(value, path).map(function (code, index) {
            return partCode(code, path + '[' + index + ']');
        }));
    }

    /**
     * One slice per part code, each copied as frozen plain data
     *
     * @param {unknown} value
     * @param {string} path
     * @returns {Readonly<Record<string, unknown>>}
     */
    function slices(value, path) {
        const all = isRecord(value) ? value : refuse(path);

        return freeze(Object.fromEntries(Object.keys(all).map(function (code) {
            const at = path + '.' + code;

            return [partCode(code, at), frozenData(all[code], at, 0)];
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
        if (value === null || isScalar(value)) {
            return value;
        }
        if (depth >= MAX_DEPTH) {
            return refuse(path);
        }
        if (Array.isArray(value)) {
            return freeze(list(value, path).map(function (item, index) {
                return frozenData(item, path + '[' + index + ']', depth + 1);
            }));
        }
        if (isRecord(value)) {
            return freeze(Object.fromEntries(Object.keys(value).map(function (key) {
                return [key, frozenData(value[key], path + '.' + key, depth + 1)];
            })));
        }

        return refuse(path);
    }

    /**
     * The categories granted before a decision: distinct codes of the document's non-essential categories, in their
     * display order; a document without the key grants none, as one printed before the key existed does
     *
     * @param {readonly PolicyCategory[]} policyCategories
     * @returns {FieldReader<readonly string[]>}
     */
    function grantedCodes(policyCategories) {
        return function (value, path) {
            if (value === undefined) {
                return freeze([]);
            }
            const optional = policyCategories.filter(function (category) {
                return !category.essential;
            }).map(function (category) {
                return category.code;
            });
            let last = -1;

            return freeze(list(value, path).map(function (code, index) {
                const position = typeof code === 'string' ? optional.indexOf(code) : -1;
                if (position <= last) {
                    refuse(path + '[' + index + ']');
                }
                last = position;

                return /** @type {string} */ (code);
            }));
        };
    }

    /**
     * The document's fields in the order they are checked; the addresses are judged against the origins once the
     * cookie is read
     *
     * @param {unknown} raw
     * @param {readonly string[]} origins
     * @returns {RuntimeConfig}
     */
    function documentOf(raw, origins) {
        return record(function (at) {
            /** @type {readonly PolicyCategory[]} the categories read first, which the granted codes are judged against */
            let policyCategories = [];

            return {
                v: at('v', oneOf(/** @type {const} */ ([2]))),
                model: at('model', oneOf(MODELS)),
                revision: at('revision', integer(1, MAX_REVISION)),
                lifetime: at('lifetime', integer(1, Number.MAX_SAFE_INTEGER)),
                policyHash: at('policyHash', text(matching(POLICY_HASH))),
                privacySignal: at('privacySignal', flag),
                reloadOnWithdraw: at('reloadOnWithdraw', flag),
                log: at('log', flag),
                test: at('test', flag),
                categories: policyCategories = at('categories', categories),
                grantedBeforeDecision: at('grantedBeforeDecision', grantedCodes(policyCategories)),
                cookie: at('cookie', cookie),
                endpoints: at('endpoints', endpoints(address(origins, false))),
                ui: at('ui', ui(address(origins, true))),
                active: at('active', codes),
                parts: at('parts', slices)
            };
        })(raw, '$');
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
            return freeze({ ok: /** @type {const} */ (true), config: documentOf(raw, options.origins) });
        } catch (error) {
            if (error instanceof Refusal) {
                return freeze({ ok: /** @type {const} */ (false), reason: error.path });
            }
            throw error;
        }
    }

    return freeze({ parse: parse });
};
