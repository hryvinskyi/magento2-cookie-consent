/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
    accentIssue,
    bannerChoiceOf,
    bannerForm,
    LAYOUTS,
    lookReset,
    LOOKS,
    type BannerForm,
    type ButtonStyle,
    type FieldShow,
} from './banner-look.ts';

const BUTTONS: readonly ButtonStyle[] = ['ink', 'own'];
const hex = (text: string): boolean => /^#[0-9a-fA-F]{6}$/.test(text);

/** What each look shows of Buttons and the accent, by button style. */
const EXPECTED: Readonly<Record<string, { readonly buttons: FieldShow; readonly accent: FieldShow; readonly schemeIsShops: boolean }>> = {
    'ink/ink': { buttons: 'shown', accent: 'hidden', schemeIsShops: false },
    'ink/own': { buttons: 'shown', accent: 'shown', schemeIsShops: false },
    'contrast/ink': { buttons: 'locked', accent: 'hidden', schemeIsShops: true },
    'contrast/own': { buttons: 'locked', accent: 'hidden', schemeIsShops: true },
    'paper/ink': { buttons: 'hidden', accent: 'shown', schemeIsShops: false },
    'paper/own': { buttons: 'hidden', accent: 'shown', schemeIsShops: false },
};

describe('the banner look rules', () => {
    it('show, lock or hide each dependent field for every look, layout and button style', () => {
        for (const look of LOOKS) {
            for (const layout of LAYOUTS) {
                for (const buttons of BUTTONS) {
                    const expected = EXPECTED[`${look}/${buttons}`];
                    assert.ok(expected !== undefined);
                    assert.deepEqual(bannerForm({ look, layout, buttons }), {
                        barPosition: layout === 'bar' ? 'shown' : 'hidden',
                        ...expected,
                    } satisfies BannerForm, `${look} · ${layout} · ${buttons}`);
                }
            }
        }
    });

    it('reset Corners to the look\'s own shape when a look is picked', () => {
        assert.deepEqual(LOOKS.map((look) => [look, lookReset(look).corners]), [
            ['ink', 'soft'],
            ['contrast', 'round'],
            ['paper', 'round'],
        ]);
    });

    it('read a value they do not know as the storefront does: Ink, the corner box, black and white', () => {
        assert.deepEqual(bannerChoiceOf('neon', '', 'gold'), { look: 'ink', layout: 'box', buttons: 'ink' });
        assert.deepEqual(bannerChoiceOf('paper', 'dialog', 'own'), { look: 'paper', layout: 'dialog', buttons: 'own' });
    });

    it('hold an accent that is shown and not six-digit hex as an issue, and a hidden one never', () => {
        const paper = bannerForm({ look: 'paper', layout: 'box', buttons: 'ink' });
        assert.equal(accentIssue(paper, '#8C4A2B', hex), null);
        assert.equal(accentIssue(paper, '  #8c4a2b ', hex), null);
        assert.equal(accentIssue(paper, '#8c4a2', hex), 'format');
        assert.equal(accentIssue(paper, 'brown', hex), 'format');
        assert.equal(accentIssue(paper, '  ', hex), 'required');
        const ownInk = bannerForm({ look: 'ink', layout: 'bar', buttons: 'own' });
        assert.equal(accentIssue(ownInk, '#zzzzzz', hex), 'format');
        const contrast = bannerForm({ look: 'contrast', layout: 'bar', buttons: 'own' });
        assert.equal(accentIssue(contrast, 'not a colour', hex), null, 'Contrast asks for no colour');
        const plainInk = bannerForm({ look: 'ink', layout: 'bar', buttons: 'ink' });
        assert.equal(accentIssue(plainInk, '', hex), null);
    });
});
