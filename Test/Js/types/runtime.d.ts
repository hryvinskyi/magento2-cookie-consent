/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/// <reference path="published.d.ts" />

/*
 * The types the storefront runtime parts share. A part file is a classic script: it assigns its factory to
 * `parts['<code>']` and declares nothing else, so these declarations are global and every part sees them. What
 * code outside the runtime may rely on as well is in published.d.ts.
 */

/** The value a successful result carries under `key`, or a refusal with its reason */
type Result<K extends string, T, R extends string> =
    | ({ readonly ok: true } & { readonly [P in K]: T })
    | { readonly ok: false; readonly reason: R };

interface UndecidedState {
    readonly decided: false;
}

interface DecidedState {
    readonly decided: true;
    readonly id: string;
    readonly revision: number;
    readonly decidedAt: number;
    readonly method: DecisionMethod;
    readonly codes: readonly string[];
}

/** What a consent cookie says; it knows no policy */
type ConsentState = UndecidedState | DecidedState;

type DecisionResult = Result<'state', DecidedState, DecisionRefusal>;

/** Each member of a union without the fields the page adds */
type WithoutPageFields<V> = V extends unknown ? Omit<V, 'revision' | 'signalApplied' | 'renewal'> : never;

/** A consent state as it applies now under a policy: the consent view before the page adds its fields */
type Judgement = WithoutPageFields<ConsentView>;

type StorageKind = 'cookie' | 'local_storage' | 'session_storage' | 'indexed_db' | 'pixel';

/** A declared tracker as a matcher needs it: name pattern, storage kind, category code */
type DeclaredTracker = readonly [pattern: string, kind: StorageKind, category: string];

type TrackerPatternRefusal = 'empty' | 'character' | 'too_long' | 'wildcards';

interface TrackerMatcher {
    match(name: string, kind: StorageKind): DeclaredTracker | null;
}

type RuleTarget = 'script_src' | 'script_inline' | 'embed_src';

type RulePatternRefusal = 'empty' | 'host' | 'path' | 'character' | 'too_short' | 'too_long';

/** A blocking rule: what it looks at, the pattern, the category that gates a match and what to call it */
interface BlockingRule {
    readonly target: RuleTarget;
    readonly pattern: string;
    readonly category: string;
    readonly label: string;
    /** The merchant's stored rule; a contributed rule has none */
    readonly id?: number;
}

interface RuleMatch {
    readonly category: string;
    readonly label: string;
    /** The merchant's stored rule that won; a contributed rule's match has none */
    readonly id?: number;
}

interface RuleSet {
    script(src: string): RuleMatch | null;
    inline(text: string): RuleMatch | null;
    embed(src: string): RuleMatch | null;
}

type SameSite = 'Lax' | 'Strict' | 'None';

interface CookieSettings {
    readonly name: string;
    readonly path: string;
    readonly domain: string;
    readonly secure: boolean;
    readonly sameSite: SameSite;
}

interface Endpoints {
    readonly decisions: string;
    readonly observations: string;
    readonly declaration: string;
}

interface UiModules {
    readonly banner: string;
    readonly preferences: string;
    readonly declaration: string;
    readonly embed: string;
    readonly trigger: string;
    /** The storefront check's agent: only a test request's settings carry it */
    readonly check?: string | undefined;
}

/** How a visitor reopens a choice: a floating button on every page, or a link in the page's footer */
type TriggerStyle = 'float' | 'footer';

interface UiSettings {
    readonly modules: UiModules;
    readonly styles: string;
    readonly trigger: TriggerStyle;
    readonly options: UiOptions;
}

/** The runtime config document, version 2; a policy as well, through its first four fields */
interface RuntimeConfig extends Policy {
    readonly v: 2;
    readonly policyHash: string;
    readonly privacySignal: boolean;
    readonly reloadOnWithdraw: boolean;
    /** Whether the runtime writes its console log */
    readonly log: boolean;
    /** Whether this page view is a test request */
    readonly test: boolean;
    readonly cookie: CookieSettings;
    readonly endpoints: Endpoints;
    readonly ui: UiSettings;
    /** The codes of the parts the page starts, in the store's pool order */
    readonly active: readonly string[];
    /** One slice per part code, left for that part to parse */
    readonly parts: Readonly<Record<string, unknown>>;
}

