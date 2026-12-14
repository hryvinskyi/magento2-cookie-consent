/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The UI loader part, loaded through the isolating loader beside the public API part over a fake kernel, with a
 * module loader a test answers: the stylesheet, loading and mounting each module once with its first cause, later
 * requests reaching a mounted module's handle, and what a failure leaves.
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { recordingLogger } from './fakes/console.mjs';
import { EventDom, FakeEvent } from './fakes/events.mjs';
import { fakeKernel } from './fakes/kernel.mjs';
import { fakeWindow } from './fakes/window.mjs';
import { loadPart } from './load-part.mjs';

const BASE = 'https://shop.example/static/frontend/Magento/luma/en_US/Hryvinskyi_CookieConsent/';

/** @type {UiSettings} */
const UI = Object.freeze({
    modules: Object.freeze({
        banner: BASE + 'js/ui/banner.js',
        preferences: BASE + 'js/ui/preferences.js',
        declaration: BASE + 'js/ui/declaration.js',
        embed: BASE + 'js/ui/embed.js',
        trigger: BASE + 'js/ui/trigger.js'
    }),
    styles: BASE + 'css/hcc.css',
    trigger: 'float',
    options: Object.freeze({ position: 'bottom', reloads: true })
});

/**
 * Lets every pending promise of the loader settle
 *
 * @returns {Promise<void>}
 */
function settle() {
    return new Promise(function (resolve) {
        setImmediate(resolve);
    });
}

/**
 * A module whose default export writes each context it is called with into `mounts`
 *
 * @param {unknown[]} mounts
 * @returns {{default: (context: unknown) => void}}
 */
function recordingModule(mounts) {
    return {
        default: function (context) {
            mounts.push(context);
        }
    };
}

/**
 * The UI loader, and the public API made over it as the composition root makes them; the module loader answers
 * the n-th load (from 1) with what `answer` gives, a module that records its mounts by default
 *
 * @param {(address: string, count: number, mounts: unknown[]) => Promise<unknown>} [answer]
 */
function loaderOver(answer) {
    const dom = new EventDom();
    const win = Object.assign(fakeWindow(), dom.eventWindow());
    const logger = recordingLogger();
    /** @type {string[]} */
    const loaded = [];
    /** @type {unknown[]} */
    const mounts = [];
    const loader = loadPart('ui-loader')({
        doc: dom,
        win: win,
        logger: logger,
        ui: UI,
        load: function (address) {
            loaded.push(address);

            return answer === undefined
                ? Promise.resolve(recordingModule(mounts))
                : answer(address, loaded.length, mounts);
        }
    });
    loadPart('api')({
        win: win,
        doc: dom,
        logger: logger,
        kernel: fakeKernel(),
        ui: loader,
        policy: { model: 'opt_in', revision: 7, lifetime: 31536000, categories: [], grantedBeforeDecision: [] },
        sources: loadPart('consent')()
    });

    return { dom: dom, win: win, logger: logger, loaded: loaded, mounts: mounts, loader: loader };
}

/**
 * The global the public API part installed on the window
 *
 * @param {object} win
 * @returns {unknown}
 */
function installed(win) {
    return Reflect.get(win, 'hryvinskyiCookieConsent');
}

/**
 * @param {ReturnType<typeof loaderOver>} made
 * @returns {[string, string, unknown][]}
 */
function stylesheets(made) {
    return made.dom.head.children.map(function (element) {
        return [element.tagName, String(Reflect.get(element, 'rel')), element.href];
    });
}

