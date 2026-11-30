/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the Banner card shows for a look, a layout and a button style: which of its fields that depend on them are
 * shown, locked or hidden, what picking a look resets, and whether the accent colour typed can be kept.
 *
 * The looks are a closed set, each with its own rules:
 * - Ink is black on white; its buttons are black and white or the shop's own colour, and only with the shop's own
 *   colour does it ask for the accent;
 * - Contrast is always the opposite of the page: its buttons are set by the look, it asks for no colour, and its
 *   colour scheme names the shop's scheme, which the banner turns round;
 * - Paper is tinted with the accent colour, which is the one thing it asks for: it has no button choice.
 *
 * Picking a look sets Corners to the look's own shape: soft for Ink, round for Contrast and Paper. The bar position
 * only applies to the bar. A hidden field keeps its stored value; nothing here clears it.
 *
 * A stored value that is none of the known ones reads as the storefront reads it: as the default (Ink, the corner
 * box, black and white buttons). The store checks every value again when it saves it.
 */

export type Look = 'ink' | 'contrast' | 'paper';
export type Layout = 'bar' | 'box' | 'dialog';
export type ButtonStyle = 'ink' | 'own';
export type CornerShape = 'square' | 'soft' | 'round';

/** How a field shows: changeable, shown but fixed by the look, or not at all. */
export type FieldShow = 'shown' | 'locked' | 'hidden';

export const LOOKS: readonly Look[] = Object.freeze(['ink', 'contrast', 'paper']);
export const LAYOUTS: readonly Layout[] = Object.freeze(['bar', 'box', 'dialog']);

export interface BannerChoice {
    readonly look: Look;
    readonly layout: Layout;
    readonly buttons: ButtonStyle;
}

/** The Banner card's fields that depend on the choice; every other field always shows. */
export interface BannerForm {
    readonly barPosition: FieldShow;
    readonly buttons: FieldShow;
    readonly accent: FieldShow;
    /** Whether the colour scheme names the shop's scheme rather than the banner's (the banner takes the opposite). */
    readonly schemeIsShops: boolean;
}

/** What picking a look sets besides the look itself. */
export interface LookReset {
    readonly corners: CornerShape;
}

export type AccentIssue = 'required' | 'format';

interface LookRule {
    readonly corners: CornerShape;
    readonly buttons: FieldShow;
    readonly accent: (buttons: ButtonStyle) => FieldShow;
    readonly schemeIsShops: boolean;
}

const LOOK_RULES = {
    ink: {
        corners: 'soft',
        buttons: 'shown',
        accent: (buttons) => (buttons === 'own' ? 'shown' : 'hidden'),
        schemeIsShops: false,
    },
    contrast: {
        corners: 'round',
        buttons: 'locked',
        accent: () => 'hidden',
        schemeIsShops: true,
    },
    paper: {
        corners: 'round',
        buttons: 'hidden',
        accent: () => 'shown',
        schemeIsShops: false,
    },
} as const satisfies { readonly [K in Look]: LookRule };

const BAR_POSITION = { bar: 'shown', box: 'hidden', dialog: 'hidden' } as const satisfies { readonly [K in Layout]: FieldShow };

const isLook = (raw: string): raw is Look => LOOKS.some((look) => look === raw);
const isLayout = (raw: string): raw is Layout => LAYOUTS.some((layout) => layout === raw);

/** The look a stored value names; anything else is Ink, as on the storefront. */
export const lookOf = (raw: string): Look => (isLook(raw) ? raw : 'ink');

/** The layout a stored value names; anything else is the corner box, as on the storefront. */
export const layoutOf = (raw: string): Layout => (isLayout(raw) ? raw : 'box');

/** The button style a stored value names; anything else is black and white, as on the storefront. */
export const buttonStyleOf = (raw: string): ButtonStyle => (raw === 'own' ? 'own' : 'ink');

/** The choice the stored values of the three settings make. */
export const bannerChoiceOf = (look: string, layout: string, buttons: string): BannerChoice => ({
    look: lookOf(look),
    layout: layoutOf(layout),
    buttons: buttonStyleOf(buttons),
});

export function bannerForm(choice: BannerChoice): BannerForm {
    const rule = LOOK_RULES[choice.look];
    return {
        barPosition: BAR_POSITION[choice.layout],
        buttons: rule.buttons,
        accent: rule.accent(choice.buttons),
        schemeIsShops: rule.schemeIsShops,
    };
}

/** What picking this look sets besides the look: Corners, to the look's own shape. */
export const lookReset = (look: Look): LookReset => ({ corners: LOOK_RULES[look].corners });

/**
 * Why the accent colour cannot be kept as typed: missing, or of a form the store refuses (`accepts` is the store's
 * own check, as the server describes it). Only a shown accent has an issue; a hidden one is not sent by the step and
 * keeps what the store holds.
 */
export function accentIssue(form: BannerForm, accent: string, accepts: (text: string) => boolean): AccentIssue | null {
    if (form.accent !== 'shown') {
        return null;
    }
    if (accent.trim() === '') {
        return 'required';
    }
    return accepts(accent.trim()) ? null : 'format';
}
