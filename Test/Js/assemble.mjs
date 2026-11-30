/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Joins runtime part files and the composition root into the one classic script the storefront runs: a closure
 * holding `var parts = {}`, the parts in the order given, then `main.js`. The server's assembler is held to the
 * same wrapper.
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import vm from 'node:vm';
import { RUNTIME_DIRECTORY } from './load-part.mjs';

/** The parts without which nothing runs, in the order the server's pool lists them */
export const REQUIRED_PARTS = Object.freeze([
    'config', 'consent', 'logger', 'clock', 'id', 'cookie-jar', 'page', 'signals', 'pending-receipts', 'kernel'
]);

/**
 * @param {string} name file name without extension
 * @returns {string}
 */
function source(name) {
    return readFileSync(join(RUNTIME_DIRECTORY, name + '.js'), 'utf8');
}

/**
 * The runtime as the page receives it
 *
 * @param {readonly string[]} codes part files, in pool order
 * @param {readonly string[]} [extra] further part sources, such as a vendor's, joined after the files
 * @returns {string}
 */
export function assemble(codes, extra = []) {
    const joined = codes.map(source).concat(extra, [source('main')]);

    return '(function () {\n    var parts = {};\n' + joined.join('\n') + '\n})();\n';
}

/**
 * Runs an assembled runtime in a fresh context whose globals are the given ones; answers the context
 *
 * @param {string} script
 * @param {Record<string, unknown>} globals
 * @returns {vm.Context}
 */
export function runAssembled(script, globals) {
    const context = vm.createContext({ ...globals });
    new vm.Script(script, { filename: 'runtime.js' }).runInContext(context);

    return context;
}
