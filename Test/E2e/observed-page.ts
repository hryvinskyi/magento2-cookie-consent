import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin, Locator } from '@hryvinskyi/magento2-e2e';

/** What the declare form of an observed name takes. */
export interface Declaration {
    readonly category: string;
    readonly provider: string;
    readonly purpose: string;
    readonly keptFor: string;
}

/** The consent admin's Observed inbox: storage names browsers reported that no tracker declares. */
export class ObservedPage {
    readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Opens Observed from the admin menu, on its New tab. */
    async open(): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-cookieconsent-observed');
        await this.admin.settled();
        await expect(this.admin.page.getByRole('tab', { name: /^New \d+$/ })).toBeVisible();
    }

    /** A tab of the inbox, by its name without its count. */
    tab(name: 'New' | 'Added to the declaration' | 'Ignored'): Locator {
        return this.admin.page.getByRole('tab', { name: new RegExp(`^${name} \\d+$`) });
    }

    /** The button that opens a reported name in the tab shown. */
    entry(name: string): Locator {
        return this.admin.page.getByRole('tabpanel').getByRole('button', { name, exact: true });
    }

    /** A name the tab shown lists, as a row's button or an item's text. */
    listed(name: string): Locator {
        return this.admin.page.getByRole('tabpanel').getByText(name, { exact: true }).first();
    }

    /**
     * Opens a reported name and adds it to the declaration with the form's fields. The drawer then moves on to the
     * next name still waiting, so it is closed after the name has left it.
     */
    async declare(name: string, declaration: Declaration): Promise<void> {
        const page = this.admin.page;

        await this.entry(name).first().click();
        const drawer = page.getByRole('dialog', { name });
        await drawer.getByRole('combobox', { name: 'Category' }).selectOption({ label: declaration.category });
        await drawer.getByRole('textbox', { name: 'Provider' }).fill(declaration.provider);
        await drawer.getByRole('textbox', { name: 'Purpose' }).fill(declaration.purpose);
        await drawer.getByRole('textbox', { name: 'Kept for' }).fill(declaration.keptFor);
        await drawer.getByRole('button', { name: 'Add to declaration' }).click();
        await expect(drawer.getByRole('heading', { name })).toBeHidden();
        await this.closeDrawer();
    }

    /** Closes the drawer with Escape when it is open, and waits until it is gone. */
    async closeDrawer(): Promise<void> {
        const open = this.admin.page.getByRole('dialog');

        if (await open.isVisible()) {
            await this.admin.page.keyboard.press('Escape');
        }
        await expect(open).toHaveCount(0);
    }
}
