/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Writes the runtime's lines to the console under one prefix: warnings and errors always, the console log's `info`
 * lines only when the store turned the log on. Logging never throws: a console that fails has nowhere left to
 * report to. Callers never hand it a cookie value, a consent id or a receipt.
 */
parts['logger'] = function (deps) {
    'use strict';

    const PREFIX = '[hryvinskyi-cookie-consent]';

    /**
     * @param {'info' | 'warn' | 'error'} level
     * @returns {(message: string, detail?: unknown) => void}
     */
    function writer(level) {
        return function (message, detail) {
            try {
                const line = detail === undefined ? [PREFIX, message] : [PREFIX, message, detail];
                deps.console[level].apply(deps.console, line);
            } catch {
                return;
            }
        };
    }

    return Object.freeze({
        info: deps.log ? writer('info') : function () {},
        warn: writer('warn'),
        error: writer('error')
    });
};
