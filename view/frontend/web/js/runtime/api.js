/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Everything outside the runtime reaches the consent through what this part publishes: the frozen global
 * `hryvinskyiCookieConsent`, the document events `hryvinskyi-cookie-consent:ready` and `:changed`, and clicks on
 * elements marked with `data-consent-action`. A name already taken on the window is left alone and logged.
 *
 * What a caller passes is untrusted: only strings reach the kernel as codes, anything else is refused as an
 * invalid code; a decision's source is one of the known sources, and anything else, or none, is `api`. A click's
 * source is read from `data-consent-source` on the marked element or its nearest ancestor that has one. What a
 * caller gets is plain and frozen. A change listener that throws is logged and the next one is still called;
 * listeners are called before the change event is dispatched.
 */
parts['api'] = function (deps) {
    'use strict';

    const NAME = 'hryvinskyiCookieConsent';
    const EVENT = 'hryvinskyi-cookie-consent:';
    const ACTION = 'data-consent-action';
    const SOURCE = 'data-consent-source';
    const win = deps.win;
    const doc = deps.doc;
    const kernel = deps.kernel;
    const OK = Object.freeze({ ok: /** @type {const} */ (true) });
    const INVALID = Object.freeze({ ok: /** @type {const} */ (false), reason: /** @type {const} */ ('invalid_code') });

    /** @type {((consent: ConsentView) => void)[]} */
    let listeners = [];

    /**
     * @returns {ConsentView}
     */
    function get() {
        return Object.freeze({ ...kernel.current() });
    }

    /**
     * The source a caller's context names, when it is one; `api` for anything else
     *
     * @param {unknown} context
     * @returns {ConsentSource}
     */
    function sourceOf(context) {
        /** @type {unknown} */
        const source = typeof context === 'object' && context !== null ? Reflect.get(context, 'source') : null;

        return deps.sources.isSource(source) ? source : 'api';
    }

    /**
     * @param {DecisionMethod} method
     * @param {readonly string[]} chosen
     * @param {unknown} context
     * @returns {ConsentActionResult}
     */
    function submit(method, chosen, context) {
        const result = kernel.submit({ method: method, chosen: chosen, source: sourceOf(context) });

        return result.ok ? OK : Object.freeze({ ok: result.ok, reason: result.reason });
    }

    /**
     * @param {unknown} value
     * @returns {value is string}
     */
    function isString(value) {
        return typeof value === 'string';
    }

    /**
     * @param {unknown} [context]
     * @returns {ConsentActionResult}
     */
    function acceptAll(context) {
        return submit('accept_all', [], context);
    }

    /**
     * @param {unknown} [context]
     * @returns {ConsentActionResult}
     */
    function rejectAll(context) {
        return submit('reject_all', [], context);
    }

    /**
     * @param {unknown} [context]
     * @returns {ConsentActionResult}
     */
    function withdraw(context) {
        return submit('withdraw', [], context);
    }

    /**
     * @param {unknown} code
     * @param {unknown} [context]
     * @returns {ConsentActionResult}
     */
    function allow(code, context) {
        return isString(code) ? submit('custom', kernel.current().allowed.concat([code]), context) : INVALID;
    }

    /**
     * @returns {void}
     */
    function openPreferences() {
        deps.ui.preferences('open');
    }

    /**
     * Tells the listeners, then the document
     *
     * @param {string} name
     * @param {ConsentView} view
     * @param {readonly ((consent: ConsentView) => void)[]} told
     * @returns {void}
     */
    function publish(name, view, told) {
        const consent = Object.freeze({ ...view });
        told.forEach(function (listener) {
            listener(consent);
        });
        doc.dispatchEvent(new win.CustomEvent(EVENT + name, { detail: consent }));
    }

    /** @type {CookieConsentApi} */
    const api = Object.freeze({
        version: /** @type {const} */ ('1'),
        get: get,
        allows: function (/** @type {unknown} */ code) {
            return isString(code) && kernel.allows(code);
        },
        categories: function () {
            return deps.policy.categories;
        },
        grantedBeforeDecision: function () {
            return deps.policy.grantedBeforeDecision;
        },
        onChange: function (/** @type {unknown} */ listener) {
            if (typeof listener !== 'function') {
                return function () {};
            }
            const told = listener;

            /**
             * @param {ConsentView} consent
             * @returns {void}
             */
            function entry(consent) {
                try {
                    told(consent);
                } catch (error) {
                    deps.logger.error('A consent change listener failed', error);
                }
            }
            listeners = listeners.concat([entry]);
            entry(get());

            return function () {
                listeners = listeners.filter(function (each) {
                    return each !== entry;
                });
            };
        },
        acceptAll: acceptAll,
        rejectAll: rejectAll,
        withdraw: withdraw,
        choose: function (/** @type {unknown} */ codes, /** @type {unknown} */ context) {
            /** @type {readonly unknown[] | null} */
            const chosen = Array.isArray(codes) ? codes.slice() : null;

            return chosen !== null && chosen.every(isString) ? submit('custom', chosen, context) : INVALID;
        },
        allow: allow,
        openPreferences: openPreferences
    });

    /**
     * What each value of `data-consent-action` does, given the click's context and the element that carries it
     *
     * @type {Readonly<Record<string, (context: {source: unknown}, element: Element) => unknown>>}
     */
    const ACTIONS = Object.freeze({
        'accept-all': acceptAll,
        'reject-all': rejectAll,
        withdraw: withdraw,
        preferences: openPreferences,
        allow: function (/** @type {{source: unknown}} */ context, /** @type {Element} */ element) {
            return allow(element.getAttribute('data-consent-category'), context);
        }
    });

    if (NAME in win) {
        deps.logger.error('The window already holds ' + NAME + '; the consent API is not installed');
    } else {
        Object.defineProperty(win, NAME, { value: api, enumerable: true });
    }

    doc.addEventListener('click', function (event) {
        const target = event.target;
        const marked = target instanceof win.Element ? target.closest('[' + ACTION + ']') : null;
        const name = marked === null ? '' : marked.getAttribute(ACTION) || '';
        const action = Object.prototype.hasOwnProperty.call(ACTIONS, name) ? ACTIONS[name] : undefined;
        if (marked !== null && action !== undefined) {
            event.preventDefault();
            const named = marked.closest('[' + SOURCE + ']');
            action({ source: named === null ? null : named.getAttribute(SOURCE) }, marked);
        }
    });

    return Object.freeze({
        ready: function (/** @type {ConsentView} */ view) {
            publish('ready', view, []);
        },
        changed: function (/** @type {ConsentView} */ view) {
            publish('changed', view, listeners);
        }
    });
};
