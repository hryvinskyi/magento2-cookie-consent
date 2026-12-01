/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The console log through a whole scripted session of the assembled runtime with the log on: a renewal boots, two
 * decisions are made, gated markup opens and stays held, and both receipts are answered. Every argument of every
 * console call is read, and none holds a consent id, the id a decision replaced or a value of the consent cookie.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { assemble, REQUIRED_PARTS, runAssembled } from './assemble.mjs';
import { EventDom } from './fakes/events.mjs';
import { fakeNetwork } from './fakes/network.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { load, map } from './vectors.mjs';

const SETTINGS_ID = 'hryvinskyi-cookie-consent-config';
const COOKIE = 'hryvinskyi_cookie_consent';
const STALE_ID = '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90';
const IDS = ['0a1b2c3d-4e5f-4a6b-8c7d-8e9f0a1b2c3d', '1b2c3d4e-5f6a-4b7c-9d8e-9f0a1b2c3d4e'];
const canonical = map(load('config')['document'], 'document');

/** Every part that writes to the console, besides the required ones */
const CODES = REQUIRED_PARTS.concat(['gates', 'api', 'ui-loader', 'receipt']);

/**
 * Lets every pending promise settle
 *
 * @returns {Promise<void>}
 */
function settle() {
    return new Promise(function (resolve) {
        setImmediate(resolve);
    });
}

/**
 * Every text a console argument can show: the string itself, an object's JSON and an error's message
 *
 * @param {unknown} value
 * @returns {string}
 */
function shown(value) {
    if (typeof value === 'string') {
        return value;
    }
    const message = value instanceof Error || (typeof value === 'object' && value !== null && 'message' in value)
        ? String(Reflect.get(Object(value), 'message'))
        : '';

    return String(JSON.stringify(value)) + ' ' + String(value) + ' ' + message;
}

/**
 * A page whose cookie holds a choice of an older revision, gated markup of two categories, the log on, and every
 * part that writes to the console
 *
 * @param {boolean} log
 */
function session(log) {
    const network = fakeNetwork();
    const dom = new EventDom({
        now: Date.now(),
        elements: {
            [SETTINGS_ID]: {
                textContent: JSON.stringify({
                    ...canonical,
                    log: log,
                    active: CODES,
                    parts: { ...map(canonical['parts'], 'parts'), gates: ['necessary', 'statistics', 'marketing'] }
                })
            }
        }
    });
    const decidedAt = Math.floor(Date.now() / 1000) - 60;
    dom.put(COOKIE, '1.' + STALE_ID + '.6.' + decidedAt + '.accept_all.necessary-statistics');
    const reject = dom.element('button', { 'data-consent-action': 'reject-all', 'data-consent-source': 'banner' });
    dom.body.append(
        dom.element('script', { type: 'text/plain', 'data-consent-category': 'statistics' }, { text: 's()' }),
        dom.element('iframe', { 'data-consent-src': 'https://video.example/v', 'data-consent-category': 'marketing' }),
        reject
    );
    const ids = IDS.slice();
    const win = Object.assign(fakeWindow({ idle: true }), network.win, dom.eventWindow(), dom.observerWindow(), {
        crypto: {
            randomUUID: function () {
                return ids.shift() ?? '';
            },
            getRandomValues: function (/** @type {Uint8Array} */ array) {
                return array;
            }
        }
    });
    runAssembled(
        assemble(CODES),
        { window: win, document: dom }
    );

    return { win: win, dom: dom, network: network, reject: reject };
}

/**
 * Runs the scripted session; answers the console's lines and every value the consent cookie held
 *
 * @param {boolean} log
 * @returns {Promise<{lines: unknown[][], cookies: string[]}>}
 */
async function scripted(log) {
    const made = session(log);
    /** @type {string[]} */
    const cookies = [made.dom.cookie];
    /** @type {unknown} */
    const api = Reflect.get(made.win, 'hryvinskyiCookieConsent');
    Reflect.apply(Reflect.get(Object(api), 'acceptAll'), api, [{ source: 'preferences' }]);
    cookies.push(made.dom.cookie);
    made.dom.click(made.reject);
    cookies.push(made.dom.cookie);
    await settle();
    made.network.requests[0]?.answer(200, JSON.stringify({ consent_id: IDS[0] }));
    await settle();
    made.network.requests[1]?.answer(503, '');
    await settle();

    return { lines: made.win.console.lines, cookies: cookies };
}

describe('the console log in a scripted session', function () {
    it('says how the page booted, each decision, what the gates held back and opened, and each receipt recorded',
        async function () {
            const result = await scripted(true);
            const messages = result.lines.filter(function (line) {
                return line[0] === 'info';
            }).map(function (line) {
                return line[2];
            });

            assert.deepEqual(messages, [
                'Held back',
                'Held back',
                'Booted: renewal',
                'Opened',
                'Opened',
                'Decided',
                'Held back',
                'Decided',
                'A consent receipt was recorded'
            ]);
            assert.deepEqual(result.lines.filter(function (line) {
                return line[0] === 'warn';
            }).map(function (line) {
                return line.slice(2);
            }), [['A consent receipt was not acknowledged; the next page view sends it again', 503]]);
        });

    it('writes no string that holds a consent id, the replaced id or a value of the consent cookie', async function () {
        const result = await scripted(true);
        const secrets = [STALE_ID].concat(IDS, result.cookies.map(function (cookie) {
            return cookie.replace(COOKIE + '=', '');
        }).filter(function (value) {
            return value !== '';
        }));

        assert.ok(result.lines.length > 0);
        assert.ok(secrets.length >= 5);
        result.lines.forEach(function (line) {
            line.forEach(function (argument) {
                const text = shown(argument);
                secrets.forEach(function (secret) {
                    assert.equal(text.includes(secret), false, 'A console line shows ' + secret + ': ' + text);
                });
            });
        });
    });

    it('writes no line of the log while the store keeps it off', async function () {
        const result = await scripted(false);

        assert.deepEqual(result.lines.filter(function (line) {
            return line[0] === 'info';
        }), []);
    });
});
