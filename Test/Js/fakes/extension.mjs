/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * What the composition root hands an extension part: its settings slice, a registry that keeps the signals joined
 * to it, a read-only consent view, the store's policy, a recording logger, and a window and a document the test
 * gives or a fresh fake document. The consent view answers what `state.view` holds, the undecided store's
 * essential category only at first; a test changes it to move the consent in force.
 */
import { recordingLogger } from './console.mjs';
import { FakeDocument } from './document.mjs';
import { consentView } from './kernel.mjs';

/** @type {Policy} */
export const POLICY = Object.freeze({
    model: 'opt_in',
    revision: 7,
    lifetime: 31536000,
    categories: Object.freeze([
        Object.freeze({ code: 'necessary', essential: true }),
        Object.freeze({ code: 'preferences', essential: false }),
        Object.freeze({ code: 'statistics', essential: false }),
        Object.freeze({ code: 'marketing', essential: false })
    ]),
    grantedBeforeDecision: Object.freeze([])
});

/**
 * @param {{settings?: unknown, doc?: HostDocument, view?: ConsentView}} [options]
 */
export function extensionDeps(options = {}) {
    /** @type {Signal[]} */
    const registered = [];
    const logger = recordingLogger();
    const state = { view: options.view ?? consentView(['necessary'], false) };
    const doc = options.doc ?? new FakeDocument();

    /** @type {ExtensionDeps} */
    const deps = Object.freeze({
        settings: options.settings,
        signals: Object.freeze({
            register: function (/** @type {Signal} */ signal) {
                registered.push(signal);
            }
        }),
        consent: Object.freeze({
            current: function () {
                return state.view;
            },
            allows: function (/** @type {string} */ code) {
                return state.view.allowed.includes(code);
            },
            subscribe: function () {
                return function () {};
            }
        }),
        policy: POLICY,
        logger: logger,
        win: Object.freeze({}),
        doc: doc,
        test: false
    });

    return { deps: deps, registered: registered, logger: logger, doc: doc, state: state };
}
