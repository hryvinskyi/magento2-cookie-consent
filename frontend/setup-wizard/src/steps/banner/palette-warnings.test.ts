/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import type { PaletteIssue } from '../../adapters/preview-host.ts';
import { paletteWarning } from './palette-warnings.ts';

/** A translator that shows which phrase was asked for and with what. */
const t = (key: string, ...params: readonly string[]): string => `${key}(${params.join(', ')})`;

const issue = (change: Partial<PaletteIssue>): PaletteIssue => ({
    pair: 'text',
    ratio: 1.1,
    used: '#151515',
    schemes: ['light'],
    ...change,
});

describe('a warning about an own colour that gave way', () => {
    const rows: readonly (readonly [string, PaletteIssue, string, string])[] = [
        ['the text pair, its ratio and the colour used', issue({}), 'light',
            'cookie_consent.banner.warning.text(1.1, #151515)'],
        ['the buttons pair', issue({ pair: 'buttons', used: '#ffffff' }), 'light',
            'cookie_consent.banner.warning.buttons(1.1, #ffffff)'],
        ['the main button, a whole ratio still with one decimal', issue({ pair: 'primary', ratio: 3 }), 'light',
            'cookie_consent.banner.warning.primary(3.0, #151515)'],
        ['following the device, the light variant only', issue({}), 'auto',
            'cookie_consent.banner.warning.light(cookie_consent.banner.warning.text(1.1, #151515))'],
        ['following the device, the dark variant only', issue({ schemes: ['dark'] }), 'auto',
            'cookie_consent.banner.warning.dark(cookie_consent.banner.warning.text(1.1, #151515))'],
        ['following the device, both variants', issue({ schemes: ['light', 'dark'] }), 'auto',
            'cookie_consent.banner.warning.text(1.1, #151515)'],
    ];
    rows.forEach(([what, given, scheme, expected]) => {
        it(`names ${what}`, () => {
            assert.equal(paletteWarning(given, scheme, t), expected);
        });
    });
});
