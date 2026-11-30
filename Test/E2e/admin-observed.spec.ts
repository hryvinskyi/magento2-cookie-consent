import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { ConsentSettingsPage } from './consent-settings-page';
import { test } from './consent-test';
import { DeclarationPage } from './declaration-page';
import { ObservedPage } from './observed-page';

// A trace would keep the admin's session cookie.
test.use({ trace: 'off' });

const OBSERVATIONS = /\/V1\/cookie-consent\/observations$/;

test('a name a browser reports waits in Observed and is declared from there', {
    tag: ADMIN_TAG,
}, async ({ admin, storefront, page }) => {
    const name = `e2e_observed_${Date.now()}`;
    const settings = new ConsentSettingsPage(admin);
    const observed = new ObservedPage(admin);
    const declaration = new DeclarationPage(admin);

    await settings.open();
    const share = await settings.value('observations', 'sample');
    let declared = false;

    try {
        // Every visit reports while the test runs, so this one visit is sure to.
        await settings.choose('observations', 'sample', '1');

        await storefront.open(`?e2e-observed=${Date.now()}`);
        await page.evaluate(key => window.localStorage.setItem(key, '1'), name);
        const reported = page.waitForRequest(request =>
            OBSERVATIONS.test(new URL(request.url()).pathname) && (request.postData() ?? '').includes(name));
        await storefront.open(`?e2e-observed=${Date.now()}`);
        await reported;
        await page.evaluate(key => window.localStorage.removeItem(key), name);

        await observed.open();
        await expect(observed.entry(name)).toBeVisible();
        await evidence('The reported name waits in Observed', admin.page);

        await observed.declare(name, {
            category: 'Preferences',
            provider: 'e2e',
            purpose: 'Remembers a preference for an end-to-end test.',
            keptFor: '1 day',
        });
        declared = true;

        await expect(admin.page.getByRole('status')).toContainText(`${name} was added to Preferences.`);
        await observed.tab('Added to the declaration').click();
        await expect(observed.listed(name)).toBeVisible();
        await declaration.open();
        await expect(declaration.trackerRow(name)).toContainText('Remembers a preference for an end-to-end test.');
    } finally {
        if (declared) {
            await declaration.open();
            await declaration.removeTracker(name);
        }
        await settings.open();
        await settings.choose('observations', 'sample', share);
    }
});
