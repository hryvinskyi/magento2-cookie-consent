import { ADMIN_TAG, evidence, expect, test } from '@hryvinskyi/magento2-e2e';
import { ConsentUi } from './consent-ui';
import { DeclarationPage } from './declaration-page';

// A trace would keep the admin's session cookie.
test.use({ trace: 'off' });

test('Overview shows the consent\'s status and its choices', { tag: ADMIN_TAG }, async ({ admin }) => {
    await admin.openMenuItem('menu-hryvinskyi-cookieconsent-overview');
    await admin.settled();

    const status = admin.page.getByRole('region', { name: 'Status' });
    await expect(status.getByRole('term').filter({ hasText: 'Revision' })).toBeVisible();
    await expect(status.getByRole('term').filter({ hasText: 'A choice lasts' })).toBeVisible();
    await expect(status.getByRole('link', { name: 'Open setup' })).toBeVisible();
    await expect(admin.page.getByRole('heading', { name: 'Choices', level: 3 })).toBeVisible();
    await expect(admin.page.getByRole('group', { name: 'Period' }).getByRole('button', { name: '7 days' }))
        .toHaveAttribute('aria-pressed', 'true');
    await evidence('Overview with its status and choices', admin.page);
});

test('a new category in the Declaration raises the revision once, after a confirmation, and a tracker is added', {
    tag: ADMIN_TAG,
}, async ({ admin, storefront }) => {
    const declaration = new DeclarationPage(admin);
    const stamp = Date.now();
    const shopper = new ConsentUi(storefront.page);
    // A fresh address each time, so the storefront page is drawn now and never taken from the page cache.
    const declaredOnTheStorefront = async (visit: string): Promise<string[]> => {
        await storefront.open(`?e2e-declared=${stamp}-${visit}`);

        return shopper.declaredPatterns();
    };
    const category = `e2e category ${stamp}`;
    const tracker = `e2e_tracker_${stamp}`;

    await declaration.open();
    const before = await declaration.revision();
    await declaration.openCategories();

    let added = false;
    try {
        await declaration.addCategory(category, 'A category an end-to-end test adds and removes again.');
        added = true;
        await expect.poll(() => declaration.revision(), { message: 'the revision is raised once' }).toBe(before + 1);
        await evidence('The new category, with the revision raised', admin.page);
    } finally {
        if (added) {
            await declaration.deleteCategory(category);
        }
    }

    expect(await declaredOnTheStorefront('before'), 'the storefront has the list cached without it')
        .not.toContain(tracker);
    await declaration.open();
    const afterCategory = await declaration.revision();
    let declared = false;
    try {
        await declaration.addTracker({
            name: tracker,
            kind: 'Cookie',
            category: 'Preferences',
            provider: 'e2e',
            purpose: 'Remembers a preference for an end-to-end test.',
            keptFor: '1 day',
        });
        declared = true;
        await expect(declaration.trackerRow(tracker)).toContainText('Remembers a preference for an end-to-end test.');
        expect(await declaration.revision(), 'a tracker alone asks nobody again').toBe(afterCategory);
        expect(await declaredOnTheStorefront('added'), 'the storefront declares it without a cache flush')
            .toContain(tracker);
    } finally {
        if (declared) {
            await declaration.removeTracker(tracker);
        }
    }
    expect(await declaredOnTheStorefront('removed'), 'the storefront forgets it without a cache flush')
        .not.toContain(tracker);
});
