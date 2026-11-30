/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The registry vendor signals join. Signals are told in the order they registered, each call on its own, so one
 * that throws is logged and the others are still told. A signal that registers after the default was told is
 * told the default and the last update at once, so a part that loads late starts from the right state.
 */
parts['signals'] = function (deps) {
    'use strict';

    /** @type {Signal[]} */
    const registered = [];

    /** @type {ConsentView | null} */
    let defaults = null;

    /** @type {ConsentView | null} */
    let latest = null;

    /**
     * @param {Signal} signal
     * @param {'onDefault' | 'onUpdate'} event
     * @param {ConsentView} consent
     * @returns {void}
     */
    function tell(signal, event, consent) {
        try {
            signal[event](consent);
        } catch (error) {
            deps.logger.error('Signal ' + signal.code + ' failed', error);
        }
    }

    /**
     * @param {Signal} signal
     * @returns {void}
     */
    function register(signal) {
        if (!signal || typeof signal.onDefault !== 'function' || typeof signal.onUpdate !== 'function') {
            deps.logger.warn('A signal without onDefault and onUpdate was not registered');

            return;
        }
        registered.push(signal);
        if (defaults !== null) {
            tell(signal, 'onDefault', defaults);
        }
        if (latest !== null) {
            tell(signal, 'onUpdate', latest);
        }
    }

    /**
     * @param {'onDefault' | 'onUpdate'} event
     * @param {ConsentView} consent
     * @returns {void}
     */
    function tellAll(event, consent) {
        registered.slice().forEach(function (signal) {
            tell(signal, event, consent);
        });
    }

    return Object.freeze({
        register: register,
        tellDefault: function (/** @type {ConsentView} */ consent) {
            defaults = consent;
            tellAll('onDefault', consent);
        },
        tellUpdate: function (/** @type {ConsentView} */ consent) {
            latest = consent;
            tellAll('onUpdate', consent);
        }
    });
};
