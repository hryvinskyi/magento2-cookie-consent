import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin } from '@hryvinskyi/magento2-e2e';

/**
 * A store view's locale in Stores › Configuration › General › Locale Options: the scope switched to the store view
 * the way the configuration page offers it, then the store view's own value instead of the website's.
 */
export class StoreLocale {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Gives a store view a locale of its own, by the locale's code (`de_DE`). */
    async set(storeViewName: string, locale: string): Promise<void> {
        const page = this.admin.page;

        await this.admin.openMenuItem('menu-magento-config-system-config');
        await this.admin.settled();
        await page.getByRole('button', { name: 'Default Config' }).click();
        await page.getByRole('menuitem', { name: storeViewName }).or(page.getByRole('link', { name: storeViewName }))
            .first().click();

        const switched = page.waitForEvent('framenavigated', {
            predicate: frame => frame === page.mainFrame(),
            timeout: 60_000,
        });
        await page.getByRole('dialog').getByRole('button', { name: 'OK' }).click();
        await switched;
        await this.admin.settled();

        const head = page.locator('#general_locale-head');
        if (!/\bopen\b/.test((await head.getAttribute('class')) ?? '')) {
            await head.click();
        }
        const inherit = page.locator('#general_locale_code_inherit');
        if (await inherit.isChecked()) {
            await inherit.uncheck();
        }
        await page.locator('#general_locale_code').selectOption(locale);

        const saved = page.waitForEvent('framenavigated', {
            predicate: frame => frame === page.mainFrame(),
            timeout: 60_000,
        });
        await page.getByRole('button', { name: 'Save Config' }).click();
        await saved;
        await this.admin.settled();
        await expect(this.admin.messages('success')).toContainText('You saved the configuration.');
    }
}
