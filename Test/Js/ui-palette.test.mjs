/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The store's own colours on the three layers that sit over the page: the banner, the preferences dialog and the
 * floating trigger. Each module holds its own copy of the palette rule, so every row of the shared palette vector
 * runs against each of them: the palette and the issues it answers, and the attributes and custom properties its
 * layers carry for those options. With no own colour a layer carries what the look painted before own colours
 * existed, which the declaration module, a layer that keeps the look, still paints. Then each module draws a layer
 * from the server's template and the root of that layer is read as a browser would read it.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { PREFERENCES_TEMPLATE, decided, fakeApi, handTimers, page, undecided, uiModule } from './fakes/ui-page.mjs';
import { load, map, paletteRows } from './vectors.mjs';

/** The modules that paint the own palette */
const PAINTERS = Object.freeze({
    banner: await uiModule('banner'),
    preferences: await uiModule('preferences'),
    trigger: await uiModule('trigger')
});

/** A layer that keeps the look whatever the own colours are, and so paints as every layer did before them */
const declaration = await uiModule('declaration');

/** @type {Readonly<Record<string, unknown>>} */
const OPTIONS = Object.freeze(map(map(map(load('config')['document'], 'document')['ui'], 'ui')['options'], 'options'));

/**
 * The custom property each colour of a variant is painted in, after `--cc-own-light-` or `--cc-own-dark-`: the colours
 * of its three pairs, and the colour the tints under text are mixed from
 */
const OWN_TOKENS = Object.freeze({
    surface: 'surface',
    ink: 'ink',
    button: 'button',
    onButton: 'on-button',
    accent: 'accent',
    onAccent: 'on-accent',
    tint: 'tint'
});

/**
 * The store's options with some changed
 *
 * @param {Record<string, unknown>} changes
 * @returns {Readonly<Record<string, unknown>>}
 */
function options(changes) {
    return Object.freeze({ ...OPTIONS, ...changes });
}

/**
 * The custom properties a palette is painted in
 *
 * @param {Record<string, unknown>} palette
 * @returns {Record<string, unknown>}
 */
function ownProperties(palette) {
    return Object.fromEntries(['light', 'dark'].flatMap(function (variant) {
        const colours = map(palette[variant], variant);

        return Object.entries(OWN_TOKENS).map(function ([key, token]) {
            return ['--cc-own-' + variant + '-' + token, colours[key]];
        });
    }));
}

/** @type {import('happy-dom').Window[]} */
let windows = [];

afterEach(async function () {
    await Promise.all(windows.map(function (win) {
        return win.happyDOM.close();
    }));
    windows = [];
});

describe('the own palette of the layers over the page', function () {
    for (const [name, painter] of Object.entries(PAINTERS)) {
        const parse = painter.exported('parseOptions');

        for (const row of paletteRows()) {
            it(name + ': ' + row.name, function () {
                const parsed = parse(row.options);
                const look = map(declaration.exported('layerAttributes')(parsed), 'look attributes');
                const lookColours = map(declaration.exported('layerProperties')(parsed), 'look properties');
                const palette = row.answer['palette'];

                assert.deepEqual(painter.exported('ownPalette')(parsed), row.answer);
                if (palette === null) {
                    assert.deepEqual(painter.exported('layerAttributes')(parsed), look);
                    assert.deepEqual(painter.exported('layerProperties')(parsed), lookColours);

                    return;
                }
                assert.deepEqual(painter.exported('layerAttributes')(parsed), { ...look, 'data-cc-palette': 'own' });
                assert.deepEqual(painter.exported('layerProperties')(parsed), {
                    '--cc-z': lookColours['--cc-z'],
                    '--cc-shop-accent': lookColours['--cc-shop-accent'],
                    '--cc-button': '',
                    '--cc-on-button': '',
                    '--cc-accent': '',
                    '--cc-on-accent': '',
                    ...ownProperties(map(palette, 'palette'))
                });
            });
        }
    }
});

