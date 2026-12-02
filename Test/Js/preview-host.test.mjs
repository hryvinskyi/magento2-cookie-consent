/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The banner preview host on an admin page of its own window: it mounts the view's module in a same-origin frame,
 * with the frame's document and an API that records nothing; hands updates to the mounted handle; switches the view,
 * the device, the shop and the backdrop, redrawing only what changed; shows its failure line when a module does not
 * load or throws; draws the real storefront banner from the real templates, its texts as text; and answers the own
 * colours that gave way from the mounted module's own palette, its answer checked.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { Window } from 'happy-dom';

/** @typedef {import('happy-dom').HTMLElement} PageElement */
import { BANNER_TEMPLATE, TRIGGER_TEMPLATE, decided, undecided } from './fakes/ui-page.mjs';

const FAKE = new URL('./fakes/preview-module.mjs', import.meta.url).href;
const PALETTE = new URL('./fakes/preview-palette-module.mjs', import.meta.url).href;
const THROWING = new URL('./fakes/preview-throwing-module.mjs', import.meta.url).href;
const MISSING = new URL('./fakes/no-such-module.mjs', import.meta.url).href;
const BANNER = new URL('../../view/base/web/js/ui/banner.js', import.meta.url).href;
const TRIGGER = new URL('../../view/base/web/js/ui/trigger.js', import.meta.url).href;
const STYLES = 'https://admin.example/static/Hryvinskyi_CookieConsent/css/cookie-consent.css';
const FAILURE = 'The preview could not be drawn.';

/**
 * @typedef {object} PreviewHandle
 * @property {(options: unknown) => void} update
 * @property {(choice: unknown) => Promise<void>} show
 * @property {() => void} destroy
 * @property {() => unknown} issues
 */

/**
 * A named function export of the host, imported by its address as the admin serves it
 *
 * @param {string} name
 * @returns {Promise<Function>}
 */
async function hostExport(name) {
    /** @type {unknown} */
    const module = await import(new URL('../../view/adminhtml/web/js/preview/banner-preview.js', import.meta.url).href);
    const value = typeof module === 'object' && module !== null ? Reflect.get(module, name) : undefined;
    if (typeof value !== 'function') {
        throw new TypeError('The host exports no function ' + name);
    }

    return value;
}

const create = await hostExport('createBannerPreview');
const apiFor = await hostExport('previewApi');

/**
 * Creates a preview through the host, its handle's members checked when called
 *
 * @param {Record<string, unknown>} params
 * @returns {Promise<PreviewHandle>}
 */
async function createBannerPreview(params) {
    /** @type {unknown} */
    const preview = await Reflect.apply(create, undefined, [params]);
    const call = function (/** @type {string} */ name) {
        const method = typeof preview === 'object' && preview !== null ? Reflect.get(preview, name) : undefined;
        if (typeof method !== 'function') {
            throw new TypeError('The preview has no ' + name);
        }

        return method;
    };
    const update = call('update');
    const show = call('show');
    const destroy = call('destroy');

    return {
        update: function (options) {
            Reflect.apply(update, preview, [options]);
        },
        show: async function (choice) {
            await Reflect.apply(show, preview, [choice]);
        },
        destroy: function () {
            Reflect.apply(destroy, preview, []);
        },
        issues: function () {
            /** @type {unknown} */
            const answer = Reflect.apply(call('issues'), preview, []);

            return answer;
        }
    };
}

/**
 * @typedef {object} ApiOf
 * @property {() => unknown} get
 * @property {(code: string) => unknown} allows
 * @property {() => unknown} categories
 * @property {(listener: (consent: unknown) => void) => () => void} onChange
 * @property {(...args: unknown[]) => unknown} acceptAll
 * @property {(...args: unknown[]) => unknown} rejectAll
 * @property {(...args: unknown[]) => unknown} choose
 * @property {(...args: unknown[]) => unknown} allow
 * @property {(...args: unknown[]) => unknown} withdraw
 * @property {() => void} openPreferences
 * @property {unknown} self
 */

/**
 * The preview's API for a consent, every member reached as a value checked before it is called
 *
 * @param {unknown} consent
 * @returns {ApiOf}
 */
