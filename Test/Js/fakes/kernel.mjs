/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A kernel that answers with the consent a test gives it and writes every call into `calls`, as
 * `[method, plain copy of its argument]`, the copy made in this realm whatever realm the caller runs in. A submitted
 * decision is accepted, or refused with the reason a test names; it changes nothing the kernel answers afterwards.
 */

/**
 * A frozen consent view that allows the given codes: a custom decision, or the state before any when `decided` is
 * false
 *
 * @param {readonly string[]} allowed
 * @param {boolean} [decided]
 * @returns {ConsentView}
 */
export function consentView(allowed, decided = true) {
    const codes = Object.freeze(allowed.slice());

    return decided
        ? Object.freeze({
            decided: true,
            allowed: codes,
            id: '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
            method: 'custom',
            decidedAt: 1794531600,
            revision: 7,
            signalApplied: false,
            renewal: false
        })
        : Object.freeze({
            decided: false,
            allowed: codes,
            id: null,
            method: null,
            decidedAt: null,
            revision: 7,
            signalApplied: false,
            renewal: false
        });
}

/**
 * @param {{view?: ConsentView, refuse?: DecisionRefusal}} [options]
 */
export function fakeKernel(options = {}) {
    /** @type {[string, unknown][]} */
    const calls = [];
    const state = { view: options.view ?? consentView(['necessary']) };

    /** @type {Kernel & {calls: [string, unknown][], state: {view: ConsentView}}} */
    const kernel = {
        calls: calls,
        state: state,
        boot: function () {
            calls.push(['boot', undefined]);
        },
        resync: function () {
            calls.push(['resync', undefined]);
        },
        current: function () {
            return state.view;
        },
        allows: function (code) {
            calls.push(['allows', code]);

            return state.view.allowed.indexOf(code) !== -1;
        },
        subscribe: function () {
            calls.push(['subscribe', undefined]);

            return function () {};
        },
        submit: function (decision) {
            calls.push(['submit', JSON.parse(JSON.stringify(decision))]);

            return options.refuse === undefined
                ? Object.freeze({ ok: true, consent: state.view })
                : Object.freeze({ ok: false, reason: options.refuse });
        }
    };

    return kernel;
}
