import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import type { Page } from '@hryvinskyi/magento2-e2e';
import { test } from './consent-test';

// A trace would keep the admin's session cookie; the admin checks and removes the record the signal made.
test.use({ trace: 'off' });

/** Makes the browser send the Global Privacy Control signal from the first page on, as a browser set to do so does. */
async function sendPrivacySignal(page: Page): Promise<void> {
    await page.setExtraHTTPHeaders({ 'Sec-GPC': '1' });
    await page.addInitScript(() => {
        Object.defineProperty(Navigator.prototype, 'globalPrivacyControl', { configurable: true, get: () => true });
    });
}

test('a browser that sends the privacy signal is refused everything optional, told so once, and recorded', {
    tag: [ADMIN_TAG, '@mobile'],
}, async ({ storefront, page, consentUi, receipts, records, madeRecords }) => {
    await sendPrivacySignal(page);

    const receipt = await receipts.of(async () => {
        await storefront.open();
    });
    madeRecords.add(receipt.consentId);

    expect(receipt).toMatchObject({ method: 'gpc', source: 'signal', status: 200 });
    expect(receipt.codes).toEqual(['necessary']);
    await expect(consentUi.notice).toBeVisible();
    await expect(consentUi.notice).toContainText(
        'Your browser asked us not to track you, so only necessary cookies are in use.',
    );
    await expect(consentUi.banner).toBeHidden();
    expect(await consentUi.consent()).toMatchObject({ decided: true, method: 'gpc', allowed: ['necessary'] });
    expect(await consentUi.storedConsent()).toMatchObject({ id: receipt.consentId, method: 'gpc' });
    await evidence('The privacy signal notice instead of the banner', consentUi.notice);

    await consentUi.notice.getByRole('button', { name: 'OK' }).click();
    await expect(consentUi.notice).toBeHidden();

    await storefront.open();
    await expect(consentUi.trigger).toBeVisible();
    await expect(consentUi.notice, 'the notice is told once').toBeHidden();
    await expect(consentUi.banner).toHaveCount(0);

    await records.open();
    await records.find(receipt.consentId);
    await expect(records.choice()).toHaveText('Privacy signal');
});
