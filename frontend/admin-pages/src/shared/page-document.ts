/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The page's part of a consent admin island's document, as the server prints it:
 * `{"phrases": {key: text}, "urls": {name: address}, "timezone": "Europe/Berlin", "formKey": "…", "data": {…}}`.
 *
 * Every field is read, nothing is cast: a page names the endpoints it needs and the reader of its data, and the first
 * wrong field throws a `ContractError` naming its path, so a half-read document never reaches the screen (the island
 * start shows the page's failure line instead). Addresses come built from the server, secret key included; a page
 * never assembles one.
 */
import { at, branded, ContractError, filledText, keyed, record, text } from '@hryvinskyi/admin-ui';
import { isTimeZone } from './format.ts';

export interface PageDocument<U extends string, D> {
    /** The page's own phrases, translated, by key. */
    readonly phrases: ReadonlyMap<string, string>;
    /** The address of one of the page's endpoints. */
    readonly url: (name: U) => string;
    /** The time zone dates are shown in (an IANA name). */
    readonly timeZone: string;
    /** The admin form key every write carries. */
    readonly formKey: string;
    readonly data: D;
}

export interface PageDocumentSpec<U extends string, D> {
    /** The endpoints the page calls; each must be in the document. */
    readonly urls: readonly U[];
    readonly data: (value: unknown, path: string) => D;
}

const anyKey = { guard: (raw: string): raw is string => raw !== '', expected: 'a non-empty key' } as const;

/** Reads the page's part of the document; the first wrong field throws a `ContractError`. */
export function parsePageDocument<U extends string, D>(value: unknown, spec: PageDocumentSpec<U, D>): PageDocument<U, D> {
    const fields = record(value, '$');
    const phrases = keyed(fields['phrases'], at('$', 'phrases'), anyKey, text);
    const urls = keyed(fields['urls'], at('$', 'urls'), anyKey, filledText);
    for (const name of spec.urls) {
        if (!urls.has(name)) {
            throw new ContractError(at(at('$', 'urls'), name), 'an address');
        }
    }
    const timeZone = branded(isTimeZone, fields['timezone'], at('$', 'timezone'), 'a time zone name');
    const formKey = text(fields['formKey'], at('$', 'formKey'));
    const data = spec.data(fields['data'], at('$', 'data'));

    return Object.freeze({
        phrases,
        url: (name: U): string => urls.get(name) ?? '',
        timeZone,
        formKey,
        data,
    });
}
