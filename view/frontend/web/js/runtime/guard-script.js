/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The script guard: a script or an embed a page creates at run time is turned into a gated one before the page
 * appends it, when a blocking rule names its address and the consent in force does not allow the rule's category.
 * It stands in front of `document.createElement` with a property on the document itself. A created `script` or
 * `iframe` is watched: the address the page gives it — the `src` property or `setAttribute('src', …)` — and, on a
 * script it held back, any type given afterwards. Every other element is returned as the original call returned
 * it, after one lookup.
 *
 * A held-back script gets `type="text/plain"` and `data-consent-category`, its earlier type in `data-consent-type`
 * when that is not a classic script's, and keeps its `src`; a held-back embed gets the address in
 * `data-consent-src` instead of `src`, with `data-consent-category` and, when the rule has one, its label in
 * `data-consent-label`. Either carries the id of the merchant's stored rule that held it in `data-consent-rule`; a
 * contributed rule writes none, and takes away one an earlier rule wrote. These are the forms the server's gate
 * writes and the gates part opens once the category is allowed; the guard itself opens nothing and removes no
 * element. Left alone: an element the page marked with `data-consent-category` itself, and one whose address a rule
 * matched while the consent allowed it. Inline text is not judged here.
 *
 * On one of the store's never-block pages the guard holds nothing back and says so once in the console log. The
 * settings list those pages as absolute paths; the page is one of them when the path of its address equals one or
 * lies under one (`/checkout` covers `/checkout/cart`, not `/checkoutx`), a trailing slash on either side ignored and
 * the text compared as it is — the rule the server's gate applies to the same page. Markup the page held back by
 * hand stays held back there too: the gates part opens it, and only for an allowed category.
 *
 * Nothing here throws into the page: a write the guard fails to judge is made as the page asked and the first such
 * failure is logged; settings whose rules are not a list of address rules, or a document whose `createElement`
 * cannot be replaced, are logged once and the page is left as it was. Never-block pages that are not a list of
 * paths are logged once, and what is not a path among them is ignored.
 */
