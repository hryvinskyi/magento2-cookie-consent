/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The storefront check's agent, loaded by its address as the browser loads it, driven page by page over a window
 * whose cookie jar, storages, check endpoint, navigation, timers and resource timing the test holds. The contract
 * the server's tests answer from is replayed here: each instruction in, the body the agent sends out.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { after, describe, it } from 'node:test';
import { Window } from 'happy-dom';
import { checkModule, checkWindow, consentApi, testSettings } from './fakes/check-host.mjs';
import { list, map } from './vectors.mjs';

const agent = await checkModule();
const CONTRACT = map(
    JSON.parse(readFileSync(new URL('../_contract/check-loop.json', import.meta.url), 'utf8')),
    'contract'
);
const REQUEST = map(CONTRACT['request'], 'request');
const TOKEN = String(REQUEST['token']);
const TOKEN_HEADER = String(REQUEST['tokenHeader']);
const LOOP = list(CONTRACT['loop'], 'loop').map(function (entry, index) {
    const step = map(entry, 'loop[' + index + ']');

    return { body: map(step['body'], 'body'), answer: map(step['answer'], 'answer') };
});
const ORIGIN = 'https://shop.example';
const FIRST_PAGE = ORIGIN + '/?consent_test=1#hryvinskyi-consent-check=' + TOKEN;
const RUN_KEY = 'hryvinskyi-consent-check-run';
const SIGNAL_KEY = 'hryvinskyi-consent-check-signal';
const TEST_COOKIE = 'hryvinskyi_cookie_consent_test';
const SECRET = 'SECRET-VALUE-7731';

const BANNER = '<div class="hryvinskyi-cc" data-cc-layer="banner"><p>We use cookies</p></div>';
const NOTICE = '<div class="hryvinskyi-cc" data-cc-layer="notice"><p>Your privacy signal was applied</p></div>';
const NAVIGATION = '<header><nav><a href="' + ORIGIN + '/">Home</a><a href="https://elsewhere.example/gear.html">'
    + 'Partner</a><a href="/gear.html?sort=' + SECRET + '#top">Gear</a></nav></header>';
const GATED_SCRIPT = '<script type="text/plain" data-consent-category="marketing">window.tracked = true;</script>';
const GATED_EMBED = '<iframe data-consent-src="https://video.example.net/embed/1" data-consent-category="marketing">'
    + '</iframe>';

/** @typedef {import('./fakes/check-host.mjs').Reply} Reply */
/** @typedef {import('./fakes/check-host.mjs').Sent} Sent */

/** @type {ReturnType<typeof checkWindow>[]} */
const opened = [];

after(async function () {
    await Promise.all(opened.map(function (made) {
        return made.close();
    }));
});

/**
 * @param {Parameters<typeof checkWindow>[0]} [options]
 * @returns {ReturnType<typeof checkWindow>}
 */
function windowWith(options) {
    const made = checkWindow(options);
    opened.push(made);

    return made;
}

/**
 * The settings the agent runs on, parsed by the agent's own reader
 *
 * @param {string} [domain]
 * @returns {unknown}
 */
function settings(domain) {
    const parsed = agent.parseSettings(testSettings(domain), ORIGIN);
    assert.notEqual(parsed, null);

    return parsed;
}

/**
 * @param {number} index
 * @returns {Record<string, unknown>}
 */
function bodyAt(index) {
    const step = LOOP[index];
    if (step === undefined) {
        throw new Error('The contract has no step ' + index);
    }

    return step.body;
}

/**
 * @param {Record<string, unknown>} answer
 * @returns {{status: number, answer: unknown}}
 */
function ok(answer) {
    return { status: 200, answer: answer };
}

/**
 * The decided consent the contract reports for a step
 *
 * @param {number} index
 * @returns {ConsentView}
 */
function consentAt(index) {
    const consent = map(bodyAt(index)['consent'], 'consent');
    const method = String(consent['method']);
    /** @type {DecisionMethod[]} */
    const methods = ['accept_all', 'reject_all', 'custom', 'withdraw', 'gpc'];
    const known = methods.find(function (each) {
        return each === method;
    });
    if (known === undefined) {
        throw new Error('Unknown method ' + method);
    }

    return Object.freeze({
        decided: true,
        allowed: Object.freeze(['necessary']),
        id: String(consent['id']),
        method: known,
        decidedAt: 1794528000,
        revision: Number(consent['revision']),
        signalApplied: known === 'gpc',
        renewal: false
    });
}