function previewApi(consent) {
    /** @type {unknown} */
    const api = Reflect.apply(apiFor, undefined, [consent]);
    assert.ok(typeof api === 'object' && api !== null);
    const call = function (/** @type {string} */ name) {
        const method = Reflect.get(api, name);
        if (typeof method !== 'function') {
            throw new TypeError('The API has no ' + name);
        }

        return function (/** @type {unknown[]} */ ...args) {
            /** @type {unknown} */
            const answer = Reflect.apply(method, api, args);

            return answer;
        };
    };
    const onChange = call('onChange');

    return {
        get: call('get'),
        allows: call('allows'),
        categories: call('categories'),
        onChange: function (listener) {
            const unsubscribe = onChange(listener);
            if (typeof unsubscribe !== 'function') {
                throw new TypeError('onChange answered no unsubscribe');
            }

            return function () {
                Reflect.apply(unsubscribe, undefined, []);
            };
        },
        acceptAll: call('acceptAll'),
        rejectAll: call('rejectAll'),
        choose: call('choose'),
        allow: call('allow'),
        withdraw: call('withdraw'),
        openPreferences: call('openPreferences'),
        self: api
    };
}

/** @type {Readonly<Record<string, string | number | boolean>>} */
const OPTIONS = Object.freeze({ look: 'ink', layout: 'box', textTitle: 'We use cookies', zIndex: 900 });

/** @type {Window[]} */
const windows = [];

afterEach(async function () {
    while (windows.length > 0) {
        await windows.pop()?.happyDOM.close();
    }
});

/**
 * An admin page in its own window, whose stylesheets count as loaded
 *
 * @returns {{win: Window, container: PageElement}}
 */
function adminPage() {
    const win = new Window({
        url: 'https://admin.example/admin/system_config/',
        width: 1300,
        height: 900,
        settings: { disableCSSFileLoading: true, handleDisabledFileLoadingAsSuccess: true }
    });
    windows.push(win);
    const container = win.document.createElement('div');
    win.document.body.append(container);

    return { win: win, container: container };
}

/**
 * The notes of a fake module imported under this query
 *
 * @param {string} query
 * @returns {Promise<{context: unknown, updates: unknown[]}[]>}
 */
async function notes(query) {
    /** @type {unknown} */
    const module = await import(FAKE + '?' + query);
    const mounts = typeof module === 'object' && module !== null ? Reflect.get(module, 'mounts') : undefined;
    assert.ok(Array.isArray(mounts));

    return mounts;
}

/**
 * A member of a mount context, read as a value
 *
 * @param {unknown} context
 * @param {string} key
 * @returns {unknown}
 */
function member(context, key) {
    assert.ok(typeof context === 'object' && context !== null);

    return Reflect.get(context, key);
}

/**
 * The frame the preview draws in
 *
 * @param {PageElement} container
 * @returns {import('happy-dom').HTMLIFrameElement}
 */
function frameOf(container) {
    const frame = container.querySelector('iframe');
    assert.ok(frame !== null);

    return frame;
}

/**
 * The box the frame is scaled in
 *
 * @param {Window} win
 * @param {PageElement} container
 * @returns {PageElement}
 */
function boxOf(win, container) {
    const box = frameOf(container).parentElement;
    assert.ok(box instanceof win.HTMLElement);

    return box;
}

/**
 * The document of the frame the preview draws in
 *
 * @param {PageElement} container
 * @returns {import('happy-dom').Document}
 */
function frameDocument(container) {
    const doc = frameOf(container).contentDocument;
    assert.ok(doc !== null);

    return doc;
}

/**
 * The preview's failure line: whether it is hidden, and its text
 *
 * @param {PageElement} container
 * @returns {{hidden: boolean, textContent: string}}
 */
function failureOf(container) {
    const failure = container.querySelector('.hcc-preview__failure');
    assert.ok(failure !== null);

    return { hidden: failure.hasAttribute('hidden'), textContent: failure.textContent ?? '' };
}

/**
 * Runs with `console.error` noting its calls
 *
 * @param {() => Promise<void>} run
 * @returns {Promise<unknown[][]>}
 */
