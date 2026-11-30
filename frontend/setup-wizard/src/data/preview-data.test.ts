/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { fixture, withField } from '../test/contract.ts';
import { parseConsentData } from './consent-data.ts';
import { wordingFor } from './preview-data.ts';

const data = (): unknown => fixture('extensionData', 'cookie_consent');

describe('the preview section of the consent wizard\'s data', () => {
    it('reads the host, the storefront files and the wording of each store view language', () => {
        const { data: parsed, faults } = parseConsentData(data());
        assert.deepEqual(faults, []);
        const preview = parsed.preview;
        assert.ok(preview !== null);
        assert.equal(preview.host, '@hryvinskyi/cookie-consent-banner-preview');
        assert.match(preview.banner, /\/js\/ui\/banner\.js$/);
        assert.match(preview.trigger, /\/js\/ui\/trigger\.js$/);
        assert.match(preview.styles, /\/css\/cookie-consent\.css$/);
        assert.deepEqual([...preview.languages.keys()], ['en_GB', 'de_DE']);
        assert.equal(wordingFor(preview, 'de_DE').texts.get('textTitle'), 'Wir verwenden Cookies');
        assert.match(wordingFor(preview, 'de_DE').templates, /Cookie-Einstellungen/);
    });

    it('gives the admin\'s wording for a locale no store view has, or none', () => {
        const preview = parseConsentData(data()).data.preview;
        assert.ok(preview !== null);
        assert.equal(wordingFor(preview, 'en_US'), preview.fallback);
        assert.equal(wordingFor(preview, null), preview.fallback);
        assert.equal(preview.fallback.texts.get('textTitle'), 'We use cookies');
    });

    it('goes without a preview when the section is missing or broken, and says why', () => {
        const broken = parseConsentData(withField(data(), ['preview', 'fallback'], 'nothing'));
        assert.equal(broken.data.preview, null);
        assert.match(broken.faults[0]?.message ?? '', /preview section could not be read/);
        const raw = data();
        const without = typeof raw === 'object' && raw !== null
            ? Object.fromEntries(Object.entries(raw).filter(([key]) => key !== 'preview'))
            : {};
        const missing = parseConsentData(without);
        assert.equal(missing.data.preview, null);
        assert.match(missing.faults[0]?.message ?? '', /no preview section/);
    });
});
