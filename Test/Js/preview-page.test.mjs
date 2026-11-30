/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The configuration page's banner preview module on a form like the page's: the banner options it builds from the
 * fields (an empty text is its built-in wording, a ticked "Use …" box is the inherited value, a value the storefront
 * would not take is the setting's default), the preview it creates with them, the redraw on every edit of a field or
 * of its box, the bar's switches, and the failure line when the host does not load.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { Window } from 'happy-dom';

const HOST = new URL('./fakes/preview-host.mjs', import.meta.url).href;
const MISSING = new URL('./fakes/no-such-host.mjs', import.meta.url).href;
const ID = 'hryvinskyi_cookie_consent_';

/** @type {Readonly<Record<string, string>>} */
const DEFAULTS = Object.freeze({
    textTitle: 'Wir verwenden Cookies',
    textMessage: 'Notwendige Cookies sorgen dafür, dass der Shop funktioniert.',
    textAccept: 'Alle akzeptieren',
    textSaved: 'Ihre Auswahl ist gespeichert.'
});

/** @type {Readonly<Record<string, string>>} */
const FIELDS = Object.freeze({
    [ID + 'banner_look']: 'look',
    [ID + 'banner_layout']: 'layout',
    [ID + 'banner_accent']: 'accent',
    [ID + 'banner_z_index']: 'zIndex',
    [ID + 'texts_title']: 'textTitle',
    [ID + 'texts_message']: 'textMessage',
    [ID + 'texts_privacy_page']: 'privacyUrl',
    [ID + 'texts_not_on_this_page']: 'textReject'
});

/**
 * @typedef {object} PageModule
 * @property {(raw: unknown) => unknown} parsePageConfig
 * @property {(values: unknown, defaults: unknown, privacyAddress: string) => Record<string, unknown>} bannerOptions
 * @property {(doc: unknown, load: (address: string) => Promise<unknown>) => Promise<void>} start
 */

/**
 * The page module, imported by its address as the admin serves it, every export checked before it is called
 *
 * @returns {Promise<PageModule>}
 */
async function pageModule() {
    /** @type {unknown} */
    const module = await import(new URL('../../view/adminhtml/web/js/config/banner-preview-page.js', import.meta.url).href);
    const exported = function (/** @type {string} */ name) {
        const value = typeof module === 'object' && module !== null ? Reflect.get(module, name) : undefined;
        if (typeof value !== 'function') {
            throw new TypeError('The page module exports no function ' + name);
        }

        return value;
    };
    const parse = exported('parsePageConfig');
    const options = exported('bannerOptions');
    const start = exported('start');

    return {
        parsePageConfig: function (raw) {
            /** @type {unknown} */
            const config = Reflect.apply(parse, undefined, [raw]);

            return config;
        },
        bannerOptions: function (values, defaults, privacyAddress) {
            /** @type {unknown} */
            const built = Reflect.apply(options, undefined, [values, defaults, privacyAddress]);
            assert.ok(typeof built === 'object' && built !== null);

            return { ...built };
        },
        start: async function (doc, load) {
            await Reflect.apply(start, undefined, [doc, load]);
        }
    };
}

const page = await pageModule();

/**
 * @typedef {object} HostNote
 * @property {Record<string, unknown>} params
 * @property {unknown[]} updates
 * @property {unknown[]} shows
 */

/**
 * The notes of the fake host imported under this query
 *
 * @param {string} query
 * @returns {Promise<HostNote[]>}
 */
async function hostNotes(query) {
    /** @type {unknown} */
    const module = await import(HOST + '?' + query);
    const created = typeof module === 'object' && module !== null ? Reflect.get(module, 'created') : undefined;
    assert.ok(Array.isArray(created));

    return created;
}

/** @type {Window[]} */
const windows = [];

afterEach(async function () {
    while (windows.length > 0) {
        await windows.pop()?.happyDOM.close();
    }
});

/**
 * A segmented group of the bar, its first option pressed
 *
 * @param {string} group
 * @param {readonly string[]} values
 * @returns {string}
 */
function barGroup(group, values) {
    return '<span data-hcc-preview-group="' + group + '">' + values.map(function (value, index) {
        return '<button type="button" data-hcc-preview-value="' + value + '" aria-pressed="'
            + (index === 0 ? 'true' : 'false') + '">' + value + '</button>';
    }).join('') + '</span>';
}

/**
 * A configuration page at a website scope holding the preview and the fields it follows
 *
 * @param {string} host the preview host's address in the page config
 * @returns {Window}
 */
function configPage(host) {
    const win = new Window({ url: 'https://admin.example/admin/system_config/edit/section/x/' });
    windows.push(win);
    win.document.body.innerHTML = '<form id="config-edit-form">'
        + '<div id="hryvinskyi-cookie-consent-preview">'
        + '<div class="bar">' + barGroup('view', ['banner', 'after']) + barGroup('device', ['desktop', 'phone'])
        + barGroup('shop', ['light', 'dark']) + '</div>'
        + '<div data-hcc-preview-stage></div>'
        + '<script type="application/json" data-role="hryvinskyi-cookie-consent-preview-config"></script>'
        + '</div>'
        + '<table>'
        + '<tr id="row_' + ID + 'banner_look"><td><select id="' + ID + 'banner_look">'
        + '<option value="ink">Ink</option><option value="paper" selected>Paper</option><option value="neon">Neon</option>'
        + '</select></td></tr>'
        + '<tr id="row_' + ID + 'banner_layout"><td><select id="' + ID + 'banner_layout" disabled>'
        + '<option value="bar">Bar</option><option value="dialog" selected>Dialog</option></select></td>'
        + '<td><input type="checkbox" id="' + ID + 'banner_layout_inherit" checked></td></tr>'
        + '<tr><td><input id="' + ID + 'banner_accent" value="#AABBCC"></td></tr>'
        + '<tr><td><input id="' + ID + 'banner_z_index" value="12"></td></tr>'
        + '<tr><td><input id="' + ID + 'texts_title" value=""></td></tr>'
        + '<tr><td><textarea id="' + ID + 'texts_message">Our own message</textarea></td></tr>'
        + '<tr><td><select id="' + ID + 'texts_privacy_page"><option value="">No link</option>'
        + '<option value="privacy-policy" selected>Privacy</option></select></td></tr>'
        + '</table></form>';
    const look = win.document.getElementById(ID + 'banner_look');
    assert.ok(look instanceof win.HTMLSelectElement);
    look.value = 'paper';
    const script = win.document.querySelector('script[type="application/json"]');
    assert.ok(script !== null);
    script.textContent = JSON.stringify({
        host: host,
        banner: 'https://admin.example/static/banner.js',
        trigger: 'https://admin.example/static/trigger.js',
        styles: 'https://admin.example/static/cookie-consent.css',
        templates: '<template id="hryvinskyi-cookie-consent-banner"></template>',
        defaults: DEFAULTS,
        fields: FIELDS,
        inherited: { [ID + 'banner_layout']: 'bar', [ID + 'banner_look']: 'ink' },
        failureText: 'The preview could not be drawn.'
    });

    return win;
}

/**
 * @param {string} address
 * @returns {Promise<unknown>}
 */
function load(address) {
    return import(address);
}

/**
 * A form control of the page
 *
 * @param {Window} win
 * @param {string} id
 * @returns {import('happy-dom').HTMLInputElement | import('happy-dom').HTMLSelectElement | import('happy-dom').HTMLTextAreaElement}
 */
function field(win, id) {
    const element = win.document.getElementById(id);
    assert.ok(element instanceof win.HTMLInputElement || element instanceof win.HTMLSelectElement
        || element instanceof win.HTMLTextAreaElement, id);

    return element;
}

/**
 * The option of the last update, or of the creation when nothing was updated yet
 *
 * @param {HostNote} note
 * @param {string} key
 * @returns {unknown}
 */
function latest(note, key) {
    const options = note.updates.length > 0 ? note.updates[note.updates.length - 1] : note.params['options'];
    assert.ok(typeof options === 'object' && options !== null);

    return Reflect.get(options, key);
}

describe('the banner options the page builds', function () {
    it('shows an empty text as its built-in wording, and a typed one trimmed', function () {
        const options = page.bannerOptions({ textTitle: '  ', textMessage: '  Hello  ' }, DEFAULTS, 'https://a.example/');

        assert.equal(options['textTitle'], 'Wir verwenden Cookies');
        assert.equal(options['textMessage'], 'Hello');
        assert.equal(options['textAccept'], 'Alle akzeptieren');
    });

    it('reads every choice, the colour and the stacking level, and takes the default for a value the storefront would not take', function () {
        const taken = page.bannerOptions({
            look: 'contrast', layout: 'dialog', barPosition: 'top', corner: 'start', scheme: 'dark', corners: 'square',
            buttons: 'own', trigger: 'footer', accent: ' #A1B2C3 ', zIndex: '1200'
        }, {}, 'https://a.example/');
        assert.deepEqual([taken['look'], taken['layout'], taken['barPosition'], taken['corner'], taken['scheme']],
            ['contrast', 'dialog', 'top', 'start', 'dark']);
        assert.deepEqual([taken['corners'], taken['buttons'], taken['trigger'], taken['accent'], taken['zIndex']],
            ['square', 'own', 'footer', '#a1b2c3', 1200]);

        const refused = page.bannerOptions({
            look: 'neon', layout: '', barPosition: 'left', corner: 'middle', scheme: 'sepia', corners: 'jagged',
            buttons: 'gold', trigger: 'popup', accent: 'brown', zIndex: '-3'
        }, {}, 'https://a.example/');
        assert.deepEqual(refused, {
            look: 'ink', layout: 'box', barPosition: 'bottom', corner: 'end', scheme: 'auto', corners: 'soft',
            buttons: 'ink', trigger: 'float', accent: '#8c4a2b', zIndex: 900, privacyUrl: ''
        });
        assert.equal(page.bannerOptions({ zIndex: '2147483648' }, {}, '')['zIndex'], 900);
        assert.equal(page.bannerOptions({ zIndex: '2147483647' }, {}, '')['zIndex'], 2147483647);
    });

    it('links the privacy page only when one is chosen', function () {
        assert.equal(page.bannerOptions({ privacyUrl: 'privacy-policy' }, {}, 'https://a.example/')['privacyUrl'],
            'https://a.example/');
        assert.equal(page.bannerOptions({ privacyUrl: '' }, {}, 'https://a.example/')['privacyUrl'], '');
    });

    it('reads no page config that misses an address', function () {
        assert.equal(page.parsePageConfig({ host: 'h', banner: 'b', trigger: 't', templates: '', failureText: 'f' }), null);
        assert.equal(page.parsePageConfig('config'), null);
    });
});

describe('the preview on the configuration page', function () {
    it('creates the preview in its stage with the options of the fields, the inherited ones and the defaults', async function () {
        const win = configPage(HOST + '?create');

        await page.start(win.document, load);

        const notes = await hostNotes('create');
        assert.equal(notes.length, 1);
        const params = notes[0]?.params ?? {};
        assert.equal(params['container'], win.document.querySelector('[data-hcc-preview-stage]'));
        assert.deepEqual(params['modules'], {
            banner: 'https://admin.example/static/banner.js',
            trigger: 'https://admin.example/static/trigger.js'
        });
        assert.equal(params['styles'], 'https://admin.example/static/cookie-consent.css');
        assert.equal(params['templates'], '<template id="hryvinskyi-cookie-consent-banner"></template>');
        assert.equal(params['failureText'], 'The preview could not be drawn.');
        assert.deepEqual([params['view'], params['device'], params['shop']], ['banner', 'desktop', 'light']);
        const options = params['options'];
        assert.ok(typeof options === 'object' && options !== null);
        assert.equal(Reflect.get(options, 'look'), 'paper');
        assert.equal(Reflect.get(options, 'layout'), 'bar');
        assert.equal(Reflect.get(options, 'accent'), '#aabbcc');
        assert.equal(Reflect.get(options, 'zIndex'), 12);
        assert.equal(Reflect.get(options, 'textTitle'), 'Wir verwenden Cookies');
        assert.equal(Reflect.get(options, 'textMessage'), 'Our own message');
        assert.equal(Reflect.get(options, 'textSaved'), 'Ihre Auswahl ist gespeichert.');
        assert.equal(Reflect.get(options, 'privacyUrl'), 'https://admin.example/');
    });

    it('redraws on every edit of a field, and of its "Use …" box', async function () {
        const win = configPage(HOST + '?edit');
        await page.start(win.document, load);
        const note = (await hostNotes('edit'))[0];
        assert.ok(note !== undefined);

        const title = field(win, ID + 'texts_title');
        title.value = 'Hallo';
        title.dispatchEvent(new win.Event('input', { bubbles: true }));
        assert.equal(latest(note, 'textTitle'), 'Hallo');

        const look = field(win, ID + 'banner_look');
        look.value = 'neon';
        look.dispatchEvent(new win.Event('change', { bubbles: true }));
        assert.equal(latest(note, 'look'), 'ink');

        const inherit = field(win, ID + 'banner_layout_inherit');
        assert.ok(inherit instanceof win.HTMLInputElement);
        inherit.checked = false;
        inherit.dispatchEvent(new win.Event('change', { bubbles: true }));
        assert.equal(latest(note, 'layout'), 'dialog');

        const updates = note.updates.length;
        const outside = win.document.createElement('input');
        win.document.body.append(outside);
        outside.dispatchEvent(new win.Event('input', { bubbles: true }));
        assert.equal(note.updates.length, updates);
    });

    it('switches the view, the device and the shop from the bar, one pressed button per group', async function () {
        const win = configPage(HOST + '?bar');
        await page.start(win.document, load);
        const note = (await hostNotes('bar'))[0];
        assert.ok(note !== undefined);

        const after = win.document.querySelector('[data-hcc-preview-value="after"]');
        const dark = win.document.querySelector('[data-hcc-preview-value="dark"]');
        assert.ok(after instanceof win.HTMLElement && dark instanceof win.HTMLElement);
        after.click();
        dark.click();

        assert.deepEqual(note.shows, [
            { view: 'after', device: 'desktop', shop: 'light' },
            { view: 'after', device: 'desktop', shop: 'dark' }
        ]);
        assert.equal(after.getAttribute('aria-pressed'), 'true');
        assert.equal(win.document.querySelector('[data-hcc-preview-value="banner"]')?.getAttribute('aria-pressed'),
            'false');
        assert.equal(win.document.querySelector('[data-hcc-preview-value="light"]')?.getAttribute('aria-pressed'),
            'false');
    });

    it('shows the failure line in the stage and logs the cause when the host does not load', async function () {
        const win = configPage(MISSING);
        const original = console.error;
        /** @type {unknown[][]} */
        const logged = [];
        console.error = function (...args) {
            logged.push(args);
        };
        try {
            await page.start(win.document, load);
        } finally {
            console.error = original;
        }

        const stage = win.document.querySelector('[data-hcc-preview-stage]');
        assert.equal(stage?.textContent, 'The preview could not be drawn.');
        assert.equal(logged.length, 1);
    });

    it('does nothing on a page without the preview', async function () {
        const win = new Window({ url: 'https://admin.example/' });
        windows.push(win);
        win.document.body.innerHTML = '<form></form>';

        await page.start(win.document, load);

        assert.equal(win.document.body.innerHTML, '<form></form>');
    });
});
