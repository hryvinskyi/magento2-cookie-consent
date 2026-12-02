/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/// <reference lib="dom" />
/// <reference path="./published.d.ts" />

/*
 * The banner preview host, `view/adminhtml/web/js/preview/banner-preview.js`, as an admin screen builds against it:
 * an ES module with one export. The admin serves it as `Hryvinskyi_CookieConsent::js/preview/banner-preview.js`;
 * the storefront's banner module, trigger module and stylesheet it is handed are the module's `js/ui/banner.js`,
 * `js/ui/trigger.js` and `css/cookie-consent.css` from its shared view files, and the templates are the markup the
 * module's banner templates renderer prints for a store view. `PaletteIssue` is the UI modules' published type of
 * an own colour that gave way, as `published.d.ts` declares it.
 */

/** What the preview shows: the banner a visitor gets first, or the "Cookie settings" button after a choice */
export type PreviewView = 'banner' | 'after';

/** The viewport the frame has: a desktop browser (1120 × 640, drawn at 0.71) or a phone (375 × 720, drawn at 0.62) */
export type PreviewDevice = 'desktop' | 'phone';

/** The page behind the banner: light or dark, which is also the frame's colour scheme */
export type PreviewShop = 'light' | 'dark';

/** What is drawn behind the banner: a sample shop, or a neutral page of grey shapes */
export type PreviewBackdrop = 'shop' | 'skeleton';

/**
 * The banner options a store's storefront hands its UI modules (the keys and values of the storefront's
 * `BannerOptions`); the modules parse them, so a value they do not know is their default
 */
export type PreviewOptions = Readonly<Record<string, string | number | boolean>>;

export interface PreviewModules {
    /** The storefront banner module's address */
    readonly banner: string;
    /** The storefront trigger module's address */
    readonly trigger: string;
}

export interface BannerPreviewParams {
    /** Where the preview's box is added; the preview never touches anything else of the page */
    readonly container: HTMLElement;
    readonly modules: PreviewModules;
    /** The storefront stylesheet's address */
    readonly styles: string;
    /** The server-rendered markup of the banner's and the trigger's templates */
    readonly templates: string;
    readonly options: PreviewOptions;
    readonly view: PreviewView;
    readonly device: PreviewDevice;
    readonly shop: PreviewShop;
    /** The sample shop when not given */
    readonly backdrop?: PreviewBackdrop;
    /** The one line shown in the box when the preview cannot be drawn, already translated */
    readonly failureText: string;
}

export interface PreviewChoice {
    readonly view?: PreviewView;
    readonly device?: PreviewDevice;
    readonly shop?: PreviewShop;
    readonly backdrop?: PreviewBackdrop;
}

export interface BannerPreview {
    /** Redraws the mounted banner, or button, with these options in place */
    update(options: PreviewOptions): void;
    /**
     * Shows another view, device, shop or backdrop, redrawing only what changed; settles once drawn, or once the
     * failure line is shown, and never rejects
     */
    show(choice: PreviewChoice): Promise<void>;
    /** Removes the preview's box; the preview does nothing afterwards */
    destroy(): void;
    /**
     * The own colours that gave way for the options last handed in (the params' or the latest `update`'s), at once:
     * the mounted module's `ownPalette` export applied to the options that module draws with, its `parseOptions`
     * export's reading of them when it has one (a colour still being typed is judged as the default the module
     * draws in its place); the banner module's for the view "banner" and the trigger module's for "after". Only
     * issues of the published shape are kept. Empty before a module has loaded, while no own colour is set, for a
     * module without an `ownPalette` export, and when either export throws (the cause is logged).
     */
    issues(): readonly PaletteIssue[];
}

/**
 * Adds the preview to the container and draws it; settles once drawn, or once the failure line is shown (the cause
 * is logged), and never rejects
 */
export function createBannerPreview(params: BannerPreviewParams): Promise<BannerPreview>;
