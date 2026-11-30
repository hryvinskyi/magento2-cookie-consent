/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { recordingLogger } from './fakes/console.mjs';
import { memoryStorage } from './fakes/storage.mjs';
import { loadPart } from './load-part.mjs';

/** @type {readonly DeclaredTracker[]} */
const DECLARED = [
    ['form_key', 'cookie', 'necessary'],
    ['_ga', 'cookie', 'statistics'],
    ['_ga_*', 'cookie', 'statistics'],
    ['_fbp', 'cookie', 'marketing'],
    ['ad_*', 'local_storage', 'marketing'],
    ['stats_*', 'session_storage', 'statistics'],
    ['pref', 'local_storage', 'preferences']
];

/**
 * A sweeper over a cookie jar and two storages, with a matcher of the given declared trackers
 *
 * @param {readonly DeclaredTracker[]} declared
 * @param {{failingLocal?: boolean, local?: Record<string, string>}} [options]
 */
function sweeperWith(declared, options = {}) {
    /** @type {Set<string>} */
    const cookies = new Set(['_ga', '_ga_ABC', '_fbp', 'form_key', 'other']);
    /** @type {string[]} */
    const removed = [];
    const local = memoryStorage(options.local ?? { ad_1: 'x', pref: 'y', keep: 'z' }, {
        failing: options.failingLocal === true
    });
    const session = memoryStorage({ stats_1: 'x', ad_1: 'y' });
    const logger = recordingLogger();
    const sweeper = loadPart('sweep')({
        cookieJar: {
            names: function () {
                return Array.from(cookies);
            },
            remove: function (name) {
                removed.push(name);
                cookies.delete(name);
            }
        },
        storages: {
            local_storage: function () {
                return local;
            },
            session_storage: function () {
                return session;
            }
        },
        declared: loadPart('pattern')().matcher(declared),
        logger: logger
    });

    return { sweeper: sweeper, removed: removed, local: local, session: session, logger: logger };
}

describe('sweep part', function () {
    it('removes only the cookies of the withdrawn categories', function () {
        const made = sweeperWith(DECLARED);
        made.sweeper.sweep(['statistics']);

        assert.deepEqual(made.removed, ['_ga', '_ga_ABC']);
        assert.deepEqual(Array.from(made.local.items.keys()), ['ad_1', 'pref', 'keep']);
        assert.deepEqual(Array.from(made.session.items.keys()), ['ad_1']);
    });

    it('removes storage keys by the kind their pattern was declared for', function () {
        const made = sweeperWith(DECLARED);
        made.sweeper.sweep(['marketing', 'preferences']);

        assert.deepEqual(made.removed, ['_fbp']);
        assert.deepEqual(Array.from(made.local.items.keys()), ['keep']);
        assert.deepEqual(Array.from(made.session.items.keys()), ['stats_1', 'ad_1']);
    });

    it('leaves a name no declared tracker matches', function () {
        const made = sweeperWith(DECLARED);
        made.sweeper.sweep(['necessary', 'preferences', 'statistics', 'marketing']);

        assert.equal(made.removed.includes('other'), false);
        assert.equal(made.local.items.has('keep'), true);
    });

    it('leaves an essential cookie a broad non-essential pattern also matches', function () {
        const made = sweeperWith([['form_key', 'cookie', 'necessary'], ['*', 'cookie', 'marketing']]);
        made.sweeper.sweep(['marketing']);

        assert.deepEqual(made.removed, ['_ga', '_ga_ABC', '_fbp', 'other']);
    });

    it('leaves an essential storage key a broad non-essential pattern also matches', function () {
        const made = sweeperWith([
            ['mage-cache-storage', 'local_storage', 'necessary'],
            ['*', 'local_storage', 'marketing']
        ], { local: { 'mage-cache-storage': '{}', tracker_id: '1' } });
        made.sweeper.sweep(['marketing']);

        assert.deepEqual(Array.from(made.local.items.keys()), ['mage-cache-storage']);
    });

    it('leaves a name whose winning tracker belongs to a category still allowed', function () {
        const made = sweeperWith([['_ga', 'cookie', 'statistics'], ['_*', 'cookie', 'marketing']]);
        made.sweeper.sweep(['marketing']);

        assert.deepEqual(made.removed, ['_ga_ABC', '_fbp']);
    });

    it('still sweeps the other stores when one throws', function () {
        const made = sweeperWith(DECLARED, { failingLocal: true });
        made.sweeper.sweep(['marketing', 'statistics']);

        assert.deepEqual(made.removed, ['_ga', '_ga_ABC', '_fbp']);
        assert.deepEqual(Array.from(made.session.items.keys()), ['ad_1']);
        assert.equal(made.logger.lines.length, 1);
    });

    it('removes nothing with a matcher that matches nothing', function () {
        const made = sweeperWith([]);
        made.sweeper.sweep(['statistics', 'marketing']);

        assert.deepEqual(made.removed, []);
        assert.equal(made.logger.lines.length, 0);
    });
});
