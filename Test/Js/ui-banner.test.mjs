/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The banner module mounted on a storefront page in its own window, from the server's template, with the store's
 * options from the shared config vector and a public API whose consent the test sets: what shows for which consent
 * and cause, each layout's roles and focus, the texts as text, the privacy link, a redraw in place, the option
 * parse, the colour pick, the custom properties, and that nothing outside the document it is handed is touched.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import {
    BANNER_TEMPLATE,
    decided,
    fakeApi,
    handTimers,
    page,
    undecided,
    uiModule,
    withStandIn
} from './fakes/ui-page.mjs';
import { load, map } from './vectors.mjs';

const banner = await uiModule('banner');

/** @type {Readonly<Record<string, unknown>>} */
const OPTIONS = Object.freeze(map(map(map(load('config')['document'], 'document')['ui'], 'ui')['options'], 'options'));

/**
 * The store's options with some changed
 *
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
 * A page, a fake API and the banner mounted on them
 *
 * @param {ConsentView} consent
 * @param {{options?: Readonly<Record<string, unknown>>, cause?: UiCause, end?: string}} [given]
 */
function mounted(consent, given) {
    const win = page(given?.end);
    windows.push(win);
    const timers = handTimers(win);
    const fake = fakeApi(consent);
    const handle = banner.mount({
        api: fake.api,
        options: given?.options ?? OPTIONS,
        doc: win.document,
        cause: given?.cause ?? 'boot'
    });
    const doc = win.document;

    return {
        win: win,
        doc: doc,
        timers: timers,
        fake: fake,
        handle: handle,
        /** @param {string} name */
        layer: function (name) {
            return doc.body.querySelectorAll('[data-cc-layer="' + name + '"]');
        },
        /** @param {string} selector */
        one: function (selector) {
            const found = doc.body.querySelector(selector);
            if (found === null) {
                throw new Error('Nothing on the page matches ' + selector);
            }

            return found;
        }
    };
}

/**
 * @param {import('happy-dom').Window} win
 * @param {import('happy-dom').Element} target
 * @param {boolean} shift
 * @returns {boolean} whether the key's default action was prevented
 */
function tab(win, target, shift) {
    const event = new win.KeyboardEvent('keydown', { key: 'Tab', shiftKey: shift, bubbles: true, cancelable: true });
    target.dispatchEvent(event);

    return event.defaultPrevented;
}

