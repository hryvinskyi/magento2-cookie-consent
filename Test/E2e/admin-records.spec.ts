import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { test } from './consent-test';
import { runCronJobAlone } from './cron-job';

// A trace would keep the admin's session cookie.
test.use({ trace: 'off' });

test('Records finds a decision by its ID, hands out its PDF and a CSV export, and deletes its history', {
    tag: ADMIN_TAG,
}, async ({ storefront, consentUi, receipts, records, madeRecords, magentoProject }) => {
    if (magentoProject === undefined) {
        throw new Error('The run names no project.');
    }

    await storefront.open();
    const receipt = await receipts.of(() => consentUi.bannerButton('Reject all').click());
    madeRecords.add(receipt.consentId);

    await records.open();
    await records.find(receipt.consentId);
    await expect(records.choice()).toHaveText('Reject all');
    await expect(records.detail('Made in')).toHaveText('Banner');
    await evidence('The record found by its consent ID', records.drawer);

    const pdf = await records.pdf();
    expect(pdf.subarray(0, 5).toString('latin1'), 'the download is a PDF').toBe('%PDF-');

    await records.drawer.getByRole('button', { name: 'Close' }).click();
    await records.startExport();
    // The export is prepared by its own cron job; the run starts that job alone instead of the whole scheduler.
    await runCronJobAlone(magentoProject.magentoRoot, 'Hryvinskyi\\CookieConsent\\Cron\\ExportRecords');
    const csv = await records.downloadExport();
    expect(csv, 'the export holds the decision just made').toContain(receipt.consentId);

    await records.find(receipt.consentId);
    await records.deleteHistory();
    await records.admin.page.getByRole('searchbox', { name: 'Find a record by consent ID' }).fill(receipt.consentId);
    await records.admin.page.getByRole('button', { name: 'Find', exact: true }).click();
    await expect(records.admin.page.getByRole('alert')).toContainText('No record has this ID');
});
