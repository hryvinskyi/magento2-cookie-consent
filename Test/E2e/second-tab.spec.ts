import { ADMIN_TAG, expect } from '@hryvinskyi/magento2-e2e';
import { ConsentUi } from './consent-ui';
import { test } from './consent-test';
import { switchAwayAndBack } from './tab-visibility';

// A trace would keep the admin's session cookie; the admin removes the record the decision made.
test.use({ trace: 'off' });

test('a second tab follows the decision made in the first once it is looked at again', {
    tag: ADMIN_TAG,
}, async ({ storefront, page, consentUi, receipts, madeRecords }) => {
    await storefront.open();
    const second = await page.context().newPage();
    const secondUi = new ConsentUi(second);
    await second.goto(storefront.url());

    await expect(consentUi.banner).toBeVisible();
    await expect(secondUi.banner).toBeVisible();

    await page.bringToFront();
    const receipt = await receipts.of(() => consentUi.bannerButton('Accept all').click());
    madeRecords.add(receipt.consentId);
    await expect(consentUi.banner).toBeHidden();

    await switchAwayAndBack(second);
    await expect(secondUi.banner, 'the second tab no longer asks').toBeHidden();
    await expect(secondUi.trigger).toBeVisible();
    expect(await secondUi.consent()).toMatchObject({ decided: true, method: 'accept_all', id: receipt.consentId });

    await second.close();
});