async function withErrors(run) {
    const original = console.error;
    /** @type {unknown[][]} */
    const logged = [];
    console.error = function (...args) {
        logged.push(args);
    };
    try {
        await run();
    } finally {
        console.error = original;
    }

    return logged;
}

describe('the banner preview host', function () {
    it('mounts the banner module in a same-origin frame, with the frame\'s document, the options and an undecided consent', async function () {
        const { win, container } = adminPage();
        await createBannerPreview({
            container: container,
            modules: { banner: FAKE + '?mount-banner', trigger: FAKE + '?mount-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE + TRIGGER_TEMPLATE,
            options: OPTIONS,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });

        const mounted = await notes('mount-banner');
        assert.equal(mounted.length, 1);
        assert.equal((await notes('mount-trigger')).length, 0);
        const context = mounted[0]?.context;
        const doc = frameDocument(container);
        assert.equal(member(context, 'doc'), doc);
        assert.notEqual(doc, win.document);
        assert.equal(member(context, 'options'), OPTIONS);
        assert.equal(member(context, 'cause'), 'boot');
        const api = member(context, 'api');
        assert.ok(typeof api === 'object' && api !== null);
        assert.deepEqual(Reflect.apply(Reflect.get(api, 'get'), api, []), {
            ...undecided(),
            allowed: [],
            revision: 1
        });
        assert.ok(doc.getElementById('hryvinskyi-cookie-consent-banner') !== null);
        assert.ok(doc.getElementById('hryvinskyi-cookie-consent-trigger') !== null);
        const link = doc.head.querySelector('link[rel="stylesheet"]');
        assert.equal(link?.getAttribute('href'), STYLES);
        assert.ok(doc.body.textContent?.includes('Linden & Co.'));
        assert.equal(failureOf(container).hidden, true);
    });

    it('keeps the frame out of the page\'s reach and draws it at the real viewport, scaled', async function () {
        const { win, container } = adminPage();
        await createBannerPreview({
            container: container,
            modules: { banner: FAKE + '?inert-banner', trigger: FAKE + '?inert-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE,
            options: OPTIONS,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });

        const frame = frameOf(container);
        const box = boxOf(win, container);
        assert.equal(Reflect.get(box, 'inert'), true);
        assert.equal(box.getAttribute('aria-hidden'), 'true');
        assert.equal(box.style.getPropertyValue('pointer-events'), 'none');
        assert.equal(box.style.getPropertyValue('width'), '795px');
        assert.equal(box.style.getPropertyValue('height'), '454px');
        assert.equal(frame.tabIndex, -1);
        assert.equal(frame.style.getPropertyValue('width'), '1120px');
        assert.equal(frame.style.getPropertyValue('height'), '640px');
        assert.equal(frame.style.getPropertyValue('transform'), 'scale(0.71)');
        assert.equal(frame.style.getPropertyValue('color-scheme'), 'light');
    });

    it('hands every update to the mounted module\'s handle', async function () {
        const { container } = adminPage();
        const preview = await createBannerPreview({
            container: container,
            modules: { banner: FAKE + '?update-banner', trigger: FAKE + '?update-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE,
            options: OPTIONS,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });
        const next = Object.freeze({ ...OPTIONS, textTitle: 'Cookies here' });

        preview.update(next);

        const mounted = await notes('update-banner');
        assert.equal(mounted.length, 1);
        assert.deepEqual(mounted[0]?.updates, [next]);
    });

    it('mounts the trigger module with a decided consent in a fresh frame for "After a choice", and the banner again on the way back', async function () {
        const { container } = adminPage();
        const preview = await createBannerPreview({
            container: container,
            modules: { banner: FAKE + '?view-banner', trigger: FAKE + '?view-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE + TRIGGER_TEMPLATE,
            options: OPTIONS,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });
        const first = frameDocument(container);

        await preview.show({ view: 'after' });

        const triggers = await notes('view-trigger');
        assert.equal(triggers.length, 1);
        const doc = frameDocument(container);
        assert.notEqual(doc, first);
        assert.equal(container.querySelectorAll('iframe').length, 1);
        assert.equal(member(triggers[0]?.context, 'doc'), doc);
        assert.equal(member(triggers[0]?.context, 'cause'), 'boot');
        const api = member(triggers[0]?.context, 'api');
        assert.ok(typeof api === 'object' && api !== null);
        assert.equal(Reflect.get(Reflect.apply(Reflect.get(api, 'get'), api, []), 'decided'), true);

        await preview.show({ view: 'banner' });

        assert.equal((await notes('view-banner')).length, 2);
    });

    it('resizes for the phone, recolours for the dark shop and swaps the backdrop without mounting again', async function () {
        const { win, container } = adminPage();
        const preview = await createBannerPreview({
            container: container,
            modules: { banner: FAKE + '?switch-banner', trigger: FAKE + '?switch-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE,
            options: OPTIONS,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });
        const doc = frameDocument(container);

        await preview.show({ device: 'phone' });
        const frame = frameOf(container);
        assert.equal(frame.style.getPropertyValue('width'), '375px');
        assert.equal(frame.style.getPropertyValue('transform'), 'scale(0.62)');
        assert.equal(boxOf(win, container).style.getPropertyValue('width'), '233px');
        assert.equal(boxOf(win, container).style.getPropertyValue('height'), '446px');

        await preview.show({ shop: 'dark' });
        assert.equal(frame.style.getPropertyValue('color-scheme'), 'dark');
        assert.equal(doc.documentElement.style.getPropertyValue('color-scheme'), 'dark');
        assert.ok(doc.body.textContent?.includes('Linden & Co.'));

        await preview.show({ backdrop: 'skeleton' });
        assert.equal(doc.body.textContent?.includes('Linden & Co.'), false);

        assert.equal(frameDocument(container), doc);
        assert.equal((await notes('switch-banner')).length, 1);
    });

    it('draws the neutral skeleton page when asked for it at the start', async function () {
        const { container } = adminPage();
        await createBannerPreview({
            container: container,
            modules: { banner: FAKE + '?skeleton-banner', trigger: FAKE + '?skeleton-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE,
            options: OPTIONS,
            view: 'banner',
            device: 'phone',
            shop: 'dark',
            backdrop: 'skeleton',
            failureText: FAILURE
        });

        const doc = frameDocument(container);
        assert.equal(doc.body.textContent?.includes('Linden & Co.'), false);
        assert.equal(doc.documentElement.style.getPropertyValue('color-scheme'), 'dark');
    });

    it('shows its failure line and logs the cause when a module does not load, or throws', async function () {
        for (const address of [MISSING, THROWING]) {
            const { container } = adminPage();
            /** @type {PreviewHandle | null} */
            let preview = null;
            const logged = await withErrors(async function () {
                preview = await createBannerPreview({
                    container: container,
                    modules: { banner: address, trigger: address },
                    styles: STYLES,
                    templates: BANNER_TEMPLATE,
                    options: OPTIONS,
                    view: 'banner',
                    device: 'desktop',
                    shop: 'light',
                    failureText: FAILURE
                });
            });

            const failure = failureOf(container);
            assert.equal(failure.hidden, false, address);
            assert.equal(failure.textContent, FAILURE);
            assert.equal(logged.length, 1, address);
            assert.ok(preview !== null);
        }
    });

    it('shows its failure line when the stylesheet does not load', async function () {
        const win = new Window({
            url: 'https://admin.example/admin/system_config/',
            settings: { disableCSSFileLoading: true, handleDisabledFileLoadingAsSuccess: false }
        });
        windows.push(win);
        const container = win.document.createElement('div');
        win.document.body.append(container);

        const logged = await withErrors(async function () {
            await createBannerPreview({
                container: container,
                modules: { banner: FAKE + '?styles-banner', trigger: FAKE + '?styles-trigger' },
                styles: STYLES,
                templates: BANNER_TEMPLATE,
                options: OPTIONS,
                view: 'banner',
                device: 'desktop',
                shop: 'light',
                failureText: FAILURE
            });
        });

        assert.equal(failureOf(container).hidden, false);
        assert.ok(logged.length >= 1);
        assert.equal((await notes('styles-banner')).length, 0);
    });

    it('removes its box on destroy and does nothing afterwards', async function () {
        const { container } = adminPage();
        const preview = await createBannerPreview({
            container: container,
            modules: { banner: FAKE + '?destroy-banner', trigger: FAKE + '?destroy-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE,
            options: OPTIONS,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });

        preview.destroy();
        await preview.show({ view: 'after' });

        assert.equal(container.children.length, 0);
        assert.equal((await notes('destroy-trigger')).length, 0);
    });

    it('draws the real banner from the real templates, and a text holding markup stays text', async function () {
        const { container } = adminPage();
        const preview = await createBannerPreview({
            container: container,
            modules: { banner: BANNER, trigger: TRIGGER },
            styles: STYLES,
            templates: BANNER_TEMPLATE + TRIGGER_TEMPLATE,
            options: Object.freeze({ ...OPTIONS, layout: 'bar', look: 'paper' }),
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });
        const doc = frameDocument(container);
        const layer = doc.body.querySelector('[data-cc-layer="banner"]');
        assert.ok(layer !== null);
        assert.equal(layer.getAttribute('data-cc-look'), 'paper');
        assert.equal(layer.getAttribute('data-cc-layout'), 'bar');

        preview.update(Object.freeze({ ...OPTIONS, look: 'contrast', textTitle: '<img src=x onerror="alert(1)">' }));

        assert.equal(layer.getAttribute('data-cc-look'), 'contrast');
        const title = layer.querySelector('[data-consent-text="title"]');
        assert.equal(title?.textContent, '<img src=x onerror="alert(1)">');
        assert.equal(layer.querySelector('img'), null);
        assert.equal(doc.body.querySelectorAll('[data-cc-layer="banner"]').length, 1);
    });

    it('draws the real "Cookie settings" button after a choice, and no "Saved" message', async function () {
        const { container } = adminPage();
        await createBannerPreview({
            container: container,
            modules: { banner: BANNER, trigger: TRIGGER },
            styles: STYLES,
            templates: BANNER_TEMPLATE + TRIGGER_TEMPLATE,
            options: Object.freeze({ ...OPTIONS, trigger: 'float' }),
            view: 'after',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });

        const doc = frameDocument(container);
        assert.ok(doc.body.querySelector('[data-cc-layer="trigger"]') !== null);
        assert.equal(doc.body.querySelector('[data-cc-layer="toast"]'), null);
        assert.equal(doc.body.querySelector('[data-cc-layer="banner"]'), null);
    });
});

describe('the issues of the preview\'s own palette', function () {
    const TEXT = Object.freeze({
        pair: 'text', ratio: 1.1, used: '#151515', schemes: Object.freeze(['light', 'dark'])
    });
    const BUTTONS = Object.freeze({ pair: 'buttons', ratio: 2.3, used: '#ffffff', schemes: Object.freeze(['dark']) });
    const PRIMARY = Object.freeze({ pair: 'primary', ratio: 3, used: '#000000', schemes: Object.freeze(['light']) });

    /**
     * A preview of the palette module, under its own two addresses, drawn with these options
     *
     * @param {string} name makes the module addresses this test's own
     * @param {Readonly<Record<string, unknown>>} options
     * @returns {Promise<PreviewHandle>}
     */
    async function palettePreview(name, options) {
        const { container } = adminPage();

        return createBannerPreview({
            container: container,
            modules: { banner: PALETTE + '?' + name + '-banner', trigger: PALETTE + '?' + name + '-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE,
            options: options,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });
    }

    it('answers the mounted module\'s own: the banner\'s, at once for the options of an update, and the trigger\'s after a choice', async function () {
        const options = Object.freeze({
            ...OPTIONS,
            'from-banner': { palette: null, issues: [TEXT] },
            'from-trigger': { palette: null, issues: [BUTTONS] }
        });
        const preview = await palettePreview('from', options);
        assert.deepEqual(preview.issues(), [TEXT]);

        preview.update(Object.freeze({ ...options, 'from-banner': { palette: null, issues: [PRIMARY] } }));
        assert.deepEqual(preview.issues(), [PRIMARY]);

        await preview.show({ view: 'after' });
        assert.deepEqual(preview.issues(), [BUTTONS]);
    });

    it('judges the palette the drawn layer paints: an accent still being typed is the accent the module draws in its place, in the banner and after a choice', async function () {
        const { container } = adminPage();
        const shopButtons = Object.freeze({ ...OPTIONS, buttons: 'own', scheme: 'light' });
        const darkText = Object.freeze({ ...shopButtons, accent: '', buttonTextColour: '#151515' });
        const whiteText = Object.freeze({ ...shopButtons, accent: '#f2e9e', buttonTextColour: '#ffffff' });
        const onDefaultAccent = [{ pair: 'buttons', ratio: 2.7, used: '#ffffff', schemes: ['light'] }];
        const preview = await createBannerPreview({
            container: container,
            modules: { banner: BANNER, trigger: TRIGGER },
            styles: STYLES,
            templates: BANNER_TEMPLATE + TRIGGER_TEMPLATE,
            options: darkText,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });
        assert.deepEqual(preview.issues(), onDefaultAccent, 'banner, no accent');
        preview.update(whiteText);
        assert.deepEqual(preview.issues(), [], 'banner, five digits');

        await preview.show({ view: 'after' });
        assert.deepEqual(preview.issues(), [], 'after a choice, five digits');
        preview.update(darkText);
        assert.deepEqual(preview.issues(), onDefaultAccent, 'after a choice, no accent');
    });

    it('answers none for a module without an own palette', async function () {
        const { container } = adminPage();
        const preview = await createBannerPreview({
            container: container,
            modules: { banner: FAKE + '?no-palette-banner', trigger: FAKE + '?no-palette-trigger' },
            styles: STYLES,
            templates: BANNER_TEMPLATE,
            options: OPTIONS,
            view: 'banner',
            device: 'desktop',
            shop: 'light',
            failureText: FAILURE
        });

        assert.deepEqual(preview.issues(), []);
    });

    it('keeps only the issues the contract describes, and answers none for an answer it cannot read or a palette that throws, logging the throw', async function () {
        const preview = await palettePreview('malformed', Object.freeze({
            ...OPTIONS,
            'malformed-banner': {
                palette: null,
                issues: [
                    { ...TEXT, pair: 'surface' },
                    { ...TEXT, ratio: Infinity },
                    { ...TEXT, used: '#FFF' },
                    { ...TEXT, schemes: ['light', 'sepia'] },
                    { ...TEXT, schemes: [] },
                    'text',
                    BUTTONS
                ]
            }
        }));
        assert.deepEqual(preview.issues(), [BUTTONS]);

        preview.update(Object.freeze({ ...OPTIONS, 'malformed-banner': { palette: null, issues: 'text' } }));
        assert.deepEqual(preview.issues(), []);

        preview.update(Object.freeze({ ...OPTIONS, 'malformed-banner': 'throw' }));
        /** @type {unknown} */
        let answer = null;
        const logged = await withErrors(async function () {
            answer = preview.issues();
        });
        assert.deepEqual(answer, []);
        assert.equal(logged.length, 1);
    });
});

describe('the preview\'s API', function () {
    it('answers its consent, records nothing and changes nothing', function () {
        const consent = decided('preview', 'accept_all');
        const api = previewApi(consent);
        /** @type {unknown[]} */
        const heard = [];

        api.onChange(function (/** @type {unknown} */ view) {
            heard.push(view);
        })();
        assert.deepEqual(api.acceptAll(), { ok: true });
        assert.deepEqual(api.rejectAll({ source: 'banner' }), { ok: true });
        assert.deepEqual(api.choose(['statistics']), { ok: true });
        assert.deepEqual(api.allow('marketing'), { ok: true });
        assert.deepEqual(api.withdraw(), { ok: true });
        api.openPreferences();

        assert.equal(api.get(), consent);
        assert.deepEqual(heard, []);
        assert.equal(api.allows('statistics'), false);
        assert.deepEqual(api.categories(), []);
        assert.ok(Object.isFrozen(api.self));
    });
});
