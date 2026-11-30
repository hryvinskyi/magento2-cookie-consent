/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The server joins every runtime part into one script, so a part that does not parse removes the whole runtime:
 * each file is compiled here, and run once to show it only assigns its own factory. The composition root,
 * main.js, is no part: it is compiled here and runs only inside the assembled closure, which compiles too.
 */
import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { basename, join } from 'node:path';
import { describe, it } from 'node:test';
import vm from 'node:vm';
import { assemble, REQUIRED_PARTS } from './assemble.mjs';
import { isolatedContext, RUNTIME_DIRECTORY } from './load-part.mjs';

const COMPOSITION_ROOT = 'main.js';

const FILES = readdirSync(RUNTIME_DIRECTORY).filter(function (name) {
    return name.endsWith('.js');
}).sort();

describe('runtime part files', function () {
    it('include every required part, the libraries, the core optional parts and the composition root', function () {
        const CORE = [
            'pattern', 'rule', 'sweep', 'gates', 'ui-loader', 'receipt', 'api', 'observer', 'guard-cookie',
            'guard-script', 'main'
        ];
        REQUIRED_PARTS.concat(CORE).forEach(function (code) {
            assert.ok(FILES.includes(code + '.js'), code);
        });
    });

    it('compile as one closure with the composition root last', function () {
        const parts = FILES.filter(function (name) {
            return name !== COMPOSITION_ROOT;
        }).map(function (name) {
            return basename(name, '.js');
        });

        assert.doesNotThrow(function () {
            return new vm.Script(assemble(parts), { filename: 'runtime.js' });
        });
    });

    FILES.forEach(function (name) {
        const file = join(RUNTIME_DIRECTORY, name);
        const source = readFileSync(file, 'utf8');

        it(name + ' compiles as a classic script', function () {
            assert.doesNotThrow(function () {
                return new vm.Script(source, { filename: file });
            });
        });

        if (name === COMPOSITION_ROOT) {
            return;
        }

        it(name + ' only assigns its own factory when it runs', function () {
            /** @type {Record<string, unknown>} */
            const parts = {};
            const context = isolatedContext(parts);
            /** @type {unknown} */
            const before = vm.runInContext('Object.getOwnPropertyNames(globalThis).join(",")', context);

            new vm.Script(source, { filename: file }).runInContext(context);

            assert.deepEqual(Object.keys(parts), [basename(name, '.js')]);
            assert.equal(typeof parts[basename(name, '.js')], 'function');
            assert.equal(vm.runInContext('Object.getOwnPropertyNames(globalThis).join(",")', context), before);
        });
    });
});
