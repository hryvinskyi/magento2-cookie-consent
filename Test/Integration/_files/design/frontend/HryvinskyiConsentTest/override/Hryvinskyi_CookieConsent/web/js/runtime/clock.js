/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * A theme's own clock part: the module's clock, carrying a string literal that only this file holds, so a built
 * runtime file shows which clock it was given.
 */
parts['clock'] = function (deps) {
    'use strict';

    return Object.freeze({
        origin: 'hryvinskyi-consent-test-theme-clock',
        now: function () {
            return Math.floor(deps.date.now() / 1000);
        }
    });
};
