/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakePorts } from './fakes/ports.mjs';
import { loadPart } from './load-part.mjs';
import { load, map, plain, strings } from './vectors.mjs';

const consent = loadPart('consent')();
const configPart = loadPart('config')({ consent: consent });
const vectors = load('config');
const canonical = map(vectors['document'], 'document');
const origins = strings(vectors, 'origins');

const NOW = 1794531600;
const STORED_ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
const FIRST_ID = '0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d';
const SECOND_ID = '1b2c3d4e-5f6a-4b7c-9d8e-9f0a1b2c3d4e';
const EVERY_CODE = ['necessary', 'preferences', 'statistics', 'marketing'];
const ESSENTIAL = ['necessary'];
const REFUSED = ['preferences', 'statistics', 'marketing'];
const MODELS = /** @type {const} */ (['opt_in', 'opt_out', 'notice']);
const QUIET = ['page.whenIdle', 'page.onReturn'];
const PAGE = '/checkout/cart/';

/** The cookies a page can start with, and whether the visitor is decided by them */
const COOKIES = Object.freeze([
    { name: 'no cookie', value: null, decided: false },
    { name: 'a valid consent', value: '1.' + STORED_ID + '.7.1794528000.custom.necessary-statistics', decided: true },
    { name: 'an expired consent', value: '1.' + STORED_ID + '.7.1762995500.accept_all.necessary', decided: false },
    { name: 'an older revision', value: '1.' + STORED_ID + '.6.1794528000.accept_all.necessary', decided: false },
    { name: 'garbage', value: 'not-a-consent', decided: false }
]);
const OLDER_REVISION = COOKIES[3]?.value ?? null;

/**
 * The canonical settings with some fields changed
 *
 * @param {Record<string, unknown>} [changes]
 * @returns {RuntimeConfig}
 */
function settings(changes = {}) {
    const result = configPart.parse({ ...canonical, ...changes }, { origins: origins });
    if (!result.ok) {
        throw new Error('The test settings are refused at ' + result.reason);
    }

    return result.config;
}

/**
 * A kernel over fake ports
 *
 * @param {import('./fakes/ports.mjs').PortOptions} [options]
 * @param {Record<string, unknown>} [changes] to the settings
 */
function kernelWith(options = {}, changes = {}) {
    const ports = fakePorts(options);
    const config = settings(changes);
    const kernel = loadPart('kernel')({
        consent: consent,
        policy: config,
        settings: config,
        cookieJar: ports.cookieJar,
        clock: ports.clock,
        ids: ports.ids,
        page: ports.page,
        signals: ports.signals,
        gates: ports.gates,
        sweeper: ports.sweeper,
        publisher: ports.publisher,
        outbox: ports.outbox,
        ui: ports.ui,
        logger: ports.logger
    });

    return { kernel: kernel, ports: ports, config: config };
}

/**
 * @param {[string, unknown][]} journal
 * @returns {string[]}
 */
function steps(journal) {
    return journal.map(function (entry) {
        return entry[0];
    });
}

/**
 * What the journal says the port was given each time it was called
 *
 * @param {[string, unknown][]} journal
 * @param {string} step
 * @returns {unknown[]}
 */
function given(journal, step) {
    return journal.filter(function (entry) {
        return entry[0] === step;
    }).map(function (entry) {
        return entry[1];
    });
}

/**
 * @param {unknown} value
 * @returns {Record<string, unknown>}
 */
function record(value) {
    return map(value, 'value');
}

/**
 * Boots a kernel, then clears the journal so a test sees only what follows
 *
 * @param {import('./fakes/ports.mjs').PortOptions} [options]
 * @param {Record<string, unknown>} [changes]
 */
function booted(options = {}, changes = {}) {
    const made = kernelWith(options, changes);
    made.kernel.boot();
    made.ports.journal.length = 0;

    return made;
}

