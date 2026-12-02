/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The warning the Banner step shows for an own colour that gave way: the sentence of the pair that read poorly, with
 * its contrast ratio to one decimal and the colour shown instead. While the banner follows the device's colour scheme
 * and the issue happens in only one of its two variants, the sentence says which one.
 */
import type { PaletteIssue, PalettePair, PaletteScheme } from '../../adapters/preview-host.ts';

/** Fills a phrase with its values, translated. */
export type Phrase = (key: string, ...params: readonly string[]) => string;

const PAIR_PHRASES = {
    text: 'cookie_consent.banner.warning.text',
    buttons: 'cookie_consent.banner.warning.buttons',
    primary: 'cookie_consent.banner.warning.primary',
} as const satisfies { readonly [K in PalettePair]: string };

const SCHEME_PHRASES = {
    light: 'cookie_consent.banner.warning.light',
    dark: 'cookie_consent.banner.warning.dark',
} as const satisfies { readonly [K in PaletteScheme]: string };

/** The Colour Scheme setting's value under which the banner follows the device. */
const FOLLOWS_DEVICE = 'auto';

/**
 * @param scheme the Colour Scheme setting's value
 */
export function paletteWarning(issue: PaletteIssue, scheme: string, t: Phrase): string {
    const sentence = t(PAIR_PHRASES[issue.pair], issue.ratio.toFixed(1), issue.used);
    const [only, other] = issue.schemes;
    return scheme === FOLLOWS_DEVICE && only !== undefined && other === undefined
        ? t(SCHEME_PHRASES[only], sentence)
        : sentence;
}
