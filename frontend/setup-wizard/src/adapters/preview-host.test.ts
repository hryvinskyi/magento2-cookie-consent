/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fakePreviewHost } from '../test/fake-preview-host.ts';
import { previewHost, type PreviewFiles, type PreviewSetup } from './preview-host.ts';

const FILES: PreviewFiles = {
    host: '@hryvinskyi/cookie-consent-banner-preview',
    banner: 'https://admin.test/static/js/ui/banner.js',
    trigger: 'https://admin.test/static/js/ui/trigger.js',
    styles: 'https://admin.test/static/css/cookie-consent.css',
};

const setup = (): PreviewSetup => ({
    container: document.createElement('div'),
    templates: '<template id="hryvinskyi-cookie-consent-banner"></template>',
    options: { look: 'ink' },
    view: 'banner',
    device: 'phone',
    shop: 'dark',
    backdrop: 'skeleton',
    failureText: 'The preview could not be drawn.',
});

describe('the preview host adapter', () => {
    it('loads the host once by its specifier and hands it the storefront files, the setup and the scene', async () => {
        const host = fakePreviewHost();
        const open = previewHost(FILES, host.load);
        const given = setup();

        const preview = await open(given);
        await open(setup());

        assert.deepEqual(host.loaded, [FILES.host]);
        const params = host.previews[0]?.params;
        assert.equal(params?.['container'], given.container);
        assert.deepEqual(params?.['modules'], { banner: FILES.banner, trigger: FILES.trigger });
        assert.equal(params?.['styles'], FILES.styles);
        assert.equal(params?.['templates'], given.templates);
        assert.deepEqual(
            [params?.['view'], params?.['device'], params?.['shop'], params?.['backdrop'], params?.['failureText']],
            ['banner', 'phone', 'dark', 'skeleton', 'The preview could not be drawn.'],
        );

        preview.update({ look: 'paper' });
        await preview.show({ view: 'after', device: 'desktop', shop: 'light', backdrop: 'shop' });
        preview.destroy();
        assert.deepEqual(host.previews[0]?.updates, [{ look: 'paper' }]);
        assert.deepEqual(host.previews[0]?.shows, [{ view: 'after', device: 'desktop', shop: 'light', backdrop: 'shop' }]);
        assert.equal(host.previews[0]?.destroyed, true);
    });

    it('fails an opening when the host does not load or exports nothing to create with, and tries again next time', async () => {
        let attempts = 0;
        const host = fakePreviewHost();
        const open = previewHost(FILES, async (specifier) => {
            attempts += 1;
            if (attempts === 1) {
                throw new Error('offline');
            }
            return attempts === 2 ? { somethingElse: true } : host.load(specifier);
        });

        await assert.rejects(open(setup()), { name: 'PreviewHostError', message: /could not be loaded/ });
        await assert.rejects(open(setup()), { name: 'PreviewHostError', message: /no function createBannerPreview/ });
        await open(setup());
        assert.equal(host.previews.length, 1);
    });

    it('hands on the own colours that gave way as the preview answers them, and drops an entry of another shape', async () => {
        const host = fakePreviewHost();
        const preview = await previewHost(FILES, host.load)(setup());
        const text = { pair: 'text', ratio: 1.1, used: '#151515', schemes: ['light', 'dark'] };
        const primary = { pair: 'primary', ratio: 3, used: '#ffffff', schemes: ['dark'] };
        host.answerIssues([
            text,
            { ...text, pair: 'border' },
            { ...text, ratio: Number.NaN },
            { ...text, used: 'red' },
            { ...text, schemes: ['dusk'] },
            primary,
        ]);
        assert.deepEqual(preview.issues(), [text, primary]);

        host.answerIssues({ issues: [text] });
        assert.deepEqual(preview.issues(), [], 'an answer that is not a list');
    });

    it('answers no issues for a preview that does not tell them', async () => {
        const preview = await previewHost(FILES, async () => ({
            createBannerPreview: async () => ({ update: () => undefined, show: async () => undefined, destroy: () => undefined }),
        }))(setup());
        assert.deepEqual(preview.issues(), []);
    });

    it('refuses a preview that answers without the methods it needs', async () => {
        const open = previewHost(FILES, async () => ({ createBannerPreview: async () => ({ update: () => undefined }) }));
        await assert.rejects(open(setup()), { name: 'PreviewHostError', message: /no function show/ });
    });
});
