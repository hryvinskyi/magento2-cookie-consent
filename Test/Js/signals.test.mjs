/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { recordingLogger } from './fakes/console.mjs';
import { loadPart } from './load-part.mjs';

/** @type {ConsentView} */
const DEFAULT = Object.freeze({
    decided: false,
    allowed: Object.freeze(['necessary']),
    id: null,
    method: null,
    decidedAt: null,
    revision: 7,
    signalApplied: false,
    renewal: false
});

/** @type {ConsentView} */
const ACCEPTED = Object.freeze({
    decided: true,
    allowed: Object.freeze(['necessary', 'marketing']),
    id: '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
    method: 'accept_all',
    decidedAt: 1794531600,
    revision: 7,
    signalApplied: false,
    renewal: false
});

/**
 * A signal that writes what it is told into the given list
 *
 * @param {string} code
 * @param {string[]} heard
 * @returns {Signal}
 */
function listening(code, heard) {
    return {
        code: code,
        onDefault: function (consent) {
            heard.push(code + ':default:' + consent.allowed.join(','));
        },
        onUpdate: function (consent) {
            heard.push(code + ':update:' + consent.allowed.join(','));
        }
    };
}

describe('signals part', function () {
    it('tells the signals in the order they registered', function () {
        const registry = loadPart('signals')({ logger: recordingLogger() });
        /** @type {string[]} */
        const heard = [];
        registry.register(listening('first', heard));
        registry.register(listening('second', heard));
        registry.tellDefault(DEFAULT);
        registry.tellUpdate(ACCEPTED);

        assert.deepEqual(heard, [
            'first:default:necessary', 'second:default:necessary',
            'first:update:necessary,marketing', 'second:update:necessary,marketing'
        ]);
    });

    it('logs a signal that throws and still tells the others', function () {
        const logger = recordingLogger();
        const registry = loadPart('signals')({ logger: logger });
        /** @type {string[]} */
        const heard = [];
        registry.register({
            code: 'broken',
            onDefault: function () {
                throw new Error('vendor tag failed');
            },
            onUpdate: function () {
                throw new Error('vendor tag failed');
            }
        });
        registry.register(listening('working', heard));
        registry.tellDefault(DEFAULT);
        registry.tellUpdate(ACCEPTED);

        assert.deepEqual(heard, ['working:default:necessary', 'working:update:necessary,marketing']);
        assert.deepEqual(logger.lines.map(function (line) {
            return line[1];
        }), ['Signal broken failed', 'Signal broken failed']);
    });

    it('tells a signal that registers late the default and the last update at once', function () {
        const registry = loadPart('signals')({ logger: recordingLogger() });
        /** @type {string[]} */
        const heard = [];
        registry.tellDefault(DEFAULT);
        registry.tellUpdate(DEFAULT);
        registry.tellUpdate(ACCEPTED);
        registry.register(listening('late', heard));

        assert.deepEqual(heard, ['late:default:necessary', 'late:update:necessary,marketing']);
    });

    it('tells a signal that registers after the default only the default', function () {
        const registry = loadPart('signals')({ logger: recordingLogger() });
        /** @type {string[]} */
        const heard = [];
        registry.tellDefault(DEFAULT);
        registry.register(listening('late', heard));

        assert.deepEqual(heard, ['late:default:necessary']);
    });

    it('does not register what is not a signal', function () {
        const logger = recordingLogger();
        const registry = loadPart('signals')({ logger: logger });
        [{ code: 'half', onDefault: function () {} }, null, 'text'].forEach(function (value) {
            Reflect.apply(registry.register, undefined, [value]);
        });

        assert.doesNotThrow(function () {
            registry.tellDefault(DEFAULT);
        });
        assert.deepEqual(logger.lines.map(function (line) {
            return line[0];
        }), ['warn', 'warn', 'warn']);
    });
});