describe('kernel: boot', function () {
    MODELS.forEach(function (model) {
        COOKIES.forEach(function (cookie) {
            [false, true].forEach(function (signal) {
                const refusal = signal && !cookie.decided;

                it(model + ', ' + cookie.name + ', signal ' + (signal ? 'on' : 'off'), function () {
                    const made = kernelWith({ cookie: cookie.value, privacySignal: signal }, { model: model });
                    made.kernel.boot();
                    const journal = made.ports.journal;

                    const told = given(journal, 'signals.tellDefault');
                    assert.equal(told.length, 1);
                    assert.deepEqual(record(told[0])['allowed'], signal || model === 'opt_in' ? ESSENTIAL : EVERY_CODE);
                    assert.equal(record(told[0])['decided'], false);

                    /** @type {string[]} */
                    let expected = ['signals.tellDefault'];
                    if (cookie.decided) {
                        expected = expected.concat(['signals.tellUpdate']);
                    }
                    if (refusal) {
                        expected = expected.concat(['cookieJar.write', 'signals.tellUpdate', 'outbox.enqueue']);
                    }
                    const swept = cookie.decided
                        ? ['preferences', 'marketing']
                        : (signal || model === 'opt_in' ? REFUSED : []);
                    expected = expected.concat(['gates.apply'], swept.length > 0 ? ['sweeper.sweep'] : []);
                    expected = expected.concat(['publisher.ready', cookie.decided ? 'ui.trigger' : 'ui.banner']);
                    assert.deepEqual(steps(journal), expected.concat(QUIET));
                    assert.deepEqual(given(journal, 'sweeper.sweep'), swept.length > 0 ? [swept] : []);
                    assert.deepEqual(given(journal, 'ui.banner'), cookie.decided ? [] : [refusal ? 'signal' : 'boot']);
                    assert.deepEqual(given(journal, 'ui.trigger'), cookie.decided ? ['boot'] : []);

                    const view = record(plain(made.kernel.current()));
                    assert.equal(view['decided'], cookie.decided || refusal);
                    assert.equal(view['signalApplied'], refusal);
                    assert.equal(view['renewal'], cookie.value === OLDER_REVISION && !refusal);
                    assert.equal(view['revision'], 7);
                    if (cookie.decided) {
                        assert.equal(view['id'], STORED_ID);
                        assert.deepEqual(view['allowed'], ['necessary', 'statistics']);
                    }
                });
            });
        });
    });

    it('tells the default before the stored consent, and both before the gates', function () {
        const made = kernelWith({ cookie: COOKIES[1]?.value ?? null });
        made.kernel.boot();

        assert.deepEqual(steps(made.ports.journal).slice(0, 3), [
            'signals.tellDefault', 'signals.tellUpdate', 'gates.apply'
        ]);
    });

    it('applies a privacy signal as a gpc decision that is written, queued and marked', function () {
        const made = kernelWith({ privacySignal: true }, { model: 'opt_out' });
        let notified = 0;
        made.kernel.subscribe(function () {
            notified++;
        });
        made.kernel.boot();
        const journal = made.ports.journal;

        assert.deepEqual(steps(journal), [
            'signals.tellDefault', 'cookieJar.write', 'signals.tellUpdate', 'outbox.enqueue', 'gates.apply',
            'sweeper.sweep', 'publisher.ready', 'ui.banner', 'page.whenIdle', 'page.onReturn'
        ]);
        assert.deepEqual(given(journal, 'ui.banner'), ['signal']);
        assert.deepEqual(given(journal, 'gates.apply'), given(journal, 'signals.tellUpdate'));
        assert.deepEqual(given(journal, 'publisher.ready'), given(journal, 'signals.tellUpdate'));
        assert.equal(notified, 0);

        const update = record(given(journal, 'signals.tellUpdate')[0]);
        assert.deepEqual(update, {
            decided: true,
            allowed: ESSENTIAL,
            id: FIRST_ID,
            method: 'gpc',
            decidedAt: NOW,
            revision: 7,
            signalApplied: true,
            renewal: false
        });
        assert.deepEqual(given(journal, 'outbox.enqueue'), [{
            consentId: FIRST_ID,
            replacesId: null,
            method: 'gpc',
            codes: ESSENTIAL,
            revision: 7,
            decidedAt: NOW,
            policyHash: canonical['policyHash'],
            source: 'signal',
            page: PAGE
        }]);
        assert.equal(
            record(given(journal, 'cookieJar.write')[0])['value'],
            '1.' + FIRST_ID + '.7.' + NOW + '.gpc.necessary'
        );
        assert.equal(made.kernel.current().signalApplied, true);
        assert.deepEqual(given(journal, 'sweeper.sweep'), [REFUSED]);
        assert.deepEqual(given(journal, 'page.reload'), []);
    });

    it('ignores the privacy signal when the store does not apply it', function () {
        const made = kernelWith({ privacySignal: true }, { model: 'opt_out', privacySignal: false });
        made.kernel.boot();
        const journal = made.ports.journal;

        assert.deepEqual(record(given(journal, 'signals.tellDefault')[0])['allowed'], EVERY_CODE);
        assert.deepEqual(given(journal, 'outbox.enqueue'), []);
        assert.equal(steps(journal).includes('ui.banner'), true);
        assert.equal(made.kernel.allows('marketing'), true);
    });

    it('allows only the essential category before it boots', function () {
        const made = kernelWith({}, { model: 'opt_out' });

        assert.equal(made.kernel.allows('necessary'), true);
        assert.equal(made.kernel.allows('marketing'), false);
        assert.equal(made.kernel.current().decided, false);
    });

    it('boots once', function () {
        const made = kernelWith();
        made.kernel.boot();
        const count = made.ports.journal.length;
        made.kernel.boot();

        assert.equal(made.ports.journal.length, count);
    });

    it('syncs the outbox when the page is idle and follows the page when it returns', function () {
        const made = kernelWith();
        made.kernel.boot();
        made.ports.journal.length = 0;

        made.ports.state.idle?.();
        assert.deepEqual(steps(made.ports.journal), ['outbox.sync']);
        assert.equal(typeof made.ports.state.returned, 'function');
    });

    it('still boots when every port it calls throws', function () {
        const made = kernelWith({
            cookie: COOKIES[1]?.value ?? null,
            throwing: [
                'cookieJar.read', 'page.privacySignal', 'signals.tellDefault', 'signals.tellUpdate', 'gates.apply',
                'sweeper.sweep', 'publisher.ready', 'ui.banner', 'page.whenIdle', 'page.onReturn'
            ]
        });

        assert.doesNotThrow(function () {
            made.kernel.boot();
        });
        assert.deepEqual(steps(made.ports.journal), [
            'signals.tellDefault threw', 'gates.apply threw', 'sweeper.sweep threw', 'publisher.ready threw',
            'ui.banner threw', 'page.whenIdle threw', 'page.onReturn threw'
        ]);
        assert.equal(made.ports.logger.lines.length, 9);
    });
});

