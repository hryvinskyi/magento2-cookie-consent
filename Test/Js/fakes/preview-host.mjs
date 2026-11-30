/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A banner preview host that only notes what the configuration page asks of it: the params it is created with, the
 * options of every `update` and every `show`.
 */

/**
 * @typedef {object} HostNote
 * @property {Record<string, unknown>} params
 * @property {unknown[]} updates
 * @property {unknown[]} shows
 */

/** @type {HostNote[]} */
export const created = [];

/**
 * @param {Record<string, unknown>} params
 * @returns {Promise<{update: (options: unknown) => void, show: (choice: unknown) => Promise<void>, destroy: () => void}>}
 */
export async function createBannerPreview(params) {
    /** @type {HostNote} */
    const note = { params: params, updates: [], shows: [] };
    created.push(note);

    return {
        update: function (options) {
            note.updates.push(options);
        },
        show: async function (choice) {
            note.shows.push(choice);
        },
        destroy: function () {}
    };
}
