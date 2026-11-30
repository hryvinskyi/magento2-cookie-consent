/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The `preview` section of the plug-in's data: what the banner preview is drawn from.
 *
 * - `host`: the bare specifier the page's import map gives the preview host;
 * - `banner`, `trigger`, `styles`: the addresses of the storefront's banner module, trigger module and stylesheet,
 *   as the admin loads them;
 * - `languages`: per locale of a store view, the markup of the banner's and the trigger's templates as that store
 *   view prints them, and the wording each banner text shows while it is empty (`texts`, by banner option key);
 * - `fallback`: the same in the admin user's language, for a scope whose locale no store view has.
 */
import { at, filledText, keyed, record, text } from '@hryvinskyi/admin-setup-wizard';

export interface PreviewWording {
    /** The markup of both templates. */
    readonly templates: string;
    /** Each banner text's option key to the wording it shows while empty. */
    readonly texts: ReadonlyMap<string, string>;
}

export interface PreviewData {
    readonly host: string;
    readonly banner: string;
    readonly trigger: string;
    readonly styles: string;
    readonly languages: ReadonlyMap<string, PreviewWording>;
    readonly fallback: PreviewWording;
}

const isLocale = (raw: string): raw is string => /^[a-z]{2,3}(_[A-Za-z0-9]+)*$/.test(raw);
const isOptionKey = (raw: string): raw is string => /^[a-z][A-Za-z]*$/.test(raw);

function readWording(value: unknown, path: string): PreviewWording {
    const fields = record(value, path);
    return {
        templates: filledText(fields['templates'], at(path, 'templates')),
        texts: keyed(fields['texts'], at(path, 'texts'), { guard: isOptionKey, expected: 'a banner option key' },
            (item, itemPath) => text(item, itemPath)),
    };
}

export function readPreview(value: unknown, path: string): PreviewData {
    const fields = record(value, path);
    return {
        host: filledText(fields['host'], at(path, 'host')),
        banner: filledText(fields['banner'], at(path, 'banner')),
        trigger: filledText(fields['trigger'], at(path, 'trigger')),
        styles: filledText(fields['styles'], at(path, 'styles')),
        languages: keyed(fields['languages'], at(path, 'languages'), { guard: isLocale, expected: 'a locale' },
            (item, itemPath) => readWording(item, itemPath)),
        fallback: readWording(fields['fallback'], at(path, 'fallback')),
    };
}

/** The wording of a locale's store views; the admin user's for a locale no store view has, or none. */
export const wordingFor = (preview: PreviewData, locale: string | null): PreviewWording =>
    (locale === null ? undefined : preview.languages.get(locale)) ?? preview.fallback;