describe('kernel: submit', function () {
    /**
     * Each method, the codes it is given, the codes it allows and the codes a first decision sweeps: the page may
     * hold what refused categories wrote before the visitor decided
     *
     * @type {readonly [DecisionMethod, string[], string[], string[]][]}
     */
    const METHODS = [
        ['accept_all', [], EVERY_CODE, []],
        ['reject_all', [], ESSENTIAL, REFUSED],
        ['custom', ['statistics'], ['necessary', 'statistics'], ['preferences', 'marketing']],
        ['withdraw', [], ESSENTIAL, REFUSED],
        ['gpc', [], ESSENTIAL, REFUSED]
    ];

    METHODS.forEach(function (method) {
        it('writes, applies and queues ' + method[0], function () {
            const made = booted();
            const result = made.kernel.submit({ method: method[0], chosen: method[1], source: 'banner' });
            const journal = made.ports.journal;

            assert.equal(result.ok, true);
            const write = record(given(journal, 'cookieJar.write')[0]);
            assert.equal(write['name'], 'hryvinskyi_cookie_consent');
            assert.equal(write['expiresAt'], NOW + 31536000);
            assert.deepEqual(plain(consent.decode(String(write['value']))), {
                decided: true,
                id: FIRST_ID,
                revision: 7,
                decidedAt: NOW,
                method: method[0],
                codes: method[2]
            });
            const swept = method[3].length > 0;
            assert.deepEqual(steps(journal), [
                'cookieJar.write', 'signals.tellUpdate', 'gates.apply', ...(swept ? ['sweeper.sweep'] : []),
                'publisher.changed', 'outbox.enqueue', 'ui.trigger'
            ]);
            assert.deepEqual(given(journal, 'sweeper.sweep'), swept ? [method[3]] : []);
            assert.deepEqual(given(journal, 'outbox.enqueue'), [{
                consentId: FIRST_ID,
                replacesId: null,
                method: method[0],
                codes: method[2],
                revision: 7,
                decidedAt: NOW,
                policyHash: canonical['policyHash'],
                source: 'banner',
                page: PAGE
            }]);
            assert.deepEqual(given(journal, 'ui.trigger'), ['saved']);
            assert.deepEqual(plain(made.kernel.current()), {
                decided: true,
                allowed: method[2],
                id: FIRST_ID,
                method: method[0],
                decidedAt: NOW,
                revision: 7,
                signalApplied: method[0] === 'gpc',
                renewal: false
            });
            assert.deepEqual(plain(result.ok ? result.consent : null), plain(made.kernel.current()));
        });
    });

    it('names the consent it replaces in the receipt of a second decision', function () {
        const made = booted();
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        made.kernel.submit({ method: 'custom', chosen: ['preferences'], source: 'banner' });
        const receipts = given(made.ports.journal, 'outbox.enqueue').map(record);

        assert.equal(receipts[0]?.['replacesId'], null);
        assert.equal(receipts[1]?.['replacesId'], FIRST_ID);
        assert.equal(receipts[1]?.['consentId'], SECOND_ID);
    });

    it('replaces the stored consent in force at boot', function () {
        const made = booted({ cookie: COOKIES[1]?.value ?? null });
        made.kernel.submit({ method: 'reject_all', chosen: [], source: 'banner' });

        assert.equal(record(given(made.ports.journal, 'outbox.enqueue')[0])['replacesId'], STORED_ID);
    });

    it('names no replaced consent when the stored one is no longer valid', function () {
        const made = booted({ cookie: COOKIES[2]?.value ?? null });
        made.kernel.submit({ method: 'reject_all', chosen: [], source: 'banner' });

        assert.equal(record(given(made.ports.journal, 'outbox.enqueue')[0])['replacesId'], null);
    });

    it('changes nothing when the decision is refused', function () {
        const made = booted();
        const before = made.kernel.current();
        const result = made.kernel.submit({ method: 'custom', chosen: ['unknown'], source: 'banner' });

        assert.deepEqual(plain(result), { ok: false, reason: 'unknown_code' });
        assert.deepEqual(made.ports.journal, []);
        assert.equal(made.kernel.current(), before);
    });

    it('refuses a decision when no id can be made, and changes nothing', function () {
        const made = booted({ throwing: ['ids.uuid'] });
        const result = made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });

        assert.deepEqual(plain(result), { ok: false, reason: 'invalid_id' });
        assert.deepEqual(made.ports.journal, []);
    });

    it('sweeps every code a withdrawal refuses, and reloads last when one it took away ran', function () {
        const made = booted({ ran: ['statistics'] });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        made.ports.journal.length = 0;
        made.kernel.submit({ method: 'custom', chosen: ['preferences'], source: 'banner' });
        const journal = made.ports.journal;

        assert.deepEqual(given(journal, 'sweeper.sweep'), [['statistics', 'marketing']]);
        assert.deepEqual(steps(journal), [
            'cookieJar.write', 'signals.tellUpdate', 'gates.apply', 'sweeper.sweep', 'publisher.changed',
            'outbox.enqueue', 'ui.trigger', 'page.reload'
        ]);
    });

    it('does not reload when no withdrawn category ran', function () {
        const made = booted({ ran: ['statistics'] });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        made.kernel.submit({ method: 'custom', chosen: ['statistics'], source: 'banner' });

        assert.equal(steps(made.ports.journal).includes('page.reload'), false);
        assert.deepEqual(given(made.ports.journal, 'sweeper.sweep'), [['preferences', 'marketing']]);
    });

    it('does not reload when the store does not ask for it', function () {
        const made = booted({ ran: ['statistics'] }, { reloadOnWithdraw: false });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        made.kernel.submit({ method: 'reject_all', chosen: [], source: 'banner' });

        assert.equal(steps(made.ports.journal).includes('page.reload'), false);
    });

    ['signals.tellUpdate', 'gates.apply', 'sweeper.sweep', 'publisher.changed', 'outbox.enqueue', 'ui.trigger'].forEach(
        function (broken) {
            it('does every other step when ' + broken + ' throws', function () {
                const made = booted({ ran: ['marketing'], throwing: [broken] });
                made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
                made.ports.journal.length = 0;
                const result = made.kernel.submit({ method: 'reject_all', chosen: [], source: 'banner' });

                assert.equal(result.ok, true);
                assert.deepEqual(steps(made.ports.journal), [
                    'cookieJar.write', 'signals.tellUpdate', 'gates.apply', 'sweeper.sweep', 'publisher.changed',
                    'outbox.enqueue', 'ui.trigger', 'page.reload'
                ].map(function (step) {
                    return step === broken ? step + ' threw' : step;
                }));
                assert.equal(made.ports.logger.lines.some(function (line) {
                    return line[0] === 'error' && line[1] === broken + ' failed';
                }), true);
                assert.equal(made.kernel.current().method, 'reject_all');
            });
        }
    );

    it('keeps the decision on the page when the browser refuses the cookie', function () {
        const made = booted({ refuseCookie: true });
        const result = made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });

        assert.equal(result.ok, true);
        assert.equal(made.kernel.allows('marketing'), true);
        assert.deepEqual(steps(made.ports.journal), [
            'cookieJar.write', 'signals.tellUpdate', 'gates.apply', 'publisher.changed', 'outbox.enqueue',
            'ui.trigger'
        ]);
        assert.deepEqual(made.ports.logger.lines.map(function (line) {
            return line[0];
        }), ['warn']);
    });

    it('notifies subscribers before the publisher, and stops after unsubscribing', function () {
        const made = booted();
        /** @type {string[]} */
        const seen = [];
        const unsubscribe = made.kernel.subscribe(function (view) {
            seen.push(String(view.method));
            made.ports.journal.push(['subscriber', null]);
        });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        unsubscribe();
        made.kernel.submit({ method: 'reject_all', chosen: [], source: 'banner' });

        assert.deepEqual(seen, ['accept_all']);
        assert.deepEqual(steps(made.ports.journal).slice(0, 5), [
            'cookieJar.write', 'signals.tellUpdate', 'gates.apply', 'subscriber', 'publisher.changed'
        ]);
    });

    it('isolates a subscriber that throws', function () {
        const made = booted();
        made.kernel.subscribe(function () {
            throw new Error('broken subscriber');
        });

        assert.equal(made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' }).ok, true);
        assert.equal(steps(made.ports.journal).includes('outbox.enqueue'), true);
    });

    it('hands out frozen views', function () {
        const made = booted();
        const result = made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });

        assert.equal(Object.isFrozen(result), true);
        assert.equal(Object.isFrozen(made.kernel.current()), true);
        assert.equal(Object.isFrozen(made.kernel.current().allowed), true);
    });
});