/** The reason of a refused document is the path of the first field that broke, such as `$.cookie.name` */
type ConfigResult = Result<'config', RuntimeConfig, string>;

/** Reads one field of the settings document, or refuses it at the field's path */
type FieldReader<V> = (value: unknown, path: string) => V;

/** Asks the record the settings parser is reading for one of its own fields and reads it with the field's reader */
type FieldOf = <V>(key: string, read: FieldReader<V>) => V;

interface ConfigOptions {
    /** The origins an address may belong to, such as `https://shop.example`; the page's own at least */
    readonly origins: readonly string[];
}

interface ConsentPart {
    isCode(value: string): boolean;
    decode(value: string | null | undefined): ConsentState;
    encode(state: ConsentState): string;
    decide(policy: Policy, method: string, chosen: readonly string[], id: string, decidedAt: number): DecisionResult;
    validates(policy: Policy, state: ConsentState, now: number): boolean;
    judge(policy: Policy, state: ConsentState, now: number, privacySignal: boolean): Judgement;
    allows(judgement: Judgement, policy: Policy, code: string): boolean;
    isSource(value: unknown): value is ConsentSource;
}

interface PatternPart {
    refusal(value: string): TrackerPatternRefusal | null;
    isValid(value: string): boolean;
    matches(pattern: string, name: string): boolean;
    matcher(declared: readonly DeclaredTracker[]): TrackerMatcher;
}

interface RulePart {
    refusal(target: RuleTarget, value: string): RulePatternRefusal | null;
    ruleSet(rules: readonly BlockingRule[]): RuleSet;
}

interface ConfigPart {
    parse(raw: unknown, options: ConfigOptions): ConfigResult;
}

interface ConfigDeps {
    readonly consent: ConsentPart;
}

/** What a visitor chose: how, which codes for a custom choice, and where */
interface Decision {
    readonly method: DecisionMethod;
    readonly chosen: readonly string[];
    readonly source: ConsentSource;
}

type SubmitResult = Result<'consent', ConsentView, DecisionRefusal>;

/** Exactly the body the server's decisions endpoint takes */
interface Receipt {
    readonly consentId: string;
    readonly replacesId: string | null;
    readonly method: string;
    readonly codes: readonly string[];
    readonly revision: number;
    readonly decidedAt: number;
    readonly policyHash: string;
}

/**
 * A receipt as the browser keeps it until the server acknowledges it: the body, and where the decision was made —
 * the source and the page's path, never its query or fragment. A receipt kept before the two were stored has
 * neither.
 */
type PendingReceipt = Receipt & {
    readonly source?: ConsentSource;
    readonly page?: string;
};

/** Names a store holds, and removal of one of them */
interface NameStore {
    names(): string[];
    remove(name: string): void;
}

interface CookieJar extends NameStore {
    read(name: string): string | null;
    /** False when the browser refused the cookie */
    write(name: string, value: string, expiresAt: number): boolean;
}

interface Clock {
    /** Unix seconds */
    now(): number;
}

interface IdGenerator {
    /** A lower-case UUID version 4 */
    uuid(): string;
}

interface Page {
    privacySignal(): boolean;
    /** The path of the page's address, without its query or fragment */
    path(): string;
    reload(): void;
    /** The page came back from the back-forward cache or became visible again */
    onReturn(listener: () => void): void;
    whenIdle(task: () => void): void;
}

interface SignalRegistry extends SignalRegistrar {
    tellDefault(consent: ConsentView): void;
    tellUpdate(consent: ConsentView): void;
}

interface GateController {
    apply(consent: ConsentView): void;
    /** Whether a gated script or embed of the category was opened in this page view */
    hasRun(categoryCode: string): boolean;
}

interface Sweeper {
    sweep(refusedCodes: readonly string[]): void;
}

interface Publisher {
    ready(consent: ConsentView): void;
    changed(consent: ConsentView): void;
}

interface Outbox {
    enqueue(receipt: PendingReceipt): void;
    sync(): void;
}

/**
 * What the kernel asks of the UI: the banner, or the notice in its place, the trigger, and in a test request the
 * storefront check's agent
 */
interface UiRequests {
    banner(cause: UiCause): void;
    trigger(cause: UiCause): void;
    check(cause: UiCause): void;
}

/** What the public API asks of the UI */
interface UiPreferencesRequest {
    preferences(cause: UiCause): void;
}

