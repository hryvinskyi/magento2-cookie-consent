import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin, Locator } from '@hryvinskyi/magento2-e2e';

/** The consent setup wizard: its scope, its steps in order, and its review. */
export class SetupWizardPage {
    readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Opens the wizard from the admin menu, on its Scope step. */
    async open(): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-cookieconsent-setup');
        await this.admin.settled();
        await expect(this.step('Scope').getByRole('heading', { name: 'Scope', level: 2 })).toBeVisible();
        await expect(this.admin.page.getByText('Cookie Consent › Setup', { exact: true })).toBeVisible();
    }

    /** The region of a step, by its heading. */
    step(name: string): Locator {
        return this.admin.page.getByRole('region', { name, exact: true });
    }

    /** Picks the scope to configure on the Scope step, by the website's or store view's name. */
    async chooseScope(name: string): Promise<void> {
        await this.step('Scope').getByRole('radiogroup', { name: 'Scope to configure' })
            .getByRole('radio', { name, exact: true }).check();
        await expect(this.admin.page.getByText(`Applies to the ${name} store view only.`)).toBeVisible();
    }

    /** The scope id of a website or store view on the Scope step, by its name: `website:1`, `store:3`. */
    async scopeId(name: string): Promise<string> {
        const id = await this.scopeChoice(name).getAttribute('value');
        if (id === null) {
            throw new Error(`The Scope step's choice ${name} names no scope.`);
        }

        return id;
    }

    /** "Banner on" or "Banner off" on the Scope step's card or store view row of a scope, by its name. */
    bannerOn(name: string): Locator {
        return this.scopeChoice(name).locator('xpath=ancestor::label[1]').getByText(/^Banner (on|off)$/);
    }

    /** Goes on to the next step and answers its region, checked by its heading. */
    async continueTo(name: string): Promise<Locator> {
        await this.admin.page.getByRole('button', { name: 'Continue', exact: true }).click();
        const step = this.step(name);
        await expect(step.getByRole('heading', { name, level: 2 })).toBeVisible();

        return step;
    }

    /** The Scope step's radio button of a scope, by its name. */
    private scopeChoice(name: string): Locator {
        return this.step('Scope').getByRole('radiogroup', { name: 'Scope to configure' })
            .getByRole('radio', { name, exact: true });
    }

    /** The line that says whether the wizard holds unsaved changes. */
    saveState(): Locator {
        return this.admin.page.getByRole('status').filter({ hasText: /unsaved change|changes saved/ });
    }
}
