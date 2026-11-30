import { ADMIN_TAG, evidence, expect, test } from '@hryvinskyi/magento2-e2e';
import { RulesPage } from './rules-page';

// A trace would keep the admin's session cookie.
test.use({ trace: 'off' });

test('a blocking rule is added, switched off and on again, and deleted', { tag: ADMIN_TAG }, async ({ admin }) => {
    const rules = new RulesPage(admin);
    const stamp = Date.now();
    const name = `e2e rule ${stamp}`;
    const address = `e2e-rule-${stamp}.example.net`;

    await rules.open();
    await rules.add({ name, kind: 'Script', address, waitsFor: 'Statistics' });

    try {
        const item = rules.rule(name);
        await expect(item).toContainText(address);
        await expect(item.getByRole('combobox', { name: `${name} waits for` })).toHaveValue(/statistics/i);
        await expect(item.getByRole('switch', { name, exact: true })).toHaveAttribute('aria-checked', 'true');

        expect(await rules.toggle(name), 'switched off').toBe(false);
        await rules.open();
        await expect(rules.rule(name).getByRole('switch', { name, exact: true }), 'off is saved')
            .toHaveAttribute('aria-checked', 'false');
        expect(await rules.toggle(name), 'switched on again').toBe(true);
        await evidence('The new rule, on, waiting for Statistics', item);
    } finally {
        await rules.open();
        await rules.delete(name);
    }
});
