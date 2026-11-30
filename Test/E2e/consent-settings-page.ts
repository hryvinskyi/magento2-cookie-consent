import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin, Locator } from '@hryvinskyi/magento2-e2e';

/**
 * The consent's Advanced settings: the platform's configuration page of the module's section, at the default scope.
 *
 * A field is named by its group and field ids, `banner` and `layout`, which is how the platform ids its control
 * (`hryvinskyi_cookie_consent_banner_layout`). The section's fields offer no "use system value", so a test puts back
 * the value it found.
 */
export class ConsentSettingsPage {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Opens the section from the admin menu. */
    async open(): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-cookieconsent-settings');
        await this.admin.settled();
    }

    /** A field's control, its group opened first when the page shows it closed. */
    async field(group: string, field: string): Promise<Locator> {
        const page = this.admin.page;
        const control = page.locator(`#hryvinskyi_cookie_consent_${group}_${field}`);

        const head = page.locator(`#hryvinskyi_cookie_consent_${group}-head`);

        // The page draws a group open or closed as the admin last left it, and its script may still be setting that
        // up when the page has loaded; a closed group's heading is clicked until the field shows.
        await expect(async () => {
            if (!(await control.isVisible())) {
                await head.click();
            }
            await expect(control).toBeVisible({ timeout: 2_000 });
        }).toPass();

        return control;
    }

    /** The value a select field held when the section was opened; a value saved since shows once it is opened again. */
    async value(group: string, field: string): Promise<string> {
        return (await this.field(group, field)).inputValue();
    }

    /**
     * Saves one field's value and waits until the platform says it saved the configuration.
     *
     * The section's form posts every field it holds, so two tests saving it at once would put back each other's
     * values. This posts the one field alone, as the form names it, to the address the form posts to; the platform
     * leaves every field it is not sent as it is. The section has to be open, for its address and its form key.
     */
    async choose(group: string, field: string, value: string): Promise<void> {
        const page = this.admin.page;
        const address = await page.locator('#config-edit-form').getAttribute('action');

        if (address === null) {
            throw new Error('The configuration section is not open: its form names no address to post to.');
        }

        const answer = await page.request.post(address, {
            form: {
                form_key: await this.admin.formKey(),
                [`groups[${group}][fields][${field}][value]`]: value,
            },
            // Saving the configuration cleans caches, which takes a while on a busy copy.
            timeout: 90_000,
        });

        expect(answer.ok(), `saving ${group}/${field}`).toBe(true);
        expect(await answer.text(), `saving ${group}/${field}`).toContain('You saved the configuration.');
    }

    /**
     * Takes a website's or a store view's own value of one field away, so it reads the scope above it again, and
     * waits until the platform says it saved the configuration.
     *
     * Posts the field's "Use Default" or "Use Website" alone to the address the form posts to, at that scope. The
     * section has to be open, for its address and its form key.
     */
    async inheritAt(group: string, field: string, scope: 'website' | 'store', id: number): Promise<void> {
        const page = this.admin.page;
        const address = await page.locator('#config-edit-form').getAttribute('action');

        if (address === null) {
            throw new Error('The configuration section is not open: its form names no address to post to.');
        }

        const scoped = address.includes('/key/')
            ? address.replace('/key/', `/${scope}/${id}/key/`)
            : `${address.replace(/\/$/, '')}/${scope}/${id}/`;
        const answer = await page.request.post(scoped, {
            form: {
                form_key: await this.admin.formKey(),
                [`groups[${group}][fields][${field}][inherit]`]: '1',
            },
            timeout: 90_000,
        });

        expect(answer.ok(), `inheriting ${group}/${field} at ${scope} ${id}`).toBe(true);
        expect(await answer.text(), `inheriting ${group}/${field}`).toContain('You saved the configuration.');
    }
}
