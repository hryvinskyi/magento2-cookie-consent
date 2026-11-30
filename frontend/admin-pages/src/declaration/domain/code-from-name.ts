/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The code a new category will get from its name, shown while the name is typed. The server derives the code it
 * stores the same way and is the one that decides: the page only shows what to expect.
 *
 * Lower-case ASCII with accents folded and the letters without an accent spelled out (ß → ss, æ → ae, ø → o), every
 * run of anything else one underscore, none at either end; `category_` before a code that would start with a digit,
 * `category` for a name of nothing but symbols; at most 32 characters; `_2`, `_3`… when the code is taken.
 */

export const MAX_CODE_LENGTH = 32;
export const FALLBACK_CODE = 'category';

/** Letters that decomposition leaves as they are, spelled in ASCII. */
const SPELLED: Readonly<Record<string, string>> = Object.freeze({
    ß: 'ss', ẞ: 'ss', æ: 'ae', Æ: 'ae', œ: 'oe', Œ: 'oe', ø: 'o', Ø: 'o', đ: 'd', Đ: 'd', ð: 'd', Ð: 'd',
    ł: 'l', Ł: 'l', þ: 'th', Þ: 'th', ı: 'i', ħ: 'h', Ħ: 'h', ŧ: 't', Ŧ: 't', ĸ: 'k', ŀ: 'l', Ŀ: 'l',
});

const spell = (text: string): string => Array.from(text, (letter) => SPELLED[letter] ?? letter).join('');

const cut = (code: string, length: number): string => code.slice(0, length).replace(/_+$/, '');

function base(name: string): string {
    const folded = spell(spell(name).normalize('NFKD').replace(/\p{M}+/gu, ''))
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '');
    if (folded === '') {
        return FALLBACK_CODE;
    }
    return cut(/^[0-9]/.test(folded) ? `${FALLBACK_CODE}_${folded}` : folded, MAX_CODE_LENGTH);
}

/** The code for a category of this name that none of the taken codes is. */
export function codeFromName(name: string, taken: readonly string[]): string {
    const root = base(name);
    const inUse = new Set(taken);
    let code = root;
    for (let suffix = 2; inUse.has(code); suffix += 1) {
        const tail = `_${suffix}`;
        code = cut(root, MAX_CODE_LENGTH - tail.length) + tail;
    }
    return code;
}