parts['guard-script'] = function (deps) {
    'use strict';

    const doc = deps.doc;
    const logger = deps.logger;
    const kernel = deps.kernel;

    /** The gate's attributes, spelled as the gates part reads them */
    const CATEGORY = 'data-consent-category';
    const TYPE = 'data-consent-type';
    const SOURCE = 'data-consent-src';

    /** What the server's gate writes for the label of a held-back embed, and for the merchant's rule that held it */
    const LABEL = 'data-consent-label';
    const RULE = 'data-consent-rule';

    /** A type a browser runs as a classic script, the empty one included, once its ends are trimmed */
    const CLASSIC = /^(((application|text)\/(x-)?(ecma|java)|text\/(j|live))script|text\/javascript1\.[0-5])?$/i;
    const UNWRAPPABLE = 'The script guard cannot wrap document.createElement; created scripts are not guarded';

    /**
     * @typedef {(name: string, value: string) => void} Put sets an attribute through the element's original method
     * @typedef {(element: Element, value: string, put: Put) => boolean} Write judges a write of an attribute;
     *     true when the page's write is made as asked
     * @typedef {(element: Element, match: RuleMatch, put: Put, address: string) => boolean} Hold turns the element
     *     into a held-back one; true when the page's address is still written to `src`
     */

    /** A run of slashes at the end of a path, which the comparison of paths ignores */
    const TRAILING = /\/+$/;

    /**
     * Whether the page's path equals one of the never-block paths or lies under one
     *
     * @param {readonly string[]} paths
     * @param {string} path
     * @returns {boolean}
     */
    function skipped(paths, path) {
        const page = path.replace(TRAILING, '');

        return paths.some(function (entry) {
            const base = entry.replace(TRAILING, '');

            return page === base || page.startsWith(base + '/');
        });
    }

    /** @type {unknown} */
    const slice = deps.slice;
    const settings = typeof slice === 'object' && slice !== null && !Array.isArray(slice) ? slice : {};

    /** @type {readonly unknown[]} */
    const items = 'rules' in settings && Array.isArray(settings.rules) ? settings.rules : [null];
    const rules = items.flatMap(
        /**
         * The item as a rule for a script or an embed address, or nothing when it is not exactly one; a stored rule's
         * id, when the item has one, is a positive whole number
         *
         * @param {unknown} item
         * @returns {BlockingRule[]}
         */
        function (item) {
            if (typeof item !== 'object' || item === null
                || !('target' in item && 'pattern' in item && 'category' in item && 'label' in item)) {
                return [];
            }
            const target = item.target;
            const id = 'id' in item ? item.id : 1;
            if (!(target === 'script_src' || target === 'embed_src') || typeof item.pattern !== 'string'
                || typeof item.category !== 'string' || typeof item.label !== 'string'
                || typeof id !== 'number' || !Number.isSafeInteger(id) || id < 1) {
                return [];
            }
            /** @type {BlockingRule} */
            const rule = { target: target, pattern: item.pattern, category: item.category, label: item.label };

            return ['id' in item ? { ...rule, id: id } : rule];
        }
    );
    if (rules.length !== items.length) {
        logger.warn('The script guard settings hold no list of script and embed address rules; the guard is off');

        return;
    }
    if (rules.length === 0) {
        return;
    }

    /** @type {readonly unknown[] | null} */
    const listed = 'skip' in settings && Array.isArray(settings.skip) ? settings.skip : null;
    const skip = (listed ?? []).filter(
        /**
         * @param {unknown} path
         * @returns {path is string}
         */
        function (path) {
            return typeof path === 'string';
        }
    );
    if (listed === null || skip.length !== listed.length) {
        logger.warn('The script guard\'s never-block pages are not a list of paths; what is not a path is ignored');
    }
    if (skip.length > 0 && skipped(skip, String(deps.win.location.pathname))) {
        logger.info('The script guard holds nothing back: this is one of the store\'s never-block pages');

        return;
    }

    const ruleSet = deps.rule.ruleSet(rules);
    const create = doc.createElement;

    /** Elements this guard held back: a later address or type given to them is judged again */
    const held = new WeakSet();

    /** Elements whose address a rule matched while the consent allowed it: never looked at again */
    const free = new WeakSet();
    let failing = false;

    /**
     * Steps aside for a judgement that threw: the write is made as asked, and the first failure is logged
     *
     * @param {unknown} error
     * @returns {boolean}
     */
    function failed(error) {
        if (!failing) {
            failing = true;
            logger.error('The script guard failed; the element is left as the page made it', error);
        }

        return true;
    }

    /**
     * Keeps a type the page gave a held-back script where the gates part restores it from: a classic script's
     * type is left out, as the server's gate leaves it out
     *
     * @param {Element} script
     * @param {string} type
     * @param {Put} put
     * @returns {void}
     */
    function remember(script, type, put) {
        if (CLASSIC.test(type.trim())) {
            script.removeAttribute(TYPE);
        } else {
            put(TYPE, type);
        }
    }

    /**
     * A write of an address, asked of the rule set; a match whose category the consent refuses now holds the
     * element back
     *
     * @param {(address: string) => RuleMatch | null} ask
     * @param {Hold} hold
     * @returns {Write}
     */
    function address(ask, hold) {
        return function (element, value, put) {
            const match = free.has(element) || (!held.has(element) && element.hasAttribute(CATEGORY))
                ? null
                : ask(value);
            if (match === null) {
                return true;
            }
            if (kernel.allows(match.category)) {
                free.add(element);

                return true;
            }
            const passes = hold(element, match, put, value);
            if (match.id === undefined) {
                element.removeAttribute(RULE);
            } else {
                put(RULE, String(match.id));
            }
            held.add(element);

            return passes;
        };
    }

    /**
     * What the guard watches on each element kind, by the element's local name: the attributes it judges, by
     * lower-cased name. Maps, so that a tag or attribute named like an object's own member finds nothing.
     *
     * @type {ReadonlyMap<string, ReadonlyMap<string, Write>>}
     */
    const KINDS = new Map([
        ['script', new Map([
            ['src', address(ruleSet.script, function (script, match, put) {
                if (!held.has(script)) {
                    const type = script.getAttribute('type');
                    if (type !== null) {
                        remember(script, type, put);
                    }
                }
                put('type', 'text/plain');
                put(CATEGORY, match.category);

                return true;
            })],
            ['type', function (script, value, put) {
                if (!held.has(script)) {
                    return true;
                }
                remember(script, value, put);

                return false;
            }]
        ])],
        ['iframe', new Map([
            ['src', address(ruleSet.embed, function (_frame, match, put, value) {
                put(SOURCE, value);
                put(CATEGORY, match.category);
                if (match.label !== '') {
                    put(LABEL, match.label);
                }

                return false;
            })]
        ])]
    ]);

    /**
     * Creates the element exactly as the original does, with the same receiver and arguments; a script or an
     * embed is watched before it is returned
     *
     * @this {unknown}
     * @returns {Element}
     */
    function createElement() {
        /** @type {Element} */
        const element = Reflect.apply(create, this, arguments);
        const writes = KINDS.get(element.localName);
        if (writes === undefined) {
            return element;
        }
        try {
            const setAttribute = element.setAttribute;

            /** @type {Put} */
            const put = function (name, value) {
                setAttribute.call(element, name, value);
            };

            /**
             * @param {unknown} name
             * @param {unknown} value
             * @returns {boolean}
             */
            const passes = function (name, value) {
                try {
                    const write = writes.get(String(name).toLowerCase());

                    return write === undefined || write(element, String(value), put);
                } catch (error) {
                    return failed(error);
                }
            };

            for (const name of writes.keys()) {
                /** @type {unknown} */
                let target = element;

                /** @type {PropertyDescriptor | undefined} */
                let found;
                while (found === undefined && typeof target === 'object' && target !== null) {
                    found = Object.getOwnPropertyDescriptor(target, name);
                    target = Object.getPrototypeOf(target);
                }
                if (found === undefined || found.get === undefined || found.set === undefined) {
                    throw new TypeError('A created ' + element.localName + ' has no ' + name + ' accessor');
                }
                const set = found.set;
                Object.defineProperty(element, name, {
                    configurable: true,
                    enumerable: found.enumerable === true,
                    get: found.get,
                    /**
                     * @this {unknown}
                     * @param {unknown} value
                     * @returns {void}
                     */
                    set: function (value) {
                        if (passes(name, value)) {
                            set.call(this, value);
                        }
                    }
                });
            }
            Object.defineProperty(element, 'setAttribute', {
                configurable: true,
                enumerable: true,
                writable: true,
                /**
                 * A call without a value is the original's to refuse
                 *
                 * @this {unknown}
                 * @param {unknown} name
                 * @param {unknown} value
                 * @returns {void}
                 */
                value: function (name, value) {
                    if (arguments.length < 2 || passes(name, value)) {
                        Reflect.apply(setAttribute, this, arguments);
                    }
                }
            });
        } catch (error) {
            failed(error);
        }

        return element;
    }

    if (typeof create !== 'function') {
        logger.warn(UNWRAPPABLE);

        return;
    }
    try {
        Object.defineProperty(doc, 'createElement', {
            configurable: true,
            enumerable: true,
            writable: true,
            value: createElement
        });
    } catch (error) {
        logger.warn(UNWRAPPABLE, error);
    }
};
