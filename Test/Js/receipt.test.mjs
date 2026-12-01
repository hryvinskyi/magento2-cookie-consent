/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The receipt sender, loaded through the isolating loader over a fake network, a fake timer and a fake pending
 * store: what one request carries, what each answer means for the receipt, one request at a time, one attempt per
 * consent id per page view, the deadline, and failures that stay inside the part. Then the part in the assembled
 * runtime, where the kernel hands it a decision and the real pending store keeps it.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { recordingLogger } from './fakes/console.mjs';
import { FakeDocument } from './fakes/document.mjs';
import { fakeNetwork } from './fakes/network.mjs';
import { fakePending } from './fakes/pending.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';
import { load, map, plain } from './vectors.mjs';

const ENDPOINT = 'https://shop.example/rest/default/V1/cookie-consent/decisions';
const HASH = '9f2c4b7e1a3d5f6081b2c3d4e5f60718293a4b5c6d7e8f90a1b2c3d4e5f60718';

/**
 * @param {string} consentId
 * @param {string | null} [replacesId]
 * @returns {Receipt}
 */
function receiptOf(consentId, replacesId = null) {
    return Object.freeze({
        consentId: consentId,
        replacesId: replacesId,
        method: 'custom',
        codes: Object.freeze(['necessary', 'statistics']),
        revision: 7,
        decidedAt: 1794531600,
        policyHash: HASH
    });
}

const FIRST = receiptOf('0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d');
const SECOND = receiptOf('1b2c3d4e-5f6a-4b7c-9d8e-9f0a1b2c3d4e', FIRST.consentId);
const THIRD = receiptOf('2c3d4e5f-6a7b-4c8d-ae9f-0a1b2c3d4e5f');

/**
 * The server's receipt for a consent id, as the platform's web API writes it
 *
 * @param {string} consentId
 * @returns {string}
 */
function acknowledgement(consentId) {
    return JSON.stringify({ consent_id: consentId, recorded_at: 1794531601 });
}

/**
 * Lets every pending promise of the part settle
 *
 * @returns {Promise<void>}
 */
function settle() {
    return new Promise(function (resolve) {
        setImmediate(resolve);
    });
}

/**
 * The part over a fake network and a fake pending store holding `initial`
 *
 * @param {readonly Receipt[]} [initial]
 * @param {import('./fakes/pending.mjs').PendingOptions & import('./fakes/network.mjs').NetworkOptions} [options]
 */
function senderOver(initial = [], options = {}) {
    const network = fakeNetwork(options);
    const pending = fakePending(initial, options);
    const logger = recordingLogger();
    const outbox = loadPart('receipt')({
        win: network.win,
        logger: logger,
        clock: {
            now: function () {
                throw new Error('The sender reads no clock');
            }
        },
        pending: pending,
        endpoint: ENDPOINT
    });

    return { network: network, pending: pending, logger: logger, outbox: outbox };
}

/**
 * @param {{pending: {items: Receipt[]}}} made
 * @returns {string[]}
 */
function pendingIds(made) {
    return made.pending.items.map(function (item) {
        return item.consentId;
    });
}

/**
 * The consent ids of the requests sent so far, in order
 *
 * @param {ReturnType<typeof senderOver>} made
 * @returns {unknown[]}
 */
function sentIds(made) {
    return made.network.requests.map(function (request) {
        return Reflect.get(Object(Reflect.get(Object(JSON.parse(String(request.init['body']))), 'decision')),
            'consentId');
    });
}

/**
 * @param {ReturnType<typeof senderOver>} made
 * @param {number} index
 */
function request(made, index) {
    const found = made.network.requests[index];
    if (found === undefined) {
        throw new Error('No request ' + index + ' was sent');
    }

    return found;
}