/**
 * Puts cookies into the jar with values a report must never carry
 *
 * @param {ReturnType<typeof checkWindow>} made
 * @param {string[]} names
 * @returns {void}
 */
function cookies(made, names) {
    made.jar.jar.clear();
    names.forEach(function (name) {
        made.jar.put(name, SECRET + '-' + name);
    });
}

describe('the check agent replaying the contract loop', function () {
    it('sends every body of the loop, follows every instruction, and ends the run', async function () {
        const replies = LOOP.map(function (step) {
            return ok(step.answer);
        });
        const made = windowWith({ replies: replies });

        // The window opens on the store with the token in the fragment.
        cookies(made, ['_track_id', TEST_COOKIE]);
        const first = made.page({ address: FIRST_PAGE });
        await agent.run(first.host, settings());
        assert.deepEqual(made.replaced, [ORIGIN + '/?consent_test=1']);
        assert.deepEqual(made.went, [ORIGIN + '/?consent_test=1']);

        // The inventory, the clear and its survivors.
        made.local.setItem('tags_seen', SECRET);
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1' }).host, settings());
        assert.equal(made.jar.cookie, '', 'the named cookie and the test consent cookie are gone');
        assert.equal(made.local.getItem('tags_seen'), null);
        assert.equal(made.went.length, 2);

        // Before a choice, on the home page and on the page its navigation leads to.
        cookies(made, [TEST_COOKIE]);
        const home = made.page({
            address: ORIGIN + '/?consent_test=1',
            markup: NAVIGATION + BANNER,
            resources: [
                { name: 'https://tags.example.net/t.js?id=' + SECRET + '#frag', initiatorType: 'script' },
                { name: 'https://tags.example.net/t.js?again=1', initiatorType: 'script' },
                { name: ORIGIN + '/styles.css', initiatorType: 'link' }
            ]
        });
        await agent.run(home.host, settings());
        assert.equal(made.went[2], ORIGIN + '/gear.html?consent_test=1');
        const status = home.doc.querySelector('[data-consent-check]');
        assert.equal(status?.shadowRoot?.textContent, 'Consent check · step 5 of 12');

        const decided = consentApi(made.local, {
            decided: function () {
                return consentAt(5);
            }
        });
        made.afterEachWait(function () {
            made.local.removeItem('hryvinskyi_cookie_consent_pending');
        });
        await agent.run(made.page({
            address: ORIGIN + '/gear.html?consent_test=1',
            markup: BANNER + GATED_SCRIPT,
            api: decided.api
        }).host, settings());
        assert.deepEqual(decided.decisions, ['reject_all']);

        // After "Reject all", on both pages.
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1', markup: NAVIGATION }).host, settings());
        await agent.run(made.page({ address: ORIGIN + '/gear.html?consent_test=1' }).host, settings());

        // The second inventory, then "Accept all" opening what was held back.
        /** @type {import('happy-dom').Document | null} */
        let acceptPage = null;
        const accepting = consentApi(made.local, {
            decided: function () {
                acceptPage?.querySelectorAll('[data-consent-category]').forEach(function (element) {
                    element.removeAttribute('data-consent-src');
                    element.setAttribute('type', 'text/javascript');
                });

                return consentAt(10);
            }
        });
        const accept = made.page({
            address: ORIGIN + '/?consent_test=1',
            markup: GATED_SCRIPT + GATED_EMBED,
            api: accepting.api
        });
        acceptPage = accept.doc;
        await agent.run(accept.host, settings());
        assert.deepEqual(accepting.decisions, ['accept_all']);
        assert.equal(made.counts.reloads, 1);
        assert.equal(made.session.getItem(SIGNAL_KEY), '1');
        assert.equal(made.jar.cookie, '');

        // The simulated signal, then the end of the run.
        const signalled = made.page({
            address: ORIGIN + '/?consent_test=1',
            markup: NOTICE,
            api: consentApi(made.local, { consent: consentAt(11) }).api
        });
        await agent.run(signalled.host, settings());

        assert.deepEqual(made.sent.map(function (each) {
            return each.body;
        }), LOOP.map(function (step) {
            return step.body;
        }));
        made.sent.forEach(function (each) {
            assert.equal(each.address, ORIGIN + '/cookie-consent/check/report');
            assert.equal(each.headers[TOKEN_HEADER], TOKEN);
            assert.equal(each.headers['Content-Type'], 'application/json');
            assert.equal(each.credentials, 'same-origin');
            assert.equal(each.text.includes(SECRET), false, 'no value, query or fragment leaves the browser');
        });
        assert.equal(made.session.getItem(RUN_KEY), null);
        assert.equal(made.session.getItem(SIGNAL_KEY), null);
        assert.equal(made.counts.closes, 1);
        assert.equal(
            signalled.doc.querySelector('[data-consent-check]')?.shadowRoot?.textContent,
            'Check finished: you can close this window'
        );
        assert.ok(made.waits.includes(1500), 'each page settles for the plan\'s time');
    });
});

