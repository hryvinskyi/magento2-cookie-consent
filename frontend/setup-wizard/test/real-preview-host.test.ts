/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The preview the steps open, drawn by the module's real preview host with the storefront's real banner module, on
 * the test process's page, whose stylesheets count as loaded: the banner appears with the options
 * the steps make from the fixture's values and templates, an update changes its look, and a text holding markup
 * stays text. The own colours that gave way, as the storefront's banner module works them out, reach the steps
 * through the same preview.
 */
import assert from 'node:assert/strict';
import { it } from 'node:test';
import { previewHost } from '../src/adapters/preview-host.ts';
import { parseConsentData } from '../src/data/consent-data.ts';
import { wordingFor } from '../src/data/preview-data.ts';
import { previewOptions, type BannerValues, type TextValues } from '../src/domain/preview-options.ts';
import { fixture } from '../src/test/contract.ts';

const MODULE = new URL('../../../', import.meta.url);
const HOST = new URL('view/adminhtml/web/js/preview/banner-preview.js', MODULE).href;

const BANNER: BannerValues = {
    look: 'paper',
    layout: 'bar',
    barPosition: 'bottom',
    corner: 'end',
    scheme: 'light',
    corners: 'round',
    buttons: 'ink',
    accent: '#8c4a2b',
    trigger: 'float',
    background: '',
    text: '',
    buttonText: '',
};

const TEXTS: TextValues = { title: '', message: '', accept: '', reject: '', choose: '', link: '', privacyPage: '' };

it('draws the storefront banner in the host\'s frame, updates its look, keeps a typed tag as text, and tells which own colour gave way', async () => {
    const preview = parseConsentData(fixture('extensionData', 'cookie_consent')).data.preview;
    assert.ok(preview !== null);
    const wording = wordingFor(preview, 'en_GB');
    const open = previewHost(
        {
            host: preview.host,
            banner: new URL('view/base/web/js/ui/banner.js', MODULE).href,
            trigger: new URL('view/base/web/js/ui/trigger.js', MODULE).href,
            styles: preview.styles,
        },
        async (specifier) => {
            assert.equal(specifier, preview.host);
            const module: unknown = await import(HOST);
            return module;
        },
    );
    const box = document.createElement('div');
    document.body.append(box);

    const drawn = await open({
        container: box,
        templates: wording.templates,
        options: previewOptions(BANNER, TEXTS, wording.texts, ''),
        view: 'banner',
        device: 'desktop',
        shop: 'light',
        backdrop: 'skeleton',
        failureText: 'The preview could not be drawn.',
    });

    const frame = box.querySelector('iframe');
    const doc = frame?.contentDocument;
    assert.ok(doc !== null && doc !== undefined);
    const layer = doc.body.querySelector('[data-cc-layer="banner"]');
    assert.ok(layer !== null, 'the banner is drawn');
    assert.equal(layer.getAttribute('data-cc-look'), 'paper');
    assert.equal(layer.getAttribute('data-cc-layout'), 'bar');
    assert.equal(layer.querySelector('[data-consent-text="title"]')?.textContent, 'We use cookies');

    assert.deepEqual(drawn.issues(), [], 'no own colour, nothing gave way');

    drawn.update(previewOptions(
        { ...BANNER, look: 'contrast', background: '#ffffff', text: '#eeeeee' },
        { ...TEXTS, title: '<img src=x onerror="alert(1)">' },
        wording.texts,
        '',
    ));

    assert.deepEqual(drawn.issues(), [{ pair: 'text', ratio: 1.1, used: '#151515', schemes: ['light'] }]);
    assert.equal(layer.getAttribute('data-cc-look'), 'contrast');
    assert.equal(layer.querySelector('[data-consent-text="title"]')?.textContent, '<img src=x onerror="alert(1)">');
    assert.equal(layer.querySelector('img'), null);
    assert.equal(box.querySelector('img'), null);
    drawn.destroy();
    assert.equal(box.children.length, 0);
});
