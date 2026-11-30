/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/**
 * A console that records each call as one line: the level, then what it was given
 *
 * @returns {{lines: unknown[][], info: (...data: unknown[]) => void, warn: (...data: unknown[]) => void,
 *     error: (...data: unknown[]) => void}}
 */
export function recordingConsole() {
    /** @type {unknown[][]} */
    const lines = [];

    return {
        lines: lines,
        info: function (...data) {
            lines.push(['info', ...data]);
        },
        warn: function (...data) {
            lines.push(['warn', ...data]);
        },
        error: function (...data) {
            lines.push(['error', ...data]);
        }
    };
}

/**
 * A logger port that records each call: warnings and errors in `lines`, the console log's lines in `infos`
 *
 * @returns {{lines: [string, string, unknown][], infos: [string, unknown][],
 *     info: (message: string, detail?: unknown) => void, warn: (message: string, detail?: unknown) => void,
 *     error: (message: string, detail?: unknown) => void}}
 */
export function recordingLogger() {
    /** @type {[string, string, unknown][]} */
    const lines = [];
    /** @type {[string, unknown][]} */
    const infos = [];

    return {
        lines: lines,
        infos: infos,
        info: function (message, detail) {
            infos.push([message, detail]);
        },
        warn: function (message, detail) {
            lines.push(['warn', message, detail]);
        },
        error: function (message, detail) {
            lines.push(['error', message, detail]);
        }
    };
}