describe('the check agent\'s token', function () {
    it('moves the token from the fragment into the session and out of the address', async function () {
        const made = windowWith({ replies: [ok({ step: 1, steps: 1, next: '', instruction: { do: 'finish' } })] });
        const page = made.page({ address: ORIGIN + '/women.html?consent_test=1#hryvinskyi-consent-check=' + TOKEN });
        let stored = '';
        made.afterEachWait(function () {
            stored = made.session.getItem(RUN_KEY) ?? '';
        });
        await agent.run(page.host, settings());

        assert.deepEqual(made.replaced, [ORIGIN + '/women.html?consent_test=1']);
        assert.equal(map(JSON.parse(stored), 'run')['token'], TOKEN);
        assert.equal(made.sent.length, 1);
        assert.deepEqual(made.sent[0]?.body, { stage: 'start', page: '/women.html' });
    });

    it('continues a run from the session on a page without the fragment', async function () {
        const made = windowWith({ replies: [ok({ step: 3, steps: 9, next: '', instruction: { do: 'finish' } })] });
        made.session.setItem(RUN_KEY, JSON.stringify({
            token: TOKEN, next: 'inventory', step: 2, steps: 9, settle: 700, home: '/'
        }));
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1' }).host, settings());

        assert.deepEqual(made.replaced, []);
        assert.deepEqual(made.waits, [700]);
        assert.equal(made.sent[0]?.headers[TOKEN_HEADER], TOKEN);
        assert.equal(made.sent[0]?.body['stage'], 'inventory');
    });

    it('sends nothing at all without a token', async function () {
        const made = windowWith();
        const page = made.page({ address: ORIGIN + '/?consent_test=1', markup: BANNER });
        await agent.run(page.host, settings());

        assert.deepEqual(made.sent, []);
        assert.deepEqual(made.waits, []);
        assert.equal(made.session.length, 0);
        assert.equal(page.doc.querySelector('[data-consent-check]'), null);
    });

    it('takes a malformed token out of the address and starts nothing', async function () {
        const made = windowWith();
        made.session.setItem(RUN_KEY, JSON.stringify({
            token: TOKEN, next: 'inventory', step: 2, steps: 9, settle: 700, home: '/'
        }));
        await agent.run(made.page({ address: ORIGIN + '/#hryvinskyi-consent-check=short' }).host, settings());

        assert.deepEqual(made.replaced, [ORIGIN + '/']);
        assert.deepEqual(made.sent, []);
        assert.equal(made.session.getItem(RUN_KEY), null, 'an earlier run of the window is not continued');
    });

    it('forgets a stored run that does not parse, and sends nothing', async function () {
        const made = windowWith();
        made.session.setItem(RUN_KEY, '{"token": "not a token", "next": "inventory"}');
        await agent.run(made.page({ address: ORIGIN + '/' }).host, settings());

        assert.deepEqual(made.sent, []);
        assert.equal(made.session.getItem(RUN_KEY), null);
    });
});

