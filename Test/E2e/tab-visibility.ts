import type { Page } from '@hryvinskyi/magento2-e2e';

/**
 * Moves a tab to the background and back, as a visitor switching tabs does.
 *
 * A headless browser keeps every tab visible, so bringing one to the front tells the others nothing. This sets the
 * document's visibility to hidden and then to visible, each announced with the browser's own `visibilitychange`
 * event, which is what a page that catches up on its return listens to.
 */
export async function switchAwayAndBack(page: Page): Promise<void> {
    await page.bringToFront();
    await page.evaluate(() => {
        const announce = (state: DocumentVisibilityState): void => {
            Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => state });
            Object.defineProperty(document, 'hidden', { configurable: true, get: () => state === 'hidden' });
            document.dispatchEvent(new Event('visibilitychange'));
        };

        announce('hidden');
        announce('visible');
    });
}
