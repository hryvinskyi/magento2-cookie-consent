/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The trigger module mounted on a storefront page in its own window, from the server's template, with the store's
 * options from the shared config vector and timers the test moves: the floating button or none, the saved message
 * and its six seconds, where focus goes, a redraw, that it reads and applies the options exactly as the banner
 * module does, and that nothing outside the document it is handed is touched.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { decided, fakeApi, handTimers, page, uiModule, withStandIn } from './fakes/ui-page.mjs';
import { load, map } from './vectors.mjs';

const trigger = await uiModule('trigger');
const banner = await uiModule('banner');

/** @type {Readonly<Record<string, unknown>>} */
const OPTIONS = Object.freeze(map(map(map(load('config')['document'], 'document')['ui'], 'ui')['options'], 'options'));

/**
 * @param {Record<string, unknown>} changes
 * @returns {Readonly<Record<string, unknown>>}
 */
function options(changes) {
    return Object.freeze({ ...OPTIONS, ...changes });
}

/** @type {import('happy-dom').Window[]} */
let windows = [];

afterEach(async function () {
    await Promise.all(windows.map(function (win) {
        return win.happyDOM.close();
    }));
    windows = [];
});

/**
 * A page, a decided visitor and the trigger mounted on them
 *
 * @param {{options?: Readonly<Record<string, unknown>>, cause?: UiCause}} [given]
 */
function mounted(given) {
    const win = page();
    windows.push(win);
    const timers = handTimers(win);
    const handle = trigger.mount({
        api: fakeApi(decided('3f2b8a5e', 'accept_all')).api,
        options: given?.options ?? OPTIONS,
        doc: win.document,
        cause: given?.cause ?? 'boot'
    });
    const doc = win.document;

    return {
        win: win,
        doc: doc,
        timers: timers,
        handle: handle,
        /** @param {string} name */
        layer: function (name) {
            return doc.body.querySelectorAll('[data-cc-layer="' + name + '"]');
        }
    };
}