describe('the check agent clearing', function () {
    it('expires the names on the host and each parent domain up to the consent cookie\'s, and reports the survivors',
        async function () {
            const made = windowWith({
                hostname: 'www.shop.example',
                readOnly: ['_session_http'],
                replies: [
                    ok({
                        step: 3,
                        steps: 10,
                        next: 'cleared',
                        instruction: {
                            do: 'clear',
                            cookies: ['_track_id', '_session_http'],
                            local: ['tags_seen'],
                            session: ['visit_mark', RUN_KEY]
                        }
                    }),
                    ok({ step: 4, steps: 10, next: '', instruction: { do: 'finish' } })
                ]
            });
            made.jar.put('_track_id', SECRET);
            made.jar.put('_track_id', SECRET, 'www.shop.example');
            made.jar.put('_track_id', SECRET, 'shop.example');
            made.jar.cookie = '_track_id=' + SECRET + '; path=/women/tops.html';
            made.jar.put('_session_http', SECRET);
            made.jar.put(TEST_COOKIE, SECRET, 'shop.example');
            made.jar.put('_kept', SECRET);
            made.local.setItem('tags_seen', SECRET);
            made.session.setItem('visit_mark', SECRET);
            made.session.setItem(RUN_KEY, JSON.stringify({
                token: TOKEN, next: 'inventory', step: 2, steps: 10, settle: 1500, home: '/'
            }));
            made.jar.writes.length = 0;

            await agent.run(made.page({ address: 'https://www.shop.example/women/tops.html' }).host,
                settings('.shop.example'));

            assert.deepEqual(made.sent[1]?.body, {
                stage: 'cleared',
                page: '/women/tops.html',
                survivors: ['_session_http']
            });
            assert.equal(made.jar.cookie, '_session_http=' + SECRET + '; _kept=' + SECRET);
            assert.equal(made.local.getItem('tags_seen'), null);
            assert.equal(made.session.getItem('visit_mark'), null);
            const domains = new Set(made.jar.writes.map(function (text) {
                const found = /; domain=([^;]+)/.exec(text);

                return found === null ? '(host only)' : found[1];
            }));
            assert.deepEqual(Array.from(domains), ['(host only)', 'www.shop.example', 'shop.example']);
            assert.equal(made.jar.writes.every(function (text) {
                return text.includes('expires=Thu, 01 Jan 1970 00:00:00 GMT');
            }), true);
        });

    it('refuses a name that would write more than a cookie\'s name', async function () {
        const made = windowWith({
            replies: [
                ok({
                    step: 3,
                    steps: 10,
                    next: 'cleared',
                    instruction: { do: 'clear', cookies: ['a=b; domain=elsewhere.example'], local: [], session: [] }
                }),
                ok({ step: 3, steps: 10, next: '', instruction: { do: 'finish' } })
            ]
        });
        made.session.setItem(RUN_KEY, JSON.stringify({
            token: TOKEN, next: 'inventory', step: 2, steps: 10, settle: 1500, home: '/'
        }));
        await agent.run(made.page({ address: ORIGIN + '/' }).host, settings());

        assert.deepEqual(made.sent[1]?.body, { stage: 'cleared', page: '/', error: 'invalid_answer' });
        assert.equal(made.jar.writes.some(function (text) {
            return text.includes('elsewhere.example');
        }), false);
    });
});

