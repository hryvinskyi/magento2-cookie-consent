import { test as base } from '@hryvinskyi/magento2-e2e';
import { ConsentUi } from './consent-ui';
import { DecisionReceipts } from './decision-receipts';
import { RecordsPage } from './records-page';

/** The consent records a test made on the storefront, removed again through Records once the test ends. */
export interface MadeRecords {
    /** Notes a consent ID whose history the test leaves behind. */
    add(consentId: string): void;
}

interface ConsentFixtures {
    /** The visitor's consent layers on the test's storefront page. */
    consentUi: ConsentUi;
    /** The decisions the storefront page sends, with the shop's answers. */
    receipts: DecisionReceipts;
    /** The consent admin's Records page, on the test's admin page. */
    records: RecordsPage;
    /**
     * Every consent ID the test notes here has its history deleted through Records after the test, whether it
     * passed or not: a decision on the storefront is recorded, and a test leaves no record behind.
     */
    madeRecords: MadeRecords;
}

/** The package's `test`, with the consent pages a test of this module works on. */
export const test = base.extend<ConsentFixtures>({
    consentUi: async ({ page }, use) => {
        await use(new ConsentUi(page));
    },
    receipts: async ({ page }, use) => {
        await use(new DecisionReceipts(page));
    },
    records: async ({ admin }, use) => {
        await use(new RecordsPage(admin));
    },
    madeRecords: async ({ admin }, use) => {
        const made = new Set<string>();

        await use({ add: consentId => void made.add(consentId) });

        if (made.size > 0) {
            const records = new RecordsPage(admin);

            await records.open();
            await records.deleteHistories([...made]);
        }
    },
});
