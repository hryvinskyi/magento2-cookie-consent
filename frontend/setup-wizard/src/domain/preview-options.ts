/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The options the storefront's banner module is drawn with in a preview, from the values the settings have at the
 * scope being edited.
 *
 * The keys are the storefront's banner options. The choices go in as stored: the banner module reads a value it does
 * not know as its default, as it does on the storefront. The accent goes in trimmed and in lower case. A text goes
 * in trimmed, or, while it is empty, as the built-in wording the store shows for an empty text in that language;
 * the texts the step does not edit (the renewal, the signal notice, the saved message) are always the built-in
 * wording. The link goes to the address given only when a privacy page is chosen; without one the banner shows no
 * link, as on the storefront.
 */

/** The banner options, as the storefront's banner module takes them. */
export type PreviewOptions = Readonly<Record<string, string | number | boolean>>;

export interface BannerValues {
    readonly look: string;
    readonly layout: string;
    readonly barPosition: string;
    readonly corner: string;
    readonly scheme: string;
    readonly corners: string;
    readonly buttons: string;
    readonly accent: string;
    readonly trigger: string;
}

export interface TextValues {
    readonly title: string;
    readonly message: string;
    readonly accept: string;
    readonly reject: string;
    readonly choose: string;
    readonly link: string;
    /** The privacy page chosen; empty for none. */
    readonly privacyPage: string;
}

/** The option key each text the step edits fills. */
const TEXT_OPTIONS = {
    title: 'textTitle',
    message: 'textMessage',
    accept: 'textAccept',
    reject: 'textReject',
    choose: 'textChoose',
    link: 'textLink',
} as const satisfies { readonly [K in Exclude<keyof TextValues, 'privacyPage'>]: string };

const TEXT_FIELDS: readonly (keyof typeof TEXT_OPTIONS)[] = ['title', 'message', 'accept', 'reject', 'choose', 'link'];

/**
 * @param defaults each text's option key to the wording an empty text shows
 * @param privacyAddress where the link points in the preview when a privacy page is chosen
 */
export function previewOptions(
    banner: BannerValues,
    texts: TextValues,
    defaults: ReadonlyMap<string, string>,
    privacyAddress: string,
): PreviewOptions {
    const options: Record<string, string | number | boolean> = Object.fromEntries(defaults);
    TEXT_FIELDS.forEach((field) => {
        const key = TEXT_OPTIONS[field];
        const typed = texts[field].trim();
        options[key] = typed !== '' ? typed : defaults.get(key) ?? '';
    });
    return Object.freeze({
        ...options,
        look: banner.look,
        layout: banner.layout,
        barPosition: banner.barPosition,
        corner: banner.corner,
        scheme: banner.scheme,
        corners: banner.corners,
        buttons: banner.buttons,
        accent: banner.accent.trim().toLowerCase(),
        trigger: banner.trigger,
        privacyUrl: texts.privacyPage.trim() === '' ? '' : privacyAddress,
    });
}