describe('the check agent following answers', function () {
    /**
     * A window in the middle of a run, before the home page's report
     *
     * @param {(Reply | ((sent: Sent) => Reply))[]} replies
     */
    function midRun(replies) {
        const made = windowWith({ replies: replies });
        made.session.setItem(RUN_KEY, JSON.stringify({
            token: TOKEN, next: 'before', step: 4, steps: 12, settle: 1500, home: '/'
        }));

        return made;
    }

    it('refuses to visit another origin and reports it', async function () {
        const made = midRun([
            ok({
                step: 5,
                steps: 12,
                next: 'before',
                instruction: { do: 'visit', path: '//elsewhere.example/gear.html' }
            }),
            ok({ step: 5, steps: 12, next: '', instruction: { do: 'finish' } })
        ]);
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1' }).host, settings());

        assert.deepEqual(made.went, []);
        assert.deepEqual(made.sent[1]?.body, { stage: 'before', page: '/', error: 'path_refused' });
        assert.equal(made.counts.closes, 1);
    });

    it('refuses an absolute address of another origin as a path', async function () {
        const made = midRun([
            ok({
                step: 5,
                steps: 12,
                next: 'before',
                instruction: { do: 'visit', path: 'https://elsewhere.example/' }
            }),
            ok({ step: 5, steps: 12, next: '', instruction: { do: 'finish' } })
        ]);
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1' }).host, settings());

        assert.deepEqual(made.went, []);
        assert.equal(made.sent[1]?.body['error'], 'path_refused');
    });

    it('reports an instruction it does not know, and ends the run at a second error in the page', async function () {
        const made = midRun([
            ok({ step: 5, steps: 12, next: 'before', instruction: { do: 'dance' } }),
            ok({ step: 5, steps: 12, next: 'before', instruction: { do: 'dance' } })
        ]);
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1' }).host, settings());

        assert.equal(made.sent.length, 2);
        assert.deepEqual(made.sent[1]?.body, { stage: 'before', page: '/', error: 'unknown_instruction' });
        assert.equal(made.session.getItem(RUN_KEY), null);
    });

    it('reports an answer that does not parse', async function () {
        const made = midRun([
            ok({ step: 'five', instruction: { do: 'reject' } }),
            ok({ step: 5, steps: 12, next: '', instruction: { do: 'finish' } })
        ]);
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1' }).host, settings());

        assert.deepEqual(made.sent[1]?.body, { stage: 'before', page: '/', error: 'invalid_answer' });
    });

    it('ends the run without a retry when a report is refused', async function () {
        const made = midRun([{ status: 403, answer: { error: 'refused' } }]);
        const page = made.page({ address: ORIGIN + '/?consent_test=1' });
        await agent.run(page.host, settings());

        assert.equal(made.sent.length, 1);
        assert.equal(made.session.getItem(RUN_KEY), null);
        assert.equal(page.doc.querySelector('[data-consent-check]'), null);
    });

    it('ends the run without a retry when a report fails', async function () {
        const made = midRun([function () {
            throw new TypeError('Failed to fetch');
        }]);
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1' }).host, settings());

        assert.equal(made.sent.length, 1);
        assert.equal(made.session.getItem(RUN_KEY), null);
    });

    it('gives every report a ten-second deadline', async function () {
        const made = midRun([ok({ step: 5, steps: 12, next: '', instruction: { do: 'finish' } })]);
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1' }).host, settings());

        assert.equal(made.sent[0]?.signal.aborted, false);
    });

    it('reports no receipt when the server does not acknowledge it within five seconds', async function () {
        const made = midRun([
            ok({ step: 6, steps: 12, next: 'reject', instruction: { do: 'reject' } }),
            ok({ step: 7, steps: 12, next: '', instruction: { do: 'finish' } })
        ]);
        const api = consentApi(made.local, {
            decided: function () {
                return consentAt(5);
            }
        });
        await agent.run(made.page({ address: ORIGIN + '/?consent_test=1', api: api.api }).host, settings());

        assert.equal(made.sent[1]?.body['receipt'], false);
        assert.equal(made.waits.filter(function (milliseconds) {
            return milliseconds === 250;
        }).length, 20);
    });

    it('clears the simulated signal at the instruction after it', async function () {
        const made = windowWith({
            replies: [ok({ step: 12, steps: 13, next: 'before', instruction: { do: 'visit', path: '/' } })]
        });
        made.session.setItem(RUN_KEY, JSON.stringify({
            token: TOKEN, next: 'gpc', step: 12, steps: 13, settle: 1500, home: '/'
        }));
        made.session.setItem(SIGNAL_KEY, '1');
        await agent.run(made.page({ address: ORIGIN + '/' }).host, settings());

        assert.deepEqual(made.went, [ORIGIN + '/']);
        assert.equal(made.session.getItem(SIGNAL_KEY), null);
    });

    it('ends the run with the test consent cookie, the run and the signal gone', async function () {
        const made = windowWith({ replies: [ok({ step: 12, steps: 12, next: '', instruction: { do: 'finish' } })] });
        made.session.setItem(RUN_KEY, JSON.stringify({
            token: TOKEN, next: 'gpc', step: 12, steps: 12, settle: 1500, home: '/'
        }));
        made.session.setItem(SIGNAL_KEY, '1');
        made.jar.put(TEST_COOKIE, SECRET);
        await agent.run(made.page({ address: ORIGIN + '/' }).host, settings());

        assert.equal(made.session.length, 0);
        assert.equal(made.jar.cookie, '');
        assert.equal(made.counts.closes, 1);
    });

    it('caps a report to the endpoint\'s size and says so', async function () {
        const made = windowWith({ replies: [ok({ step: 3, steps: 9, next: '', instruction: { do: 'finish' } })] });
        made.session.setItem(RUN_KEY, JSON.stringify({
            token: TOKEN, next: 'inventory', step: 2, steps: 9, settle: 1500, home: '/'
        }));
        for (let index = 0; index < 250; index++) {
            made.local.setItem('k' + index + '_' + 'x'.repeat(240), SECRET);
            made.session.setItem('k' + index + '_' + 'y'.repeat(240), SECRET);
        }
        await agent.run(made.page({ address: ORIGIN + '/' }).host, settings());

        assert.deepEqual(made.sent[0]?.body, { stage: 'inventory', page: '/', error: 'too_large' });
    });
});

