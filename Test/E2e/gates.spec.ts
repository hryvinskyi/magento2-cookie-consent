import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { CmsPages } from './cms-pages';
import { test } from './consent-test';

// A trace would keep the admin's session cookie; the admin makes the test's page and removes its records.
test.use({ trace: 'off' });

const EMBED_TITLE = 'e2e shop map';

/** A page with a script held back for Statistics and an embed held back for Marketing, and a line after both. */
function gatedMarkup(embedAddress: string): string {
    return [
        '<script type="text/plain" data-consent-category="statistics">',
        'window.e2eGatedScriptRuns = (window.e2eGatedScriptRuns || 0) + 1;',
        '</script>',
        `<iframe data-consent-src="${embedAddress}" data-consent-category="marketing"`,
        ` data-consent-label="${EMBED_TITLE}" data-consent-kind="map" title="${EMBED_TITLE}"`,
        ' width="480" height="270" style="display:block;border:0"></iframe>',
        '<p id="e2e-after-embed">The line after the embed.</p>',
    ].join('');
}

test('a held-back script and embed open only once their category is allowed, the embed in its own box', {
    tag: ADMIN_TAG,
}, async ({ admin, storefront, page, consentUi, receipts, madeRecords }) => {
    const cms = new CmsPages(admin);
    const made = await cms.create({
        identifier: `e2e-consent-gates-${Date.now()}`,
        title: 'e2e consent gates',
        content: gatedMarkup(storefront.url('robots.txt')),
    });

    try {
        await storefront.open(made.identifier);
        await expect(consentUi.banner).toBeVisible();

        const embed = page.locator(`iframe[title="${EMBED_TITLE}"]`);
        const after = page.locator('#e2e-after-embed');
        const placeholder = consentUi.embedPlaceholder(EMBED_TITLE);
        const allow = placeholder.getByRole('button', { name: 'Allow Marketing cookies' });

        await expect(allow).toBeVisible();
        await expect(embed).not.toHaveAttribute('src', /./);
        expect(await page.evaluate(() => Reflect.get(window, 'e2eGatedScriptRuns'))).toBeUndefined();

        const placeholderBox = await placeholder.boundingBox();
        const lineBefore = await after.boundingBox();
        await evidence('The embed waits behind its placeholder', placeholder);

        const embedReceipt = await receipts.of(() => allow.click());
        madeRecords.add(embedReceipt.consentId);

        expect(embedReceipt).toMatchObject({ method: 'custom', source: 'embed', status: 200 });
        expect([...embedReceipt.codes].sort()).toEqual(['marketing', 'necessary']);
        await expect(embed).toHaveAttribute('src', storefront.url('robots.txt'));
        await expect(placeholder).toHaveCount(0);

        const embedBox = await embed.boundingBox();
        const lineAfter = await after.boundingBox();
        expect(embedBox, 'the embed opens in the box its placeholder held').toEqual(placeholderBox);
        expect(lineAfter?.y, 'nothing after the embed moves when it opens').toBe(lineBefore?.y);

        expect(
            await page.evaluate(() => Reflect.get(window, 'e2eGatedScriptRuns')),
            'the Statistics script still waits',
        ).toBeUndefined();

        await consentUi.trigger.click();
        await consentUi.categorySwitch('Statistics').click();
        const statisticsReceipt = await receipts.of(() => consentUi.dialogButton('Save my choice').click());
        madeRecords.add(statisticsReceipt.consentId);

        expect([...statisticsReceipt.codes].sort()).toEqual(['marketing', 'necessary', 'statistics']);
        await expect.poll(() => page.evaluate(() => Reflect.get(window, 'e2eGatedScriptRuns'))).toBe(1);
    } finally {
        await cms.remove(made);
    }
});
