import { adminRouteOf, ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { ConsentSettingsPage } from './consent-settings-page';
import { test } from './consent-test';
import { ScratchStoreViews } from './scratch-store-view';
import { SetupWizardPage } from './setup-wizard-page';
import { StoreLocale } from './store-locale';

// A trace would keep the admin's session cookie; the admin makes each test's store view and removes it again.
test.use({ trace: 'off' });

/** The website the scratch store views are made in, and the store view the website shows by default. */
const MAIN_WEBSITE = 'Main Website';
const SIBLING_VIEW = 'English';

/*
 * Each test makes a store view of its own. The platform rebuilds its cached store list while a new store view is
 * still being saved, so two store views made at once can leave one of them missing from that list; these tests run
 * one after the other in one worker.
 */
test.describe('a store view of its own', () => {
    test.describe.configure({ mode: 'default' });

    test('the setup wizard configures a store view from Scope to Review, checks it in test mode and saves it', {
        tag: ADMIN_TAG,
    }, async ({ admin, madeRecords }) => {
        test.setTimeout(360_000);
        const page = admin.page;
        const stamp = Date.now();
        const views = new ScratchStoreViews(admin);
        const settings = new ConsentSettingsPage(admin);
        const wizard = new SetupWizardPage(admin);

        await settings.open();
        const testMode = await settings.value('general', 'test_mode');
        const enabled = await settings.value('general', 'enabled');
        const view = await views.create({ name: `e2e wizard ${stamp}`, code: `e2e_wizard_${stamp}` });
        let storeId: number | null = null;

        try {
            try {
                await settings.open();
                await settings.choose('general', 'test_mode', '0');
                // The banner is on for every store view, so keeping it off for one is a change of that one alone.
                await settings.choose('general', 'enabled', '1');

                // Test Mode is a default-scope setting: the Check step of a store view links to it there, group open.
                await wizard.open();
                storeId = Number((await wizard.scopeId(view.name)).replace(/^store:/, ''));
                await wizard.chooseScope(view.name);
                for (const step of ['Rules', 'Categories', 'Trackers', 'Blocking', 'Banner', 'Texts']) {
                    await wizard.continueTo(step);
                }
                const offCheck = await wizard.continueTo('Check');
                const advanced = offCheck.getByRole('link', { name: 'Open Advanced settings' });
                await expect(advanced.first()).toBeVisible();
                for (const href of await advanced.evaluateAll(links => links.map(link => link.getAttribute('href')))) {
                    expect(adminRouteOf(href ?? '', admin.baseUrl), 'the configuration page')
                        .toMatch(/^admin\/system_config\/edit(\/|$)/);
                    expect(href, 'the module\'s section').toContain('/section/hryvinskyi_cookie_consent/');
                    expect(href, 'the default scope').not.toMatch(/\/(store|website)\/\d+\//);
                    expect(new URL(href ?? '', admin.baseUrl).hash, 'the group Test Mode sits in, opened')
                        .toBe('#hryvinskyi_cookie_consent_general-link');
                }
                await admin.follow(advanced.first());
                await admin.settled();
                expect(admin.route()).toMatch(/^admin\/system_config\/edit(\/|$)/);
                await expect(page.locator('#hryvinskyi_cookie_consent_general_test_mode')).toBeVisible();
                await evidence('Open Advanced settings from the Check step: Test Mode at the default scope', page);
                await settings.choose('general', 'test_mode', '1');

                await wizard.open();
                await wizard.chooseScope(view.name);

                const rules = await wizard.continueTo('Rules');
                await expect(rules.getByRole('radiogroup', { name: 'How visitors are asked' })).toBeVisible();

                const categories = await wizard.continueTo('Categories');
                await expect(categories.getByText('Necessary', { exact: false }).first()).toBeVisible();

                const trackers = await wizard.continueTo('Trackers');
                await expect(trackers.getByRole('table', { name: 'Trackers' })).toBeVisible();

                const blocking = await wizard.continueTo('Blocking');
                await expect(blocking.getByRole('heading', { name: 'Blocking rules' })).toBeVisible();

                const banner = await wizard.continueTo('Banner');
                const preview = banner.locator('iframe').first().contentFrame();
                await expect(preview.locator('[data-cc-layer="banner"] [data-cc-panel]')).toBeVisible();
                await expect(banner.getByText('Inherited from Default Config')).toBeVisible();
                await banner.getByRole('button', { name: 'Override here' }).click();
                await banner.getByRole('radiogroup', { name: 'Layout' }).getByRole('radio', { name: /^Bar / }).check();
                await expect(preview.locator('[data-cc-layer="banner"]')).toHaveAttribute('data-cc-layout', 'bar');
                await evidence('The banner preview in the wizard, as a bar', banner);

                const texts = await wizard.continueTo('Texts');
                await texts.getByRole('button', { name: 'Override here' }).click();
                await texts.getByRole('textbox', { name: 'Title' }).fill(`e2e title ${stamp}`);

                const check = await wizard.continueTo('Check');
                await expect(check.getByText(`Checks the store view ${view.name}.`)).toBeVisible();
                const run = check.getByRole('button', { name: 'Run the check' });
                await expect(run).toBeEnabled();

                // The check visits the storefront in a test window of its own and decides there; each decision is recorded.
                const testWindow = page.context().waitForEvent('page');
                await run.click();
                const visit = await testWindow;
                visit.on('response', response => {
                    if (/\/V1\/cookie-consent\/decisions$/.test(new URL(response.url()).pathname)) {
                        void response.json().then((answer: unknown) => {
                            const id: unknown = typeof answer === 'object' && answer !== null
                                ? Reflect.get(answer, 'consent_id')
                                : null;
                            if (typeof id === 'string') {
                                madeRecords.add(id);
                            }
                        }, () => undefined);
                    }
                });
                // The store view shares its website's address, so every page of the test window names it.
                const servedViews = new Set<string>();
                visit.on('framenavigated', frame => {
                    const url = new URL(frame.url());
                    if (frame === visit.mainFrame() && url.protocol.startsWith('http')) {
                        servedViews.add(url.searchParams.get('___store') ?? '');
                    }
                });
                await visit.waitForURL(url => url.searchParams.get('___store') === view.code);

                const result = check.getByText(/^Finished .* · \d+ passed, \d+ failed$/);
                await expect(result).toBeVisible({ timeout: 120_000 });
                await expect(check.getByText(/(Passed|Failed)$/)).toHaveCount(6);
                await evidence('The storefront check\'s result in the wizard', check);
                expect([...servedViews], 'every page the test window opened names the store view').toEqual([view.code]);
                // The record the check made is the store view's own, so the visit was that store view's storefront.
                await expect(check.getByText(new RegExp(`and store view ${view.name}\\.`))).toBeVisible();

                // The banner is switched per store view: the store view's choice is its own, and no other scope's.
                const review = await wizard.continueTo('Review and save');
                await expect(review.getByRole('table', { name: 'Changes' })).toContainText('Bar');
                await expect(review.getByText(`For ${view.name}.`, { exact: true })).toBeVisible();
                await review.getByRole('radiogroup', { name: 'Switch on' }).getByRole('radio', { name: /^Keep the banner off/ })
                    .check();
                await expect(review.getByRole('table', { name: 'Changes' })).toContainText('Shown to visitors');
                await page.getByRole('button', { name: 'Save all' }).click();

                const savedOff = review.getByRole('status').filter({ has: page.getByRole('heading', { name: /^Saved\./ }) });
                await expect(savedOff.getByRole('heading', { level: 3 })).toHaveText('Saved. The banner stays off.');
                await expect(savedOff.getByRole('term').last()).toHaveText('Applies to');
                await expect(savedOff.getByRole('definition').last()).toHaveText(view.name);
                await expect(wizard.saveState()).toHaveText('All changes saved');
                await evidence('Saved with the banner kept off for the store view alone', savedOff);

                // The store view reads off; its website and its sibling store view keep showing the banner.
                await wizard.open();
                await expect(wizard.bannerOn(view.name)).toHaveText('Banner off');
                await expect(wizard.bannerOn(MAIN_WEBSITE)).toHaveText('Banner on');
                await expect(wizard.bannerOn(SIBLING_VIEW)).toHaveText('Banner on');
                await evidence('The Scope step: the store view off, its website and sibling on', wizard.step('Scope'));

                await settings.open();
                expect(await settings.value('general', 'enabled'), 'the default scope keeps its switch').toBe('1');

                // Switching on is a change of its own: the wizard opened again offers it on its last step.
                await wizard.open();
                await wizard.chooseScope(view.name);
                await page.getByRole('navigation', { name: 'Setup steps' })
                    .getByRole('button', { name: /^Review and save/ }).click();
                const switchOn = wizard.step('Review and save');
                await switchOn.getByRole('radiogroup', { name: 'Switch on' })
                    .getByRole('radio', { name: /^Show the banner to visitors/ }).check();
                await expect(switchOn.getByRole('table', { name: 'Changes' })).toContainText('Shown to visitors');
                await page.getByRole('button', { name: 'Save and switch on' }).click();
                const savedOn = switchOn.getByRole('status').filter({ has: page.getByRole('heading', { name: /^Saved\./ }) });
                await expect(savedOn.getByRole('definition').last()).toHaveText(view.name);
                await expect(savedOn.getByRole('definition').nth(-2)).toHaveText('Shown to visitors');
                await evidence('Saved, with the banner switched on', savedOn);

                const links: Record<string, string> = {
                    'Open Declaration': 'cookieconsent/declaration/index',
                    'Open Observed': 'cookieconsent/observed/index',
                    'Open Overview': 'cookieconsent/overview/index',
                };
                for (const [name, route] of Object.entries(links)) {
                    const href = await switchOn.getByRole('link', { name }).getAttribute('href');
                    expect(adminRouteOf(href ?? '', admin.baseUrl), `${name} leads to its page`).toBe(route);
                }
                await admin.follow(switchOn.getByRole('link', { name: 'Open Overview' }));
                await admin.settled();
                expect(admin.route()).toBe('cookieconsent/overview/index');
                await expect(page.getByRole('region', { name: 'Status' })).toBeVisible();
            } finally {
                await settings.open();
                if (storeId !== null) {
                    await settings.inheritAt('general', 'enabled', 'store', storeId);
                    await settings.open();
                }
                if ((await settings.value('general', 'enabled')) !== enabled) {
                    await settings.choose('general', 'enabled', enabled);
                }
                await settings.choose('general', 'test_mode', testMode);
            }
        } finally {
            await views.remove(view);
        }
    });

    test('a store view in German shows the banner and the cookie settings in German', {
        tag: ADMIN_TAG,
    }, async ({ admin, storefront, consentUi }) => {
        test.setTimeout(240_000);
        const stamp = Date.now();
        const views = new ScratchStoreViews(admin);
        const view = await views.create({ name: `e2e Deutsch ${stamp}`, code: `e2e_de_${stamp}` });

        try {
            await new StoreLocale(admin).set(view.name, 'de_DE');

            await storefront.open(`?___store=${view.code}`);
            await expect(consentUi.banner.getByRole('heading', { level: 2 })).toHaveText('Wir verwenden Cookies');
            await expect(consentUi.bannerButton('Alle akzeptieren')).toBeVisible();
            await expect(consentUi.bannerButton('Alle ablehnen')).toBeVisible();
            await expect(consentUi.bannerButton('Auswahl treffen')).toBeVisible();
            await evidence('The banner in the German store view', consentUi.banner);

            await consentUi.bannerButton('Auswahl treffen').click();
            await expect(consentUi.preferences.getByRole('heading', { level: 2 })).toHaveText('Cookie-Einstellungen');
            await expect(consentUi.dialogButton('Meine Auswahl speichern')).toBeVisible();
        } finally {
            await views.remove(view);
        }
    });
});