describe('the check agent\'s settings', function () {
    it('runs only on a test request\'s settings whose report address is the page\'s own origin', function () {
        assert.notEqual(agent.parseSettings(testSettings(), ORIGIN), null);
        assert.equal(agent.parseSettings({ ...testSettings(), test: false }, ORIGIN), null);
        assert.equal(agent.parseSettings({ ...testSettings(), endpoints: {} }, ORIGIN), null);
        assert.equal(agent.parseSettings({
            ...testSettings(),
            endpoints: { check: 'https://elsewhere.example/cookie-consent/check/report' }
        }, ORIGIN), null);
        assert.equal(agent.parseSettings({ ...testSettings(), ui: {} }, ORIGIN), null);
        assert.equal(agent.parseSettings(null, ORIGIN), null);
    });
});

describe('the check agent mounted on a page', function () {
    /**
     * A storefront page in a happy-dom window with the settings element, the check endpoint answering `finish`
     *
     * @param {string} address
     * @param {Record<string, unknown>} document the settings document
     */
    function storefront(address, document) {
        const win = new Window({ url: address });
        const element = win.document.createElement('script');
        element.type = 'application/json';
        element.id = 'hryvinskyi-cookie-consent-config';
        element.textContent = JSON.stringify(document);
        win.document.body.append(element);
        /** @type {[string, unknown][]} */
        const requests = [];
        let closes = 0;
        Reflect.set(win, 'fetch', function (/** @type {string} */ to, /** @type {unknown} */ request) {
            requests.push([to, request]);

            return Promise.resolve({
                status: 200,
                json: function () {
                    return Promise.resolve({ step: 1, steps: 1, next: '', instruction: { do: 'finish' } });
                }
            });
        });
        Reflect.set(win, 'close', function () {
            closes++;
        });
        Reflect.set(win, 'setTimeout', function (/** @type {() => void} */ task) {
            return globalThis.setTimeout(task, 0);
        });

        return {
            win: win,
            requests: requests,
            closes: function () {
                return closes;
            }
        };
    }

    it('reads the window\'s token and settings from the page and runs the loop', async function () {
        const page = storefront(FIRST_PAGE, testSettings());
        await agent.mount({
            api: consentApi(page.win.localStorage).api,
            options: {},
            doc: page.win.document,
            cause: 'boot'
        });

        assert.equal(page.win.location.href, ORIGIN + '/?consent_test=1');
        assert.equal(page.requests.length, 1);
        assert.equal(page.requests[0]?.[0], ORIGIN + '/cookie-consent/check/report');
        assert.equal(page.closes(), 1);
        assert.equal(page.win.sessionStorage.getItem(RUN_KEY), null);
        await page.win.happyDOM.close();
    });

    it('does nothing on a page without a token, and on an ordinary request\'s page', async function () {
        const plain = storefront(ORIGIN + '/', testSettings());
        const ordinary = storefront(FIRST_PAGE, { ...testSettings(), test: false });
        await Promise.all([plain, ordinary].map(function (page) {
            return agent.mount({ api: consentApi(page.win.localStorage).api, options: {}, doc: page.win.document });
        }));

        assert.deepEqual(plain.requests, []);
        assert.deepEqual(ordinary.requests, []);
        assert.equal(ordinary.win.location.hash, '#hryvinskyi-consent-check=' + TOKEN);
        assert.equal(ordinary.win.sessionStorage.length, 0);
        await plain.win.happyDOM.close();
        await ordinary.win.happyDOM.close();
    });
});