/** What the gates ask of the UI: the placeholders of the embeds they hold back */
interface UiEmbedRequest {
    embed(cause: UiCause): void;
}

/** What the UI loader offers: one request per UI module, each with its cause */
interface UiLoader extends UiRequests, UiPreferencesRequest, UiEmbedRequest {
    declaration(cause: UiCause): void;
}

/** The pending receipts the outbox keeps until the server acknowledges them */
interface PendingReceipts {
    all(): readonly PendingReceipt[];
    add(receipt: PendingReceipt): void;
    remove(consentId: string): void;
}

interface Kernel extends ConsentReader {
    boot(): void;
    submit(decision: Decision): SubmitResult;
    resync(): void;
}

/** The kernel's reading of the settings: the parsed config is one */
interface KernelSettings {
    /** Whether this page view is a test request */
    readonly test: boolean;
    readonly cookie: { readonly name: string };
    readonly privacySignal: boolean;
    readonly reloadOnWithdraw: boolean;
    readonly policyHash: string;
    readonly ui: { readonly trigger: TriggerStyle };
}

interface KernelDeps {
    readonly consent: ConsentPart;
    readonly policy: Policy;
    readonly settings: KernelSettings;
    readonly cookieJar: CookieJar;
    readonly clock: Clock;
    readonly ids: IdGenerator;
    readonly page: Page;
    readonly signals: SignalRegistry;
    readonly gates: GateController;
    readonly sweeper: Sweeper;
    readonly publisher: Publisher;
    readonly outbox: Outbox;
    readonly ui: UiRequests;
    readonly logger: Logger;
}

interface ConsoleLike {
    info(...data: unknown[]): void;
    warn(...data: unknown[]): void;
    error(...data: unknown[]): void;
}

interface LoggerDeps {
    readonly console: ConsoleLike;
    /** Whether `info` writes: the store's console log setting, false until the settings are parsed */
    readonly log: boolean;
}

interface ClockDeps {
    readonly date: { now(): number };
}

interface RandomSource {
    readonly randomUUID?: (() => string) | undefined;
    getRandomValues(array: Uint8Array<ArrayBuffer>): Uint8Array<ArrayBuffer>;
}

interface IdDeps {
    readonly crypto: RandomSource;
}

/** The document as the cookie jar uses it; the cookie accessor is read from its prototype chain */
interface CookieDocument {
    readonly location: { readonly hostname: string };
}

interface CookieJarDeps {
    readonly doc: CookieDocument;
    readonly attributes: CookieSettings;
}

interface PageWindow {
    readonly navigator: object;
    readonly sessionStorage: Pick<KeyStorage, 'getItem'>;
    readonly location: { readonly pathname: string; reload(): void };
    addEventListener(type: 'pageshow', listener: (event: { readonly persisted: boolean }) => void): void;
    readonly requestIdleCallback?: ((task: () => void) => unknown) | undefined;
    setTimeout(task: () => void, delay: number): unknown;
}

interface PageDocument {
    readonly visibilityState: string;
    addEventListener(type: 'visibilitychange', listener: () => void): void;
}

interface PageDeps {
    readonly win: PageWindow;
    readonly doc: PageDocument;
    /** Whether this page view is a test request: only then does the storefront check's simulated signal count */
    readonly test: boolean;
}

interface SignalsDeps {
    readonly logger: Logger;
}

/** The keys of a web storage, as the runtime reads and removes them */
interface KeyStorage {
    readonly length: number;
    key(index: number): string | null;
    getItem(key: string): string | null;
    setItem(key: string, value: string): void;
    removeItem(key: string): void;
}

interface PendingReceiptsDeps {
    /** Reaching the storage may itself throw, so it is asked for on every use */
    readonly storage: () => KeyStorage;
    readonly logger: Logger;
    /** Tells a decision's source from anything else */
    readonly sources: Pick<ConsentPart, 'isSource'>;
}

/**
 * The storage kinds a script in the page can see. The `pattern` part's settings slice declares every tracker of
 * these kinds, the essential category's included, as `[pattern, kind, categoryCode]` triples; the composition
 * root builds one matcher from it and hands that to every part that asks which tracker a name belongs to.
 */
type BrowserKind = 'cookie' | 'local_storage' | 'session_storage';