describe('kernel: resync', function () {
    it('applies a consent another tab accepted, without writing or queueing', function () {
        const made = booted();
        made.ports.state.cookie = '1.' + STORED_ID + '.7.1794528000.accept_all.' + EVERY_CODE.join('-');
        made.ports.state.returned?.();

        assert.deepEqual(steps(made.ports.journal), [
            'signals.tellUpdate', 'gates.apply', 'publisher.changed', 'ui.trigger'
        ]);
        assert.equal(made.kernel.current().id, STORED_ID);
        assert.equal(made.kernel.allows('marketing'), true);
    });

    it('reloads when another tab withdrew a category that ran here', function () {
        const made = booted({ ran: ['marketing'] });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        made.ports.journal.length = 0;
        made.ports.state.cookie = '1.' + STORED_ID + '.7.1794528000.reject_all.necessary';
        made.kernel.resync();

        assert.deepEqual(steps(made.ports.journal), [
            'signals.tellUpdate', 'gates.apply', 'sweeper.sweep', 'publisher.changed', 'ui.trigger', 'page.reload'
        ]);
    });

    it('follows a cookie that was removed', function () {
        const made = booted({ cookie: COOKIES[1]?.value ?? null });
        made.ports.state.cookie = null;
        made.kernel.resync();

        assert.equal(made.kernel.current().decided, false);
        assert.deepEqual(given(made.ports.journal, 'sweeper.sweep'), [['preferences', 'statistics', 'marketing']]);
        assert.deepEqual(given(made.ports.journal, 'ui.banner'), ['boot'], 'the visitor is asked again');
        assert.deepEqual(given(made.ports.journal, 'ui.trigger'), []);
    });

    it('calls nothing when the cookie still holds the consent in force', function () {
        const made = booted({ cookie: COOKIES[1]?.value ?? null });
        made.kernel.resync();
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        made.ports.journal.length = 0;
        made.kernel.resync();

        assert.deepEqual(made.ports.journal, []);
    });

    it('calls nothing when an undecided visitor still has no cookie', function () {
        const made = booted();
        made.kernel.resync();

        assert.deepEqual(made.ports.journal, []);
    });

    it('never throws into the page', function () {
        const made = booted();
        made.ports.throwing.add('clock.now');

        assert.doesNotThrow(function () {
            made.kernel.resync();
        });
        assert.deepEqual(made.ports.journal, []);
    });
});

