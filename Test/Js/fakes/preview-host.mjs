/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A banner preview host that only notes what the configuration page asks of it: the params it is created with, the
 * options of every `update` and every `show`. Its `issues()` answers its note's `issues`, which a test changes at
 * will; a preview starts with what `firstIssues` holds when it is created.
 */

/**
 * @typedef {object} HostNote
 * @property {Record<string, unknown>} params
 * @property {unknown[]} updates
 * @property {unknown[]} shows
 * @property {unknown[]} issues
 */

/** @type {HostNote[]} */
export const created = [];

/** @type {unknown[]} */
export const firstIssues = [];

/**
 * @param {Record<string, unknown>} params
 * @returns {Promise<{update: (options: unknown) => void, show: (choice: unknown) => Promise<void>, destroy: () => void,
 *     issues: () => unknown[]}>}
 */
export async function createBannerPreview(params) {
    /** @type {HostNote} */
    const note = { params: params, updates: [], shows: [], issues: [...firstIssues] };
    created.push(note);

    return {
        update: function (options) {
            note.updates.push(options);
        },
        show: async function (choice) {
            note.shows.push(choice);
        },
        destroy: function () {},
        issues: function () {
            return note.issues;
        }
    };
}
