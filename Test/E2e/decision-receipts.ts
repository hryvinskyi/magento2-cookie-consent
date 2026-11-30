import { expect } from '@hryvinskyi/magento2-e2e';
import type { Page, Response } from '@hryvinskyi/magento2-e2e';

/** A decision the page sent to the shop's decisions endpoint, and the shop's answer to it. */
export interface DecisionReceipt {
    readonly consentId: string;
    readonly method: string;
    readonly codes: readonly string[];
    readonly source: string;
    readonly status: number;
    readonly acknowledgedId: string | null;
}

const DECISIONS = /\/V1\/cookie-consent\/decisions$/;

/** The storage key under which the page keeps the decisions the shop has not acknowledged yet. */
const PENDING = 'hryvinskyi_cookie_consent_pending';

const isRecord = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

const text = (value: unknown, what: string): string => {
    if (typeof value !== 'string') {
        throw new Error(`The decision the page sent has no ${what}.`);
    }

    return value;
};

/** Reads one request to the decisions endpoint and its answer; a body that is not a decision fails the test. */
async function receiptOf(response: Response): Promise<DecisionReceipt> {
    const sent: unknown = response.request().postDataJSON();
    const decision: unknown = isRecord(sent) ? sent.decision : undefined;

    if (!isRecord(decision)) {
        throw new Error(`The page sent something that is not a decision: ${JSON.stringify(sent)}`);
    }

    const answer: unknown = response.ok() ? await response.json() : null;
    const codes: unknown = decision.codes;

    return {
        consentId: text(decision.consentId, 'consent id'),
        method: text(decision.method, 'method'),
        codes: Array.isArray(codes) ? codes.filter((code: unknown): code is string => typeof code === 'string') : [],
        source: text(decision.source, 'source'),
        status: response.status(),
        acknowledgedId: isRecord(answer) && typeof answer.consent_id === 'string' ? answer.consent_id : null,
    };
}

/**
 * The receipts of the decisions a page sends: each one the page sends to the shop's decisions endpoint, with the
 * shop's answer, and whether the page still keeps one it has not seen acknowledged.
 */
export class DecisionReceipts {
    private readonly page: Page;

    constructor(page: Page) {
        this.page = page;
    }

    /**
     * Runs an action that makes a decision and answers the receipt the page sent for it, once the shop answered.
     * A decision that never reaches the shop fails the test.
     */
    async of(action: () => Promise<void>): Promise<DecisionReceipt> {
        const answered = this.page.waitForResponse(
            response => DECISIONS.test(new URL(response.url()).pathname) && response.request().method() === 'POST',
        );

        await action();

        return receiptOf(await answered);
    }

    /** Waits until the page keeps no decision the shop has not acknowledged. */
    async noneWaiting(): Promise<void> {
        await expect
            .poll(() => this.page.evaluate(key => window.localStorage.getItem(key), PENDING), {
                message: 'decisions the shop has not acknowledged',
            })
            .toBeNull();
    }
}