describe('receipt part', function () {
    it('stores the receipt before the request starts and sends it as the endpoint takes it', async function () {
        /** @type {string[][]} */
        const storedWhenSent = [];
        const made = senderOver([], {
            onFetch: function () {
                storedWhenSent.push(pendingIds(made));
            }
        });

        made.outbox.enqueue(FIRST);
        await settle();

        assert.deepEqual(storedWhenSent, [[FIRST.consentId]]);
        const sent = request(made, 0);
        assert.deepEqual(plain({
            address: sent.address,
            method: sent.init['method'],
            headers: sent.init['headers'],
            credentials: sent.init['credentials'],
            keepalive: sent.init['keepalive'],
            body: sent.init['body']
        }), {
            address: ENDPOINT,
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            keepalive: true,
            body: JSON.stringify({ decision: FIRST })
        });
        assert.deepEqual(JSON.parse(String(sent.init['body'])), {
            decision: {
                consentId: '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d',
                replacesId: null,
                method: 'custom',
                codes: ['necessary', 'statistics'],
                revision: 7,
                decidedAt: 1794531600,
                policyHash: HASH
            }
        });
        assert.ok(sent.init['signal'] instanceof AbortSignal);
        assert.deepEqual(Array.from(made.network.timers.values()).map(function (timer) {
            return timer.at;
        }), [8000]);
    });

    it('sends a receipt kept with its source and page with both, after the receipt\'s own fields', async function () {
        const made = senderOver();
        made.outbox.enqueue({ ...FIRST, source: 'preferences', page: '/checkout/cart/' });
        await settle();

        assert.equal(
            request(made, 0).init['body'],
            JSON.stringify({ decision: { ...FIRST, source: 'preferences', page: '/checkout/cart/' } })
        );
        assert.deepEqual(plain(made.pending.items), [{ ...FIRST, source: 'preferences', page: '/checkout/cart/' }]);
    });

    it('writes to the console log each receipt recorded, and warns of one kept or dropped with the status, no id',
        async function () {
            const made = senderOver([FIRST, SECOND, THIRD]);
            made.outbox.sync();
            await settle();
            request(made, 0).answer(200, acknowledgement(FIRST.consentId));
            await settle();
            request(made, 1).answer(503, '');
            await settle();
            request(made, 2).answer(409, '{}');
            await settle();

            assert.deepEqual(plain(made.logger.infos), [['A consent receipt was recorded', null]]);
            assert.deepEqual(plain(made.logger.lines), [
                ['warn', 'A consent receipt was not acknowledged; the next page view sends it again', 503],
                ['warn', 'The server refused a consent receipt with status 409; it is dropped', null]
            ]);
            [FIRST, SECOND, THIRD].forEach(function (receipt) {
                assert.equal(JSON.stringify([made.logger.lines, made.logger.infos]).includes(receipt.consentId), false);
            });
        });

    it('warns of a receipt kept with no status when no answer came', async function () {
        const made = senderOver([FIRST]);
        made.outbox.sync();
        await settle();
        request(made, 0).fail(new TypeError('Failed to fetch'));
        await settle();

        assert.deepEqual(made.logger.lines.map(function (line) {
            return line[2];
        }), [null]);
    });

    it('acknowledges a receipt the server answers with its consent id: removed, nothing logged, no timer left',
        async function () {
            const made = senderOver();
            made.outbox.enqueue(FIRST);
            await settle();
            request(made, 0).answer(200, acknowledgement(FIRST.consentId));
            await settle();

            assert.deepEqual(pendingIds(made), []);
            assert.deepEqual(made.logger.lines, []);
            assert.equal(made.network.timers.size, 0);
        });

    [400, 409, 404].forEach(function (status) {
        it('drops a receipt answered ' + status + ' with one log line', async function () {
            const made = senderOver([FIRST]);
            made.outbox.sync();
            await settle();
            request(made, 0).answer(status, JSON.stringify({ message: 'refused' }));
            await settle();

            assert.deepEqual(pendingIds(made), []);
            assert.deepEqual(made.logger.lines, [[
                'warn', 'The server refused a consent receipt with status ' + status + '; it is dropped', undefined
            ]]);
            assert.equal(made.network.timers.size, 0);
        });
    });

    [429, 503, 500, 502, 401, 201, 204].forEach(function (status) {
        it('keeps a receipt answered ' + status + ', without a timer to send it again', async function () {
            const made = senderOver([FIRST]);
            made.outbox.sync();
            await settle();
            request(made, 0).answer(status, acknowledgement(FIRST.consentId));
            await settle();

            assert.deepEqual(pendingIds(made), [FIRST.consentId]);
            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.logger.lines[0]?.[0], 'warn');
            assert.equal(made.network.timers.size, 0);
            assert.equal(made.network.requests.length, 1);
        });
    });

    /** @type {[string, string][]} */
    const NOT_THE_RECEIPT = [
        ['an error page', '<html><body>Bad gateway</body></html>'],
        ['JSON cut short', '{"consent_id":"' + FIRST.consentId],
        ['another consent\'s receipt', acknowledgement(SECOND.consentId)],
        ['the id under another key', JSON.stringify({ consentId: FIRST.consentId })],
        ['the id as a bare string', JSON.stringify(FIRST.consentId)],
        ['null', 'null'],
        ['a list', JSON.stringify([FIRST.consentId])],
        ['an empty body', '']
    ];

    NOT_THE_RECEIPT.forEach(function (pair) {
        it('keeps a receipt answered 200 with ' + pair[0], async function () {
            const made = senderOver([FIRST]);
            made.outbox.sync();
            await settle();
            request(made, 0).answer(200, pair[1]);
            await settle();

            assert.deepEqual(pendingIds(made), [FIRST.consentId]);
            assert.equal(made.logger.lines.length, 1);
            assert.equal([200, null].includes(Number(made.logger.lines[0]?.[2]) || null), true);
        });
    });

    /** @type {[string, unknown][]} */
    const FAILURES = [
        ['a network error', new TypeError('Failed to fetch')],
        ['an abort', new DOMException('The operation was aborted.', 'AbortError')]
    ];

    FAILURES.forEach(function (pair) {
        it('keeps a receipt whose request ends in ' + pair[0], async function () {
            const made = senderOver([FIRST]);
            made.outbox.sync();
            await settle();
            request(made, 0).fail(pair[1]);
            await settle();

            assert.deepEqual(pendingIds(made), [FIRST.consentId]);
            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.network.timers.size, 0);
        });
    });

    it('aborts a request that never answers at the deadline, and keeps the receipt', async function () {
        const made = senderOver([FIRST]);
        made.outbox.sync();
        await settle();
        const signal = request(made, 0).init['signal'];
        assert.ok(signal instanceof AbortSignal);

        made.network.elapse(7999);
        await settle();
        assert.equal(signal.aborted, false);
        assert.deepEqual(made.logger.lines, []);

        made.network.elapse(1);
        await settle();
        assert.equal(signal.aborted, true);
        assert.deepEqual(pendingIds(made), [FIRST.consentId]);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.network.timers.size, 0);
        assert.equal(made.network.requests.length, 1);
    });

    it('sends pending receipts oldest first, the next only after the one before has finished', async function () {
        const made = senderOver([FIRST, SECOND]);
        made.outbox.sync();
        await settle();
        assert.deepEqual(sentIds(made), [FIRST.consentId]);

        request(made, 0).answer(200, acknowledgement(FIRST.consentId));
        await settle();
        assert.deepEqual(sentIds(made), [FIRST.consentId, SECOND.consentId]);

        request(made, 1).answer(200, acknowledgement(SECOND.consentId));
        await settle();
        assert.deepEqual(pendingIds(made), []);
    });

    it('sends the next receipt after the one before failed', async function () {
        const made = senderOver([FIRST, SECOND]);
        made.outbox.sync();
        await settle();
        request(made, 0).fail(new TypeError('Failed to fetch'));
        await settle();
        assert.deepEqual(sentIds(made), [FIRST.consentId, SECOND.consentId]);

        request(made, 1).answer(200, acknowledgement(SECOND.consentId));
        await settle();
        assert.deepEqual(pendingIds(made), [FIRST.consentId]);
    });

    it('queues a decision made while a request is in flight behind it', async function () {
        const made = senderOver([FIRST]);
        made.outbox.sync();
        await settle();
        made.outbox.enqueue(SECOND);
        await settle();
        assert.deepEqual(sentIds(made), [FIRST.consentId]);
        assert.deepEqual(pendingIds(made), [FIRST.consentId, SECOND.consentId]);

        request(made, 0).answer(503, '');
        await settle();
        assert.deepEqual(sentIds(made), [FIRST.consentId, SECOND.consentId]);
    });

    it('sends a consent id once per page view: sync() after enqueue()', async function () {
        const made = senderOver();
        made.outbox.enqueue(FIRST);
        made.outbox.sync();
        await settle();
        request(made, 0).answer(503, '');
        await settle();
        made.outbox.sync();
        await settle();

        assert.deepEqual(sentIds(made), [FIRST.consentId]);
        assert.deepEqual(pendingIds(made), [FIRST.consentId]);
    });

    it('sends a consent id once per page view: sync() twice, before and after the answer', async function () {
        const made = senderOver([FIRST]);
        made.outbox.sync();
        made.outbox.sync();
        await settle();
        request(made, 0).fail(new TypeError('Failed to fetch'));
        await settle();
        made.outbox.sync();
        await settle();

        assert.deepEqual(sentIds(made), [FIRST.consentId]);
    });

    it('sends only the receipts this page view has not tried', async function () {
        const made = senderOver([FIRST]);
        made.outbox.sync();
        await settle();
        request(made, 0).answer(429, '');
        await settle();
        made.pending.add(THIRD);
        made.outbox.sync();
        await settle();

        assert.deepEqual(sentIds(made), [FIRST.consentId, THIRD.consentId]);
    });

    it('still sends once when the pending store keeps nothing', async function () {
        const made = senderOver([], { inert: true });
        made.outbox.enqueue(FIRST);
        await settle();
        request(made, 0).answer(200, acknowledgement(FIRST.consentId));
        await settle();

        assert.deepEqual(sentIds(made), [FIRST.consentId]);
        assert.deepEqual(made.logger.lines, []);
    });

    it('lets nothing escape from a fetch that throws, and goes on with the next receipt', async function () {
        let calls = 0;
        const made = senderOver([FIRST, SECOND], {
            onFetch: function () {
                calls++;
                if (calls === 1) {
                    throw new TypeError('fetch is broken');
                }
            }
        });

        assert.doesNotThrow(function () {
            made.outbox.sync();
        });
        await settle();

        assert.equal(calls, 2);
        assert.deepEqual(sentIds(made), [SECOND.consentId]);
        assert.deepEqual(pendingIds(made), [FIRST.consentId, SECOND.consentId]);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.network.timers.size, 1, 'only the request in flight has a deadline');

        request(made, 0).answer(200, acknowledgement(SECOND.consentId));
        await settle();
        assert.equal(made.network.timers.size, 0);
    });

    it('still sends a receipt the pending store refused to add, and logs the store\'s failure', async function () {
        const made = senderOver([], { throwing: ['add'] });

        assert.doesNotThrow(function () {
            made.outbox.enqueue(FIRST);
        });
        await settle();

        assert.deepEqual(sentIds(made), [FIRST.consentId]);
        assert.deepEqual(made.logger.lines.map(function (line) {
            return [line[0], line[1]];
        }), [['error', 'Pending receipts failed']]);
    });

    it('sends nothing and throws nothing when the pending store cannot list', async function () {
        const made = senderOver([FIRST], { throwing: ['all'] });

        assert.doesNotThrow(function () {
            made.outbox.sync();
        });
        await settle();

        assert.deepEqual(made.network.requests, []);
        assert.equal(made.logger.lines.length, 1);
        assert.equal(made.logger.lines[0]?.[0], 'error');
    });

    [200, 400].forEach(function (status) {
        it('lets nothing escape when the pending store cannot remove after ' + status, async function () {
            const made = senderOver([FIRST, SECOND], { throwing: ['remove'] });
            made.outbox.sync();
            await settle();
            request(made, 0).answer(status, acknowledgement(FIRST.consentId));
            await settle();

            assert.deepEqual(sentIds(made), [FIRST.consentId, SECOND.consentId]);
            assert.ok(made.logger.lines.some(function (line) {
                return line[0] === 'error' && line[1] === 'Pending receipts failed';
            }));
        });
    });

    it('writes no consent id, policy hash or receipt into a log line', async function () {
        const made = senderOver([FIRST, SECOND, THIRD], { throwing: ['remove'] });
        made.outbox.sync();
        await settle();
        request(made, 0).answer(409, JSON.stringify({ message: FIRST.consentId }));
        await settle();
        request(made, 1).answer(200, '{"consent_id":"' + SECOND.consentId);
        await settle();
        made.network.elapse(8000);
        await settle();
        made.outbox.enqueue(receiptOf('3d4e5f6a-7b8c-4d9e-8fa0-1b2c3d4e5f60'));
        await settle();
        request(made, 3).fail(new TypeError('Failed to fetch'));
        await settle();

        assert.equal(made.network.requests.length, 4);
        assert.ok(made.logger.lines.length >= 4);
        made.logger.lines.forEach(function (line) {
            const text = line[1] + ' ' + String(line[2]);
            [FIRST, SECOND, THIRD].forEach(function (receipt) {
                assert.equal(text.includes(receipt.consentId), false, text);
            });
            assert.equal(text.includes('3d4e5f6a'), false, text);
            assert.equal(text.includes(HASH), false, text);
            assert.equal(text.includes('statistics'), false, text);
        });
    });
});

