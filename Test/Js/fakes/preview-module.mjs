/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A UI module that only notes how it is mounted and what its handle is asked. Imported under a query of its own for
 * each role (`?banner`, `?trigger`), each address is a module of its own, with its own notes, as the preview host
 * imports it and the test then reads it.
 */

/**
 * @typedef {object} MountNote
 * @property {unknown} context what the module's default export was called with
 * @property {unknown[]} updates the options each later `update` was called with
 */

/** @type {MountNote[]} */
export const mounts = [];

/**
 * @param {unknown} context
 * @returns {{update: (options: unknown) => void}}
 */
export default function mount(context) {
    /** @type {MountNote} */
    const note = { context: context, updates: [] };
    mounts.push(note);

    return {
        update: function (options) {
            note.updates.push(options);
        }
    };
}
