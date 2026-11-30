/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The code of a new category, derived from the name the merchant types: lower-case ASCII letters, digits and
 * underscores, starting with a letter, at most 32 characters, and different from every code already taken (a number
 * is added while it is taken). Letters with accents lose them (`Präferenzen` → `praferenzen`); anything else becomes
 * an underscore. A name with no ASCII letter at all has no code.
 *
 * The code is shown under the name and fixed once saved; the server checks it again against the grammar it sends,
 * which `accepts` mirrors.
 */
import { failure, success, type Result } from './result.ts';

export const CODE_MAX_LENGTH = 32;

export type CodeRefusal = 'no_letter' | 'invalid';

/** Lower-case ASCII words joined by underscores, starting at the first letter. */
function slug(name: string): string {
    return name
        .normalize('NFKD')
        .replace(/\p{M}/gu, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^[^a-z]+/, '')
        .replace(/_+$/, '');
}

const fit = (base: string, length: number): string => base.slice(0, length).replace(/_+$/, '');

/**
 * @param taken the codes of every other category
 * @param accepts the grammar the server checks a code against
 */
export function deriveCategoryCode(
    name: string,
    taken: ReadonlySet<string>,
    accepts: (code: string) => boolean,
): Result<string, CodeRefusal> {
    const base = slug(name);
    if (base === '') {
        return failure('no_letter');
    }
    let code = fit(base, CODE_MAX_LENGTH);
    for (let number = 2; taken.has(code); number += 1) {
        const suffix = `_${number}`;
        code = `${fit(base, CODE_MAX_LENGTH - suffix.length)}${suffix}`;
    }
    return accepts(code) ? success(code) : failure('invalid');
}
