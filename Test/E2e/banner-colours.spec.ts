import { ADMIN_TAG, evidence, expect } from '@hryvinskyi/magento2-e2e';
import { ConsentSettingsPage } from './consent-settings-page';
import { test } from './consent-test';
import { contrastRatio, paintedOver, parsePaintedColour } from './painted-colour';

// A trace would keep the admin's session cookie.
test.use({ trace: 'off' });

const BANNER_FIELDS = ['look', 'scheme', 'background', 'text', 'button_text'] as const;

/**
 * The settings every case starts from: Ink, the colour scheme that follows the device, and no own colour. Each case
 * starts with the browser on a light device, so the banner first shows Ink's light variant, white with near-black text.
 */
const NO_OWN_COLOURS = { look: 'ink', scheme: 'auto', background: '', text: '', button_text: '' } as const;

/**
 * A quiet button tinted with white, as the browser reports it: the own palette's stylesheet mixes 8 % of the palette's
 * tint colour into transparent, which is that colour at 0.08 opacity over the banner's background.
 */
const WHITE_TINT = 'color(srgb 1 1 1 / 0.08)';

test.describe('The banner takes the colours the store owner chose', () => {
    // Every case saves the same default-scope settings, so the cases run one after another in one worker.
    test.describe.configure({ mode: 'default' });

    test('a banner background typed into the colour field paints the banner, and clearing it brings the look back', {
        tag: ADMIN_TAG,
    }, async ({ admin, storefront, page, consentUi }) => {
        const settings = new ConsentSettingsPage(admin);
        await settings.open();
        const original = await settings.values('banner', BANNER_FIELDS);

        try {
            await settings.chooseAll('banner', NO_OWN_COLOURS);
            await page.emulateMedia({ colorScheme: 'light' });

            await storefront.open(`?e2e-colours=${Date.now()}`);
            await expect(consentUi.banner).toBeVisible();
            await expect(consentUi.bannerLayer).not.toHaveAttribute('data-cc-palette', /.*/);
            await expect(consentUi.banner, 'the look\'s background').toHaveCSS('background-color', 'rgb(255, 255, 255)');
            await expect(consentUi.bannerTitle, 'the look\'s text').toHaveCSS('color', 'rgb(21, 21, 21)');

            await settings.open();
            const background = await settings.colourField('banner', 'background');
            await expect(background.swatch).toHaveAttribute('data-empty', 'true');

            // The picker's library is a module the page loads by its address when the swatch is first used.
            await background.swatch.click();
            await expect(background.picker, 'the picker opens').toBeVisible();
            await expect(background.picker, 'the picker\'s stylesheet applies').toHaveCSS('position', 'relative');
            await background.swatch.click();
            await expect(background.swatch).toHaveAttribute('aria-expanded', 'false');

            await background.input.fill('#231a2c');
            await expect(background.swatch).toHaveAttribute('data-empty', 'false');
            await expect(background.swatch).toHaveCSS('background-color', 'rgb(35, 26, 44)');
            await settings.choose('banner', 'background', await background.input.inputValue());

            await storefront.open(`?e2e-colours=${Date.now()}`);
            await expect(consentUi.bannerLayer).toHaveAttribute('data-cc-palette', 'own');
            await expect(consentUi.banner, 'the panel paints the chosen background')
                .toHaveCSS('background-color', 'rgb(35, 26, 44)');
            await expect(consentUi.bannerTitle, 'the title is the readable colour on it')
                .toHaveCSS('color', 'rgb(255, 255, 255)');
            await evidence('The banner on the Banner Background the store owner typed', consentUi.banner);

            await settings.open();
            const saved = await settings.colourField('banner', 'background');
            await expect(saved.input).toHaveValue('#231a2c');
            await saved.clear.click();
            await expect(saved.input).toHaveValue('');
            await settings.choose('banner', 'background', await saved.input.inputValue());

            await storefront.open(`?e2e-colours=${Date.now()}`);
            await expect(consentUi.banner).toBeVisible();
            await expect(consentUi.bannerLayer).not.toHaveAttribute('data-cc-palette', /.*/);
            await expect(consentUi.banner, 'the look\'s background again')
                .toHaveCSS('background-color', 'rgb(255, 255, 255)');
            await expect(consentUi.bannerTitle, 'the look\'s text again').toHaveCSS('color', 'rgb(21, 21, 21)');
        } finally {
            await settings.open();
            await settings.chooseAll('banner', original);
        }
    });

    test('a text colour with the colour scheme on auto follows the device between light and dark', {
        tag: ADMIN_TAG,
    }, async ({ admin, storefront, page, consentUi }) => {
        const settings = new ConsentSettingsPage(admin);
        await settings.open();
        const original = await settings.values('banner', BANNER_FIELDS);

        try {
            await settings.chooseAll('banner', { ...NO_OWN_COLOURS, text: '#231a2c' });

            await page.emulateMedia({ colorScheme: 'light' });
            await storefront.open(`?e2e-colours=${Date.now()}`);
            await expect(consentUi.bannerLayer).toHaveAttribute('data-cc-palette', 'own');
            await expect(consentUi.banner, 'light: the look\'s surface').toHaveCSS('background-color', 'rgb(255, 255, 255)');
            await expect(consentUi.bannerTitle, 'light: the chosen text').toHaveCSS('color', 'rgb(35, 26, 44)');

            // The same page, once the device switches: the stylesheet maps the dark variant, no reload.
            await page.emulateMedia({ colorScheme: 'dark' });
            await expect(consentUi.banner, 'dark: the look\'s surface').toHaveCSS('background-color', 'rgb(24, 24, 26)');
            await expect(consentUi.bannerTitle, 'dark: the chosen text gave way to white')
                .toHaveCSS('color', 'rgb(255, 255, 255)');
            await expect(consentUi.bannerSettingsButton, 'dark: the quiet button takes the dark variant\'s tint, white')
                .toHaveCSS('background-color', WHITE_TINT);
            await evidence('The banner on a dark device with a dark text colour chosen', consentUi.banner);
        } finally {
            await settings.open();
            await settings.chooseAll('banner', original);
        }
    });

    test('on a mid-grey background the quiet button is tinted towards white, so its black text still reads', {
        tag: ADMIN_TAG,
    }, async ({ admin, storefront, page, consentUi }) => {
        const settings = new ConsentSettingsPage(admin);
        await settings.open();
        const original = await settings.values('banner', BANNER_FIELDS);

        try {
            await settings.chooseAll('banner', { ...NO_OWN_COLOURS, background: '#787878' });
            await page.emulateMedia({ colorScheme: 'light' });

            await storefront.open(`?e2e-colours=${Date.now()}`);
            await expect(consentUi.bannerLayer).toHaveAttribute('data-cc-palette', 'own');
            await expect(consentUi.banner, 'the panel paints the chosen background')
                .toHaveCSS('background-color', 'rgb(120, 120, 120)');
            // Black is the text that reads on #787878 (4.76:1). 8 % of black over the grey would take the quiet
            // button down to 4.14:1, 8 % of white lifts it to 5.52:1.
            await expect(consentUi.bannerSettingsButton, 'the quiet button takes white\'s tint, not its text\'s black')
                .toHaveCSS('background-color', WHITE_TINT);

            const ground = parsePaintedColour(
                await consentUi.banner.evaluate(panel => getComputedStyle(panel).backgroundColor),
            );
            const [layer, text] = await consentUi.bannerSettingsButton.evaluate(button => {
                const style = getComputedStyle(button);

                return [style.backgroundColor, style.color] as const;
            });
            expect(
                contrastRatio(parsePaintedColour(text), paintedOver(parsePaintedColour(layer), ground)),
                'the quiet button\'s text reads on what the button paints',
            ).toBeGreaterThanOrEqual(4.5);
            await evidence('The banner on a mid-grey Banner Background', consentUi.banner);
        } finally {
            await settings.open();
            await settings.chooseAll('banner', original);
        }
    });
});