describe('ui-loader part', function () {
    it('loads nothing and adds nothing until something asks', async function () {
        const made = loaderOver();
        await settle();

        assert.deepEqual(made.loaded, []);
        assert.deepEqual(made.dom.head.children, []);
        assert.deepEqual(made.logger.lines, []);
    });

    it('adds the stylesheet once, as a link, across every method', async function () {
        const made = loaderOver();
        made.loader.banner('boot');
        made.loader.preferences('open');
        await settle();
        made.loader.preferences('open');
        made.loader.declaration('open');
        made.loader.embed('embeds');
        await settle();

        assert.deepEqual(stylesheets(made), [['LINK', 'stylesheet', UI.styles]]);
        assert.deepEqual(made.dom.body.children, []);
    });

    it('loads each module from its own address', async function () {
        const made = loaderOver();
        made.loader.banner('boot');
        made.loader.preferences('open');
        made.loader.declaration('open');
        made.loader.embed('embeds');
        made.loader.trigger('saved');
        await settle();

        assert.deepEqual(made.loaded, [
            UI.modules.banner, UI.modules.preferences, UI.modules.declaration, UI.modules.embed, UI.modules.trigger
        ]);
        assert.equal(made.mounts.length, 5);
    });

    it('loads and mounts a module without a handle once across concurrent and repeated requests', async function () {
        const made = loaderOver();
        made.loader.banner('boot');
        made.loader.banner('signal');
        await settle();
        made.loader.banner('boot');
        await settle();

        assert.deepEqual(made.loaded, [UI.modules.banner]);
        assert.equal(made.mounts.length, 1);
        assert.equal(Reflect.get(Object(made.mounts[0]), 'cause'), 'boot');
        assert.deepEqual(made.logger.lines, []);
    });

    it('mounts with the public global, the store\'s options, the document and the cause, frozen', async function () {
        const made = loaderOver();
        made.loader.preferences('open');
        await settle();
        const context = made.mounts[0];

        assert.equal(typeof context, 'object');
        assert.equal(Object.isFrozen(context), true);
        assert.deepEqual(Object.keys(Object(context)).sort(), ['api', 'cause', 'doc', 'options']);
        assert.equal(Reflect.get(Object(context), 'cause'), 'open');
        assert.equal(Reflect.get(Object(context), 'api'), installed(made.win));
        assert.notEqual(installed(made.win), undefined);
        assert.equal(Reflect.get(Object(context), 'options'), UI.options);
        assert.equal(Reflect.get(Object(context), 'doc'), made.dom);
    });

    it('is what the global\'s openPreferences() reaches', async function () {
        const made = loaderOver();
        Reflect.apply(Reflect.get(Object(installed(made.win)), 'openPreferences'), undefined, []);
        await settle();

        assert.deepEqual(made.loaded, [UI.modules.preferences]);
        assert.equal(made.mounts.length, 1);
        assert.equal(Reflect.get(Object(made.mounts[0]), 'cause'), 'open');
    });

    /** @type {[string, (count: number, mounts: unknown[]) => Promise<unknown>][]} */
    const FAILURES = [
        ['a load that is rejected', function (count, mounts) {
            return count === 1 ? Promise.reject(new Error('offline')) : Promise.resolve(recordingModule(mounts));
        }],
        ['a module without a default export', function (count, mounts) {
            return Promise.resolve(count === 1 ? { mount: function () {} } : recordingModule(mounts));
        }],
        ['a default export that is not a function', function (count, mounts) {
            return Promise.resolve(count === 1 ? { default: 'banner' } : recordingModule(mounts));
        }],
        ['a module that is not an object', function (count, mounts) {
            return Promise.resolve(count === 1 ? null : recordingModule(mounts));
        }],
        ['a mount that throws', function (count, mounts) {
            return Promise.resolve(count === 1 ? {
                default: function () {
                    throw new Error('broken mount');
                }
            } : recordingModule(mounts));
        }],
        ['a mount whose promise is rejected', function (count, mounts) {
            return Promise.resolve(count === 1 ? {
                default: function () {
                    return Promise.reject(new Error('broken mount'));
                }
            } : recordingModule(mounts));
        }]
    ];

    FAILURES.forEach(function (pair) {
        it('logs ' + pair[0] + ', throws nothing, and loads again on the next request', async function () {
            const answer = pair[1];
            const made = loaderOver(function (_address, count, mounts) {
                return answer(count, mounts);
            });
            const failed = made.loader.banner('boot');
            await settle();

            assert.equal(await failed, undefined);
            assert.equal(made.mounts.length, 0);
            assert.equal(made.logger.lines.length, 1);
            assert.equal(made.logger.lines[0]?.[0], 'error');
            assert.equal(made.logger.lines[0]?.[1], 'UI module banner failed');

            made.loader.banner('boot');
            await settle();

            assert.deepEqual(made.loaded, [UI.modules.banner, UI.modules.banner]);
            assert.equal(made.mounts.length, 1);
            assert.equal(made.logger.lines.length, 1);
            assert.deepEqual(stylesheets(made), [['LINK', 'stylesheet', UI.styles]]);
        });
    });

    it('mounts the module a request after a failure loaded, once', async function () {
        const made = loaderOver(function (_address, count, mounts) {
            return count === 1 ? Promise.reject(new Error('offline')) : Promise.resolve(recordingModule(mounts));
        });
        made.loader.banner('boot');
        await settle();
        made.loader.banner('boot');
        made.loader.banner('boot');
        await settle();
        made.loader.banner('boot');
        await settle();

        assert.equal(made.loaded.length, 2);
        assert.equal(made.mounts.length, 1);
    });
});

