import { readFile } from 'node:fs/promises';
import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin, Locator } from '@hryvinskyi/magento2-e2e';

/**
 * The consent admin's Records page: finding a record by its consent ID, the record's drawer, its PDF, the CSV
 * export and deleting a history.
 */
export class RecordsPage {
    readonly admin: Admin;

    /** The drawer of the record the page shows. */
    readonly drawer: Locator;

    constructor(admin: Admin) {
        this.admin = admin;
        this.drawer = admin.page.getByRole('dialog').filter({ hasText: 'Consent record' });
    }

    /** Opens Records from the admin menu. */
    async open(): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-cookieconsent-records');
        await this.admin.settled();
        await expect(this.admin.page.getByRole('heading', { name: 'Records', level: 1 })).toBeVisible();
    }

    /** Finds a record by its consent ID, as an admin answering a visitor does, and waits for its drawer. */
    async find(consentId: string): Promise<Locator> {
        const page = this.admin.page;

        await page.getByRole('searchbox', { name: 'Find a record by consent ID' }).fill(consentId);
        await page.getByRole('button', { name: 'Find', exact: true }).click();
        await expect(this.drawer.getByRole('heading', { level: 2 })).toHaveText(consentId);

        return this.drawer;
    }

    /** The value the open drawer gives for one of its terms ("Made in", "Store view", ...). */
    detail(term: string): Locator {
        return this.drawer.locator(`xpath=.//dt[normalize-space(.)="${term}"]/following-sibling::dd[1]`);
    }

    /** The choice the open drawer names ("Reject all", "Own choice", ...). */
    choice(): Locator {
        return this.drawer.getByText(/^(Accept all|Reject all|Own choice|Privacy signal|Withdrawn)$/);
    }

    /** Downloads the open record's PDF through its link, with the admin's session, and answers its bytes. */
    async pdf(): Promise<Buffer> {
        const link = this.drawer.getByRole('link', { name: 'Download as PDF' });
        const address = await link.getAttribute('href');

        if (address === null) {
            throw new Error('The record\'s PDF link points nowhere.');
        }

        const answer = await this.admin.page.request.get(new URL(address, this.admin.page.url()).toString());
        expect(answer.status(), 'the PDF answers').toBe(200);
        expect(answer.headers()['content-type'] ?? '').toContain('application/pdf');

        return answer.body();
    }

    /**
     * Asks for the CSV export and waits until the page says it is being prepared. An export someone left preparing
     * holds records from before this test, so it is cancelled first.
     */
    async startExport(): Promise<void> {
        const page = this.admin.page;
        const exportButton = page.getByRole('button', { name: 'Export CSV' });
        const preparing = page.getByRole('button', { name: 'Preparing…' });

        await expect(exportButton.or(preparing)).toBeVisible();
        if (await preparing.isVisible()) {
            await page.getByRole('status')
                .filter({ has: page.getByRole('progressbar', { name: 'Export progress' }) })
                .getByRole('button', { name: 'Cancel' }).click();
            await expect(exportButton).toBeEnabled();
        }

        await exportButton.click();
        await expect(preparing).toBeDisabled();
    }

    /** Waits until the export is ready and downloads it through its Download link, answering the file's text. */
    async downloadExport(): Promise<string> {
        const page = this.admin.page;
        const download = page.getByRole('link', { name: 'Download' }).or(page.getByRole('button', { name: 'Download' }));

        await expect(download).toBeVisible({ timeout: 60_000 });
        const [file] = await Promise.all([page.waitForEvent('download'), download.click()]);
        const location = await file.path();

        return readFile(location, 'utf8');
    }

    /** Deletes the whole history of the record the drawer shows, confirming it, and waits for the drawer to close. */
    async deleteHistory(): Promise<void> {
        await this.drawer.getByRole('button', { name: 'Delete history' }).click();
        await this.drawer.getByRole('alert').getByRole('button', { name: /^Delete \d+ records?$/ }).click();
        await expect(this.drawer).toBeHidden();
    }

    /**
     * Removes the histories of these consent IDs, each one found and deleted the way an admin does it. A later
     * decision of the same browser belongs to the history of the first, so an ID whose history went with an
     * earlier one is no longer found, and is passed over.
     */
    async deleteHistories(consentIds: readonly string[]): Promise<void> {
        const page = this.admin.page;
        const missing = page.getByRole('alert').filter({ hasText: 'No record has this ID' });

        for (const consentId of consentIds) {
            await page.getByRole('searchbox', { name: 'Find a record by consent ID' }).fill(consentId);
            await page.getByRole('button', { name: 'Find', exact: true }).click();

            const found = this.drawer.getByRole('heading', { level: 2, name: consentId });
            await expect(found.or(missing)).toBeVisible();

            if (await found.isVisible()) {
                await this.deleteHistory();
            }
        }
    }
}
