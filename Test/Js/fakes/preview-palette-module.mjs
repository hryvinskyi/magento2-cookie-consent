/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A UI module with an `ownPalette` export whose answer the test decides through the options alone: imported under a
 * query of its own (`?banner-a`), it answers whatever the options it is handed hold under that query's text, and
 * throws for the value `'throw'`, as a theme's module that breaks would. Its mount draws nothing and takes updates.
 */

const KEY = new URL(import.meta.url).search.slice(1);

/**
 * @returns {{update: () => void}}
 */
export default function mount() {
    return {
        update: function () {}
    };
}

/**
 * @param {unknown} options
 * @returns {unknown}
 */
export function ownPalette(options) {
    /** @type {unknown} */
    const answer = typeof options === 'object' && options !== null ? Reflect.get(options, KEY) : undefined;
    if (answer === 'throw') {
        throw new Error('This palette cannot be worked out');
    }

    return answer;
}
