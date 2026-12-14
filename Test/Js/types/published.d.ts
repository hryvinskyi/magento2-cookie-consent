/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * What code outside the consent runtime may rely on: an extension part (a vendor's signal, typically), a UI module
 * and any page script. Global declarations, as a part file is a classic script; nothing here names the runtime's
 * own parts or the ports between them.
 *
 * A page reaches the consent through three things only: the frozen global `window.hryvinskyiCookieConsent`
 * (`CookieConsentApi`), the two document events of `ConsentEventDetails`, and the `data-consent-action` click
 * hooks: `accept-all`, `reject-all`, `withdraw`, `preferences`, and `allow` with the category's code in
 * `data-consent-category` on the same element. A click on such an element, or inside it, does what the matching
 * member of the global does and prevents the click's default action; the closest marked element decides, and any
 * other value of the attribute is ignored. The decision's source (`ConsentSource`) is read from
 * `data-consent-source` on the marked element or its nearest ancestor that has one; without one, or with a value
 * that is not a source, it is `api`.
 */

/** How a store asks: nothing before a decision, everything until refused, or information only */
type ConsentModel = 'opt_in' | 'opt_out' | 'notice';

/** What a visitor did; `gpc` is a browser privacy signal applied as a refusal */
type DecisionMethod = 'accept_all' | 'reject_all' | 'custom' | 'withdraw' | 'gpc';

/**
 * Where a decision was made: the banner, the preferences dialog, the cookie declaration, an embed's placeholder, the
 * browser's privacy signal, or a page script through the global
 */
type ConsentSource = 'banner' | 'preferences' | 'declaration' | 'embed' | 'signal' | 'api';

/** What a caller may say about a decision it makes through the global; anything else in it is ignored */
interface DecisionContext {
    /** A value that is not a `ConsentSource` counts as `api` */
    readonly source?: ConsentSource;
}

/** Why a decision is refused */
type DecisionRefusal = 'invalid_method' | 'invalid_id' | 'invalid_time' | 'invalid_code' | 'unknown_code';

interface PolicyCategory {
    readonly code: string;
    /** Exactly one category is essential: always allowed, never refused */
    readonly essential: boolean;
}

/** What a store asks: exactly one essential category, the active categories in display order */
interface Policy {
    readonly model: ConsentModel;
    readonly revision: number;
    /** How long a consent holds, in seconds */
    readonly lifetime: number;
    readonly categories: readonly PolicyCategory[];
    /**
     * Codes of the non-essential categories a visitor who has not chosen yet is allowed under opt-in, in display
     * order; "Reject all" and a respected privacy signal refuse them
     */
    readonly grantedBeforeDecision: readonly string[];
}

/**
 * The consent in force: plain, frozen and serialisable. `allowed` lists the allowed category codes in the store's
 * order, the essential one always among them; before a decision it is what the store's policy allows before one. `decidedAt`
 * is in Unix seconds; `revision` is the policy revision of the page; `signalApplied` says the consent was made
 * from the browser's privacy signal. `renewal` is true only while the visitor is undecided because the cookie holds a
 * choice made under an older revision of the policy, so the visitor is asked again; it is false once decided, and
 * the stale choice's id is never shown.
 */
type ConsentView =
    | {
        readonly decided: true;
        readonly allowed: readonly string[];
        readonly id: string;
        readonly method: DecisionMethod;
        readonly decidedAt: number;
        readonly revision: number;
        readonly signalApplied: boolean;
        readonly renewal: boolean;
    }
    | {
        readonly decided: false;
        readonly allowed: readonly string[];
        readonly id: null;
        readonly method: null;
        readonly decidedAt: null;
        readonly revision: number;
        readonly signalApplied: boolean;
        readonly renewal: boolean;
    };

/** What a decision made through the global answers */
type ConsentActionResult =
    | { readonly ok: true }
    | { readonly ok: false; readonly reason: DecisionRefusal };

/** The members of `window.hryvinskyiCookieConsent`; the object is frozen and returns nothing mutable */
interface CookieConsentApi {
    /** The version of this contract */
    readonly version: '1';
    /** The consent in force, a new frozen object on every call */
    get(): ConsentView;
    /** False for a code the store does not have */
    allows(code: string): boolean;
    /** The store's categories, in its order */
    categories(): readonly PolicyCategory[];
    /** The codes of the categories the store allows before a choice under opt-in, in its order */
    grantedBeforeDecision(): readonly string[];
    /**
     * Calls the listener at once with the consent in force, then after every change and before the change event is
     * dispatched; a listener that throws is logged and the others are still called. Answers the unsubscribe.
     */
    onChange(listener: (consent: ConsentView) => void): () => void;
    acceptAll(context?: DecisionContext): ConsentActionResult;
    rejectAll(context?: DecisionContext): ConsentActionResult;
    withdraw(context?: DecisionContext): ConsentActionResult;
    /** A custom decision granting exactly these codes and the essential one */
    choose(codes: readonly string[], context?: DecisionContext): ConsentActionResult;
    /** A custom decision that adds one category to what is allowed now */
    allow(code: string, context?: DecisionContext): ConsentActionResult;
    /** Opens the preferences dialog */
    openPreferences(): void;
}

/**
 * The `detail` of each event the runtime dispatches on `document`, by event name: `ready` once, when the consent of
 * the page view is known, and `changed` after every change. The detail is a frozen `ConsentView`.
 */
interface ConsentEventDetails {
    'hryvinskyi-cookie-consent:ready': ConsentView;
    'hryvinskyi-cookie-consent:changed': ConsentView;
}

/**
 * The page's window and document as code handed them sees them. Without the DOM library these are empty; a check
 * with the DOM library merges the browser's own types into them.
 */
interface HostWindow {}
interface HostDocument {}

interface Logger {
    /**
     * A line of the store's console log, written only when the store turned the log on; never a consent id, a
     * cookie's value or a receipt
     */
    info(message: string, detail?: unknown): void;
    warn(message: string, detail?: unknown): void;
    error(message: string, detail?: unknown): void;
}

/** Tells a vendor's tag the consent in that vendor's protocol */
interface Signal {
    readonly code: string;
    /** The model's default, once, before any vendor tag runs */
    onDefault(consent: ConsentView): void;
    /** The stored consent, then every change */
    onUpdate(consent: ConsentView): void;
}

/** Where a signal joins; one that registers late is told the default and the latest consent at once */
interface SignalRegistrar {
    register(signal: Signal): void;
}

/** Reads the consent in force and follows its changes */
interface ConsentReader {
    current(): ConsentView;
    allows(code: string): boolean;
    /** Called on every change, not at once; answers the unsubscribe */
    subscribe(listener: (consent: ConsentView) => void): () => void;
}

/** What an extension part is given; its file assigns `parts['<code>'] = function (deps) { … }` and nothing else */
interface ExtensionDeps {
    /** The part's own settings slice, as the server printed it; parse it */
    readonly settings: unknown;
    readonly signals: SignalRegistrar;
    readonly consent: ConsentReader;
    readonly policy: Policy;
    readonly logger: Logger;
    readonly win: HostWindow;
    readonly doc: HostDocument;
    /** Whether this page view is a test request; a part that reports anything to the store sends nothing then */
    readonly test: boolean;
}

type ExtensionFactory = (deps: ExtensionDeps) => unknown;

/** Settings a store hands every UI module, flat */
type UiOptions = Readonly<Record<string, string | number | boolean>>;

/**
 * What the `UiOptions` of a store hold: its banner's look, placement and wording, the same for every visitor of
 * the store view. A theme's own banner module reads these keys. Wording that is not a setting (the settings
 * button's label, a notice's buttons, a dialog's close button) is not here: the server-rendered templates hold it.
 */
type BannerOptions = {
    readonly look: 'ink' | 'contrast' | 'paper';
    readonly layout: 'bar' | 'box' | 'dialog';
    /** The edge the bar layout sits on; present whatever the layout is */
    readonly barPosition: 'bottom' | 'top';
    /** The bottom corner of the box and the floating settings button, by reading direction */
    readonly corner: 'end' | 'start';
    readonly scheme: 'light' | 'dark' | 'auto';
    readonly corners: 'square' | 'soft' | 'round';
    /** The buttons' colour under the ink look; present whatever the look is */
    readonly buttons: 'ink' | 'own';
    /** `#` and six lower-case hexadecimal digits */
    readonly accent: string;
    /**
     * The store's own background of the banner, its dialog and the settings button: empty for the look's, or `#` and
     * six lower-case hexadecimal digits. While any own colour is set, the layers paint their own palette from these
     * three in place of the look's colours, in the light and the dark variant of the colour scheme alike.
     */
    readonly backgroundColour: string;
    /**
     * The store's own text colour: empty for the look's, or `#rrggbb` in lower case. A text colour that does not
     * read on its background (a contrast below 4.5) is replaced by black or white on the storefront.
     */
    readonly textColour: string;
    /**
     * The store's own colour of the text on the buttons: empty for the look's, or `#rrggbb` in lower case; replaced
     * by black or white when it does not read on its button
     */
    readonly buttonTextColour: string;
    readonly trigger: 'float' | 'footer';
    /** The z-index of every consent layer: a whole number from 0 to 2147483647 */
    readonly zIndex: number;
    /** The privacy policy page's absolute address; empty when the store links to none */
    readonly privacyUrl: string;
    /** Every text is resolved for the store view and never empty */
    readonly textTitle: string;
    readonly textMessage: string;
    readonly textAccept: string;
    readonly textReject: string;
    readonly textChoose: string;
    readonly textLink: string;
    /** Shown in place of the title and the message when the policy changed since the visitor's last choice */
    readonly textRenewalTitle: string;
    readonly textRenewalMessage: string;
    /** Shown when the browser's privacy signal was applied as a refusal */
    readonly textSignalNotice: string;
    /** Shown once a choice is saved */
    readonly textSaved: string;
};

/**
 * The keys of the store's own colours among the `BannerOptions`; `textColour` is a colour, not wording, although its
 * name starts as the texts' do
 */
type OwnColourKey = 'backgroundColour' | 'textColour' | 'buttonTextColour';

/** A variant of the colour scheme: `light`, or `dark`; the scheme `auto` follows the device between the two */
type PaletteScheme = 'light' | 'dark';

/**
 * The colours a layer paints in one variant of its colour scheme, each `#rrggbb` in lower case: the background and
 * its text, the buttons and their text, and the primary action and its text. Every pair reads: its contrast ratio is
 * at least 4.5.
 */
interface PaletteVariant {
    readonly surface: string;
    readonly ink: string;
    readonly button: string;
    readonly onButton: string;
    readonly accent: string;
    readonly onAccent: string;
    /**
     * The colour the tints under text (a quiet button, a row's well) are mixed from: the text colour while those tints
     * still read with the text, otherwise white or black, whichever is on the background's side, away from the text
     */
    readonly tint: string;
}

/** The colours of a store's own palette, for each variant of the colour scheme */
interface OwnPalette {
    readonly light: PaletteVariant;
    readonly dark: PaletteVariant;
}

/**
 * An own colour the layers replaced because it does not read on its background: the pair it belongs to (the text,
 * the buttons' text, or the primary action's text, named only where that is not the buttons' pair), the contrast
 * ratio it had, rounded down to one decimal, the colour painted in its place, and the variants of the colour scheme
 * the store uses in which this happens, light first
 */
interface PaletteIssue {
    readonly pair: 'text' | 'buttons' | 'primary';
    readonly ratio: number;
    readonly used: string;
    readonly schemes: readonly PaletteScheme[];
}

/**
 * What `ownPalette(options)`, an export of the banner, the preferences and the trigger modules, answers for the
 * store's `BannerOptions`: no palette and no issue while no own colour is set; otherwise the palette the layers paint
 * and the issues, light before dark and, within a variant, text, buttons, primary
 */
interface OwnPaletteAnswer {
    readonly palette: OwnPalette | null;
    readonly issues: readonly PaletteIssue[];
}

/**
 * Why a UI module is asked for: the page booted or followed a decision another tab made (an undecided visitor's
 * banner, a decided one's floating trigger), the privacy signal was just applied (the notice in place of the
 * banner), a visitor or a page script opened the preferences, a decision was saved on this page (the "Saved"
 * message, and the trigger), or the page holds embeds that wait for their placeholder
 */
type UiCause = 'boot' | 'signal' | 'open' | 'saved' | 'embeds';

/** What a UI module's default export is called with, frozen */
interface UiMountContext {
    /** The only way to the consent: the same object as the global */
    readonly api: CookieConsentApi;
    readonly options: UiOptions;
    readonly doc: HostDocument;
    /** Why the module is mounted: the cause of the first request */
    readonly cause?: UiCause;
}

/** What a mounted UI module may return to hear about later requests; both members are optional */
interface UiHandle {
    /** The store's options changed: redraw with these */
    update?(options: UiOptions): void;
    /** The module is asked for again, after it mounted, for this cause */
    request?(cause: UiCause): void;
}

/**
 * A UI module (the banner, the preferences dialog, the declaration, an embed's placeholder, the trigger, and in a test
 * request only the storefront check's agent, `check`, asked for once per page view after `ready`) is one ES
 * module file with no relative import — the platform may serve it minified under another name — whose default
 * export is this function: `export default function mount(context) { … }`. It reaches the consent only through
 * `context.api` and the document events. It is loaded and called at most once per page view, when the runtime or a
 * page script first asks for it, with the cause of that request; a throw or a rejected promise is logged, and the
 * next request loads and calls it again. What it returns, or what its promise settles to, may be a `UiHandle`:
 * every later request then calls `request(cause)` once the mount has settled, in the order the requests came. A
 * module that returns nothing hears of no later request; a `request` that throws is logged, and the next request
 * still reaches it.
 */
type UiMount = (context: UiMountContext) => void | UiHandle | Promise<void | UiHandle>;