describe('kernel: renewal', function () {
    it('boots a cookie of an older revision as an undecided renewal that shows no id', function () {
        const made = kernelWith({ cookie: OLDER_REVISION });
        made.kernel.boot();
        const view = made.kernel.current();

        assert.equal(view.decided, false);
        assert.equal(view.renewal, true);
        assert.equal(view.id, null);
        assert.equal(JSON.stringify(made.ports.journal).includes(STORED_ID), false);
        assert.deepEqual(given(made.ports.journal, 'ui.banner'), ['boot']);
    });

    [
        ['no cookie', null],
        ['a malformed cookie', 'not-a-consent'],
        ['a consent of this revision that expired', COOKIES[2]?.value ?? null],
        ['a consent of a later revision', '1.' + STORED_ID + '.8.1794528000.accept_all.necessary']
    ].forEach(function (pair) {
        it('is no renewal with ' + pair[0], function () {
            const made = kernelWith({ cookie: pair[1] ?? null });
            made.kernel.boot();

            assert.equal(made.kernel.current().decided, false);
            assert.equal(made.kernel.current().renewal, false);
        });
    });

    it('names the stale consent in the receipt of the decision that renews it, once', function () {
        const made = booted({ cookie: OLDER_REVISION });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        made.kernel.submit({ method: 'reject_all', chosen: [], source: 'preferences' });
        const receipts = given(made.ports.journal, 'outbox.enqueue').map(record);

        assert.equal(receipts[0]?.['replacesId'], STORED_ID);
        assert.equal(receipts[1]?.['replacesId'], FIRST_ID);
        assert.equal(made.kernel.current().renewal, false);
    });

    it('keeps the stale consent to replace when a decision is refused', function () {
        const made = booted({ cookie: OLDER_REVISION });
        made.kernel.submit({ method: 'custom', chosen: ['unknown'], source: 'preferences' });
        made.kernel.submit({ method: 'custom', chosen: ['statistics'], source: 'preferences' });

        assert.equal(record(given(made.ports.journal, 'outbox.enqueue')[0])['replacesId'], STORED_ID);
    });

    it('names the stale consent when the privacy signal refuses a renewal', function () {
        const made = kernelWith({ cookie: OLDER_REVISION, privacySignal: true });
        made.kernel.boot();

        assert.equal(record(given(made.ports.journal, 'outbox.enqueue')[0])['replacesId'], STORED_ID);
        assert.equal(made.kernel.current().method, 'gpc');
        assert.equal(made.kernel.current().renewal, false);
    });
});

