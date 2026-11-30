/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent id a person types to find a record: checked before anything is asked of the server, so an incomplete
 * id is explained under the field at once. The server checks it again; this check only spares the round trip.
 *
 * Spaces around it are dropped and upper case is lowered, since an id is often read aloud or copied from a document.
 * It must then be a UUID v4: 36 characters, the hyphens where the format puts them, version 4.
 */
import type { ConsentId } from './model.ts';

const UUID_V4 = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/;

/** Nothing typed, or not a complete consent id. */
export type ConsentIdProblem = 'empty' | 'format';

export type ConsentIdInput = { readonly ok: true; readonly id: ConsentId } | { readonly ok: false; readonly problem: ConsentIdProblem };

/** Whether a string is a lower-case UUID v4. */
export const isConsentId = (raw: string): raw is ConsentId => UUID_V4.test(raw);

export function readConsentId(typed: string): ConsentIdInput {
    const id = typed.trim().toLowerCase();
    if (id === '') {
        return { ok: false, problem: 'empty' };
    }
    return isConsentId(id) ? { ok: true, id } : { ok: false, problem: 'format' };
}

/** An id as a narrow table shows it: its first eight and last four characters. */
export const shortId = (id: ConsentId): string => `${id.slice(0, 8)}…${id.slice(-4)}`;
