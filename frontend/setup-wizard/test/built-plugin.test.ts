/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The built plug-in, run as the page runs it. The build script builds this workspace's output into a temporary
 * directory, beside a copy of the wizard's built shell (`wizard.js`) and SDK; the shell starts on the wizard root the
 * admin page host prints, carrying the consent wizard's page configuration, and loads the plug-in by the bare specifier
 * the configuration names. A resolve hook plays the page's import map for the files the page loads: the UI library's
 * three entry points to the kit's own copies, the kit and the SDK to their built modules, the plug-in to the built
 * file. The page's modules are a graph of their own, apart from the sources this file imports, as on a page.
 *
 * Only the built file shows that the bundle holds no copy of the UI library, the kit or the SDK: a second copy would
 * leave the plug-in's hooks without the shell's provider, and the steps would never draw. Tests of the sources cannot
 * see that, because there every import resolves to the same file.
 */
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { copyFile, mkdtemp, realpath, rm, writeFile } from 'node:fs/promises';
import { registerHooks } from 'node:module';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { after, before, it, mock } from 'node:test';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { waitFor, within } from '@testing-library/preact';
import { pageConfig } from '../src/test/harness.tsx';

const WORKSPACE = fileURLToPath(new URL('..', import.meta.url));
const SPECIFIER = '@hryvinskyi/cookie-consent-setup';
const ROOT_SELECTOR = '[data-role="admin-setup-wizard"]';
const CONFIG_SELECTOR = '[data-role="admin-setup-wizard-config"]';
/** The built SDK and the kit's built module, where the test processes' own resolve hook finds them. */
const SDK_MODULE = fileURLToPath(import.meta.resolve('@hryvinskyi/admin-setup-wizard'));
const KIT_MODULE = fileURLToPath(import.meta.resolve('@hryvinskyi/admin-ui'));

let built = '';
let shell = '';

before(async () => {
    // The real path: module URLs name it, and a temporary directory is often reached through a symbolic link.
    built = await realpath(await mkdtemp(join(tmpdir(), 'cookie-consent-setup-built-')));
    execFileSync(process.execPath, [join(WORKSPACE, 'scripts/build.mjs'), '--out', built], { stdio: 'pipe' });
    // The browser runs every file as an ES module; so does Node, once the directory says so — which the wizard's
    // view directory does not, so its shell and SDK run from copies here.
    await writeFile(join(built, 'package.json'), '{"type":"module"}');
    const wizardFiles = dirname(await realpath(SDK_MODULE));
    await copyFile(join(wizardFiles, 'wizard.js'), join(built, 'wizard.js'));
    await copyFile(join(wizardFiles, 'sdk.js'), join(built, 'sdk.js'));
    shell = pathToFileURL(join(built, 'wizard.js')).href;

    const kit = await realpath(KIT_MODULE);
    const kitFiles = dirname(kit);
    const importMap: Readonly<Record<string, string>> = {
        preact: pathToFileURL(join(kitFiles, 'vendor/preact.js')).href,
        'preact/hooks': pathToFileURL(join(kitFiles, 'vendor/preact-hooks.js')).href,
        'preact/jsx-runtime': pathToFileURL(join(kitFiles, 'vendor/preact-jsx-runtime.js')).href,
        // A module of its own: the sources this file imports have loaded the kit already, with the workspace's UI
        // library; the page's kit runs on the UI library the page host maps.
        '@hryvinskyi/admin-ui': `${pathToFileURL(kit).href}?page`,
        '@hryvinskyi/admin-setup-wizard': pathToFileURL(join(built, 'sdk.js')).href,
        [SPECIFIER]: pathToFileURL(join(built, 'consent.js')).href,
    };
    /** The files the page loads: what this test built and copied, and the kit's. */
    const pageFiles = [built, kitFiles].map((directory) => `${pathToFileURL(directory).href}/`);
    registerHooks({
        resolve: (specifier, context, nextResolve) => {
            const url = importMap[specifier];
            const parent = context.parentURL ?? '';
            return url !== undefined && pageFiles.some((files) => parent.startsWith(files))
                ? { url, shortCircuit: true, format: 'module' }
                : nextResolve(specifier, context);
        },
    });
});

after(async () => {
    await rm(built, { recursive: true, force: true });
});

/**
 * The wizard root the admin page host prints (the wizard's shared page fixture), parsed inert, with the consent
 * wizard's page configuration in place of the fixture wizard's; the kit part of the island's document stays as printed.
 */
function placeConsentWizard(): HTMLElement {
    // The SDK is built into the wizard module's view/adminhtml/web/js/wizard/.
    const page = fileURLToPath(new URL('../../../../../Test/_contract/wizard-page.html', pathToFileURL(SDK_MODULE)));
    const printed = document.createElement('template');
    printed.innerHTML = readFileSync(page, 'utf8');
    const root = printed.content.querySelector(ROOT_SELECTOR);
    const script = root?.querySelector(CONFIG_SELECTOR);
    if (!(root instanceof HTMLElement) || script === null || script === undefined) {
        throw new Error(`${page} holds no wizard root with its document`);
    }
    const island: unknown = JSON.parse(script.textContent);
    const kit: unknown = typeof island === 'object' && island !== null ? Reflect.get(island, 'kit') : undefined;
    script.textContent = JSON.stringify({ kit, page: pageConfig() });
    const placed = document.importNode(root, true);
    document.body.append(placed);
    return placed;
}

it('the built shell loads the built plug-in, which places its eight steps in order before the review and draws the first', async () => {
    const errors = mock.method(console, 'error', () => undefined);
    const warnings = mock.method(console, 'warn', () => undefined);
    const root = placeConsentWizard();

    await import(shell);

    await waitFor(() => assert.ok(within(root).getByRole('radiogroup', { name: 'Scope to configure' })));
    assert.equal(within(root).getByRole('heading', { level: 2 }).textContent, 'Scope');
    const titles = [...root.querySelectorAll('.admin-setup-wizard-step__title')].map((title) => title.textContent);
    assert.deepEqual(
        titles.slice(0, 8),
        ['Scope', 'Rules', 'Categories', 'Trackers', 'Blocking', 'Banner', 'Texts', 'Check'],
        'the plug-in\'s steps, before the closing ones',
    );
    assert.equal(titles.length, 9, 'the review closes the wizard');
    assert.equal(
        within(root).getAllByText('Banner off').length,
        5,
        'the header badge, and the badges of the default and the website cards and of the two store view rows',
    );
    assert.ok(within(root).getByRole('radio', { name: 'Deutsch' }), 'the store views of the printed scope tree');

    assert.deepEqual(errors.mock.calls.map((call) => call.arguments.map(String).join(' ')), []);
    assert.deepEqual(warnings.mock.calls.map((call) => call.arguments.map(String).join(' ')), []);
});