describe('ui-loader part: a mounted module\'s handle', function () {
    /**
     * A module whose mount records its cause and answers a handle that records each later request; `wrap` lets a
     * test answer the handle through a promise, or break its `request`
     *
     * @param {string[]} heard
     * @param {(handle: UiHandle) => unknown} [wrap]
     * @returns {{default: (context: unknown) => unknown}}
     */
    function listeningModule(heard, wrap) {
        return {
            default: function (context) {
                heard.push('mount ' + String(Reflect.get(Object(context), 'cause')));
                /** @type {UiHandle} */
                const handle = {
                    request: function (cause) {
                        heard.push('request ' + cause);
                    }
                };

                return wrap === undefined ? handle : wrap(handle);
            }
        };
    }

    it('hands every later request to the handle, in order, those made while it loaded included', async function () {
        /** @type {string[]} */
        const heard = [];
        const made = loaderOver(function () {
            return Promise.resolve(listeningModule(heard));
        });
        made.loader.preferences('open');
        made.loader.preferences('saved');
        await settle();
        made.loader.preferences('open');
        made.loader.preferences('embeds');
        await settle();

        assert.deepEqual(heard, ['mount open', 'request saved', 'request open', 'request embeds']);
        assert.deepEqual(made.loaded, [UI.modules.preferences]);
    });

    it('reaches a handle the mount answers through a promise', async function () {
        /** @type {string[]} */
        const heard = [];
        const made = loaderOver(function () {
            return Promise.resolve(listeningModule(heard, function (handle) {
                return Promise.resolve(handle);
            }));
        });
        made.loader.embed('embeds');
        made.loader.embed('embeds');
        await settle();

        assert.deepEqual(heard, ['mount embeds', 'request embeds']);
    });

    it('calls the request as a method of the handle', async function () {
        /** @type {unknown[]} */
        const receivers = [];
        /** @type {unknown} */
        let returned = null;
        const made = loaderOver(function () {
            return Promise.resolve({
                default: function () {
                    returned = {
                        request: function () {
                            receivers.push(this);
                        }
                    };

                    return returned;
                }
            });
        });
        made.loader.trigger('boot');
        made.loader.trigger('saved');
        await settle();

        assert.deepEqual(receivers.length, 1);
        assert.equal(receivers[0], returned);
    });

    it('logs a request that throws, and still hands the next request to the handle', async function () {
        /** @type {string[]} */
        const heard = [];
        let calls = 0;
        const made = loaderOver(function () {
            return Promise.resolve(listeningModule(heard, function (handle) {
                return {
                    request: function (/** @type {UiCause} */ cause) {
                        calls++;
                        if (calls === 1) {
                            throw new Error('broken request');
                        }
                        handle.request?.(cause);
                    }
                };
            }));
        });
        made.loader.trigger('boot');
        await settle();
        made.loader.trigger('saved');
        await settle();
        made.loader.trigger('saved');
        await settle();

        assert.deepEqual(heard, ['mount boot', 'request saved']);
        assert.deepEqual(made.logger.lines.map(function (line) {
            return [line[0], line[1]];
        }), [['error', 'UI module trigger failed a request']]);
        assert.deepEqual(made.loaded, [UI.modules.trigger]);
    });

    [
        ['nothing', undefined],
        ['a handle without request', { update: function () {} }],
        ['a request that is not a function', { request: 'open' }],
        ['a value that is not an object', 'mounted']
    ].forEach(function (pair) {
        it('mounts once and hands no later request on when the mount answers ' + pair[0], async function () {
            /** @type {string[]} */
            const heard = [];
            const made = loaderOver(function () {
                return Promise.resolve({
                    default: function (/** @type {unknown} */ context) {
                        heard.push(String(Reflect.get(Object(context), 'cause')));

                        return pair[1];
                    }
                });
            });
            made.loader.banner('boot');
            await settle();
            made.loader.banner('signal');
            await settle();

            assert.deepEqual(heard, ['boot']);
            assert.deepEqual(made.logger.lines, []);
        });
    });

    it('mounts again with the cause of the first request after a failure', async function () {
        /** @type {string[]} */
        const heard = [];
        const made = loaderOver(function (_address, count) {
            return count === 1 ? Promise.reject(new Error('offline')) : Promise.resolve(listeningModule(heard));
        });
        made.loader.preferences('open');
        made.loader.preferences('saved');
        await settle();
        made.loader.preferences('saved');
        made.loader.preferences('open');
        await settle();

        assert.deepEqual(heard, ['mount saved', 'request open']);
        assert.equal(made.logger.lines.length, 1);
    });
});