describe('receipt part in the assembled runtime', function () {
    const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
    const PENDING_KEY = 'hryvinskyi_cookie_consent_pending';
    const canonical = map(load('config')['document'], 'document');
    const ENDPOINTS = map(canonical['endpoints'], 'endpoints');
    const CODES = REQUIRED_PARTS.concat(['receipt']);

    /**
     * A page of a browser that raises the privacy signal or not, under the given model: with the signal booting
     * decides, without it nothing is decided; its local storage is the one given, as the next page view has it
     *
     * @param {ConsentModel} model
     * @param {ReturnType<typeof import('./fakes/storage.mjs').memoryStorage>} [storage]
     * @param {boolean} [signal]
     */
    function page(model, storage, signal = true) {
        const network = fakeNetwork();
        const win = Object.assign(
            fakeWindow({ privacySignal: signal, idle: true, pathname: '/women/tops.html' }),
            network.win
        );
        if (storage !== undefined) {
            win.localStorage = storage;
        }
        const doc = new FakeDocument({
            now: Date.now(),
            elements: { [SETTINGS_ID]: { textContent: JSON.stringify({ ...canonical, model: model, active: CODES }) } }
        });
        runAssembled(assemble(CODES), { window: win, document: doc });

        return { win: win, network: network };
    }

    /**
     * @param {ReturnType<typeof page>} made
     * @returns {unknown}
     */
    function stored(made) {
        const text = made.win.localStorage.items.get(PENDING_KEY);

        return text === undefined ? [] : JSON.parse(text);
    }

    /**
     * @param {ReturnType<typeof page>} made
     * @returns {void}
     */
    function idle(made) {
        made.win.idle.forEach(function (task) {
            task();
        });
    }

    it('sends the decision the kernel made once, to the decisions endpoint, and forgets it when acknowledged',
        async function () {
            const made = page('opt_out');
            await settle();
            idle(made);
            await settle();

            assert.equal(made.network.requests.length, 1);
            const sent = made.network.requests[0];
            assert.equal(sent?.address, ENDPOINTS['decisions']);
            const decision = map(map(JSON.parse(String(sent?.init['body'])), 'body')['decision'], 'decision');
            assert.equal(decision['method'], 'gpc');
            assert.equal(decision['policyHash'], canonical['policyHash']);
            assert.deepEqual(Object.keys(decision), [
                'consentId', 'replacesId', 'method', 'codes', 'revision', 'decidedAt', 'policyHash', 'source', 'page'
            ]);
            assert.equal(decision['source'], 'signal');
            assert.equal(decision['page'], '/women/tops.html');
            assert.deepEqual(plain(stored(made)), [decision]);

            sent?.answer(200, acknowledgement(String(decision['consentId'])));
            await settle();
            assert.deepEqual(stored(made), []);
            assert.deepEqual(made.win.console.lines, []);
        });

    it('sends what an earlier page view left pending once the browser is idle, once', async function () {
        const first = page('opt_out');
        await settle();
        first.network.requests[0]?.fail(new TypeError('Failed to fetch'));
        await settle();
        const left = stored(first);

        const next = page('opt_in', first.win.localStorage, false);
        await settle();
        assert.equal(next.network.requests.length, 0);
        idle(next);
        await settle();

        assert.equal(next.network.requests.length, 1);
        const decision = map(map(JSON.parse(String(next.network.requests[0]?.init['body'])), 'body')['decision'],
            'decision');
        assert.deepEqual([{ ...decision, source: 'signal', page: '/women/tops.html' }], left);
        next.network.requests[0]?.answer(503, '');
        await settle();
        idle(next);
        await settle();
        assert.equal(next.network.requests.length, 1);
        assert.deepEqual(stored(next), left);
    });
});
