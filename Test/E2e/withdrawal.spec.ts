import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import type { Page } from '@hryvinskyi/magento2-e2e';
import { CmsPages } from './cms-pages';
import { test } from './consent-test';

// A trace would keep the admin's session cookie; the admin makes the test's page and removes its records.
test.use({ trace: 'off' });

/** Names the store declares in its Preferences category, which the storefront's own scripts keep in local storage. */
const PREFERENCE_STORAGE = ['product_data_storage', 'recently_viewed_product', 'recently_compared_product'];

/**
 * Watches, from a second tab of the shop that runs no script of its own (a stylesheet of the consent banner), the
 * local storage names another tab removes: the browser tells every other tab of the origin about each removal, so a
 * removal that a reload follows at once is still seen.
 */
async function watchRemovals(page: Page): Promise<Page> {
    const stylesheet = await page.evaluate(() => {
        const text = document.getElementById('hryvinskyi-cookie-consent-config')?.textContent ?? 'null';
        const settings: unknown = JSON.parse(text);
        const ui: unknown = typeof settings === 'object' && settings !== null ? Reflect.get(settings, 'ui') : null;
        const styles: unknown = typeof ui === 'object' && ui !== null ? Reflect.get(ui, 'styles') : null;

        return typeof styles === 'string' ? styles : null;
    });

    if (stylesheet === null) {
        throw new Error('The page names no stylesheet of the consent banner.');
    }

    const watcher = await page.context().newPage();
    await watcher.goto(stylesheet);
    await watcher.evaluate(() => {
        const removed: string[] = [];
        Reflect.set(window, 'e2eRemoved', removed);
        window.addEventListener('storage', event => {
            if (event.key !== null && event.newValue === null) {
                removed.push(event.key);
            }
        });
    });

    return watcher;
}

/** The names the watching tab saw removed. */
async function removedNames(watcher: Page): Promise<string[]> {
    const removed: unknown = await watcher.evaluate(() => Reflect.get(window, 'e2eRemoved'));

    return Array.isArray(removed) ? removed.filter((name: unknown): name is string => typeof name === 'string') : [];
}

test('withdrawing in the cookie declaration removes what was allowed, reloads, and says so once', {
    tag: ADMIN_TAG,
}, async ({ admin, storefront, page, consentUi, receipts, madeRecords }) => {
    const cms = new CmsPages(admin);
    const made = await cms.create({
        identifier: `e2e-consent-declaration-${Date.now()}`,
        title: 'e2e cookie declaration',
        // A Marketing script that has run is what makes a withdrawal reload the page: it cannot be taken back.
        content: '<script type="text/plain" data-consent-category="marketing">window.e2eMarketingRan = true;</script>'
            + '{{widget type="Hryvinskyi\\CookieConsent\\Block\\Widget\\Declaration"}}',
    });

    try {
        await storefront.open(made.identifier);
        const accepted = await receipts.of(() => consentUi.bannerButton('Accept all').click());
        madeRecords.add(accepted.consentId);

        const card = consentUi.declarationCard;
        const marketing = card.locator('[data-consent-category="marketing"] [data-cc-word]');
        const withdraw = card.getByRole('button', { name: 'Withdraw my consent' });
        const notice = card.getByText('Your consent is withdrawn. Only necessary cookies are in use from now on.');

        await expect(marketing).toHaveText('Allowed');
        await expect(card.getByText(`Consent ID ${accepted.consentId}`)).toBeVisible();
        await expect.poll(() => page.evaluate(() => Reflect.get(window, 'e2eMarketingRan'))).toBe(true);
        await expect
            .poll(() => consentUi.localStorageNames(), { message: 'the Preferences storage the shop keeps once allowed' })
            .toEqual(expect.arrayContaining(PREFERENCE_STORAGE));

        const watcher = await watchRemovals(page);
        const reloaded = page.waitForEvent('framenavigated', frame => frame === page.mainFrame());
        const withdrawn = await receipts.of(() => withdraw.click());
        madeRecords.add(withdrawn.consentId);
        await reloaded;

        expect(withdrawn).toMatchObject({ method: 'withdraw', source: 'declaration', status: 200 });
        expect(withdrawn.codes).toEqual(['necessary']);
        await expect(notice).toBeVisible();
        await expect(marketing).toHaveText('Not allowed');
        await expect(card.getByText(`Consent ID ${withdrawn.consentId}`)).toBeVisible();
        await expect(withdraw).toBeHidden();
        expect(await page.evaluate(() => Reflect.get(window, 'e2eMarketingRan')), 'the reloaded page keeps it shut')
            .toBeUndefined();
        expect(await consentUi.storedConsent()).toMatchObject({ method: 'withdraw', codes: ['necessary'] });

        for (const name of PREFERENCE_STORAGE) {
            await expect.soft
                .poll(() => removedNames(watcher), { message: `${name} goes with the withdrawal` })
                .toContain(name);
        }
        expect(await removedNames(watcher), 'what every visitor needs stays').not.toContain('mage-cache-storage');
        await watcher.close();
        await evidence('The declaration says the consent is withdrawn', card);

        await page.reload();
        await expect(marketing).toHaveText('Not allowed');
        await expect(notice, 'the notice shows only on the page view the withdrawal reloaded').toBeHidden();
    } finally {
        await cms.remove(made);
    }
});