describe('the banner module', function () {
    it('draws the banner for an undecided visitor as the first element of the page, from the template', function () {
        const page = mounted(undecided());

        const root = page.doc.body.firstElementChild;
        assert.ok(root !== null);
        assert.equal(root.getAttribute('data-cc-layer'), 'banner');
        assert.equal(page.layer('banner').length, 1);
        assert.equal(page.layer('notice').length, 0);
        assert.equal(page.one('[data-consent-text="title"]').textContent, OPTIONS['textTitle']);
        assert.equal(page.one('[data-consent-text="message"]').textContent, OPTIONS['textMessage']);
        assert.equal(page.one('[data-consent-action="accept-all"]').textContent, OPTIONS['textAccept']);
        assert.equal(page.one('[data-consent-action="reject-all"]').textContent, OPTIONS['textReject']);
        assert.equal(page.one('[data-consent-action="preferences"]').textContent, OPTIONS['textChoose']);
        assert.equal(root.getAttribute('data-consent-source'), 'banner');
        const panel = page.one('[data-cc-panel]');
        assert.equal(panel.getAttribute('role'), 'dialog');
        const title = page.doc.getElementById(panel.getAttribute('aria-labelledby') ?? '');
        assert.ok(title !== null && title.textContent?.includes(String(OPTIONS['textTitle'])));
    });

    it('draws the renewal texts in the same layout when the policy changed since the last choice', function () {
        const page = mounted(undecided(true));

        assert.equal(page.one('[data-consent-text="title"]').textContent, OPTIONS['textRenewalTitle']);
        assert.equal(page.one('[data-consent-text="message"]').textContent, OPTIONS['textRenewalMessage']);
        assert.equal(page.one('[data-consent-text="accept"]').textContent, OPTIONS['textAccept']);
        assert.equal(page.one('[data-cc-layer="banner"]').getAttribute('data-cc-layout'), OPTIONS['layout']);
    });

    it('draws nothing for a decided visitor, nor for a privacy-signal consent the page was not asked about', function () {
        const plain = mounted(decided('3f2b8a5e', 'accept_all'));
        const signal = mounted(decided('8d41c0f7', 'gpc'), { cause: 'boot' });
        plain.handle.request('saved');

        assert.equal(plain.doc.body.querySelectorAll('[data-cc-layer]').length, 0);
        assert.equal(signal.doc.body.querySelectorAll('[data-cc-layer]').length, 0);
    });

    it('draws the notice in place of the banner once, when asked because the privacy signal was just applied', function () {
        const page = mounted(decided('8d41c0f7', 'gpc'), { cause: 'signal' });

        const notice = page.one('[data-cc-layer="notice"]');
        assert.equal(page.layer('banner').length, 0);
        assert.equal(notice.getAttribute('role'), 'status');
        assert.equal(page.doc.activeElement, page.doc.body, 'Focus is not moved.');
        assert.equal(page.one('[data-consent-text="notice"]').textContent, '', 'The text arrives after the region.');
        page.timers.advance(100);
        assert.equal(page.one('[data-consent-text="notice"]').textContent, OPTIONS['textSignalNotice']);
        assert.equal(page.one('[data-cc-layer="notice"] [data-consent-action="preferences"]').textContent, 'Change');

        const ok = page.one('[data-cc-dismiss]');
        ok.dispatchEvent(new page.win.MouseEvent('click', { bubbles: true }));
        assert.equal(page.layer('notice').length, 0, 'OK dismisses it.');
        page.handle.request('signal');
        assert.equal(page.layer('notice').length, 0, 'It is shown once.');
    });

    it('takes the banner away once the visitor decides, by any means, and focus inside goes to the start', function () {
        const page = mounted(undecided());
        const accept = page.one('[data-consent-action="accept-all"]');
        if (!(accept instanceof page.win.HTMLElement)) {
            throw new Error('The accept button is no element');
        }
        accept.focus();

        page.fake.change(decided('3f2b8a5e', 'accept_all'));

        assert.equal(page.layer('banner').length, 0);
        assert.equal(page.doc.activeElement, page.doc.body);
        page.handle.request('boot');
        assert.equal(page.layer('banner').length, 0, 'A later request finds the visitor decided.');
    });

    it('takes the notice away once another consent is in force', function () {
        const page = mounted(decided('8d41c0f7', 'gpc'), { cause: 'signal' });

        page.fake.change(decided('8d41c0f7', 'gpc'));
        assert.equal(page.layer('notice').length, 1, 'The same consent keeps it.');
        page.fake.change(decided('5a1c9e20', 'custom'));
        assert.equal(page.layer('notice').length, 0);
        page.timers.advance(1000);
        assert.equal(page.timers.pending(), 0);
    });

    for (const layout of ['bar', 'box']) {
        it('leaves the ' + layout + ' layout non-modal: first in the tab order, focus neither taken nor held', function () {
            const page = mounted(undecided(), { options: options({ layout: layout }) });

            const panel = page.one('[data-cc-panel]');
            assert.equal(panel.getAttribute('role'), 'dialog');
            assert.equal(panel.hasAttribute('aria-modal'), false);
            assert.equal(page.doc.activeElement, page.doc.body);
            const stops = Array.from(page.doc.body.querySelectorAll('a[href], button'));
            assert.equal(stops[0]?.closest('[data-cc-layer]')?.getAttribute('data-cc-layer'), 'banner');
            const reject = page.one('[data-consent-action="reject-all"]');
            const home = page.one('#home');
            if (!(home instanceof page.win.HTMLElement) || !(reject instanceof page.win.HTMLElement)) {
                throw new Error('No elements to focus');
            }
            home.focus();
            assert.equal(page.doc.activeElement, home, 'Focus may leave for the page.');
            reject.focus();
            assert.equal(tab(page.win, reject, false), false, 'Tab is not held.');
        });
    }

    it('makes the dialog layout modal: it takes focus, keeps it inside and ignores Escape', function () {
        const page = mounted(undecided(), {
            options: options({ layout: 'dialog', privacyUrl: 'https://shop.example/privacy-policy' })
        });

        const panel = page.one('[data-cc-panel]');
        assert.equal(panel.getAttribute('aria-modal'), 'true');
        assert.equal(page.doc.activeElement, panel, 'It takes focus.');
        const link = page.one('[data-cc-privacy]');
        const choose = page.one('[data-consent-action="preferences"]');
        assert.equal(tab(page.win, panel, true), true);
        assert.equal(page.doc.activeElement, choose, 'Shift+Tab from the dialog goes to its last control.');
        assert.equal(tab(page.win, choose, false), true);
        assert.equal(page.doc.activeElement, link, 'Tab from the last control goes to the first.');
        assert.equal(tab(page.win, link, true), true);
        assert.equal(page.doc.activeElement, choose);

        const home = page.one('#home');
        if (!(home instanceof page.win.HTMLElement)) {
            throw new Error('No element to focus');
        }
        home.focus();
        assert.equal(page.doc.activeElement, panel, 'Focus moved to the page comes back.');

        const escape = new page.win.KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true });
        panel.dispatchEvent(escape);
        assert.equal(page.layer('banner').length, 1, 'Escape does not close it.');
        assert.equal(page.doc.activeElement, panel);
    });

    it('lets focus move from the modal dialog into another consent layer', function () {
        const page = mounted(undecided(), { options: options({ layout: 'dialog' }) });
        const other = page.doc.createElement('div');
        other.setAttribute('data-cc-layer', 'preferences');
        const close = page.doc.createElement('button');
        other.appendChild(close);
        page.doc.body.appendChild(other);

        close.focus();

        assert.equal(page.doc.activeElement, close);
    });

    it('orders the controls Privacy policy, Accept all, Reject all, Let me choose', function () {
        const page = mounted(undecided(), { options: options({ privacyUrl: 'https://shop.example/privacy-policy' }) });

        const order = Array.from(page.one('[data-cc-panel]').querySelectorAll('a[href], button')).map(function (stop) {
            return stop.getAttribute('data-consent-action') ?? stop.getAttribute('data-consent-text');
        });
        assert.deepEqual(order, ['link', 'accept-all', 'reject-all', 'preferences']);
    });

    it('gives Accept all and Reject all one and the same class in every look and layout', function () {
        for (const look of ['ink', 'contrast', 'paper']) {
            for (const layout of ['bar', 'box', 'dialog']) {
                const page = mounted(undecided(), { options: options({ look: look, layout: layout, buttons: 'own' }) });
                assert.equal(
                    page.one('[data-consent-action="accept-all"]').getAttribute('class'),
                    page.one('[data-consent-action="reject-all"]').getAttribute('class')
                );
            }
        }
    });

    it('writes every text as text: an option holding markup shows as that markup', function () {
        const markup = '<img src="x" onerror="alert(1)"><b>We use cookies</b>';
        const page = mounted(undecided(), { options: options({ textTitle: markup, textAccept: '<i>Yes</i>' }) });

        assert.equal(page.one('[data-consent-text="title"]').textContent, markup);
        assert.equal(page.one('[data-consent-text="accept"]').textContent, '<i>Yes</i>');
        assert.equal(page.doc.body.querySelectorAll('[data-cc-layer] img, [data-cc-layer] b, [data-cc-layer] i').length, 0);
    });

    it('draws the privacy link only for an address, and follows the address on a redraw', function () {
        const page = mounted(undecided(), { options: options({ privacyUrl: '' }) });
        assert.equal(page.doc.body.querySelectorAll('[data-cc-privacy]').length, 0);

        page.handle.update(options({ privacyUrl: 'https://shop.example/privacy-policy' }));
        const link = page.one('[data-cc-privacy]');
        assert.equal(link.getAttribute('href'), 'https://shop.example/privacy-policy');
        assert.equal(link.textContent, OPTIONS['textLink']);
        assert.equal(link.parentElement?.classList.contains('hcc-banner__message'), true);

        page.handle.update(options({ privacyUrl: 'javascript:alert(1)' }));
        assert.equal(page.doc.body.querySelectorAll('[data-cc-privacy]').length, 0, 'Only a web address is linked.');
    });

    it('redraws texts and look in place on update, with no second node and the focus kept', function () {
        const page = mounted(undecided(), { options: options({ look: 'ink', layout: 'box', scheme: 'light' }) });
        const reject = page.one('[data-consent-action="reject-all"]');
        if (!(reject instanceof page.win.HTMLElement)) {
            throw new Error('The reject button is no element');
        }
        reject.focus();

        page.handle.update(options({ look: 'paper', layout: 'dialog', scheme: 'dark', textTitle: 'Cookies here', zIndex: 5 }));

        assert.equal(page.layer('banner').length, 1);
        const root = page.one('[data-cc-layer="banner"]');
        assert.equal(root.getAttribute('data-cc-look'), 'paper');
        assert.equal(root.getAttribute('data-cc-layout'), 'dialog');
        assert.equal(root.getAttribute('data-cc-scheme'), 'dark');
        assert.equal(page.one('[data-consent-text="title"]').textContent, 'Cookies here');
        assert.equal(page.one('[data-cc-panel]').getAttribute('aria-modal'), 'true');
        assert.equal(page.doc.activeElement, reject, 'A redraw does not move focus.');
        if (!(root instanceof page.win.HTMLElement)) {
            throw new Error('The root is no element');
        }
        assert.equal(root.style.getPropertyValue('--cc-z'), '5');

        page.handle.update(options({ layout: 'bar' }));
        assert.equal(page.one('[data-cc-panel]').hasAttribute('aria-modal'), false);
    });

    it('sets the look and placement as attributes and the computed colours as custom properties only', function () {
        const page = mounted(undecided(), {
            options: options({
                look: 'ink',
                buttons: 'own',
                accent: '#F4D35E',
                zIndex: 1200,
                corner: 'start',
                backgroundColour: '',
                textColour: '',
                buttonTextColour: ''
            })
        });

        const root = page.one('[data-cc-layer="banner"]');
        if (!(root instanceof page.win.HTMLElement)) {
            throw new Error('The root is no element');
        }
        assert.equal(root.getAttribute('data-cc-corner'), 'start');
        assert.equal(root.getAttribute('data-cc-buttons'), 'own');
        assert.equal(root.style.getPropertyValue('--cc-button'), '#f4d35e');
        assert.equal(root.style.getPropertyValue('--cc-on-button'), '#151515');
        assert.equal(root.style.getPropertyValue('--cc-accent'), '#f4d35e');
        assert.equal(root.style.getPropertyValue('--cc-on-accent'), '#151515');
        assert.equal(root.style.getPropertyValue('--cc-z'), '1200');
        const declared = Array.from({ length: root.style.length }, function (_, at) {
            return root.style.item(at);
        });
        assert.ok(declared.length > 0 && declared.every(function (name) {
            return name.startsWith('--cc-');
        }), 'The root carries custom properties only: ' + declared.join(', '));
        assert.equal(root.querySelectorAll('[style]').length, 0, 'The template\'s own markup carries no style.');

        page.handle.update(options({ look: 'ink', buttons: 'ink' }));
        assert.equal(root.style.getPropertyValue('--cc-button'), '', 'The look\'s own colour is back.');
    });

    it('waits for the page to be parsed before it looks for its template', function () {
        const win = page('');
        windows.push(win);
        handTimers(win);
        Object.defineProperty(win.document, 'readyState', { value: 'loading', configurable: true });
        banner.mount({ api: fakeApi(undecided()).api, options: OPTIONS, doc: win.document, cause: 'boot' });
        assert.equal(win.document.body.querySelectorAll('[data-cc-layer]').length, 0);

        win.document.body.insertAdjacentHTML('beforeend', BANNER_TEMPLATE);
        Object.defineProperty(win.document, 'readyState', { value: 'interactive', configurable: true });
        win.document.dispatchEvent(new win.Event('DOMContentLoaded'));

        assert.equal(win.document.body.querySelectorAll('[data-cc-layer="banner"]').length, 1);
    });

    it('fails loudly when the page has no template to draw from', function () {
        assert.throws(function () {
            mounted(undecided(), { end: '' });
        }, /no template hryvinskyi-cookie-consent-banner/);
    });

    it('reaches nothing but the document it is handed and that document\'s window', async function () {
        const touched = await withStandIn(function () {
            const page = mounted(undecided(), { options: options({ layout: 'dialog' }) });
            page.handle.update(options({ layout: 'box', look: 'contrast' }));
            page.fake.change(decided('3f2b8a5e', 'reject_all'));
            const notice = mounted(decided('8d41c0f7', 'gpc'), { cause: 'signal' });
            notice.timers.advance(100);
        });

        assert.equal(touched, false);
    });
});

