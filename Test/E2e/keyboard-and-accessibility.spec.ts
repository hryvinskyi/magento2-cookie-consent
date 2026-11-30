import { ADMIN_TAG, expect, READONLY_TAG, tabToNextControl } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page } from '@hryvinskyi/magento2-e2e';
import { ConsentSettingsPage } from './consent-settings-page';
import { test } from './consent-test';

// A trace would keep the admin's session cookie; the admin removes records and switches the banner's layout.
test.use({ trace: 'off' });

/** How many stops a visitor tabs through at most before a control must have been reached. */
const TAB_STOPS = 40;

/** Presses Tab until the control has the focus, as a keyboard user does; a control never reached fails the test. */
async function tabTo(page: Page, control: Locator, name: string): Promise<void> {
    for (let stop = 0; stop < TAB_STOPS; stop++) {
        if (await control.evaluate(element => element === document.activeElement)) {
            return;
        }
        await tabToNextControl(page);
    }

    throw new Error(`Tab never reached ${name} within ${TAB_STOPS} stops.`);
}

const BANNER_TREE = `
- dialog "We use cookies":
  - heading "We use cookies" [level=2]
  - paragraph: /Necessary cookies make the shop work/
  - button "Accept all"
  - button "Reject all"
  - button "Let me choose"
`;

test.describe('A visitor who uses only the keyboard can make every choice', () => {
    test('the banner is the first stop, and Escape leaves the cookie settings for the button that opened them', {
        tag: [READONLY_TAG, '@mobile'],
    }, async ({ storefront, page, consentUi }) => {
        await storefront.open();
        await expect(consentUi.banner).toBeVisible();

        const choose = consentUi.bannerButton('Let me choose');
        await tabToNextControl(page);
        await expect(consentUi.bannerButton('Accept all'), 'the banner is the first stop of the page').toBeFocused();

        await tabTo(page, choose, 'Let me choose');
        await page.keyboard.press('Enter');
        await expect(consentUi.preferences).toBeVisible();
        await expect(consentUi.preferences.getByRole('heading', { name: 'Cookie settings' })).toBeFocused();

        await page.keyboard.press('Escape');
        await expect(consentUi.preferences).toBeHidden();
        await expect(choose, 'focus goes back to what opened the settings').toBeFocused();
        expect((await consentUi.consent()).decided, 'leaving the settings decides nothing').toBe(false);
    });

    test('a choice made with Tab, Space and Enter is saved and recorded', {
        tag: ADMIN_TAG,
    }, async ({ storefront, page, consentUi, receipts, madeRecords }) => {
        await storefront.open();
        await expect(consentUi.banner).toBeVisible();

        await tabTo(page, consentUi.bannerButton('Let me choose'), 'Let me choose');
        await page.keyboard.press('Enter');
        await expect(consentUi.preferences).toBeVisible();

        const statistics = consentUi.categorySwitch('Statistics');
        await tabTo(page, statistics, 'the Statistics switch');
        await page.keyboard.press('Space');
        await expect(statistics).toHaveAttribute('aria-checked', 'true');

        const save = consentUi.dialogButton('Save my choice');
        await tabTo(page, save, 'Save my choice');
        const receipt = await receipts.of(() => page.keyboard.press('Enter'));
        madeRecords.add(receipt.consentId);

        expect(receipt).toMatchObject({ method: 'custom', source: 'preferences', status: 200 });
        expect([...receipt.codes].sort()).toEqual(['necessary', 'statistics']);
        await expect(consentUi.preferences).toBeHidden();
        await expect(consentUi.trigger, 'focus left on nothing goes to the cookie settings button').toBeFocused();
    });
});

test.describe('What a screen reader is told', () => {
    test('the cookie settings are a modal dialog named by its heading, with a named switch per category', {
        tag: READONLY_TAG,
    }, async ({ storefront, consentUi }) => {
        await storefront.open();
        await consentUi.bannerButton('Let me choose').click();

        await expect(consentUi.preferences).toHaveAttribute('aria-modal', 'true');
        await expect(consentUi.preferences).toMatchAriaSnapshot(`
          - dialog "Cookie settings":
            - heading "Cookie settings" [level=2]
            - paragraph: /Choose which cookies the shop may use/
            - button "Close"
            - heading "Necessary" [level=3]
            - button /\\d+ cookies?/
            - text: Always on
            - paragraph
            - heading "Preferences" [level=3]
            - button /\\d+ cookies?/
            - switch "Preferences"
            - paragraph
            - heading "Statistics" [level=3]
            - button /\\d+ cookies?/
            - switch "Statistics"
            - paragraph
            - heading "Marketing" [level=3]
            - button /\\d+ cookies?/
            - switch "Marketing"
            - paragraph
            - status
            - button "Accept all"
            - button "Reject all"
            - button "Save my choice"
        `);
    });

    test('the banner is a dialog named by its title with its three decisions, in every layout', {
        tag: ADMIN_TAG,
    }, async ({ admin, storefront, page, consentUi }) => {
        const settings = new ConsentSettingsPage(admin);
        await settings.open();
        const original = await settings.value('banner', 'layout');

        try {
            for (const layout of ['bar', 'box', 'dialog']) {
                await settings.choose('banner', 'layout', layout);
                // A fresh address, so the page is drawn with the layout just saved and not taken from the page cache.
                await storefront.open(`?e2e-layout=${layout}-${Date.now()}`);

                await expect(page.locator('[data-cc-layer="banner"]')).toHaveAttribute('data-cc-layout', layout);
                await expect.soft(consentUi.banner, `the ${layout} layout`).toMatchAriaSnapshot(BANNER_TREE);
            }

            expect(
                await consentUi.banner.evaluate(panel => panel.contains(document.activeElement)),
                'the centred dialog takes the focus',
            ).toBe(true);
        } finally {
            await settings.open();
            await settings.choose('banner', 'layout', original);
        }
    });
});
