/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What the banner preview draws at the scope being edited: the banner options from the values the Banner and Texts
 * settings have there — drafted, inherited or built in, as the SDK reads them — and the templates and empty-text
 * wording of the scope's language. A chosen privacy page links to the admin's own address in the preview, which
 * never follows it.
 *
 * The options keep their identity while no value changes, so the preview is told only of real edits.
 */
import { useMemo } from 'preact/hooks';
import { textOf, useScope, useSetting, type SettingKey } from '@hryvinskyi/admin-setup-wizard';
import { wordingFor, type PreviewWording } from '../../data/preview-data.ts';
import { previewOptions, type PreviewOptions } from '../../domain/preview-options.ts';
import {
    BANNER_ACCENT,
    BANNER_BACKGROUND,
    BANNER_BUTTON_TEXT,
    BANNER_BUTTONS,
    BANNER_CORNER,
    BANNER_CORNERS,
    BANNER_LAYOUT,
    BANNER_LOOK,
    BANNER_POSITION,
    BANNER_SCHEME,
    BANNER_TEXT,
    BANNER_TRIGGER,
} from '../banner/banner-settings.ts';
import {
    PRIVACY_PAGE,
    TEXT_ACCEPT,
    TEXT_CHOOSE,
    TEXT_LINK,
    TEXT_MESSAGE,
    TEXT_REJECT,
    TEXT_TITLE,
} from '../texts/texts-settings.ts';
import type { ConsentPlugin } from './plugin.ts';

export interface PreviewContent {
    readonly options: PreviewOptions;
    /** The scope's templates and empty-text wording; null when the data carries no preview. */
    readonly wording: PreviewWording | null;
}

const NO_DEFAULTS: ReadonlyMap<string, string> = new Map();

/** The effective value of a setting at the scope, as text. */
const useText = (key: SettingKey): string => textOf(useSetting(key).value);

/** Where a chosen privacy page links in the preview: the admin's own address, never followed. */
const privacyAddress = (): string => new URL('/', document.baseURI).href;

export function usePreviewOptions(plugin: ConsentPlugin): PreviewContent {
    const { scope } = useScope();
    const preview = plugin.data.preview;
    const locale = plugin.data.locales.get(scope.id)?.locale ?? null;
    const wording = preview === null ? null : wordingFor(preview, locale);
    const values = [
        useText(BANNER_LOOK),
        useText(BANNER_LAYOUT),
        useText(BANNER_POSITION),
        useText(BANNER_CORNER),
        useText(BANNER_SCHEME),
        useText(BANNER_CORNERS),
        useText(BANNER_BUTTONS),
        useText(BANNER_ACCENT),
        useText(BANNER_TRIGGER),
        useText(BANNER_BACKGROUND),
        useText(BANNER_TEXT),
        useText(BANNER_BUTTON_TEXT),
        useText(TEXT_TITLE),
        useText(TEXT_MESSAGE),
        useText(TEXT_ACCEPT),
        useText(TEXT_REJECT),
        useText(TEXT_CHOOSE),
        useText(TEXT_LINK),
        useText(PRIVACY_PAGE),
    ] as const;
    const defaults = wording?.texts ?? NO_DEFAULTS;
    const options = useMemo(() => {
        const [look, layout, barPosition, corner, scheme, corners, buttons, accent, trigger, background, text, buttonText,
            title, message, accept, reject, choose, link, privacyPage] = values;
        return previewOptions(
            { look, layout, barPosition, corner, scheme, corners, buttons, accent, trigger, background, text, buttonText },
            { title, message, accept, reject, choose, link, privacyPage },
            defaults,
            privacyAddress(),
        );
        // The values are compared one by one, so the options change only with one of them.
    }, [defaults, ...values]);
    return { options, wording };
}