describe('kernel: the privacy signal', function () {
    MODELS.forEach(function (model) {
        it('refuses for an undecided visitor under ' + model + ', and asks for the notice once', function () {
            const made = kernelWith({ privacySignal: true }, { model: model });
            made.kernel.boot();
            const journal = made.ports.journal;

            assert.match(String(record(given(journal, 'cookieJar.write')[0])['value']), /\.gpc\.necessary$/);
            assert.deepEqual(given(journal, 'outbox.enqueue').map(function (receipt) {
                return [record(receipt)['method'], record(receipt)['source']];
            }), [['gpc', 'signal']]);
            assert.equal(given(journal, 'gates.apply').length, 1);
            assert.deepEqual(record(given(journal, 'gates.apply')[0])['allowed'], ESSENTIAL);
            assert.deepEqual(given(journal, 'ui.banner'), ['signal']);
            assert.deepEqual(given(journal, 'ui.trigger'), []);
            assert.equal(made.kernel.current().signalApplied, true);
        });

        it('does nothing under ' + model + ' when the store does not apply the signal', function () {
            const made = kernelWith({ privacySignal: true }, { model: model, privacySignal: false });
            made.kernel.boot();
            const journal = made.ports.journal;

            assert.deepEqual(given(journal, 'cookieJar.write'), []);
            assert.deepEqual(given(journal, 'outbox.enqueue'), []);
            assert.deepEqual(given(journal, 'ui.banner'), ['boot']);
            assert.equal(made.kernel.current().decided, false);
        });
    });

    it('asks for no banner on a later page view with the consent the signal made', function () {
        const first = kernelWith({ privacySignal: true }, { model: 'opt_in' });
        first.kernel.boot();
        const cookie = first.ports.state.cookie;
        const later = kernelWith({ privacySignal: true, cookie: cookie }, { model: 'opt_in' });
        later.kernel.boot();

        assert.deepEqual(given(later.ports.journal, 'ui.banner'), []);
        assert.deepEqual(given(later.ports.journal, 'outbox.enqueue'), []);
        assert.deepEqual(given(later.ports.journal, 'ui.trigger'), ['boot']);
        assert.equal(later.kernel.current().signalApplied, true);
    });
});

