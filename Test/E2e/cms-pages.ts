import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin } from '@hryvinskyi/magento2-e2e';

/** A CMS page a test made, and how to remove it again. */
export interface MadeCmsPage {
    /** The page's URL key: its path below the store's base URL. */
    readonly identifier: string;
    /** The address of the page's edit form, as the admin answered the save with it. */
    readonly editAddress: string;
}

/** What a test's page holds: its URL key (`e2e-` first, so a left-over page is recognised) and its markup. */
export interface CmsPageContent {
    readonly identifier: string;
    readonly title: string;
    readonly content: string;
}

/** Reads one address out of the markup the admin answered with, unescaping the slashes of the JSON it may sit in. */
function addressIn(markup: string, pattern: RegExp, what: string): string {
    const found = pattern.exec(markup)?.[1];

    if (found === undefined) {
        throw new Error(`The admin's page holds no ${what}.`);
    }

    return found.replace(/\\\//g, '/');
}

/**
 * The admin's CMS pages, used to put markup the consent rules act on into the storefront for one test.
 *
 * The page's content goes in as raw markup, which the page editor's drag-and-drop stage cannot take, so the page is
 * saved the way the new-page form saves it: to the save address that form publishes, with the session's form key.
 * Removing it posts to the delete address its edit form publishes. Neither address is typed: each is read from the
 * page the admin served, so it carries the secret key a shop with keys on puts into it.
 */
export class CmsPages {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Makes an enabled page in every store view, and answers how to remove it. */
    async create(content: CmsPageContent): Promise<MadeCmsPage> {
        if (!content.identifier.startsWith('e2e-')) {
            throw new Error(`A test page's URL key starts with "e2e-": ${content.identifier}`);
        }

        const page = this.admin.page;

        await this.admin.openMenuItem('menu-magento-cms-cms-page');
        await this.admin.settled();

        const served = page.waitForResponse(response => response.request().resourceType() === 'document');
        await page.getByRole('button', { name: 'Add New Page' }).click();
        const form = await (await served).text();
        await this.admin.settled();

        const saved = await page.request.post(addressIn(form, /"submit_url":"([^"]+)"/, 'save address'), {
            form: {
                form_key: await this.admin.formKey(),
                is_active: '1',
                title: content.title,
                identifier: content.identifier,
                content: content.content,
                page_layout: '1column',
                'store_id[0]': '0',
                back: 'edit',
            },
            maxRedirects: 0,
        });
        const editAddress = saved.headers()['location'] ?? '';

        expect(editAddress, 'the save answers with the saved page\'s edit form').toMatch(/\/cms\/page\/edit\/page_id\/\d+/);

        return { identifier: content.identifier, editAddress };
    }

    /** Removes a page this object made. */
    async remove(made: MadeCmsPage): Promise<void> {
        const request = this.admin.page.request;
        const form = await (await request.get(made.editAddress)).text();
        const deleteAddress = addressIn(form, /(https?:[^"' ]*?cms(?:\\?\/)page(?:\\?\/)delete(?:\\?\/)[^"' ]+)/, 'delete address');
        const removed = await request.post(deleteAddress, {
            form: { form_key: await this.admin.formKey() },
            maxRedirects: 0,
        });

        expect(removed.status(), `removing the test page ${made.identifier}`).toBe(302);
    }
}
