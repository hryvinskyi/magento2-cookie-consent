/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { requireScopeId, requireSettingKey } from '@hryvinskyi/admin-setup-wizard';
import { fixture, withField } from '../test/contract.ts';
import { NO_CHECK_DATA, NO_LINKS } from './check-data.ts';
import { NO_LIMITS, NO_TEXT_HELP, parseConsentData } from './consent-data.ts';

const data = (): unknown => fixture('extensionData', 'cookie_consent');

describe('the consent wizard\'s data', () => {
    it('reads every section the server sends', () => {
        const { data: parsed, faults } = parseConsentData(data());
        assert.deepEqual(faults, []);
        assert.deepEqual(parsed.locales.get(requireScopeId('store:2')), { locale: 'de_DE', language: 'German' });
        assert.equal(parsed.limits.categoryName, 100);
        assert.equal(parsed.limits.categoryDescription, 1000);
        assert.equal(parsed.limits.code?.test('partners'), true);
        assert.equal(parsed.limits.code?.test('2partners'), false);
        assert.deepEqual(parsed.limits.texts.get(requireSettingKey('text_message')), { kind: 'banner_message', maxLength: 1000 });
        assert.ok(parsed.textHelp.present);
        assert.equal(parsed.textHelp.presentation.translateLabel, 'Translate the texts');
        assert.equal(parsed.textHelp.availability.state, 'available');
        assert.deepEqual(parsed.textHelp.availability.setUp, {
            label: 'Set it up',
            url: 'https://admin.test/admin/texthelp/setup/index/key/5e6f7a/',
        });
        assert.equal(parsed.textHelp.availability.link, null);
        assert.equal(parsed.textHelp.endpoint, 'https://admin.test/admin/cookieconsent/texthelp/translate/key/1a2b3c/');
    });

    it('reads the link a paused text help offers to where it is switched back on', () => {
        const link = { label: 'Open usage', url: 'https://admin.test/admin/texthelp/usage/index/key/9b8c7d/' };
        const availability = { state: 'paused', reason: 'The key was refused.', setUp: null, link };
        const paused = withField(data(), ['textHelp', 'availability'], availability);
        const { data: parsed, faults } = parseConsentData(paused);
        assert.deepEqual(faults, []);
        assert.ok(parsed.textHelp.present);
        assert.deepEqual(parsed.textHelp.availability.link, link);
        const nowhere = parseConsentData(withField(paused, ['textHelp', 'availability', 'link'], { label: 'Open usage', url: '' }));
        assert.deepEqual(nowhere.data.textHelp, NO_TEXT_HELP);
        assert.equal(nowhere.faults.length, 1);
    });

    it('reads an absent text help as absent', () => {
        const { data: parsed, faults } = parseConsentData(withField(data(), ['textHelp'], fixture('textHelpAbsent')));
        assert.deepEqual(parsed.textHelp, NO_TEXT_HELP);
        assert.deepEqual(faults, []);
    });

    it('goes without a missing section, and says so', () => {
        const { data: parsed, faults } = parseConsentData(withField(data(), ['locales'], undefined));
        assert.equal(parsed.locales.size, 0);
        assert.equal(parsed.limits.categoryName, 100, 'the other sections still apply');
        assert.equal(faults.length, 1);
        assert.match(faults[0]?.message ?? '', /locales/);
    });

    it('goes without a section of the wrong shape, and says so, never throwing', () => {
        const { data: parsed, faults } = parseConsentData(withField(data(), ['limits', 'texts', 'text_title', 'maxLength'], 'long'));
        assert.deepEqual(parsed.limits, NO_LIMITS);
        assert.ok(parsed.textHelp.present, 'the other sections still apply');
        assert.equal(faults.length, 1);
        assert.match(faults[0]?.message ?? '', /limits/);
        const broken = parseConsentData(withField(data(), ['textHelp', 'availability', 'state'], 'sleeping'));
        assert.deepEqual(broken.data.textHelp, NO_TEXT_HELP);
        assert.equal(broken.faults.length, 1);
    });

    it('reads the links and the check sections, and goes without one of the wrong shape', () => {
        const { data: parsed, faults } = parseConsentData(data());
        assert.deepEqual(faults, []);
        assert.equal(parsed.links.overview, 'https://admin.test/admin/cookieconsent/overview/index/key/0a1b2c/');
        assert.equal(parsed.check.testMode, true);
        assert.equal(parsed.check.addresses.size, 2);
        const broken = parseConsentData(withField(data(), ['check', 'testMode'], 'yes'));
        assert.deepEqual(broken.data.check, NO_CHECK_DATA);
        assert.equal(broken.data.links.observed, 'https://admin.test/admin/cookieconsent/observed/index/key/0a1b2c/');
        assert.equal(broken.faults.length, 1);
        assert.match(broken.faults[0]?.message ?? '', /check/);
    });

    it('reads no data at all as empty sections, and a version it does not know as a fault', () => {
        const nothing = parseConsentData(null);
        assert.equal(nothing.data.locales.size, 0);
        assert.equal(nothing.faults.length, 8, 'one for each section');
        assert.deepEqual(nothing.data.links, NO_LINKS);
        assert.deepEqual(nothing.data.check, NO_CHECK_DATA);
        const later = parseConsentData(withField(data(), ['v'], 2));
        assert.equal(later.faults.length, 1);
        assert.equal(later.data.locales.size, 4);
    });

    it('reads the contributed blocking rows in the server\'s order, with how each may be changed', () => {
        const { data: parsed, faults } = parseConsentData(data());
        assert.deepEqual(faults, []);
        assert.deepEqual(parsed.rows.map((row) => [row.source, row.access]), [
            ['sample', { kind: 'editable' }],
            ['sample_paused', { kind: 'switchedOff' }],
            [
                'sample_managed',
                {
                    kind: 'managed',
                    by: 'Sample Tag Manager',
                    note: 'Its tags load through that module, which tells them the visitor\'s choice.',
                },
            ],
        ]);
        const [sample] = parsed.rows;
        assert.deepEqual(
            [sample?.switchSetting, sample?.onValue, sample?.offValue, sample?.switchFallback, sample?.categoryFallback],
            ['sample_mode', 'held', 'told', 'sample_shared_mode', 'sample_shared_category'],
        );
    });

    it('reads no row from an empty list, and leaves out a row of the wrong shape, saying so', () => {
        const none = parseConsentData(withField(data(), ['rows'], []));
        assert.deepEqual([none.data.rows, none.faults], [[], []]);
        const broken = parseConsentData(withField(data(), ['rows', 'sample_paused', 'readOnlyReason'], 'asleep'));
        assert.deepEqual(broken.data.rows.map((row) => row.source), ['sample', 'sample_managed']);
        assert.equal(broken.faults.length, 1);
        assert.match(broken.faults[0]?.message ?? '', /sample_paused/);
    });
});
