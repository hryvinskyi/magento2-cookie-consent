/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The embed module mounted on a storefront page in its own window, from the server's template and held-back embeds
 * as the HTML gate writes them, with the store's options from the shared config vector and a public API whose
 * consent the test sets and whose decisions it records: one placeholder per held-back embed, none for an allowed
 * category, none when the rule switched it off, none twice, one for a later batch; the sentence per kind with and
 * without a provider; the box copied for an embed sized by its attributes, by a responsive wrapper and absolutely
 * positioned inside one (the screen boxes are the test's, as happy-dom lays nothing out); Allow deciding through the
 * API with the embed as the source and Cookie settings opening the dialog; allowing removes the placeholders and
 * gives the embed back, withdrawing draws them again; and nothing outside the document it is handed is touched.
 */
import assert from 'node:assert/strict';
import { afterEach, describe, it } from 'node:test';
import { EMBED_TEMPLATE, fakeApi, page, uiModule, withStandIn } from './fakes/ui-page.mjs';
import { list, load, map, records, string, strings } from './vectors.mjs';

const embedModule = await uiModule('embed');
const needsPlaceholder = embedModule.exported('needsPlaceholder');
const kindOf = embedModule.exported('kindOf');
const sentenceFor = embedModule.exported('sentenceFor');
const cover = embedModule.exported('cover');

/** @type {Readonly<Record<string, unknown>>} */
const OPTIONS = Object.freeze(map(map(map(load('config')['document'], 'document')['ui'], 'ui')['options'], 'options'));

const CONTRACT = load('ui-embed');

const PHRASES = Object.freeze({
    watch: 'To watch it, allow Marketing cookies.',
    see: 'To see it, allow Marketing cookies.',
    provider: '%1 may then set cookies and receive data about your visit.'
});

/** A video held back for marketing, sized by its attributes */
const VIDEO = '<iframe id="video" data-consent-category="marketing" data-consent-label="Sample video"'
    + ' data-consent-provider="Sample Video Co." data-consent-kind="video"'
    + ' data-consent-src="https://video.example/embed/1" width="560" height="315"></iframe>';

/** A map held back for marketing, without a provider */
const MAP = '<iframe id="map" data-consent-category="marketing" data-consent-label="Store map" data-consent-kind="map"'
    + ' data-consent-src="https://maps.example/embed?q=1"></iframe>';

/** A chart held back for statistics, of no kind the placeholder knows */
const CHART = '<iframe id="chart" data-consent-category="statistics" data-consent-label="Visitor chart"'
    + ' data-consent-kind="slideshow" data-consent-src="https://charts.example/1"></iframe>';

/** A frame whose rule shows no placeholder */
const OFF = '<iframe id="off" data-consent-category="marketing" data-consent-placeholder="0"'
    + ' data-consent-src="https://video.example/embed/2"></iframe>';

/** An element the gates already opened */
const OPENED = '<div id="opened" data-consent-category="marketing" data-consent-src="https://video.example/embed/3"'
    + ' src="https://video.example/embed/3"></div>';

/** A frame of a category the template holds no wording for */
const UNKNOWN = '<iframe id="unknown" data-consent-category="partners" data-consent-label="Partner offer"'
    + ' data-consent-src="https://partner.example/1"></iframe>';

/** @type {import('happy-dom').Window[]} */
let windows = [];

afterEach(async function () {
    await Promise.all(windows.map(function (win) {
        return win.happyDOM.close();
    }));
    windows = [];
});

/**
 * @param {readonly string[]} allowed
 * @returns {ConsentView}
 */
function consentOf(allowed) {
    return Object.freeze({
        decided: true,
        allowed: Object.freeze(allowed.slice()),
        id: '3f2b8a5e-9c1d-4e7a-b1f0-2d6c8e4a7b90',
        method: 'custom',
        decidedAt: 1794528000,
        revision: 7,
        signalApplied: false,
        renewal: false
    });
}

const NECESSARY = consentOf(['necessary']);

/**
 * @param {number} left
 * @param {number} top
 * @param {number} width
 * @param {number} height
 * @returns {{left: number, top: number, width: number, height: number, right: number, bottom: number, x: number,
 *     y: number}}
 */
function rect(left, top, width, height) {
    return { left: left, top: top, width: width, height: height, right: left + width, bottom: top + height, x: left, y: top };
}

/**
 * The shift a transform written as `translate(Xpx, Ypx)` holds; none for any other
 *
 * @param {string} transform
 * @returns {[number, number]}
 */
function shiftOf(transform) {
    const found = /^translate\((-?[\d.]+)px, (-?[\d.]+)px\)$/.exec(transform);

    return found === null ? [0, 0] : [Number(found[1]), Number(found[2])];
}

/**
 * Lays the page out as the test says: the screen box of each element by its id, and where the page's flow puts a
 * placeholder, by the id of the embed after it; a placeholder's box is that place moved by its own shift, with its
 * own size
 *
 * @param {import('happy-dom').Window} win
 * @param {Record<string, ReturnType<typeof rect>>} boxes
 * @param {Record<string, {left: number, top: number}>} flow
 * @returns {void}
 */
function layOut(win, boxes, flow) {
    Reflect.defineProperty(win.Element.prototype, 'getBoundingClientRect', {
        configurable: true,
        value: function () {
            /** @type {unknown} */
            const self = this;
            if (!(self instanceof win.HTMLElement)) {
                return rect(0, 0, 0, 0);
            }
            if (self.matches('[data-cc-layer="embed"]')) {
                const at = flow[self.nextElementSibling?.id ?? ''] ?? { left: 0, top: 0 };
                const [x, y] = shiftOf(self.style.transform);

                return rect(at.left + x, at.top + y, parseFloat(self.style.width) || 0, parseFloat(self.style.height) || 0);
            }

            return boxes[self.id] ?? rect(0, 0, 0, 0);
        }
    });
}

/**
 * A page holding the embeds given and the template, a public API whose consent the test sets and whose decisions it
 * records, and the embed module mounted on them
 *
 * @param {ConsentView} consent
 * @param {string} embeds
 * @param {{boxes?: Record<string, ReturnType<typeof rect>>, flow?: Record<string, {left: number, top: number}>,
 *     options?: Readonly<Record<string, unknown>>, template?: string}} [given]
 */
function mounted(consent, embeds, given) {
    const win = page('<div class="content">' + embeds + '</div>' + (given?.template ?? EMBED_TEMPLATE));
    windows.push(win);
    layOut(win, given?.boxes ?? {}, given?.flow ?? {});
    const fake = fakeApi(consent);
    /** @type {{code: unknown, context: unknown}[]} */
    const allows = [];
    let opened = 0;
    /** @type {CookieConsentApi} */
    const api = Object.freeze({
        ...fake.api,
        allow: function (/** @type {unknown} */ code, /** @type {unknown} */ context) {
            allows.push({ code: code, context: context });

            return Object.freeze({ ok: true });
        },
        openPreferences: function () {
            opened += 1;
        }
    });
    const handle = embedModule.mount({ api: api, options: given?.options ?? OPTIONS, doc: win.document, cause: 'embeds' });
    const doc = win.document;

    /**
     * @param {string} selector
     * @returns {import('happy-dom').HTMLElement}
     */
    function one(selector) {
        const found = doc.body.querySelector(selector);
        if (!(found instanceof win.HTMLElement)) {
            throw new Error('Nothing on the page matches ' + selector);
        }

        return found;
    }

    return {
        win: win,
        doc: doc,
        fake: fake,
        handle: handle,
        allows: allows,
        opened: function () {
            return opened;
        },
        one: one,
        /** @returns {import('happy-dom').HTMLElement[]} the placeholders in the page, in its order */
        placeholders: function () {
            return Array.from(doc.body.querySelectorAll('[data-cc-layer="embed"]')).filter(function (element) {
                return element instanceof win.HTMLElement;
            });
        },
        /**
         * @param {string} id
         * @returns {import('happy-dom').HTMLElement} the placeholder right before the embed
         */
        placeholderOf: function (id) {
            const found = one('#' + id).previousElementSibling;
            if (!(found instanceof win.HTMLElement) || !found.matches('[data-cc-layer="embed"]')) {
                throw new Error('The embed ' + id + ' has no placeholder');
            }

            return found;
        }
    };
}

describe('the template the module reads', function () {
    it('holds what the shared contract says', function () {
        const win = page(EMBED_TEMPLATE);
        windows.push(win);
        const template = win.document.getElementById(string(CONTRACT, 'id'));
        if (!(template instanceof win.HTMLTemplateElement)) {
            throw new Error('The page has no embed template');
        }
        const layers = Array.from(template.content.children).filter(function (child) {
            return child.getAttribute('data-cc-layer') === string(CONTRACT, 'layer');
        });
        assert.equal(layers.length, 1);
        const layer = layers[0];
        if (layer === undefined) {
            throw new Error('The template has no layer');
        }
        assert.equal(layer.classList.contains('hryvinskyi-cc'), true);
        assert.equal(layer.getAttribute('role'), string(CONTRACT, 'role'));
        list(CONTRACT['hooks'], 'hooks').forEach(function (hook) {
            const found = layer.querySelectorAll('[' + String(hook) + ']');
            assert.equal(found.length, 1, String(hook));
            const fixed = String(hook) === string(CONTRACT, 'fixed');
            assert.equal((found[0]?.textContent ?? '').trim() !== '', fixed, String(hook));
        });
        records(CONTRACT, 'phrases').forEach(function (phrase) {
            const carrier = layer.querySelector('[' + string(phrase, 'hook') + ']');
            strings(phrase, 'attributes').forEach(function (attribute) {
                assert.notEqual(carrier?.getAttribute(attribute) ?? '', '', attribute);
            });
        });
        strings(CONTRACT, 'buttons').forEach(function (hook) {
            const button = layer.querySelector('[' + hook + ']');
            assert.equal(button?.localName, 'button', hook);
            assert.equal(button?.getAttribute('type'), 'button', hook);
            assert.equal(button?.hasAttribute('data-consent-action'), false, hook);
        });
        strings(CONTRACT, 'kinds').forEach(function (kind) {
            const icons = layer.querySelectorAll('[data-cc-icon="' + kind + '"]');
            assert.equal(icons.length, 1, kind);
            assert.notEqual(icons[0]?.closest('[aria-hidden="true"]'), null, kind);
        });
        const parts = Array.from(template.content.children).filter(function (child) {
            return child.getAttribute('data-cc-part') === string(CONTRACT, 'part');
        });
        assert.deepEqual(parts.map(function (part) {
            return part.getAttribute('data-cc-category');
        }), ['necessary', 'preferences', 'statistics', 'marketing']);
        parts.forEach(function (part) {
            strings(CONTRACT, 'partPhrases').forEach(function (attribute) {
                assert.notEqual(part.getAttribute(attribute) ?? '', '', attribute);
            });
        });
        assert.equal(template.content.querySelectorAll('[style], script').length, 0);
    });
});

describe('which elements need a placeholder', function () {
    /**
     * @param {string} markup
     * @param {readonly string[]} allowed
     * @returns {unknown}
     */
    function needs(markup, allowed) {
        const win = page(markup);
        windows.push(win);
        const element = win.document.querySelector('main ~ *');

        return needsPlaceholder(element, allowed);
    }

    it('is a held-back embed of a category not allowed now', function () {
        assert.equal(needs(VIDEO, ['necessary']), true);
        assert.equal(needs(VIDEO, ['necessary', 'marketing']), false);
    });

    it('is none whose rule switched its placeholder off, none the gates opened, and no script', function () {
        assert.equal(needs(OFF, ['necessary']), false);
        assert.equal(needs(OPENED, ['necessary']), false);
        assert.equal(needs('<script type="text/plain" data-consent-category="marketing"'
            + ' data-consent-src="https://video.example/a.js"></script>', ['necessary']), false);
        assert.equal(needs('<iframe data-consent-category="marketing"></iframe>', ['necessary']), false);
    });
});

describe('the kind and the sentence', function () {
    it('knows a video, a map and anything else, and takes anything unknown or missing as anything else', function () {
        assert.equal(kindOf('video'), 'video');
        assert.equal(kindOf('map'), 'map');
        assert.equal(kindOf('other'), 'other');
        assert.equal(kindOf('slideshow'), 'other');
        assert.equal(kindOf('constructor'), 'other');
        assert.equal(kindOf(null), 'other');
    });

    it('says what allowing gives for the kind, and what a known provider may then do', function () {
        assert.equal(sentenceFor('video', '', PHRASES), 'To watch it, allow Marketing cookies.');
        assert.equal(sentenceFor('map', '', PHRASES), 'To see it, allow Marketing cookies.');
        assert.equal(sentenceFor('other', '', PHRASES), 'To see it, allow Marketing cookies.');
        assert.equal(
            sentenceFor('video', 'Sample Video Co.', PHRASES),
            'To watch it, allow Marketing cookies. Sample Video Co. may then set cookies and receive data about your'
                + ' visit.'
        );
        assert.equal(
            sentenceFor('map', 'Maps $& $1 Ltd', PHRASES),
            'To see it, allow Marketing cookies. Maps $& $1 Ltd may then set cookies and receive data about your visit.'
        );
    });
});

describe('the box', function () {
    it('takes the size of the embed and the shift onto its corner from where both are', function () {
        assert.deepEqual(
            { ...Object(cover(rect(120, 80, 560, 315), { left: 120, top: 80 }, { x: 0, y: 0 })) },
            { width: 560, height: 315, x: 0, y: 0 }
        );
        assert.deepEqual(
            { ...Object(cover(rect(56, 210, 704, 396), { left: 40, top: 200 }, { x: 0, y: 0 })) },
            { width: 704, height: 396, x: 16, y: 10 }
        );
        assert.deepEqual(
            { ...Object(cover(rect(56, 210, 704, 396), { left: 56, top: 210 }, { x: 16, y: 10 })) },
            { width: 704, height: 396, x: 16, y: 10 },
            'A placeholder already in place stays.'
        );
    });

    it('is copied for an embed sized by its attributes', function () {
        const made = mounted(NECESSARY, VIDEO, {
            boxes: { video: rect(120, 80, 560, 315) },
            flow: { video: { left: 120, top: 80 } }
        });

        const placeholder = made.placeholderOf('video');
        assert.equal(placeholder.style.width, '560px');
        assert.equal(placeholder.style.height, '315px');
        assert.equal(placeholder.style.transform, 'translate(0px, 0px)');
        assert.equal(placeholder.style.position, 'absolute');
        assert.equal(placeholder.hidden, false);
    });

    it('is copied for an embed sized by a responsive wrapper, and for one absolutely positioned inside it', function () {
        const wrapped = '<div class="ratio" style="position:relative;padding-bottom:56.25%;height:0">'
            + MAP.replace('<iframe ', '<iframe style="width:100%;height:100%;position:absolute;top:0;left:0" ')
            + '</div>'
            + '<div class="ratio" style="position:relative;padding-bottom:56.25%;height:0">'
            + VIDEO.replace('<iframe ', '<iframe style="position:absolute;top:10px;left:16px" ')
            + '</div>';
        const made = mounted(NECESSARY, wrapped, {
            boxes: { map: rect(40, 200, 720, 405), video: rect(56, 640, 704, 396) },
            flow: { map: { left: 40, top: 200 }, video: { left: 40, top: 630 } }
        });

        const map = made.placeholderOf('map');
        assert.deepEqual([map.style.width, map.style.height, map.style.transform], ['720px', '405px', 'translate(0px, 0px)']);
        const video = made.placeholderOf('video');
        assert.deepEqual(
            [video.style.width, video.style.height, video.style.transform],
            ['704px', '396px', 'translate(16px, 10px)']
        );
    });

    it('is fitted again when the window changes size, and stays put when nothing moved', function () {
        /** @type {Record<string, ReturnType<typeof rect>>} */
        const boxes = { video: rect(56, 210, 704, 396) };
        const made = mounted(NECESSARY, VIDEO, { boxes: boxes, flow: { video: { left: 40, top: 200 } } });
        made.win.dispatchEvent(new made.win.Event('resize'));
        assert.equal(made.placeholderOf('video').style.transform, 'translate(16px, 10px)');

        boxes['video'] = rect(56, 210, 320, 180);
        made.win.dispatchEvent(new made.win.Event('resize'));

        const placeholder = made.placeholderOf('video');
        assert.deepEqual(
            [placeholder.style.width, placeholder.style.height, placeholder.style.transform],
            ['320px', '180px', 'translate(16px, 10px)']
        );
    });

    it('hides the placeholder while the page shows no embed', function () {
        /** @type {Record<string, ReturnType<typeof rect>>} */
        const boxes = {};
        const made = mounted(NECESSARY, VIDEO, { boxes: boxes, flow: { video: { left: 0, top: 0 } } });

        assert.equal(made.placeholderOf('video').hidden, true);
        boxes['video'] = rect(0, 0, 560, 315);
        made.win.dispatchEvent(new made.win.Event('resize'));
        assert.equal(made.placeholderOf('video').hidden, false);
    });
});

describe('the placeholders', function () {
    it('are one per held-back embed that waits, none for an allowed category, a switched-off rule or an open embed', function () {
        const made = mounted(consentOf(['necessary', 'statistics']), VIDEO + MAP + CHART + OFF + OPENED + UNKNOWN);

        assert.deepEqual(made.placeholders().map(function (placeholder) {
            return placeholder.nextElementSibling?.id;
        }), ['video', 'map']);
        assert.equal(made.one('#chart').hasAttribute('style'), false);
        assert.equal(made.one('#off').hasAttribute('style'), false);
    });

    it('are drawn once, and a later batch gets its own', function () {
        const made = mounted(NECESSARY, VIDEO);
        made.handle.request('embeds');
        assert.equal(made.placeholders().length, 1);

        made.one('.content').insertAdjacentHTML('beforeend', MAP);
        made.handle.request('embeds');

        assert.equal(made.placeholders().length, 2);
        assert.equal(made.placeholderOf('map').getAttribute('data-cc-kind'), 'map');
    });

    it('show the title, the sentence for the kind and the provider, and the category in the allow button', function () {
        const made = mounted(NECESSARY, VIDEO + MAP + CHART);

        const video = made.placeholderOf('video');
        assert.equal(video.getAttribute('data-cc-kind'), 'video');
        assert.equal(video.querySelector('[data-cc-name]')?.textContent, 'Sample video');
        assert.equal(video.querySelector('[data-cc-text]')?.textContent, 'To watch it, allow Marketing cookies.'
            + ' Sample Video Co. may then set cookies and receive data about your visit.');
        assert.equal(video.querySelector('[data-cc-allow]')?.textContent, 'Allow Marketing cookies');
        const name = video.querySelector('[data-cc-name]');
        assert.equal(video.getAttribute('aria-labelledby'), name?.id);
        assert.notEqual(name?.id ?? '', '');

        const map = made.placeholderOf('map');
        assert.equal(map.querySelector('[data-cc-text]')?.textContent, 'To see it, allow Marketing cookies.');

        const chart = made.placeholderOf('chart');
        assert.equal(chart.getAttribute('data-cc-kind'), 'other');
        assert.equal(chart.querySelector('[data-cc-allow]')?.textContent, 'Allow Statistics cookies');
        assert.notEqual(chart.getAttribute('aria-labelledby'), video.getAttribute('aria-labelledby'));
    });

    it('read every attribute as text', function () {
        const made = mounted(NECESSARY, '<iframe id="x" data-consent-category="marketing"'
            + ' data-consent-label="&lt;b&gt;Clip&lt;/b&gt;" data-consent-provider="&lt;i&gt;Co&lt;/i&gt;"'
            + ' data-consent-src="https://video.example/x"></iframe>');

        const placeholder = made.placeholderOf('x');
        assert.equal(placeholder.querySelector('[data-cc-name]')?.textContent, '<b>Clip</b>');
        assert.equal(placeholder.querySelectorAll('b, i').length, 0);
        assert.match(placeholder.querySelector('[data-cc-text]')?.textContent ?? '', /<i>Co<\/i> may then/);
    });

    it('hide the title slot of an embed without one', function () {
        const made = mounted(NECESSARY, '<iframe id="bare" data-consent-category="marketing"'
            + ' data-consent-src="https://video.example/bare"></iframe>');

        const placeholder = made.placeholderOf('bare');
        assert.equal(placeholder.querySelector('[data-cc-name]')?.hasAttribute('hidden'), true);
        assert.equal(placeholder.hasAttribute('aria-labelledby'), false);
        assert.equal(placeholder.getAttribute('data-cc-kind'), 'other');
    });

    it('take the look of the store and make the waiting embed invisible without touching its address', function () {
        const made = mounted(NECESSARY, VIDEO, { options: { ...OPTIONS, look: 'paper', scheme: 'dark' } });

        const placeholder = made.placeholderOf('video');
        assert.equal(placeholder.getAttribute('data-cc-look'), 'paper');
        assert.equal(placeholder.getAttribute('data-cc-scheme'), 'dark');
        const video = made.one('#video');
        assert.equal(video.style.getPropertyValue('visibility'), 'hidden');
        assert.equal(video.style.getPropertyPriority('visibility'), 'important');
        assert.equal(video.getAttribute('data-consent-src'), 'https://video.example/embed/1');
        assert.equal(video.hasAttribute('src'), false);

        made.handle.update({ ...OPTIONS, look: 'contrast', scheme: 'light' });
        assert.equal(placeholder.getAttribute('data-cc-look'), 'contrast');
        assert.equal(placeholder.getAttribute('data-cc-scheme'), 'light');
    });

    it('wait for the template when the page does not hold it yet', function () {
        const made = mounted(NECESSARY, VIDEO, { template: '' });
        assert.equal(made.placeholders().length, 0);

        made.doc.body.insertAdjacentHTML('beforeend', EMBED_TEMPLATE);
        made.handle.request('embeds');

        assert.equal(made.placeholders().length, 1);
    });
});

describe('the buttons', function () {
    it('allow the category through the API with the embed as the source, and open the settings', function () {
        const made = mounted(NECESSARY, VIDEO + CHART);

        made.placeholderOf('video').querySelector('[data-cc-allow]')?.dispatchEvent(
            new made.win.MouseEvent('click', { bubbles: true })
        );
        made.placeholderOf('chart').querySelector('[data-cc-settings]')?.dispatchEvent(
            new made.win.MouseEvent('click', { bubbles: true })
        );

        assert.deepEqual(made.allows.map(function (call) {
            return [call.code, { ...Object(call.context) }];
        }), [['marketing', { source: 'embed' }]]);
        assert.equal(made.opened(), 1);
    });
});

describe('a change of the consent', function () {
    it('removes the placeholders of a category now allowed and gives the embed back as it was', function () {
        const made = mounted(NECESSARY, VIDEO + MAP + CHART.replace('<iframe ', '<iframe style="border: 0" '));

        made.fake.change(consentOf(['necessary', 'marketing', 'statistics']));

        assert.equal(made.placeholders().length, 0);
        assert.equal(made.one('#video').hasAttribute('style'), false);
        const chart = made.one('#chart');
        assert.equal(chart.style.getPropertyValue('visibility'), '');
        assert.equal(chart.style.length > 0, true, 'The embed keeps its own style.');
    });

    it('draws them again for a category withdrawn later', function () {
        const made = mounted(NECESSARY, VIDEO + MAP);
        made.fake.change(consentOf(['necessary', 'marketing']));
        assert.equal(made.placeholders().length, 0);

        made.fake.change(NECESSARY);

        assert.equal(made.placeholders().length, 2);
        assert.equal(made.one('#video').style.getPropertyValue('visibility'), 'hidden');
    });

    it('moves the focus a leaving placeholder held to its embed', function () {
        const made = mounted(NECESSARY, VIDEO);
        const allow = made.placeholderOf('video').querySelector('[data-cc-allow]');
        if (!(allow instanceof made.win.HTMLElement)) {
            throw new Error('The placeholder has no allow button');
        }
        allow.focus();
        assert.equal(made.doc.activeElement, allow);

        made.fake.change(consentOf(['necessary', 'marketing']));

        assert.equal(made.doc.activeElement, made.one('#video'));
    });

    it('takes away the placeholder of an embed the page removed', function () {
        const made = mounted(NECESSARY, VIDEO + MAP);
        made.one('#video').remove();

        made.fake.change(NECESSARY);

        assert.deepEqual(made.placeholders().map(function (placeholder) {
            return placeholder.nextElementSibling?.id;
        }), ['map']);
    });
});

describe('the page the module is handed', function () {
    it('is the only one it draws into or listens to', async function () {
        /** @type {import('happy-dom').Window | null} */
        let win = null;
        const touched = await withStandIn(function () {
            win = page('<div class="content">' + VIDEO + '</div>' + EMBED_TEMPLATE);
            embedModule.mount({ api: fakeApi(NECESSARY).api, options: OPTIONS, doc: win.document, cause: 'embeds' });
        });
        if (win !== null) {
            windows.push(win);
        }

        assert.equal(touched, false);
    });
});
