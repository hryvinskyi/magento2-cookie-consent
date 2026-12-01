import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin, Locator } from '@hryvinskyi/magento2-e2e';

/** A blocking rule as the "Add a rule" drawer takes it. */
export interface RuleInput {
    /** The rule's name; a test's name starts with `e2e`, so a left-over one is recognised. */
    readonly name: string;
    readonly kind: 'Script' | 'Embed';
    readonly address: string;
    /** The category it waits for, as the drawer names it. */
    readonly waitsFor: string;
}

/** The consent admin's Blocking rules page. */
export class RulesPage {
    readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Opens Blocking rules from the admin menu. */
    async open(): Promise<void> {
        await this.admin.openMenuItem('menu-hryvinskyi-cookieconsent-rules');
        await this.admin.settled();
        await expect(this.admin.page.getByRole('list', { name: 'Blocking rules' })).toBeVisible();
    }

    /** The list item of a rule, found by its name. */
    rule(name: string): Locator {
        return this.admin.page.getByRole('list', { name: 'Blocking rules' }).getByRole('listitem').filter({
            has: this.admin.page.getByRole('button', { name, exact: true }),
        });
    }

    /** The list item of a rule the page shows by name only, without a control: one another module manages. */
    managedRule(name: string): Locator {
        return this.admin.page.getByRole('list', { name: 'Blocking rules' }).getByRole('listitem')
            .filter({ hasText: name });
    }

    /** Adds a rule through the "Add a rule" drawer and waits until the page announces it. */
    async add(rule: RuleInput): Promise<void> {
        const page = this.admin.page;

        await page.getByRole('button', { name: 'Add a rule' }).click();
        const drawer = page.getByRole('dialog', { name: 'Add a rule' });
        await drawer.getByRole('textbox', { name: 'Name' }).fill(rule.name);
        await drawer.getByRole('group', { name: 'Kind' }).getByRole('button', { name: rule.kind }).click();
        await drawer.getByRole('textbox', { name: 'Address 1' }).fill(rule.address);
        await drawer.getByRole('combobox', { name: 'Waits for' }).selectOption({ label: rule.waitsFor });
        await drawer.getByRole('button', { name: 'Add rule' }).click();

        await expect(page.getByRole('status').filter({ hasText: `${rule.name} was added.` })).toBeVisible();
        await expect(this.rule(rule.name)).toBeVisible();
    }

    /**
     * Switches a rule on or off with its switch and waits until its save is answered. The row shows the change at
     * once and stays disabled while the save is on its way, so the switch's state alone does not say it was stored:
     * leaving the page then would drop the save.
     */
    async toggle(name: string): Promise<boolean> {
        const control = this.rule(name).getByRole('switch', { name, exact: true });
        const wasOn = (await control.getAttribute('aria-checked')) === 'true';
        const shown = wasOn ? 'false' : 'true';

        await control.click();
        await expect(control).toHaveAttribute('aria-checked', shown);
        await expect(control, 'the save is answered').toBeEnabled();
        await expect(control, 'the answer keeps the change').toHaveAttribute('aria-checked', shown);

        return !wasOn;
    }

    /** Deletes a rule through its drawer, confirming it, and waits until it is gone. */
    async delete(name: string): Promise<void> {
        const page = this.admin.page;

        await this.rule(name).getByRole('button', { name, exact: true }).click();
        const drawer = page.getByRole('dialog', { name: 'Edit rule' });
        await drawer.getByRole('button', { name: 'Delete rule' }).click();

        await drawer.getByRole('alert').getByRole('button', { name: 'Delete', exact: true }).click();
        await expect(this.rule(name)).toHaveCount(0);
    }
}
