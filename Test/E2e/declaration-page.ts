import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin, Locator } from '@hryvinskyi/magento2-e2e';

/** A tracker as the Declaration's drawer takes it. */
export interface TrackerInput {
    /** The cookie or storage name; a test's name starts with `e2e`, so a left-over one is recognised. */
    readonly name: string;
    readonly kind: 'Cookie' | 'Local storage' | 'Session storage';
    /** The category, as the drawer names it. */
    readonly category: string;
    readonly provider: string;
    readonly purpose: string;
    readonly keptFor: string;
}

/** The consent admin's Declaration page: its trackers and its categories. */
export class DeclarationPage {
    readonly admin: Admin;

    /** The page's announcements: what a save or a removal did. */
    readonly status: Locator;

    constructor(admin: Admin) {
        this.admin = admin;
        this.status = admin.page.getByRole('status');
    }

    /** Opens the Declaration from the admin menu, on its Trackers tab. */
    async open(): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-cookieconsent-declaration');
        await this.admin.settled();
        await expect(this.admin.page.getByRole('tab', { name: /^Trackers \d+$/ })).toBeVisible();
    }

    /** The Trackers tab's row of a tracker. */
    trackerRow(name: string): Locator {
        return this.admin.page.getByRole('table', { name: 'Trackers' }).getByRole('row').filter({
            has: this.admin.page.getByRole('button', { name, exact: true }),
        });
    }

    /** Adds a tracker through the "Add a tracker" drawer and waits until the page says it was added. */
    async addTracker(tracker: TrackerInput): Promise<void> {
        const page = this.admin.page;

        await page.getByRole('button', { name: 'Add tracker' }).click();
        const drawer = page.getByRole('dialog', { name: 'Add a tracker' });
        await drawer.getByRole('textbox', { name: 'Name', exact: true }).fill(tracker.name);
        await drawer.getByRole('combobox', { name: 'Kind' }).selectOption({ label: tracker.kind });
        await drawer.getByRole('combobox', { name: 'Category' }).selectOption({ label: tracker.category });
        await drawer.getByRole('textbox', { name: 'Provider', exact: true }).fill(tracker.provider);
        await drawer.getByRole('textbox', { name: 'Purpose' }).fill(tracker.purpose);
        await drawer.getByRole('textbox', { name: 'Kept for' }).fill(tracker.keptFor);
        await drawer.getByRole('button', { name: 'Add to the declaration' }).click();

        await expect(this.status.filter({ hasText: `“${tracker.name}” was added to the declaration.` })).toBeVisible();
        await expect(this.trackerRow(tracker.name)).toBeVisible();
    }

    /** Opens a tracker's drawer from its row. */
    async openTracker(name: string): Promise<Locator> {
        await this.admin.page.getByRole('button', { name, exact: true }).click();
        const drawer = this.admin.page.getByRole('dialog', { name: 'Edit tracker' });
        await expect(drawer).toBeVisible();

        return drawer;
    }

    /** Removes a tracker through its drawer, confirming it, and waits until its row is gone. */
    async removeTracker(name: string): Promise<void> {
        const drawer = await this.openTracker(name);

        await drawer.getByRole('button', { name: 'Remove from the declaration' }).click();
        await drawer.getByRole('alert').getByRole('button', { name: 'Remove', exact: true }).click();
        await expect(this.trackerRow(name)).toHaveCount(0);
    }

    /** The revision the page's header names: every consent is given under it. */
    async revision(): Promise<number> {
        const line = await this.admin.page.getByText(/Revision \d+/).first().textContent();
        const found = /Revision (\d+)/.exec(line ?? '')?.[1];

        if (found === undefined) {
            throw new Error(`The Declaration names no revision: ${line ?? ''}`);
        }

        return Number(found);
    }

    /** Opens the Categories tab. */
    async openCategories(): Promise<void> {
        await this.admin.page.getByRole('tab', { name: /^Categories \d+$/ }).click();
        await expect(this.admin.page.getByRole('button', { name: 'Add category' })).toBeVisible();
    }

    /** The Categories tab's item of a category. */
    categoryItem(name: string): Locator {
        return this.admin.page.getByRole('tabpanel', { name: /^Categories \d+$/ }).getByRole('listitem')
            .filter({ hasText: name });
    }

    /**
     * Adds a category: a new category asks every visitor again, so the page asks for that first, and the test
     * confirms it with "Ask everyone again".
     */
    async addCategory(name: string, description: string): Promise<void> {
        const page = this.admin.page;

        await page.getByRole('button', { name: 'Add category' }).click();
        await page.getByRole('textbox', { name: 'Name' }).fill(name);
        await page.getByRole('textbox', { name: 'Description' }).fill(description);
        await page.getByRole('button', { name: 'Done' }).click();

        const confirmation = page.getByRole('alert').filter({ hasText: `Add “${name}”?` });
        await expect(confirmation).toContainText('Every visitor is asked again');
        await confirmation.getByRole('button', { name: 'Ask everyone again' }).click();
        await expect(this.categoryItem(name).getByRole('button', { name: 'Edit' })).toBeVisible();
    }

    /** Deletes a category through its editor, confirming what the page asks. */
    async deleteCategory(name: string): Promise<void> {
        const page = this.admin.page;
        const item = this.categoryItem(name);

        await item.getByRole('button', { name: 'Edit' }).click();
        await item.getByRole('button', { name: 'Delete' }).click();

        const confirmation = page.getByRole('alert').filter({ hasText: name });
        if (await confirmation.getByRole('button').first().isVisible()) {
            await confirmation.getByRole('button').first().click();
        }
        await expect(item).toHaveCount(0);
    }
}