describe('kernel: the trigger', function () {
    it('asks for the trigger of a decided visitor only when the store floats it', function () {
        const floating = kernelWith({ cookie: COOKIES[1]?.value ?? null });
        floating.kernel.boot();
        const footer = kernelWith({ cookie: COOKIES[1]?.value ?? null }, {
            ui: { ...map(canonical['ui'], 'ui'), trigger: 'footer' }
        });
        footer.kernel.boot();

        assert.deepEqual(given(floating.ports.journal, 'ui.trigger'), ['boot']);
        assert.deepEqual(given(footer.ports.journal, 'ui.trigger'), []);
        assert.deepEqual(given(footer.ports.journal, 'ui.banner'), []);
    });

    it('asks for the trigger after every decision made on the page, whatever its style', function () {
        const made = booted({}, { ui: { ...map(canonical['ui'], 'ui'), trigger: 'footer' } });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'banner' });
        made.kernel.submit({ method: 'withdraw', chosen: [], source: 'declaration' });

        assert.deepEqual(given(made.ports.journal, 'ui.trigger'), ['saved', 'saved']);
        assert.deepEqual(given(made.ports.journal, 'ui.banner'), []);
    });

    it('asks for nothing after a refused decision', function () {
        const made = booted();
        made.kernel.submit({ method: 'custom', chosen: ['unknown'], source: 'preferences' });

        assert.deepEqual(given(made.ports.journal, 'ui.trigger'), []);
        assert.deepEqual(given(made.ports.journal, 'ui.banner'), []);
    });

    it('asks for the trigger a booted page shows once it follows a decision another tab made', function () {
        const floating = booted();
        floating.ports.state.cookie = '1.' + STORED_ID + '.7.1794528000.accept_all.' + EVERY_CODE.join('-');
        floating.kernel.resync();
        const footer = booted({}, { ui: { ...map(canonical['ui'], 'ui'), trigger: 'footer' } });
        footer.ports.state.cookie = '1.' + STORED_ID + '.7.1794528000.accept_all.' + EVERY_CODE.join('-');
        footer.kernel.resync();

        assert.equal(floating.kernel.current().id, STORED_ID);
        assert.deepEqual(given(floating.ports.journal, 'ui.trigger'), ['boot'], 'no saved message in this tab');
        assert.deepEqual(given(floating.ports.journal, 'ui.banner'), []);
        assert.equal(footer.kernel.current().id, STORED_ID);
        assert.deepEqual(given(footer.ports.journal, 'ui.trigger'), []);
        assert.deepEqual(given(footer.ports.journal, 'ui.banner'), []);
    });

    it('asks again each time it follows another decision, and not while the consent in force is unchanged', function () {
        const made = booted({ cookie: COOKIES[1]?.value ?? null });
        made.kernel.resync();
        made.ports.state.cookie = '1.' + FIRST_ID + '.7.1794528000.reject_all.necessary';
        made.kernel.resync();
        made.kernel.resync();

        assert.equal(made.kernel.current().id, FIRST_ID);
        assert.deepEqual(given(made.ports.journal, 'ui.trigger'), ['boot']);
    });
});

