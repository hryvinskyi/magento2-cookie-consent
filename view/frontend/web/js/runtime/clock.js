/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The time in unix seconds, from the clock it is given.
 */
parts['clock'] = function (deps) {
    'use strict';

    return Object.freeze({
        now: function () {
            return Math.floor(deps.date.now() / 1000);
        }
    });
};
