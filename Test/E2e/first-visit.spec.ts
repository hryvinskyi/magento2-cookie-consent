import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { test } from './consent-test';

// A trace would keep the admin's session cookie; each test removes the record its decision made through the admin.
test.use({ trace: 'off' });

test.describe('A first visit is asked once, and the shop keeps a record of the answer', () => {
    test('Reject all allows only necessary cookies and is recorded as made in the banner', {
        tag: [ADMIN_TAG, '@mobile'],
    }, async ({ storefront, consentUi, receipts, records, madeRecords }) => {
        await storefront.open();
        await expect(consentUi.banner).toBeVisible();
        expect((await consentUi.consent()).decided).toBe(false);

        const receipt = await receipts.of(() => consentUi.bannerButton('Reject all').click());
        madeRecords.add(receipt.consentId);

        expect(receipt).toMatchObject({ method: 'reject_all', source: 'banner', status: 200 });
        expect(receipt.acknowledgedId).toBe(receipt.consentId);
        await receipts.noneWaiting();
        await expect(consentUi.banner).toBeHidden();
        await expect(consentUi.saved).toBeVisible();
        await expect(consentUi.trigger).toBeVisible();
        expect(await consentUi.storedConsent()).toMatchObject({
            id: receipt.consentId,
            method: 'reject_all',
            codes: ['necessary'],
        });
        await evidence('After Reject all only the cookie settings button stays', storefront.page);

        await storefront.open();
        await expect(consentUi.trigger).toBeVisible();
        await expect(consentUi.banner).toHaveCount(0);

        await records.open();
        await records.find(receipt.consentId);
        await expect(records.choice()).toHaveText('Reject all');
        await expect(records.detail('Made in')).toHaveText('Banner');
    });

    test('Accept all allows every category and is recorded as made in the banner', {
        tag: ADMIN_TAG,
    }, async ({ storefront, consentUi, receipts, records, madeRecords }) => {
        await storefront.open();
        await expect(consentUi.banner).toBeVisible();

        const receipt = await receipts.of(() => consentUi.bannerButton('Accept all').click());
        madeRecords.add(receipt.consentId);

        expect(receipt).toMatchObject({ method: 'accept_all', source: 'banner', status: 200 });
        expect(receipt.acknowledgedId).toBe(receipt.consentId);
        await receipts.noneWaiting();
        await expect(consentUi.banner).toBeHidden();

        const stored = await consentUi.storedConsent();
        expect(stored).toMatchObject({ id: receipt.consentId, method: 'accept_all' });
        expect([...(stored?.codes ?? [])].sort()).toEqual(['marketing', 'necessary', 'preferences', 'statistics']);

        await records.open();
        await records.find(receipt.consentId);
        await expect(records.choice()).toHaveText('Accept all');
        await expect(records.detail('Made in')).toHaveText('Banner');
    });

    test('Let me choose saves exactly the switched-on categories, recorded as made in the cookie settings', {
        tag: [ADMIN_TAG, '@mobile'],
    }, async ({ storefront, consentUi, receipts, records, madeRecords }) => {
        await storefront.open();
        await consentUi.bannerButton('Let me choose').click();
        await expect(consentUi.preferences).toBeVisible();

        for (const name of ['Preferences', 'Statistics', 'Marketing']) {
            await expect(consentUi.categorySwitch(name), `${name} starts off`).toHaveAttribute('aria-checked', 'false');
        }

        await consentUi.categorySwitch('Statistics').click();
        await expect(consentUi.categorySwitch('Statistics')).toHaveAttribute('aria-checked', 'true');
        await evidence('Statistics switched on in the cookie settings', consentUi.preferences);

        const receipt = await receipts.of(() => consentUi.dialogButton('Save my choice').click());
        madeRecords.add(receipt.consentId);

        expect(receipt).toMatchObject({ method: 'custom', source: 'preferences', status: 200 });
        expect([...receipt.codes].sort()).toEqual(['necessary', 'statistics']);
        expect(receipt.acknowledgedId).toBe(receipt.consentId);
        await receipts.noneWaiting();
        await expect(consentUi.preferences).toBeHidden();
        await expect(consentUi.banner).toBeHidden();
        expect(await consentUi.consent()).toMatchObject({ decided: true, method: 'custom' });
        expect(await consentUi.storedConsent()).toMatchObject({ id: receipt.consentId, method: 'custom' });

        await storefront.open();
        await consentUi.trigger.click();
        await expect(consentUi.categorySwitch('Statistics')).toHaveAttribute('aria-checked', 'true');
        await expect(consentUi.categorySwitch('Marketing')).toHaveAttribute('aria-checked', 'false');
        await consentUi.dialogButton('Close').click();
        await expect(consentUi.preferences).toBeHidden();

        await records.open();
        await records.find(receipt.consentId);
        await expect(records.choice()).toHaveText('Own choice');
        await expect(records.detail('Made in')).toHaveText('Cookie settings');
    });
});