interface SweepDeps {
    readonly cookieJar: NameStore;
    readonly storages: { readonly [K in Exclude<BrowserKind, 'cookie'>]: () => KeyStorage };
    /** Every declared tracker of the page */
    readonly declared: TrackerMatcher;
    readonly logger: Logger;
}

interface GatesDeps {
    readonly doc: HostDocument;
    readonly win: HostWindow;
    readonly logger: Logger;
    readonly slice: unknown;
    /** Asked for the placeholders of the embeds the gates hold back */
    readonly ui: UiEmbedRequest;
}

interface UiLoaderDeps {
    readonly doc: HostDocument;
    readonly win: HostWindow;
    readonly logger: Logger;
    readonly ui: UiSettings;
    /** Loads a module by address; the composition root's dynamic import */
    readonly load: (address: string) => Promise<unknown>;
}

interface ReceiptDeps {
    readonly win: HostWindow;
    readonly logger: Logger;
    readonly clock: Clock;
    readonly pending: PendingReceipts;
    readonly endpoint: string;
}

interface ApiDeps {
    readonly win: HostWindow;
    readonly doc: HostDocument;
    readonly logger: Logger;
    readonly kernel: Kernel;
    readonly ui: UiPreferencesRequest;
    /** The store's policy; the public API lists its categories */
    readonly policy: Policy;
    /** Tells a decision's source from anything a caller passes */
    readonly sources: Pick<ConsentPart, 'isSource'>;
}

interface ObserverDeps {
    readonly win: HostWindow;
    readonly doc: HostDocument;
    readonly logger: Logger;
    readonly page: Page;
    /** Every declared tracker of the page */
    readonly declared: TrackerMatcher;
    readonly endpoint: string;
    readonly slice: unknown;
    /** The consent in force, or null while it is not known */
    readonly consent: () => ConsentView | null;
}

/**
 * When an observed name was set, as its request says: before any decision, under a decision allowing nothing but
 * the essential category, or under one allowing more
 */
type ObservedState = 'before' | 'refused' | 'allowed';

/** Reports storage names no declared tracker matches, with the host of the script that wrote them */
interface ObservationReporter {
    report(names: readonly string[], kind: StorageKind, initiator: string): void;
}

interface GuardCookieDeps {
    readonly doc: HostDocument;
    readonly win: HostWindow;
    readonly logger: Logger;
    readonly kernel: Kernel;
    /** Every declared tracker of the page */
    readonly declared: TrackerMatcher;
    readonly slice: unknown;
    /** Where the guard reports the names it saw; does nothing when the observer is not in the page */
    readonly report: ObservationReporter['report'];
}

interface GuardScriptDeps {
    readonly doc: HostDocument;
    readonly win: HostWindow;
    readonly logger: Logger;
    readonly kernel: Kernel;
    readonly rule: RulePart;
    readonly slice: unknown;
}

/**
 * Every part factory by code; a part that needs no other part takes no argument. The optional ones may be
 * absent from a page; the composition root then stands in for them with ports that do nothing. `pattern` and
 * `rule` are libraries: present only when a part that needs one is, and that part is not made without it.
 */
interface RuntimeParts {
    consent: () => ConsentPart;
    pattern?: () => PatternPart;
    rule?: () => RulePart;
    config: (deps: ConfigDeps) => ConfigPart;
    kernel: (deps: KernelDeps) => Kernel;
    logger: (deps: LoggerDeps) => Logger;
    clock: (deps: ClockDeps) => Clock;
    id: (deps: IdDeps) => IdGenerator;
    'cookie-jar': (deps: CookieJarDeps) => CookieJar;
    page: (deps: PageDeps) => Page;
    signals: (deps: SignalsDeps) => SignalRegistry;
    'pending-receipts': (deps: PendingReceiptsDeps) => PendingReceipts;
    sweep?: (deps: SweepDeps) => Sweeper;
    gates?: (deps: GatesDeps) => GateController;
    'ui-loader'?: (deps: UiLoaderDeps) => UiLoader;
    receipt?: (deps: ReceiptDeps) => Outbox;
    api?: (deps: ApiDeps) => Publisher;
    observer?: (deps: ObserverDeps) => ObservationReporter;
    'guard-cookie'?: (deps: GuardCookieDeps) => void;
    'guard-script'?: (deps: GuardScriptDeps) => void;
}

/** A variable of the closure the server wraps the joined part files in; any other code is an extension's */
declare const parts: RuntimeParts & Record<string, unknown>;
