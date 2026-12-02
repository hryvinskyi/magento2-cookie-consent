import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page } from '@hryvinskyi/magento2-e2e';

/** The consent in force as the page's public consent API reports it. */
export interface ConsentView {
    readonly decided: boolean;
    readonly method: string | null;
    readonly allowed: readonly string[];
    readonly id: string | null;
}

/** The consent cookie as the browser holds it: `1.<consent id>.<revision>.<decided at>.<method>.<codes>`. */
export interface StoredConsent {
    readonly id: string;
    readonly revision: number;
    readonly method: string;
    readonly codes: readonly string[];
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

const stringList = (value: unknown): readonly string[] =>
    Array.isArray(value) ? value.filter((item: unknown): item is string => typeof item === 'string') : [];

/** Reads what the page's consent API answered; anything that is not its shape fails the test, naming it. */
export function parseConsentView(raw: unknown): ConsentView {
    if (!isRecord(raw) || typeof raw.decided !== 'boolean') {
        throw new Error(`The consent API answered something that is not a consent: ${JSON.stringify(raw)}`);
    }

    return {
        decided: raw.decided,
        method: typeof raw.method === 'string' ? raw.method : null,
        allowed: stringList(raw.allowed),
        id: typeof raw.id === 'string' ? raw.id : null,
    };
}

/** Reads the consent cookie's value; a value that is not one fails the test, naming it. */
export function parseStoredConsent(value: string): StoredConsent {
    const fields = decodeURIComponent(value).split('.');
    const [version, id, revision, , method, codes] = fields;

    if (fields.length !== 6 || version !== '1' || id === undefined || method === undefined || codes === undefined) {
        throw new Error(`The consent cookie holds something that is not a consent: ${value}`);
    }

    return { id, revision: Number(revision), method, codes: codes.split('-') };
}

/**
 * The visitor's side of the consent: the banner and the privacy-signal notice, the cookie settings dialog, the
 * floating button and the saved message, the declaration's card and the placeholders of held-back embeds.
 *
 * Every layer the consent modules draw is a `data-cc-layer` the page's templates publish; the parts a visitor works
 * are found by their role and their name, as a visitor (or a screen reader) finds them.
 */
export class ConsentUi {
    readonly page: Page;

    /** The banner of an undecided visitor, in whichever layout the store chose. */
    readonly banner: Locator;

    /** The banner layer's root, which carries the look, the layout and the palette as `data-cc-*` attributes. */
    readonly bannerLayer: Locator;

    /** The banner's title. */
    readonly bannerTitle: Locator;

    /** The banner's quiet button, the one that opens the cookie settings, whatever the store calls it. */
    readonly bannerSettingsButton: Locator;

    /** The notice a browser's privacy signal brings instead of the banner. */
    readonly notice: Locator;

    /** The cookie settings dialog. */
    readonly preferences: Locator;

    /** The floating cookie settings button of a visitor who decided. */
    readonly trigger: Locator;

    /** The message that a choice is saved. */
    readonly saved: Locator;

    /** The declaration widget's card with the visitor's own choice. */
    readonly declarationCard: Locator;

    constructor(page: Page) {
        this.page = page;
        this.banner = page.locator('[data-cc-layer="banner"] [data-cc-panel]');
        this.bannerLayer = page.locator('[data-cc-layer="banner"]');
        this.bannerTitle = this.banner.getByRole('heading', { level: 2 });
        this.bannerSettingsButton = this.banner.locator('[data-consent-action="preferences"]');
        this.notice = page.locator('[data-cc-layer="notice"]');
        this.preferences = page.locator('[data-cc-layer="preferences"]').getByRole('dialog');
        this.trigger = page.locator('[data-cc-layer="trigger"]').getByRole('button');
        this.saved = page.locator('[data-cc-layer="toast"]');
        this.declarationCard = page.locator('[data-consent-ui="declaration"]');
    }

    /** One of the banner's three decisions, by the label the store gave it. */
    bannerButton(label: string): Locator {
        return this.banner.getByRole('button', { name: label, exact: true });
    }

    /** The switch of one category in the cookie settings dialog, named as the store names the category. */
    categorySwitch(name: string): Locator {
        return this.preferences.getByRole('switch', { name, exact: true });
    }

    /** One of the dialog's buttons, by its label. */
    dialogButton(label: string): Locator {
        return this.preferences.getByRole('button', { name: label, exact: true });
    }

    /** The placeholder drawn in front of a held-back embed, found by the title the embed carries. */
    embedPlaceholder(title: string): Locator {
        return this.page.locator('[data-cc-layer="embed"]').filter({ hasText: title });
    }

    /** Waits until the consent runtime has published its API, so a reading of the consent means something. */
    async ready(): Promise<void> {
        await expect
            .poll(() => this.page.evaluate(() => 'hryvinskyiCookieConsent' in window), { message: 'the consent API' })
            .toBe(true);
    }

    /** The consent in force, read through the page's public consent API. */
    async consent(): Promise<ConsentView> {
        await this.ready();

        return parseConsentView(
            await this.page.evaluate(() => {
                const api: unknown = Reflect.get(window, 'hryvinskyiCookieConsent');
                const get: unknown = typeof api === 'object' && api !== null ? Reflect.get(api, 'get') : undefined;

                return typeof get === 'function' ? get.call(api) : null;
            }),
        );
    }

    /** The name of the consent cookie, as the store's runtime settings name it. */
    async cookieName(): Promise<string> {
        const name = await this.page.evaluate(() => {
            const text = document.getElementById('hryvinskyi-cookie-consent-config')?.textContent ?? 'null';
            const settings: unknown = JSON.parse(text);
            const cookie: unknown = typeof settings === 'object' && settings !== null
                ? Reflect.get(settings, 'cookie')
                : undefined;
            const value: unknown = typeof cookie === 'object' && cookie !== null ? Reflect.get(cookie, 'name') : null;

            return typeof value === 'string' ? value : null;
        });

        if (name === null) {
            throw new Error('The page holds no consent settings naming the consent cookie.');
        }

        return name;
    }

    /** The consent cookie the browser holds for the store, or null when there is none. */
    async storedConsent(): Promise<StoredConsent | null> {
        const name = await this.cookieName();
        const cookie = (await this.page.context().cookies(this.page.url())).find(each => each.name === name);

        return cookie === undefined ? null : parseStoredConsent(cookie.value);
    }

    /** The names the page keeps in its local storage. */
    localStorageNames(): Promise<string[]> {
        return this.page.evaluate(() => Object.keys(window.localStorage));
    }

    /**
     * The patterns of the declared trackers the page's runtime settings carry, the list its observer, sweep and
     * cookie guard work on; a page whose settings carry no such list fails the test, naming it.
     */
    async declaredPatterns(): Promise<string[]> {
        const list = await this.page.evaluate(() => {
            const text = document.getElementById('hryvinskyi-cookie-consent-config')?.textContent ?? 'null';
            const settings: unknown = JSON.parse(text);
            const parts: unknown = typeof settings === 'object' && settings !== null
                ? Reflect.get(settings, 'parts')
                : undefined;

            return typeof parts === 'object' && parts !== null ? Reflect.get(parts, 'pattern') : undefined;
        });

        if (!Array.isArray(list)) {
            throw new Error('The page\'s consent settings carry no declared trackers.');
        }

        return list.map((entry: unknown): string => {
            const pattern: unknown = Array.isArray(entry) ? entry[0] : undefined;
            if (typeof pattern !== 'string') {
                throw new Error(`A declared tracker is not [pattern, kind, category]: ${JSON.stringify(entry)}`);
            }

            return pattern;
        });
    }
}