describe('kernel: the receipt\'s source and page', function () {
    it('keeps the source the decision names and the page\'s path, cut to 255 characters', function () {
        const made = booted({ path: '/' + 'p'.repeat(300) });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'embed' });
        const receipt = record(given(made.ports.journal, 'outbox.enqueue')[0]);

        assert.equal(receipt['source'], 'embed');
        assert.equal(receipt['page'], '/' + 'p'.repeat(254));
    });

    it('keeps an empty page when the page cannot say its path, and still queues the receipt', function () {
        const made = booted({ throwing: ['page.path'] });
        made.kernel.submit({ method: 'accept_all', chosen: [], source: 'api' });

        assert.equal(record(given(made.ports.journal, 'outbox.enqueue')[0])['page'], '');
    });
});

describe('kernel: the console log', function () {
    it('says how the page booted, without an id', function () {
        /** @type {[string | null, boolean, string, string][]} */
        const cases = [
            [null, false, 'opt_in', 'Booted: undecided'],
            [COOKIES[1]?.value ?? null, false, 'opt_in', 'Booted: decided'],
            [OLDER_REVISION, false, 'opt_in', 'Booted: renewal'],
            [null, true, 'opt_out', 'Booted: signal applied']
        ];
        cases.forEach(function (row) {
            const made = kernelWith({ cookie: row[0], privacySignal: row[1] }, { model: row[2] });
            made.kernel.boot();

            assert.deepEqual(made.ports.logger.infos.map(function (line) {
                return line[0];
            }), [row[3]]);
            assert.equal(JSON.stringify(made.ports.logger.infos).includes(STORED_ID), false);
            assert.equal(JSON.stringify(made.ports.logger.infos).includes(FIRST_ID), false);
        });
    });

    it('logs a decision\'s method, codes and source, without its id or the one it replaces', function () {
        const made = booted({ cookie: COOKIES[1]?.value ?? null });
        made.ports.logger.infos.length = 0;
        made.kernel.submit({ method: 'custom', chosen: ['statistics'], source: 'preferences' });

        assert.deepEqual(plain(made.ports.logger.infos), [
            ['Decided', { method: 'custom', codes: ['necessary', 'statistics'], source: 'preferences' }]
        ]);
    });
});