describe('the trigger module', function () {
    it('floats the cookie settings button at the box\'s corner, after the page\'s content', function () {
        const page = mounted({ options: options({ trigger: 'float', corner: 'start' }) });

        assert.equal(page.layer('trigger').length, 1);
        const root = page.doc.body.lastElementChild;
        assert.equal(root?.getAttribute('data-cc-layer'), 'trigger');
        assert.equal(root?.getAttribute('data-cc-corner'), 'start');
        assert.equal(root?.getAttribute('data-cc-trigger'), 'float');
        const button = root?.querySelector('button');
        assert.equal(button?.getAttribute('data-consent-action'), 'preferences');
        assert.equal(button?.getAttribute('aria-label'), 'Cookie settings', 'Named when the icon stands alone.');
        assert.equal(page.layer('toast').length, 0, 'Booting says nothing is saved.');
        assert.equal(page.doc.activeElement, page.doc.body, 'Booting moves no focus.');
    });

    it('draws no button with the footer style, whatever it is asked for', function () {
        const page = mounted({ options: options({ trigger: 'footer' }) });
        page.handle.request('saved');
        page.handle.request('open');

        assert.equal(page.layer('trigger').length, 0);
    });

    it('says a choice is saved, politely, above the button, and lets it go after six seconds', function () {
        const page = mounted({ cause: 'saved' });

        const toast = page.layer('toast')[0];
        assert.ok(toast !== undefined);
        assert.equal(toast.getAttribute('role'), 'status');
        assert.equal(toast.getAttribute('data-cc-trigger'), 'float');
        assert.equal(toast.querySelector('[data-consent-text="saved"]')?.textContent, '', 'The text follows the region.');
        page.timers.advance(100);
        assert.equal(toast.querySelector('[data-consent-text="saved"]')?.textContent, OPTIONS['textSaved']);
        page.timers.advance(5800);
        assert.equal(page.layer('toast').length, 1);
        page.timers.advance(100);
        assert.equal(page.layer('toast').length, 0);
        assert.equal(page.timers.pending(), 0);
    });

    it('replaces the message for a second saved choice and counts the six seconds again', function () {
        const page = mounted({ cause: 'saved' });
        page.timers.advance(4000);

        page.handle.request('saved');

        assert.equal(page.layer('toast').length, 1);
        assert.equal(page.layer('trigger').length, 1);
        page.timers.advance(4000);
        assert.equal(page.layer('toast').length, 1);
        page.timers.advance(2000);
        assert.equal(page.layer('toast').length, 0);
    });

    it('shows the message at the corner with the footer style', function () {
        const page = mounted({ options: options({ trigger: 'footer' }), cause: 'saved' });

        assert.equal(page.layer('toast')[0]?.getAttribute('data-cc-trigger'), 'footer');
        assert.equal(page.doc.activeElement, page.doc.body, 'Focus stays at the start of the page.');
    });

    it('gives focus left on nothing to the floating button once a choice is saved', function () {
        const page = mounted({ cause: 'saved' });

        assert.equal(page.doc.activeElement, page.layer('trigger')[0]?.querySelector('button'));
    });

    it('leaves focus where the visitor has it', function () {
        const win = page();
        windows.push(win);
        handTimers(win);
        const home = win.document.getElementById('home');
        if (!(home instanceof win.HTMLElement)) {
            throw new Error('No element to focus');
        }
        home.focus();

        trigger.mount({ api: fakeApi(decided('3f2b8a5e', 'reject_all')).api, options: OPTIONS, doc: win.document, cause: 'saved' });

        assert.equal(win.document.activeElement, home);
    });

    it('redraws the button and the message in place, and takes the button away for the footer style', function () {
        const page = mounted({ cause: 'saved' });
        page.timers.advance(100);

        page.handle.update(options({ look: 'contrast', textSaved: 'Gespeichert.' }));
        assert.equal(page.layer('trigger').length, 1);
        assert.equal(page.layer('trigger')[0]?.getAttribute('data-cc-look'), 'contrast');
        assert.equal(page.layer('toast')[0]?.getAttribute('data-cc-look'), 'contrast');
        assert.equal(page.layer('toast')[0]?.textContent, 'Gespeichert.');

        page.handle.update(options({ trigger: 'footer' }));
        assert.equal(page.layer('trigger').length, 0);
        page.handle.update(options({ trigger: 'float' }));
        assert.equal(page.layer('trigger').length, 1);
    });

    it('reaches nothing but the document it is handed and that document\'s window', async function () {
        const touched = await withStandIn(function () {
            const page = mounted({ cause: 'saved' });
            page.handle.update(options({ trigger: 'footer' }));
            page.handle.request('saved');
            page.timers.advance(6000);
        });

        assert.equal(touched, false);
    });
});

describe('the trigger and the banner modules', function () {
    const SAMPLES = [
        OPTIONS,
        options({ look: 'ink', buttons: 'own', accent: '#F4D35E' }),
        options({ look: 'ink', buttons: 'own', accent: '#1d3ecf', scheme: 'dark', corners: 'round' }),
        options({ look: 'paper', buttons: 'own', accent: '#2f6f5e', layout: 'bar', barPosition: 'top' }),
        options({ look: 'contrast', trigger: 'footer', zIndex: 0, corner: 'start' }),
        { look: 'unknown', zIndex: -1, accent: 'blue' },
        {}
    ];

    for (const name of ['parseOptions', 'layerAttributes', 'layerProperties']) {
        it('agree on ' + name + ', so every consent layer carries the same look for the same options', function () {
            for (const sample of SAMPLES) {
                const subject = name === 'parseOptions' ? sample : banner.exported('parseOptions')(sample);
                assert.deepEqual(trigger.exported(name)(subject), banner.exported(name)(subject));
            }
        });
    }

    it('read the own colours alike: lower case, and empty for a value that is not a six-digit colour', function () {
        const parsed = map(
            trigger.exported('parseOptions')({ backgroundColour: '#ABCDEF', textColour: 'red', buttonTextColour: '#123abc' }),
            'parsed'
        );

        assert.deepEqual([parsed.backgroundColour, parsed.textColour, parsed.buttonTextColour], ['#abcdef', '', '#123abc']);
    });

    it('agree on the text colour for a button colour', function () {
        for (const colour of ['#ffffff', '#f4d35e', '#777777', '#757575', '#8c4a2b', '#000000']) {
            assert.equal(trigger.exported('onColour')(colour), banner.exported('onColour')(colour));
        }
    });
});
