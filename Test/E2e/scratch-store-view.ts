import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin } from '@hryvinskyi/magento2-e2e';

/** A store view a test made for itself, below the main website's store. */
export interface ScratchView {
    /** Its name, as the admin lists it; `e2e` first, so a left-over view is recognised. */
    readonly name: string;
    /** Its code, which the storefront switches to with `___store`. */
    readonly code: string;
}

/**
 * Store views a test makes and removes again through Stores › All Stores, so that what it configures for one
 * store view reaches no other.
 */
export class ScratchStoreViews {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Makes an enabled store view in the main website's store. */
    async create(view: ScratchView): Promise<ScratchView> {
        if (!view.code.startsWith('e2e_') || !view.name.startsWith('e2e')) {
            throw new Error(`A test's store view is named and coded with "e2e" first: ${view.name}, ${view.code}`);
        }

        const page = this.admin.page;
        await this.admin.openMenuItem('menu-magento-backend-system-store');
        await this.admin.settled();
        await page.getByRole('button', { name: 'Create Store View' }).click();
        await this.admin.settled();

        await page.getByRole('combobox', { name: 'Store *' }).selectOption({ label: 'Main Website Store' });
        await page.getByRole('textbox', { name: 'Name *' }).fill(view.name);
        await page.getByRole('textbox', { name: 'Code *' }).fill(view.code);
        await page.getByRole('combobox', { name: 'Status *' }).selectOption({ label: 'Enabled' });
        await page.getByRole('button', { name: 'Save Store View' }).click();
        await this.navigates(() => this.confirmLongOperation());
        await expect(this.admin.messages('success')).toContainText('You saved the store view.', { timeout: 60_000 });

        return view;
    }

    /** Removes a store view this object made, without a database backup. */
    async remove(view: ScratchView): Promise<void> {
        const page = this.admin.page;
        await this.admin.openMenuItem('menu-magento-backend-system-store');
        await this.admin.settled();
        await this.admin.follow(page.getByRole('link', { name: view.name, exact: true }));
        await this.admin.settled();

        await this.navigates(() => page.getByRole('button', { name: 'Delete Store View' }).click());
        await page.getByRole('combobox', { name: 'Create DB Backup' }).selectOption({ label: 'No' });
        await page.getByRole('button', { name: 'Delete Store View' }).click();
        await this.navigates(() => this.confirmLongOperation());
        await expect(this.admin.messages('success')).toContainText('You deleted the store view.');
    }

    /** Answers OK to the admin's warning that saving or deleting a store view can take a long time. */
    private async confirmLongOperation(): Promise<void> {
        await this.admin.page.getByRole('dialog').filter({ hasText: 'This operation can take a long time' })
            .getByRole('button', { name: 'OK', exact: true }).click();
    }

    /** Runs an action that sends the admin to another page, and waits until that page has settled. */
    private async navigates(action: () => Promise<void>): Promise<void> {
        const page = this.admin.page;
        const arrived = page.waitForEvent('framenavigated', {
            predicate: frame => frame === page.mainFrame(),
            // Saving or deleting a store view rebuilds what depends on the store list, which takes a while.
            timeout: 90_000,
        });

        await action();
        await arrived;
        await this.admin.settled();
    }
}