describe('ui-loader part and the declaration card', function () {
    /**
     * A loader over a page that holds the cards given, and the modules it loads
     *
     * @param {number} cards
     * @param {{parsing?: boolean}} [given] `parsing` leaves the document still being parsed
     */
    function pageWithCards(cards, given) {
        const dom = new EventDom();
        for (let at = 0; at < cards; at++) {
            dom.body.append(dom.element('div', { 'data-consent-ui': 'declaration' }));
        }
        if (given?.parsing === true) {
            Object.assign(dom, { readyState: 'loading' });
        }
        /** @type {string[]} */
        const loaded = [];
        /** @type {unknown[]} */
        const mounts = [];
        const loader = loadPart('ui-loader')({
            doc: dom,
            win: Object.assign(fakeWindow(), dom.eventWindow()),
            logger: recordingLogger(),
            ui: UI,
            load: function (address) {
                loaded.push(address);

                return Promise.resolve(recordingModule(mounts));
            }
        });

        return { dom: dom, loaded: loaded, mounts: mounts, loader: loader };
    }

    it('asks for the declaration module once when the page holds a card', async function () {
        const made = pageWithCards(2);
        await settle();

        assert.deepEqual(made.loaded, [UI.modules.declaration]);
        assert.equal(made.mounts.length, 1);
        assert.equal(Reflect.get(Object(made.mounts[0]), 'cause'), 'boot');
        assert.deepEqual(made.dom.head.children.map(function (element) {
            return [element.tagName, String(Reflect.get(element, 'rel')), element.href];
        }), [['LINK', 'stylesheet', UI.styles]]);
    });

    it('asks for it once more only when something else asks, and then mounts nothing again', async function () {
        const made = pageWithCards(1);
        await settle();
        made.loader.declaration('open');
        await settle();

        assert.deepEqual(made.loaded, [UI.modules.declaration]);
        assert.equal(made.mounts.length, 1);
    });

    it('loads nothing for a page without a card', async function () {
        const made = pageWithCards(0);
        await settle();

        assert.deepEqual(made.loaded, []);
        assert.deepEqual(made.dom.head.children, []);
    });

    it('waits for the document to be parsed before it looks', async function () {
        const made = pageWithCards(1, { parsing: true });
        await settle();
        assert.deepEqual(made.loaded, []);

        made.dom.dispatchEvent(new FakeEvent('DOMContentLoaded'));
        await settle();
        assert.deepEqual(made.loaded, [UI.modules.declaration]);
        assert.equal(made.mounts.length, 1);
    });

    it('finds nothing to ask for when the parsed document holds no card', async function () {
        const made = pageWithCards(0, { parsing: true });
        made.dom.dispatchEvent(new FakeEvent('DOMContentLoaded'));
        await settle();

        assert.deepEqual(made.loaded, []);
    });
});
