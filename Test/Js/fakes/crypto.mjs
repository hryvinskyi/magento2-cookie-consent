/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/**
 * The platform's randomness, made predictable: `randomUUID` answers the given text when one is given and is
 * missing otherwise; `getRandomValues` fills an array with the given bytes
 *
 * @param {{uuid?: string, bytes?: readonly number[]}} options
 * @returns {RandomSource & {filled: number}}
 */
export function fixedCrypto(options) {
    const state = { filled: 0 };
    const bytes = options.bytes ?? [];

    /** @type {RandomSource & {filled: number}} */
    const source = {
        get filled() {
            return state.filled;
        },
        getRandomValues: function (array) {
            state.filled++;
            array.forEach(function (_, index) {
                array[index] = bytes[index % bytes.length] ?? 0;
            });

            return array;
        }
    };
    const uuid = options.uuid;
    if (uuid !== undefined) {
        return Object.assign(source, {
            randomUUID: function () {
                return uuid;
            }
        });
    }

    return source;
}
