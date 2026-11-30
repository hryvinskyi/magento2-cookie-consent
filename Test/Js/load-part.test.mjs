/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { runIsolated } from './load-part.mjs';

/**
 * A part whose function runs the given statement, the way a pure part that broke the rules would
 *
 * @param {string} statement
 * @returns {string}
 */
function fixture(statement) {
    return 'parts[\'fixture\'] = function () { \'use strict\'; '
        + 'return { run: function () { return ' + statement + '; } }; };';
}

describe('isolated loading of a part', function () {
    it('gives a part no page, network, console or process', function () {
        ['document', 'window', 'fetch', 'console', 'process', 'setTimeout', 'localStorage', 'navigator']
            .forEach(function (name) {
                assert.equal(runIsolated('', 'typeof ' + name), 'undefined', name);
            });
    });

    it('creates the factory without running it', function () {
        assert.equal(runIsolated(fixture('document.title'), 'typeof parts.fixture'), 'function');
        assert.equal(runIsolated(fixture('document.title'), 'typeof parts.fixture().run'), 'function');
    });

    it('throws when a part touches the document', function () {
        assert.throws(function () {
            runIsolated(fixture('document.title'), 'parts.fixture().run()');
        }, { name: 'ReferenceError' });
    });

    it('throws when a part reads the clock', function () {
        assert.throws(function () {
            runIsolated(fixture('Date.now()'), 'parts.fixture().run()');
        }, /Date\.now\(\) is not available/);
        assert.throws(function () {
            runIsolated(fixture('new Date()'), 'parts.fixture().run()');
        }, /new Date\(\) is not available/);
        assert.throws(function () {
            runIsolated(fixture('Date()'), 'parts.fixture().run()');
        }, /Date\(\) is not available/);
    });

    it('throws when a part asks for randomness', function () {
        assert.throws(function () {
            runIsolated(fixture('Math.random()'), 'parts.fixture().run()');
        }, /Math\.random\(\) is not available/);
    });

    it('still builds a date from a given time', function () {
        assert.equal(runIsolated(fixture('new Date(1794528000000).getUTCFullYear()'), 'parts.fixture().run()'), 2026);
        assert.equal(runIsolated('', 'Date.UTC(2026, 0, 1)'), 1767225600000);
    });
});