describe('the banner module\'s rules', function () {
    const parse = banner.exported('parseOptions');
    const viewFor = banner.exported('viewFor');
    const onColour = banner.exported('onColour');

    it('reads every option of the config vector as printed', function () {
        assert.deepEqual(map(parse(OPTIONS), 'parsed'), { ...OPTIONS });
    });

    it('takes the default for a value that is missing or not allowed, and never casts', function () {
        const parsed = map(parse({
            look: 'neon',
            layout: 7,
            barPosition: 'middle',
            corner: 'left',
            scheme: 'sepia',
            corners: 'pointy',
            buttons: 'mine',
            accent: 'red',
            trigger: 'popup',
            zIndex: 2147483648,
            privacyUrl: 'javascript:alert(1)',
            textTitle: 42
        }), 'parsed');

        assert.deepEqual(
            [parsed.look, parsed.layout, parsed.barPosition, parsed.corner, parsed.scheme, parsed.corners],
            ['ink', 'box', 'bottom', 'end', 'auto', 'soft']
        );
        assert.deepEqual([parsed.buttons, parsed.accent, parsed.trigger, parsed.zIndex], ['ink', '#8c4a2b', 'float', 900]);
        assert.equal(parsed.privacyUrl, '');
        assert.equal(parsed.textTitle, '');
        assert.equal(map(parse(null), 'parsed')['look'], 'ink');
        assert.equal(map(parse({ zIndex: 1.5 }), 'parsed')['zIndex'], 900);
        assert.equal(map(parse({ zIndex: 0 }), 'parsed')['zIndex'], 0);
        assert.equal(map(parse({ accent: '#ABCDEF' }), 'parsed')['accent'], '#abcdef');
    });

    it('reads each own colour in lower case, and as empty when it is not a six-digit colour', function () {
        const colours = map(
            parse({ backgroundColour: '#ABCDEF', textColour: '#123abc', buttonTextColour: '#FEDCBA' }),
            'parsed'
        );
        const refused = map(parse({ backgroundColour: 'red', textColour: 42, buttonTextColour: '#12345' }), 'parsed');

        assert.deepEqual(
            [colours.backgroundColour, colours.textColour, colours.buttonTextColour],
            ['#abcdef', '#123abc', '#fedcba']
        );
        assert.deepEqual([refused.backgroundColour, refused.textColour, refused.buttonTextColour], ['', '', '']);
    });

    it('picks the view from the consent and the cause', function () {
        assert.equal(viewFor(undecided(), 'boot'), 'banner');
        assert.equal(viewFor(undecided(true), 'boot'), 'renewal');
        assert.equal(viewFor(decided('a', 'gpc'), 'signal'), 'notice');
        assert.equal(viewFor(decided('a', 'gpc'), 'boot'), 'none');
        assert.equal(viewFor(decided('a', 'accept_all'), 'signal'), 'none');
        assert.equal(viewFor(decided('a', 'accept_all'), 'boot'), 'none');
    });

    it('writes near-black on a light button colour and white on a dark one', function () {
        assert.equal(onColour('#ffffff'), '#151515');
        assert.equal(onColour('#f4d35e'), '#151515');
        assert.equal(onColour('#777777'), '#151515');
        assert.equal(onColour('#757575'), '#ffffff');
        assert.equal(onColour('#8c4a2b'), '#ffffff');
        assert.equal(onColour('#000000'), '#ffffff');
    });
});
