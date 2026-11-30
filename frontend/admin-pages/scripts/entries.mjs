/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * What the build produces from this workspace: one ES module per consent admin page, `<page>.js`, the entry the
 * page's island names (`Hryvinskyi_CookieConsent::js/admin-pages/<page>.js`). A page is added by adding its entry to
 * PAGES.
 *
 * Every specifier the page host's import map resolves stays out of the bundles: the UI library's three entry points
 * and the admin UI kit. The sources of both are refused: an output that would carry either fails the build, naming
 * it, since the page would then hold two copies with state no one shares.
 *
 * The workspace's own shared modules (`src/shared/`) are the one exception to "no source in two outputs": they are
 * bundled into each page's file, by design, so they are listed in `bundledIntoEach`. One page is open at a time and
 * loads only its own file, so no state is split between copies. Any other source in two outputs — one page's module
 * imported by another — still fails the build.
 */
import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { KIT, packageRoot } from './packages.mjs';

/** The UI library's three entry points. */
export const UI_LIBRARY = ['preact', 'preact/hooks', 'preact/jsx-runtime'];

/** Every specifier the page's import map resolves for an island. */
export const SHARED = [...UI_LIBRARY, '@hryvinskyi/admin-ui'];

/** Each page's output file and its entry module. */
export const PAGES = Object.freeze([
    { file: 'overview.js', entry: 'src/overview/main.tsx' },
    { file: 'declaration.js', entry: 'src/declaration/main.tsx' },
    { file: 'records.js', entry: 'src/records/main.tsx' },
    { file: 'rules.js', entry: 'src/rules/main.tsx' },
    { file: 'observed.js', entry: 'src/observed/main.tsx' },
]);

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');

export default {
    root,
    tsconfig: 'tsconfig.json',
    shared: SHARED.map((specifier) => ({ specifier })),
    refused: [
        {
            label: 'the UI library',
            directory: dirname(createRequire(resolve(root, 'package.json')).resolve('preact/package.json')),
        },
        { label: 'the admin UI kit', directory: packageRoot(KIT) },
    ],
    bundledIntoEach: ['src/shared'],
    outputs: PAGES.map((page) => ({ ...page, external: SHARED })),
};
