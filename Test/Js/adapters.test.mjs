/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The adapters with one small job each: the logger, the clock, the id generator and the page.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { recordingConsole } from './fakes/console.mjs';
import { fixedCrypto } from './fakes/crypto.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';

const UUID_V4 = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;

describe('logger part', function () {
    it('writes warnings and errors under one prefix, with a detail only when there is one', function () {
        const console = recordingConsole();
        const logger = loadPart('logger')({ console: console, log: false });
        const detail = new Error('cause');
        logger.warn('first');
        logger.error('second', detail);

        assert.deepEqual(console.lines, [
            ['warn', '[hryvinskyi-cookie-consent]', 'first'],
            ['error', '[hryvinskyi-cookie-consent]', 'second', detail]
        ]);
    });

    it('writes the console log\'s lines only when the store turned the log on', function () {
        const silent = recordingConsole();
        const writing = recordingConsole();
        loadPart('logger')({ console: silent, log: false }).info('Booted: decided', { allowed: ['necessary'] });
        const logger = loadPart('logger')({ console: writing, log: true });
        logger.info('Booted: decided', { allowed: ['necessary'] });
        logger.info('Decided');

        assert.deepEqual(silent.lines, []);
        assert.deepEqual(writing.lines, [
            ['info', '[hryvinskyi-cookie-consent]', 'Booted: decided', { allowed: ['necessary'] }],
            ['info', '[hryvinskyi-cookie-consent]', 'Decided']
        ]);
    });

    it('never throws, even when the console does', function () {
        const broken = function () {
            throw new Error('console is gone');
        };
        const logger = loadPart('logger')({ console: { info: broken, warn: broken, error: broken }, log: true });

        assert.doesNotThrow(function () {
            logger.info('a');
            logger.warn('a');
            logger.error('b', 1);
        });
    });
});

describe('clock part', function () {
    it('answers unix seconds from the clock it is given', function () {
        const clock = loadPart('clock')({
            date: {
                now: function () {
                    return 1794531600999;
                }
            }
        });

        assert.equal(clock.now(), 1794531600);
    });
});

describe('id part', function () {
    it('answers the platform UUID in lower case when there is one', function () {
        const crypto = fixedCrypto({ uuid: '6F1C2B3A-4D5E-4F60-8A7B-9C0D1E2F3A4B' });
        const uuid = loadPart('id')({ crypto: crypto }).uuid();

        assert.equal(uuid, '6f1c2b3a-4d5e-4f60-8a7b-9c0d1e2f3a4b');
        assert.equal(crypto.filled, 0);
    });

    it('makes a version 4 UUID from random bytes when the platform has no UUID', function () {
        const crypto = fixedCrypto({ bytes: [0xff] });
        const uuid = loadPart('id')({ crypto: crypto }).uuid();

        assert.equal(uuid, 'ffffffff-ffff-4fff-bfff-ffffffffffff');
        assert.match(uuid, UUID_V4);
        assert.equal(crypto.filled, 1);
    });

    it('sets the version and variant bits whatever the bytes', function () {
        [[0x00], [0x12, 0x34, 0x56, 0x78], [0xa5]].forEach(function (bytes) {
            assert.match(loadPart('id')({ crypto: fixedCrypto({ bytes: bytes }) }).uuid(), UUID_V4);
        });
        assert.equal(
            loadPart('id')({ crypto: fixedCrypto({ bytes: [0x00] }) }).uuid(),
            '00000000-0000-4000-8000-000000000000'
        );
    });
});

describe('page part', function () {
    it('reads the privacy signal only when the browser raises it as true', function () {
        [[true, true], [false, false], [undefined, false]].forEach(function (pair) {
            const win = fakeWindow(pair[0] === undefined ? {} : { privacySignal: pair[0] });
            assert.equal(loadPart('page')({ win: win, doc: new FakeDocument(), test: false }).privacySignal(), pair[1]);
        });
    });

    it('counts the storefront check\'s simulated signal in a test request only', function () {
        [true, false].forEach(function (test) {
            const win = fakeWindow();
            win.sessionStorage.setItem('hryvinskyi-consent-check-signal', '1');

            assert.equal(loadPart('page')({ win: win, doc: new FakeDocument(), test: test }).privacySignal(), test);
        });
        const page = loadPart('page')({ win: fakeWindow(), doc: new FakeDocument(), test: true });
        assert.equal(page.privacySignal(), false, 'a test request without the flag has no signal');
    });

    it('answers the path of the page\'s address, never its query or fragment', function () {
        const win = fakeWindow({ pathname: '/checkout/cart/' });
        Object.assign(win.location, { search: '?email=visitor%40mail.example', hash: '#token' });

        assert.equal(loadPart('page')({ win: win, doc: new FakeDocument(), test: false }).path(), '/checkout/cart/');
    });

    it('reloads the page', function () {
        const win = fakeWindow();
        loadPart('page')({ win: win, doc: new FakeDocument(), test: false }).reload();

        assert.equal(win.location.reloads, 1);
    });

    it('calls back when the page comes back from the cache or into view, and not otherwise', function () {
        const win = fakeWindow();
        const doc = new FakeDocument();
        let returns = 0;
        loadPart('page')({ win: win, doc: doc, test: false }).onReturn(function () {
            returns++;
        });

        win.dispatch('pageshow', { persisted: false });
        assert.equal(returns, 0);
        win.dispatch('pageshow', { persisted: true });
        assert.equal(returns, 1);
        doc.visibilityState = 'hidden';
        doc.dispatch('visibilitychange');
        assert.equal(returns, 1);
        doc.visibilityState = 'visible';
        doc.dispatch('visibilitychange');
        assert.equal(returns, 2);
    });

    it('runs a task when the browser is idle, or after a timeout where it cannot say', function () {
        const task = function () {};
        const idle = fakeWindow({ idle: true });
        loadPart('page')({ win: idle, doc: new FakeDocument(), test: false }).whenIdle(task);
        assert.deepEqual(idle.idle, [task]);
        assert.deepEqual(idle.timers, []);

        const busy = fakeWindow();
        loadPart('page')({ win: busy, doc: new FakeDocument(), test: false }).whenIdle(task);
        assert.deepEqual(busy.timers, [[task, 2000]]);
    });
});
