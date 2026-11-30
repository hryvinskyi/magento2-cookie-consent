/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent wizard's contract fixture (`Test/_contract/consent-wizard.json`), shared with the server's tests: the
 * plug-in's data, the items' slices, their save bodies and answers, the translate requests and answers, and every
 * phrase the module's wizard contribution sends. Read fresh for each call, so a test may change what it gets.
 */
import { readFileSync } from 'node:fs';

const CONTRACT = new URL('../../../../Test/_contract/consent-wizard.json', import.meta.url);

/** The whole fixture, parsed. */
export function contract(): unknown {
    const value: unknown = JSON.parse(readFileSync(CONTRACT, 'utf8'));
    return value;
}

/** The value at a path of keys in the fixture; throws naming the path when it is not there. */
export function fixture(...path: readonly string[]): unknown {
    return path.reduce((value: unknown, key: string): unknown => {
        if (typeof value !== 'object' || value === null || !(key in value)) {
            throw new Error(`Test/_contract/consent-wizard.json holds nothing at ${path.join('.')}`);
        }
        return Reflect.get(value, key);
    }, contract());
}

/** Every phrase the wizard contribution sends, in source English. */
export function contractPhrases(): Readonly<Record<string, string>> {
    const phrases = fixture('phrases');
    if (typeof phrases !== 'object' || phrases === null) {
        throw new Error('Test/_contract/consent-wizard.json: expected "phrases" to be an object');
    }
    return Object.fromEntries(Object.entries(phrases).filter((entry): entry is [string, string] => typeof entry[1] === 'string'));
}

/** A copy of a fixture value with one field replaced, for a test that needs the fixture slightly changed. */
export function withField(value: unknown, path: readonly (string | number)[], replacement: unknown): unknown {
    const [head, ...rest] = path;
    if (head === undefined) {
        return replacement;
    }
    if (Array.isArray(value)) {
        return value.map((item: unknown, index) => (index === head ? withField(item, rest, replacement) : item));
    }
    if (typeof value === 'object' && value !== null) {
        return { ...value, [head]: withField(Reflect.get(value, head), rest, replacement) };
    }
    throw new Error(`Cannot replace ${path.join('.')} in a value that is not an object`);
}
