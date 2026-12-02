/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { previewOptions, type BannerValues, type TextValues } from './preview-options.ts';

const BANNER: BannerValues = {
    look: 'paper',
    layout: 'bar',
    barPosition: 'top',
    corner: 'start',
    scheme: 'dark',
    corners: 'round',
    buttons: 'own',
    accent: ' #8C4A2B ',
    trigger: 'footer',
    background: ' #ABCDEF ',
    text: '#12',
    buttonText: '#151515',
};

const TEXTS: TextValues = { title: '  Cookies  ', message: '', accept: 'Yes', reject: 'No', choose: '', link: 'Privacy', privacyPage: '' };

const DEFAULTS: ReadonlyMap<string, string> = new Map([
    ['textTitle', 'We use cookies'],
    ['textMessage', 'Necessary cookies make the shop work.'],
    ['textChoose', 'Let me choose'],
    ['textSaved', 'Your choice is saved.'],
]);

describe('the preview\'s banner options', () => {
    it('carry the choices as stored, the accent trimmed and in lower case', () => {
        const options = previewOptions(BANNER, TEXTS, DEFAULTS, 'https://admin.test/');
        assert.deepEqual(
            [options['look'], options['layout'], options['barPosition'], options['corner'], options['scheme'],
                options['corners'], options['buttons'], options['accent'], options['trigger']],
            ['paper', 'bar', 'top', 'start', 'dark', 'round', 'own', '#8c4a2b', 'footer'],
        );
        assert.ok(Object.isFrozen(options));
    });

    it('carry each own colour trimmed and in lower case, and none for a text that is not a colour', () => {
        const options = previewOptions(BANNER, TEXTS, DEFAULTS, 'https://admin.test/');
        assert.deepEqual(
            [options['backgroundColour'], options['textColour'], options['buttonTextColour']],
            ['#abcdef', '', '#151515'],
        );
    });

    it('fill an empty text with the wording the store shows for it, and keep the texts the step does not edit', () => {
        const options = previewOptions(BANNER, TEXTS, DEFAULTS, 'https://admin.test/');
        assert.equal(options['textTitle'], 'Cookies');
        assert.equal(options['textMessage'], 'Necessary cookies make the shop work.');
        assert.equal(options['textChoose'], 'Let me choose');
        assert.equal(options['textAccept'], 'Yes');
        assert.equal(options['textReject'], 'No');
        assert.equal(options['textSaved'], 'Your choice is saved.');
    });

    it('link a chosen privacy page to the address given, and show no link without one', () => {
        assert.equal(previewOptions(BANNER, TEXTS, DEFAULTS, 'https://admin.test/')['privacyUrl'], '');
        assert.equal(
            previewOptions(BANNER, { ...TEXTS, privacyPage: 'privacy-policy' }, DEFAULTS, 'https://admin.test/')['privacyUrl'],
            'https://admin.test/',
        );
    });
});