/**
 * @param {import('happy-dom').Window} win
 * @param {string} layer
 * @returns {import('happy-dom').HTMLElement}
 */
function rootOf(win, layer) {
    const found = win.document.body.querySelector('[data-cc-layer="' + layer + '"]');
    if (!(found instanceof win.HTMLElement)) {
        throw new Error('The page shows no ' + layer + ' layer');
    }

    return found;
}

/**
 * How each module draws one of its layers on a page of its own: the layer's root, and the module's handle to redraw
 *
 * @satisfies {Record<keyof typeof PAINTERS, (given: Readonly<Record<string, unknown>>) => {
 *     root: () => import('happy-dom').HTMLElement,
 *     update: (options: unknown) => void
 * }>}
 */
const DRAW = Object.freeze({
    banner: function (given) {
        const win = page();
        windows.push(win);
        handTimers(win);
        const handle = PAINTERS.banner.mount({ api: fakeApi(undecided()).api, options: given, doc: win.document, cause: 'boot' });

        return { root: () => rootOf(win, 'banner'), update: handle.update };
    },
    preferences: function (given) {
        const win = page(PREFERENCES_TEMPLATE);
        windows.push(win);
        handTimers(win);
        const handle = PAINTERS.preferences.mount({
            api: fakeApi(undecided()).api,
            options: given,
            doc: win.document,
            cause: 'open'
        });

        return { root: () => rootOf(win, 'preferences'), update: handle.update };
    },
    trigger: function (given) {
        const win = page();
        windows.push(win);
        handTimers(win);
        const handle = PAINTERS.trigger.mount({
            api: fakeApi(decided('3f2b8a5e', 'accept_all')).api,
            options: given,
            doc: win.document,
            cause: 'boot'
        });

        return { root: () => rootOf(win, 'trigger'), update: handle.update };
    }
});

describe('a drawn layer over the page', function () {
    const own = options({
        look: 'ink',
        buttons: 'own',
        accent: '#8c4a2b',
        backgroundColour: '#231a2c',
        textColour: '',
        buttonTextColour: '',
        scheme: 'light'
    });

    for (const name of /** @type {const} */ (['banner', 'preferences', 'trigger'])) {
        it(name + ': carries the own palette for every colour scheme in place of the look\'s colours, and the look\'s '
            + 'again once no own colour is set', function () {
            const drawn = DRAW[name](own);

            for (const scheme of ['light', 'dark', 'auto']) {
                drawn.update({ ...own, scheme: scheme });
                const root = drawn.root();
                assert.equal(root.getAttribute('data-cc-scheme'), scheme);
                assert.equal(root.getAttribute('data-cc-palette'), 'own', scheme);
                assert.equal(root.style.getPropertyValue('--cc-own-light-surface'), '#231a2c', scheme);
                assert.equal(root.style.getPropertyValue('--cc-own-dark-surface'), '#231a2c', scheme);
                assert.equal(root.style.getPropertyValue('--cc-own-light-ink'), '#ffffff', scheme);
                assert.equal(root.style.getPropertyValue('--cc-own-dark-ink'), '#ffffff', scheme);
                assert.equal(root.style.getPropertyValue('--cc-button'), '', 'The look\'s shop colour would win.');
                assert.equal(root.style.getPropertyValue('--cc-z'), String(OPTIONS['zIndex']));
            }

            drawn.update({ ...own, backgroundColour: '' });
            const root = drawn.root();
            const declared = Array.from({ length: root.style.length }, function (_, at) {
                return root.style.item(at);
            });
            assert.equal(root.hasAttribute('data-cc-palette'), false);
            assert.deepEqual(declared.filter(function (property) {
                return property.startsWith('--cc-own-');
            }), []);
            assert.equal(root.style.getPropertyValue('--cc-button'), '#8c4a2b', 'The look paints the shop colour again.');
        });
    }
});
