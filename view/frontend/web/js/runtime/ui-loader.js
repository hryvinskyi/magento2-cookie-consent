/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Loads the consent UI only when something asks for it, so a visitor who needs none of it loads none of it. Every
 * request names its cause. The first request adds the stylesheet as one `link`; each UI module is loaded once and
 * its default export called once with the public API, the store's UI options, the document and the cause of the
 * request that loads it. What the module returns may be a handle: every later request, including one made while
 * the module loads, calls the handle's `request` with its own cause once the mount has settled, in the order the
 * requests came; a module that returns no handle hears of no later request. A module that does not load, has no
 * default function or fails when called is logged and forgotten, so the next request tries again; a handle whose
 * `request` throws is logged and still reached by the next request. Nothing is thrown to the caller. The markup and
 * the wording are the UI modules' and the templates', never this part's.
 *
 * A module whose address the settings do not carry is never loaded: only a test request's settings carry the
 * storefront check's agent, so asking for it anywhere else does nothing and costs no request.
 *
 * One request is the loader's own: once the document is parsed, a page that holds a card for the declaration
 * (`data-consent-ui="declaration"`) asks for that module with the cause `boot`, once. A card inserted later is not
 * watched; the pages that carry one are rendered by the server.
 */
parts['ui-loader'] = function (deps) {
    'use strict';

    const doc = deps.doc;
    const ui = deps.ui;

    /**
     * Each module's mount by name, settled with what the mount answered: a handle, or anything else
     *
     * @type {Map<keyof UiModules, Promise<unknown>>}
     */
    const mounted = new Map();
    let styled = false;

    /**
     * Mounts the module on its first request, with that request's cause; hands every later one to the handle the
     * mount answered, once it settled
     *
     * @param {keyof UiModules} name
     * @param {UiCause} cause
     * @returns {Promise<void>}
     */
    function show(name, cause) {
        const address = ui.modules[name];
        if (address === undefined) {
            return Promise.resolve();
        }
        const known = mounted.get(name);
        if (known !== undefined) {
            return known.then(function (handle) {
                try {
                    /** @type {unknown} */
                    const request = Reflect.get(Object(handle), 'request');
                    if (typeof request === 'function') {
                        Reflect.apply(request, handle, [cause]);
                    }
                } catch (error) {
                    deps.logger.error('UI module ' + name + ' failed a request', error);
                }
            });
        }
        const mounting = Promise.resolve().then(function () {
            if (!styled) {
                styled = true;
                const link = doc.createElement('link');
                link.rel = 'stylesheet';
                link.href = ui.styles;
                doc.head.append(link);
            }

            return deps.load(address);
        }).then(function (module) {
            /** @type {unknown} */
            const mount = Reflect.get(Object(module), 'default');
            if (typeof mount !== 'function') {
                throw new TypeError('The module has no default function');
            }

            return mount(Object.freeze({
                api: Reflect.get(deps.win, 'hryvinskyiCookieConsent'),
                options: ui.options,
                doc: doc,
                cause: cause
            }));
        }).catch(function (error) {
            mounted.delete(name);
            deps.logger.error('UI module ' + name + ' failed', error);
        });
        mounted.set(name, mounting);

        return mounting.then(function () {});
    }

    /**
     * The request method of a module: asks for it with the cause given
     *
     * @param {keyof UiModules} name
     * @returns {(cause: UiCause) => Promise<void>}
     */
    function ask(name) {
        return function (cause) {
            return show(name, cause);
        };
    }

    const declaration = ask('declaration');

    /**
     * Asks for the declaration module when the document holds a card for it
     *
     * @returns {void}
     */
    function scan() {
        if (doc.querySelectorAll('[data-consent-ui="declaration"]').length) {
            declaration('boot');
        }
    }

    if (doc.readyState === 'loading') {
        doc.addEventListener('DOMContentLoaded', scan);
    } else {
        scan();
    }

    return Object.freeze({
        banner: ask('banner'),
        preferences: ask('preferences'),
        declaration: declaration,
        embed: ask('embed'),
        trigger: ask('trigger'),
        check: ask('check')
    });
};
