/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Loads a runtime part file the way the storefront runs it — a classic script that assigns its factory to
 * `parts` — into a fresh context that holds `parts` and the language's built-ins only: no `document`, `window`,
 * `fetch` or `console`. The clock and randomness the language itself carries are replaced by functions that
 * throw, so a part that reads them fails its tests.
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

export const RUNTIME_DIRECTORY = fileURLToPath(new URL('../../view/frontend/web/js/runtime/', import.meta.url));

/**
 * Takes away the `console` the engine puts into every context, and replaces `Date.now`, `Date` called without
 * arguments or as a function, and `Math.random` with functions that throw; runs inside the context, on that
 * context's own built-ins
 *
 * @param {typeof globalThis} global
 * @returns {void}
 */
function isolate(global) {
    'use strict';

    const RealDate = global.Date;

    Reflect.deleteProperty(global, 'console');

    /**
     * @param {string} what
     * @returns {Error}
     */
    function unavailable(what) {
        return new Error(what + ' is not available to a pure runtime part');
    }

    RealDate.now = function () {
        throw unavailable('Date.now()');
    };
    global.Date = new Proxy(RealDate, {
        apply: function () {
            throw unavailable('Date()');
        },
        construct: function (target, args, newTarget) {
            if (args.length === 0) {
                throw unavailable('new Date()');
            }

            return Reflect.construct(target, args, newTarget);
        }
    });
    global.Math.random = function () {
        throw unavailable('Math.random()');
    };
}

/**
 * A fresh context whose only global beyond the built-ins is `parts`
 *
 * @param {object} parts
 * @returns {vm.Context}
 */
export function isolatedContext(parts) {
    const context = vm.createContext({ parts: parts });
    vm.runInContext('(' + isolate.toString() + ')(globalThis);', context);

    return context;
}

/**
 * Runs a runtime part file in its own isolated context, so that it assigns its factory to the given `parts`;
 * answers the file's path
 *
 * @param {string} code
 * @param {object} parts
 * @returns {string}
 */
function run(code, parts) {
    const file = join(RUNTIME_DIRECTORY, code + '.js');
    new vm.Script(readFileSync(file, 'utf8'), { filename: file }).runInContext(isolatedContext(parts));

    return file;
}

/**
 * The factory a runtime part file assigns, loaded into its own isolated context
 *
 * @template {keyof RuntimeParts} K
 * @param {K} code
 * @returns {NonNullable<RuntimeParts[K]>}
 */
export function loadPart(code) {
    /** @type {Partial<RuntimeParts>} */
    const parts = {};
    const file = run(code, parts);

    const factory = parts[code];
    if (factory === undefined) {
        throw new Error(file + ' did not assign parts[\'' + code + '\']');
    }

    return factory;
}

/**
 * The factory an extension part file assigns, such as a vendor's signal, loaded into its own isolated context
 *
 * @param {string} code
 * @returns {ExtensionFactory}
 */
export function loadExtension(code) {
    /** @type {Record<string, ExtensionFactory>} */
    const parts = {};
    const file = run(code, parts);

    const factory = parts[code];
    if (factory === undefined) {
        throw new Error(file + ' did not assign parts[\'' + code + '\']');
    }

    return factory;
}

/**
 * Runs a script in a fresh isolated context, then evaluates an expression there and returns its value
 *
 * @param {string} source
 * @param {string} expression
 * @returns {unknown}
 */
export function runIsolated(source, expression) {
    const context = isolatedContext({});
    vm.runInContext(source, context);

    /** @type {unknown} */
    const value = vm.runInContext(expression, context);

    return value;
}
