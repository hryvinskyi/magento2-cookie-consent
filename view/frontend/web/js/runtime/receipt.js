/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The outbox: takes each receipt of a decision to the server's decisions endpoint and keeps it pending until the
 * server acknowledges it. A receipt is stored before the network is touched, so a page closed a moment after a
 * decision loses nothing. Requests go one at a time, oldest first, each aborted after a deadline, and a consent id
 * is sent at most once per page view whatever the answer: there is no retry loop and no timer, the next page view
 * sends what is still pending. Sending again is safe because the server records a consent id once and answers a
 * replay with the same receipt. The body sent is the receipt's fields and where the decision was made, its source
 * and the page's path; a receipt kept before those were stored is sent without them, and the server records it with
 * an unknown source and no page. Nothing here throws into the page, and no log line holds a consent id, a policy
 * hash or a receipt; a receipt kept pending or dropped is warned with the answer's status, and the console log hears
 * of each one recorded.
 */
parts['receipt'] = function (deps) {
    'use strict';

    const win = deps.win;
    const pending = deps.pending;
    const logger = deps.logger;

    /** How long a request may take before it is aborted, in milliseconds */
    const DEADLINE = 8000;

    /** @type {Set<string>} the consent ids this page view has queued or sent */
    const tried = new Set();

    /** The fields of a request's body, in order: a receipt's own, then where its decision was made */
    const BODY = [
        'decision', 'consentId', 'replacesId', 'method', 'codes', 'revision', 'decidedAt', 'policyHash', 'source', 'page'
    ];

    /** @type {PendingReceipt[]} */
    const queue = [];
    let busy = false;

    /**
     * Runs a call into the pending store; a store that throws is logged and answers the fallback
     *
     * @template T
     * @param {() => T} task
     * @param {T} fallback
     * @returns {T}
     */
    function stored(task, fallback) {
        try {
            return task();
        } catch (error) {
            logger.error('Pending receipts failed', error);

            return fallback;
        }
    }

    /**
     * @param {PendingReceipt} receipt
     * @returns {void}
     */
    function forget(receipt) {
        stored(function () {
            pending.remove(receipt.consentId);
        }, undefined);
    }

    /**
     * Leaves the receipt pending for the next page view
     *
     * @param {number | null} status the answer's status; null when no answer came
     * @returns {void}
     */
    function keep(status) {
        logger.warn('A consent receipt was not acknowledged; the next page view sends it again', status);
    }

    /**
     * The payload itself is refused, or nothing is there to take it: sending it again cannot help
     *
     * @param {Response} response
     * @param {PendingReceipt} receipt
     * @returns {void}
     */
    function drop(response, receipt) {
        logger.warn('The server refused a consent receipt with status ' + response.status + '; it is dropped');
        forget(receipt);
    }

    /**
     * Acknowledged only by a body that names this consent id; an error page of something in between keeps it
     *
     * @param {Response} response
     * @param {PendingReceipt} receipt
     * @returns {Promise<void>}
     */
    function acknowledge(response, receipt) {
        return response.json().then(function (/** @type {unknown} */ answer) {
            if (typeof answer === 'object' && answer !== null
                && Reflect.get(answer, 'consent_id') === receipt.consentId
            ) {
                logger.info('A consent receipt was recorded');
                forget(receipt);
            } else {
                keep(response.status);
            }
        });
    }

    /**
     * What an answer's status means for the receipt; any other status, 429 and 503 among them, keeps it
     *
     * @type {Readonly<Record<number, (response: Response, receipt: PendingReceipt) => unknown>>}
     */
    const ANSWERS = Object.freeze({ 200: acknowledge, 400: drop, 404: drop, 409: drop });

    /**
     * Sends one receipt; settles once its answer is handled, and never rejects
     *
     * @param {PendingReceipt} receipt
     * @returns {Promise<void>}
     */
    function post(receipt) {
        const controller = new win.AbortController();
        const timer = win.setTimeout(function () {
            controller.abort();
        }, DEADLINE);
        /** @type {Promise<Response>} a `fetch` that throws at once rejects it */
        const answer = new Promise(function (resolve) {
            resolve(win.fetch(deps.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                credentials: 'same-origin',
                keepalive: true,
                body: JSON.stringify({ decision: receipt }, BODY),
                signal: controller.signal
            }));
        });

        return answer.then(function (response) {
            const answered = ANSWERS[response.status];

            return answered === undefined ? keep(response.status) : answered(response, receipt);
        }).catch(function () {
            keep(null);
        }).then(function () {
            win.clearTimeout(timer);
        });
    }

    /**
     * Sends the next queued receipt once the one before it has finished
     *
     * @returns {void}
     */
    function next() {
        const receipt = queue.shift();
        busy = receipt !== undefined;
        if (receipt !== undefined) {
            post(receipt).then(next);
        }
    }

    /**
     * Queues the receipts this page view has not tried yet, in order
     *
     * @param {readonly PendingReceipt[]} receipts
     * @returns {void}
     */
    function send(receipts) {
        receipts.forEach(function (receipt) {
            if (!tried.has(receipt.consentId)) {
                tried.add(receipt.consentId);
                queue.push(receipt);
            }
        });
        if (!busy) {
            next();
        }
    }

    return Object.freeze({
        enqueue: function (/** @type {PendingReceipt} */ receipt) {
            stored(function () {
                pending.add(receipt);
            }, undefined);
            send([receipt]);
        },
        sync: function () {
            send(stored(function () {
                return pending.all();
            }, []));
        }
    });
};
