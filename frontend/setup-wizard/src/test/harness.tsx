/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent wizard's page for tests: a page configuration with the settings of the Rules, Banner and Texts steps
 * and the settings the fixture's contributed blocking rows edit, the items' slices and the plug-in's data from the contract
 * fixture, the contribution's phrases in source English and the frame's phrases each as its own key, the plug-in
 * registered the way the page registers it, and a fake network. A phrase a step asks for that neither sends fails
 * the test.
 *
 * The banner's switch starts as a shop whose setup was finished before, so a page that changes nothing has nothing
 * pending; a test of the first save hands the fixture's fresh slice. The storefront check's test window and clock are
 * fakes that open nothing and never tick unless a test hands its own.
 */
import { readFileSync } from 'node:fs';
import type { JSX } from 'preact';
import { createTranslator, KitProvider, type Fetch, type HttpResponse, type Kit } from '@hryvinskyi/admin-ui';
import {
    applyPlugin,
    createWizardRuntime,
    parsePageConfig,
    requireStepId,
    reviewRows,
    useHeaderBadges,
    useReviewSections,
    useSave,
    useSavedPanel,
    useSaveLabel,
    useStepNavigation,
    useWizard,
    wireValueOf,
    WizardProvider,
    type ClosingStep,
    type SaveReport,
    type StepId,
    type WizardRuntime,
} from '@hryvinskyi/admin-setup-wizard';
import type { ModuleLoader } from '../adapters/preview-host.ts';
import type { Scheduler, TestWindowOpener } from '../application/check-session.ts';
import { createRegister } from '../register.ts';
import { contractPhrases, fixture, withField } from './contract.ts';
import { fakePreviewHost } from './fake-preview-host.ts';

/** The frame's phrase keys, from the wizard package's own fixture beside its built SDK. */
function framePhrases(): Readonly<Record<string, string>> {
    const root = new URL('../../../../../', import.meta.resolve('@hryvinskyi/admin-setup-wizard'));
    const value: unknown = JSON.parse(readFileSync(new URL('Test/_contract/frame-phrases.json', root), 'utf8'));
    const keys: unknown = typeof value === 'object' && value !== null ? Reflect.get(value, 'keys') : undefined;
    if (!Array.isArray(keys) || !keys.every((key: unknown): key is string => typeof key === 'string')) {
        throw new Error('The wizard package\'s frame-phrases.json: expected {"keys": [string, ...]}');
    }
    return Object.fromEntries(keys.map((key) => [key, key]));
}

export const CATEGORIES_SAVE = 'https://admin.test/admin/cookieconsent/wizard_categories/save/key/0a1b2c/';
export const REVISION_SAVE = 'https://admin.test/admin/cookieconsent/wizard_revision/save/key/0a1b2c/';
export const TRACKERS_SAVE = 'https://admin.test/admin/cookieconsent/wizard_trackers/save/key/0a1b2c/';
export const BLOCKING_SAVE = 'https://admin.test/admin/cookieconsent/wizard_blocking/save/key/0a1b2c/';
export const LIVE_SAVE = 'https://admin.test/admin/cookieconsent/wizard_live/save/key/0a1b2c/';
export const CHECK_START = 'https://admin.test/admin/cookieconsent/check/start/key/0a1b2c/';
export const CHECK_INSPECT = 'https://admin.test/admin/cookieconsent/check/inspect/key/0a1b2c/';
export const CHECK_STATUS = 'https://admin.test/admin/cookieconsent/check/status/key/0a1b2c/';
export const CHECK_STOP = 'https://admin.test/admin/cookieconsent/check/stop/key/0a1b2c/';
export const CHECK_LATEST = 'https://admin.test/admin/cookieconsent/check/latest/key/0a1b2c/';

/** The banner's switch of a shop whose setup was finished before: nothing pending until the person chooses. */
export const finishedLive = (): unknown => withField(fixture('items', 'live', 'state'), ['setupFinished'], true);

export const ENGLISH_TEXTS: Readonly<Record<string, string>> = Object.freeze({
    text_title: 'We use cookies',
    text_message: 'Necessary cookies make the shop work.',
    text_accept: 'Accept all',
    text_reject: 'Reject all',
    text_choose: 'Let me choose',
    text_link: 'Privacy policy',
});

const option = (value: string, label: string): { value: string; label: string } => ({ value, label });

interface SettingSpec {
    readonly key: string;
    readonly path: string;
    readonly kind: string;
    readonly step: string;
    readonly label: string;
    readonly reach: string;
    readonly builtIn: boolean | string;
    readonly options?: readonly { value: string; label: string }[];
    readonly values?: Readonly<Record<string, boolean | string>>;
    readonly pattern?: { readonly source: string; readonly flags: string };
}

const setting = (spec: SettingSpec): Record<string, unknown> => ({
    options: [],
    values: {},
    locks: {},
    ...spec,
});

export interface PageOptions {
    /** A second website with one store view. */
    readonly secondWebsite?: boolean;
    /** Values of settings by key and scope, over the defaults below. */
    readonly values?: Readonly<Record<string, Readonly<Record<string, boolean | string>>>>;
    /** The plug-in's data; the fixture's when left out. */
    readonly data?: unknown;
    /** The categories item's slice; the fixture's when left out. */
    readonly categories?: unknown;
    /** The trackers item's slice; the fixture's when left out. */
    readonly trackers?: unknown;
    /** The blocking item's slice; the fixture's when left out. */
    readonly blocking?: unknown;
    /** The scope the page opens at; the default scope when left out. */
    readonly initialScope?: string;
    /** The banner switch's slice; a shop whose setup was finished, with the banner off, when left out. */
    readonly live?: unknown;
    /** The storefront check's slice; the fixture's when left out. */
    readonly check?: unknown;
}

function scopes(options: PageOptions): readonly Record<string, unknown>[] {
    const list: Record<string, unknown>[] = [
        { id: 'default', type: 'default', name: 'Default Config', code: '', parent: null },
        { id: 'website:1', type: 'website', name: 'Main Website', code: 'base', domain: 'www.example.com', parent: 'default' },
        { id: 'store:1', type: 'store', name: 'English', code: 'en', parent: 'website:1' },
        { id: 'store:2', type: 'store', name: 'Deutsch', code: 'de', parent: 'website:1' },
    ];
    return options.secondWebsite === true
        ? [
            ...list,
            { id: 'website:2', type: 'website', name: 'Wholesale', code: 'b2b', domain: 'b2b.example.com', parent: 'default' },
            { id: 'store:3', type: 'store', name: 'Trade', code: 'trade', parent: 'website:2' },
        ]
        : list;
}

type Values = (key: string, base?: Readonly<Record<string, boolean | string>>) => Readonly<Record<string, boolean | string>>;

/**
 * The settings the fixture's contributed rows edit. The first row's own settings are empty, so its controls show its
 * fallbacks' values (held back, Marketing).
 */
function blockingSettings(values: Values): readonly Record<string, unknown>[] {
    const mode = (key: string, value: string): Record<string, unknown> => setting({
        key,
        path: `sample/blocking/${key}`,
        kind: 'choice',
        step: 'blocking',
        label: key,
        reach: 'default',
        builtIn: '',
        options: [option('', 'Same as the shared setting'), option('held', 'Held back'), option('told', 'Told the choice')],
        values: values(key, { default: value }),
    });
    const category = (key: string, value: string): Record<string, unknown> => setting({
        key,
        path: `sample/blocking/${key}`,
        kind: 'text',
        step: 'blocking',
        label: key,
        reach: 'default',
        builtIn: '',
        values: values(key, { default: value }),
    });
    const flag = (key: string, value: boolean): Record<string, unknown> => setting({
        key,
        path: `sample/blocking/${key}`,
        kind: 'flag',
        step: 'blocking',
        label: key,
        reach: 'default',
        builtIn: false,
        values: values(key, { default: value }),
    });
    return [
        mode('sample_mode', ''),
        category('sample_category', ''),
        mode('sample_shared_mode', 'held'),
        category('sample_shared_category', 'marketing'),
        flag('sample_enabled', true),
        flag('sample_tag_used', true),
        mode('sample_paused_mode', 'held'),
        category('sample_paused_category', 'marketing'),
        flag('sample_paused_enabled', false),
        mode('sample_managed_mode', 'held'),
        category('sample_managed_category', 'statistics'),
        flag('sample_managed_enabled', true),
    ];
}

/** The Banner card's settings, with the configuration's defaults and the labels the server gives their options. */
function bannerSettings(values: Values): readonly Record<string, unknown>[] {
    const choice = (key: string, field: string, label: string, builtIn: string, choices: readonly (readonly [string, string])[]): Record<string, unknown> => setting({
        key,
        path: `hryvinskyi_cookie_consent/banner/${field}`,
        kind: 'choice',
        step: 'banner',
        label,
        reach: 'store',
        builtIn,
        options: choices.map(([value, text]) => option(value, text)),
        values: values(key),
    });
    const ownColour = (key: string, field: string, label: string): Record<string, unknown> => setting({
        key,
        path: `hryvinskyi_cookie_consent/banner/${field}`,
        kind: 'text',
        step: 'banner',
        label,
        reach: 'store',
        builtIn: '',
        pattern: { source: '^#[0-9a-fA-F]{6}$', flags: '' },
        values: values(key),
    });
    return [
        choice('banner_look', 'look', 'Look', 'ink', [['ink', 'Ink'], ['contrast', 'Contrast'], ['paper', 'Paper']]),
        choice('banner_layout', 'layout', 'Layout', 'box', [['bar', 'Bar'], ['box', 'Corner box'], ['dialog', 'Centred dialog']]),
        choice('banner_position', 'position', 'Bar Position', 'bottom', [['bottom', 'Bottom'], ['top', 'Top']]),
        choice('banner_corner', 'corner', 'Corner', 'end', [['end', 'End'], ['start', 'Start']]),
        choice('banner_scheme', 'scheme', 'Colour Scheme', 'auto', [['light', 'Light'], ['dark', 'Dark'], ['auto', 'Follow the device']]),
        choice('banner_corners', 'corners', 'Corners', 'soft', [['square', 'Square'], ['soft', 'Soft'], ['round', 'Round']]),
        choice('banner_buttons', 'buttons', 'Buttons', 'ink', [['ink', 'Black and white'], ['own', 'Your colour']]),
        setting({
            key: 'banner_accent',
            path: 'hryvinskyi_cookie_consent/banner/accent',
            kind: 'text',
            step: 'banner',
            label: 'Accent Colour',
            reach: 'store',
            builtIn: '#8c4a2b',
            pattern: { source: '^#[0-9a-fA-F]{6}$', flags: '' },
            values: values('banner_accent'),
        }),
        choice('banner_trigger', 'trigger', '“Cookie Settings” After a Choice', 'float', [['float', 'Floating button'], ['footer', 'Link in the footer']]),
        ownColour('banner_background', 'background', 'Banner Background'),
        ownColour('banner_text', 'text', 'Text Colour'),
        ownColour('banner_button_text', 'button_text', 'Button Text Colour'),
    ];
}

function settings(options: PageOptions): readonly Record<string, unknown>[] {
    const values = (key: string, base: Readonly<Record<string, boolean | string>> = {}): Readonly<Record<string, boolean | string>> =>
        ({ ...base, ...(options.values?.[key] ?? {}) });
    const text = (key: string, field: string, label: string): Record<string, unknown> => setting({
        key,
        path: `hryvinskyi_cookie_consent/texts/${field}`,
        kind: 'text',
        step: 'texts',
        label,
        reach: 'store',
        builtIn: '',
        values: values(key, { default: ENGLISH_TEXTS[key] ?? '' }),
    });
    return [
        setting({
            key: 'model',
            path: 'hryvinskyi_cookie_consent/consent/model',
            kind: 'choice',
            step: 'rules',
            label: 'Consent model',
            reach: 'store',
            builtIn: 'opt_in',
            options: [option('opt_in', 'Opt-in'), option('opt_out', 'Opt-out'), option('notice', 'Notice')],
            values: values('model', { default: 'opt_in' }),
        }),
        setting({
            key: 'granted_before_decision',
            path: 'hryvinskyi_cookie_consent/consent/granted_before_decision',
            kind: 'text',
            step: 'rules',
            label: 'On Before a Choice',
            reach: 'store',
            builtIn: '',
            values: values('granted_before_decision'),
        }),
        setting({
            key: 'privacy_signal',
            path: 'hryvinskyi_cookie_consent/consent/privacy_signal',
            kind: 'flag',
            step: 'rules',
            label: 'Respect the Browser’s Privacy Signal',
            reach: 'website',
            builtIn: true,
            values: values('privacy_signal'),
        }),
        setting({
            key: 'lifetime',
            path: 'hryvinskyi_cookie_consent/consent/lifetime_days',
            kind: 'choice',
            step: 'rules',
            label: 'A Choice Lasts',
            reach: 'website',
            builtIn: '365',
            options: [option('183', '6 months'), option('365', '12 months'), option('395', '13 months')],
            values: values('lifetime'),
        }),
        setting({
            key: 'reload_on_withdraw',
            path: 'hryvinskyi_cookie_consent/consent/reload_on_withdraw',
            kind: 'flag',
            step: 'rules',
            label: 'When Consent Is Withdrawn',
            reach: 'website',
            builtIn: true,
            values: values('reload_on_withdraw'),
        }),
        setting({
            key: 'retention',
            path: 'hryvinskyi_cookie_consent/records/retention_days',
            kind: 'choice',
            step: 'rules',
            label: 'Keep Consent Records For',
            reach: 'default',
            builtIn: '1095',
            options: [option('400', '13 months'), option('730', '24 months'), option('1095', '36 months'), option('1826', '60 months')],
            values: values('retention'),
        }),
        ...bannerSettings(values),
        text('text_title', 'title', 'Title'),
        text('text_message', 'message', 'Message'),
        text('text_accept', 'accept', 'Accept All'),
        text('text_reject', 'reject', 'Reject All'),
        text('text_choose', 'choose', 'Let Me Choose'),
        text('text_link', 'link', 'Privacy Link'),
        setting({
            key: 'privacy_page',
            path: 'hryvinskyi_cookie_consent/texts/privacy_page',
            kind: 'choice',
            step: 'texts',
            label: 'Privacy Page',
            reach: 'store',
            builtIn: '',
            options: [option('', 'None'), option('privacy-policy', 'Privacy policy')],
            values: values('privacy_page'),
        }),
        ...blockingSettings(values),
        setting({
            key: 'keep_default_texts',
            path: 'hryvinskyi_cookie_consent/texts/keep_default_texts',
            kind: 'flag',
            step: 'texts',
            label: 'Keep the Default Texts',
            reach: 'store',
            builtIn: false,
            values: values('keep_default_texts'),
        }),
    ];
}

/** The fixture's categories with no text typed at any store view but the default: every store view inherits. */
export const categoriesTypedAtDefaultOnly = (): unknown =>
    withField(fixture('items', 'categories', 'state'), ['categories', 2, 'texts'], [
        { store: 0, name: 'Loyalty', description: 'Remembers your loyalty level, so the right prices are shown.' },
    ]);

/** Every phrase the page sends: the contribution's in source English, the frame's as their keys. */
export const pagePhrases = (): Readonly<Record<string, string>> => ({ ...framePhrases(), ...contractPhrases() });

/** The consent wizard's page configuration. */
export function pageConfig(options: PageOptions = {}): unknown {
    return {
        wizard: { id: 'cookie_consent', title: 'Set up cookie consent', icon: 'cookie', reach: 'store' },
        formKey: 'form-key-fixture',
        endpoints: {
            save: 'https://admin.test/admin/hryvinskyi_setup_wizard/wizard/save/id/cookie_consent/',
            session: 'https://admin.test/admin/hryvinskyi_setup_wizard/wizard/session/id/cookie_consent/',
            items: {
                categories: { save: CATEGORIES_SAVE },
                trackers: { save: TRACKERS_SAVE },
                blocking: { save: BLOCKING_SAVE },
                revision: { save: REVISION_SAVE },
                live: { save: LIVE_SAVE },
                check: { start: CHECK_START, inspect: CHECK_INSPECT, status: CHECK_STATUS, stop: CHECK_STOP, latest: CHECK_LATEST },
            },
        },
        links: {
            advanced: {
                default: 'https://admin.test/admin/admin/system_config/edit/section/hryvinskyi_cookie_consent/',
                'website:1': 'https://admin.test/admin/admin/system_config/edit/section/hryvinskyi_cookie_consent/website/1/',
                'store:2': 'https://admin.test/admin/admin/system_config/edit/section/hryvinskyi_cookie_consent/store/2/',
            },
            close: { default: 'https://admin.test/admin/cookieconsent/overview/index/' },
        },
        locale: 'en_US',
        phrases: pagePhrases(),
        plugins: [{ id: 'cookie_consent', module: '@hryvinskyi/cookie-consent-setup' }],
        initialScope: options.initialScope ?? 'default',
        state: {
            scopes: scopes(options),
            settings: settings(options),
            items: {
                categories: options.categories === undefined ? fixture('items', 'categories', 'state') : options.categories,
                trackers: options.trackers === undefined ? fixture('items', 'trackers', 'state') : options.trackers,
                blocking: options.blocking === undefined ? fixture('items', 'blocking', 'state') : options.blocking,
                revision: fixture('items', 'revision', 'state'),
                live: options.live === undefined ? finishedLive() : options.live,
                check: options.check === undefined ? fixture('items', 'check', 'state') : options.check,
            },
        },
        extensions: { cookie_consent: options.data === undefined ? fixture('extensionData', 'cookie_consent') : options.data },
    };
}

/** One request the fake network was sent. */
export interface SentRequest {
    readonly url: string;
    readonly body: unknown;
    readonly signal: AbortSignal | null;
}

export type Scripted = (request: SentRequest) => Promise<HttpResponse>;

export interface FakeNetwork {
    readonly fetch: Fetch;
    readonly sent: SentRequest[];
}

export const json = (status: number, body: unknown): HttpResponse => ({
    status,
    redirected: false,
    text: async () => JSON.stringify(body),
});

/** Records every request and answers each from the script, in order. */
export function fakeNetwork(...answers: readonly Scripted[]): FakeNetwork {
    const sent: SentRequest[] = [];
    const queue = [...answers];
    const fetch: Fetch = (url, init) => {
        const body: unknown = typeof init.body === 'string' ? JSON.parse(init.body) : null;
        const request: SentRequest = { url, body, signal: init.signal ?? null };
        sent.push(request);
        const answer = queue.shift();
        return answer === undefined ? Promise.reject(new Error(`Nothing scripted for ${url}`)) : answer(request);
    };
    return { fetch, sent };
}

/** A request's address without its query (the form key and the AJAX marker the client adds to an item's call). */
export const addressOf = (url: string): string => url.split('?')[0] ?? url;

/**
 * A network that answers each address from its own queue, in order, whatever order the calls come in; a call to an
 * address with nothing left in its queue fails the test.
 */
export function routedNetwork(routes: Readonly<Record<string, readonly { readonly status: number; readonly body: unknown }[]>>): FakeNetwork {
    const queues = new Map(Object.entries(routes).map(([url, answers]) => [url, [...answers]]));
    const route: Scripted = async (request) => {
        const answer = queues.get(addressOf(request.url))?.shift();
        if (answer === undefined) {
            throw new Error(`Nothing scripted for ${request.url}`);
        }
        return json(answer.status, answer.body);
    };
    const total = [...queues.values()].reduce((sum, answers) => sum + answers.length, 0);
    return fakeNetwork(...Array.from({ length: total }, () => route));
}

export interface RuntimeOptions extends PageOptions {
    readonly network?: FakeNetwork;
    readonly logged?: string[];
    /** Loads the banner preview's host; a host that notes calls and draws nothing when left out. */
    readonly loadModule?: ModuleLoader;
    /** Opens the check's test window; one the browser refuses when left out. */
    readonly testWindows?: TestWindowOpener;
    /** The check's clock; one that stands still and never ticks when left out. */
    readonly scheduler?: Scheduler;
    /** Close the wizard with the review probe below, as the page closes it with the frame's review. */
    readonly review?: boolean;
}

/** The closing step of a page built with `review`. */
export const REVIEW_STEP = requireStepId('review');

/** What the frame's saved panel would draw from the plug-in's parts. */
function SavedProbe({ report }: { readonly report: SaveReport }): JSX.Element {
    const panel = useSavedPanel(report);
    return (
        <section data-testid="saved">
            <output data-testid="saved-title">{panel.title ?? ''}</output>
            <output data-testid="saved-text">{panel.text ?? ''}</output>
            <output data-testid="saved-facts">{panel.facts.map((fact) => `${fact.label}=${fact.value}`).join('|')}</output>
            <output data-testid="saved-links">
                {panel.links.map((list) => [
                    `${list.heading ?? ''}: ${list.subtitle ?? ''}`,
                    ...list.items.map((item) => `${item.title} [${item.action}] ${item.href}`),
                ].join('|')).join('||')}
            </output>
        </section>
    );
}

/**
 * The parts of the frame's review a plug-in fills, drawn plainly: the header's badges, the primary button's label
 * and a button that saves everything, each row's outcome after a save, the plug-in's sections, and the saved panel's
 * parts once everything is saved.
 */
function ReviewProbe(): JSX.Element {
    const label = useSaveLabel();
    const badges = useHeaderBadges();
    const sections = useReviewSections();
    const save = useSave();
    const { state } = useWizard();
    return (
        <div>
            <output data-testid="badges">{badges.map((badge) => `${badge.variant}:${badge.text}`).join('|')}</output>
            <output data-testid="save-label">{label ?? 'frame'}</output>
            <button type="button" data-testid="save" onClick={save.save}>save</button>
            <output data-testid="outcomes">
                {reviewRows(state.draft).map((row) => `${row.id}=${save.outcomeOf(row.id)?.kind ?? 'none'}`).join('|')}
            </output>
            {sections.map((section) => <section.component key={section.id} />)}
            {state.save.status === 'saved' ? <SavedProbe report={state.save.report} /> : null}
        </div>
    );
}

const REVIEW: ClosingStep = { id: REVIEW_STEP, icon: 'difference', title: 'frame.review.changes', component: ReviewProbe };

const NO_WINDOWS: TestWindowOpener = { open: () => null };
const STILL_CLOCK: Scheduler = { now: () => 0, later: () => () => undefined };

/** The wizard's runtime with the plug-in registered. */
export function createRuntime(options: RuntimeOptions = {}): WizardRuntime {
    const runtime = createWizardRuntime(parsePageConfig(pageConfig(options)), {
        fetch: (options.network ?? fakeNetwork()).fetch,
        baseUrl: 'https://admin.test/',
        navigator: { go: () => undefined, confirmLeave: () => true },
        logger: { error: (message: string) => options.logged?.push(message) },
        closing: options.review === true ? [REVIEW] : [],
        onMissingPhrase: (key: string): void => {
            throw new Error(`The page sends no phrase ${key}`);
        },
    });
    applyPlugin(runtime, createRegister({
        loadModule: options.loadModule ?? fakePreviewHost().load,
        testWindows: options.testWindows ?? NO_WINDOWS,
        scheduler: options.scheduler ?? STILL_CLOCK,
    }));
    return runtime;
}

/**
 * The kit as a test provides it: its own phrases read as their keys, and a phrase that names a field reads as its
 * key followed by the field, so a test can tell which field a control was named for.
 */
export function testKit(): Kit {
    return {
        locale: 'en_GB',
        translator: createTranslator({
            locale: 'en_GB',
            phrases: new Map([['kit.colour.pickFor', 'kit.colour.pickFor %1']]),
            onMissing: () => undefined,
        }),
    };
}

function CurrentStep(): JSX.Element {
    const navigation = useStepNavigation();
    const { pending, state } = useWizard();
    const Step = navigation.current.step.component;
    return (
        <div>
            <Step />
            <output data-testid="attention">{String(navigation.current.attention)}</output>
            <output data-testid="summaries">
                {navigation.steps.map((step) => `${step.step.id}=${step.summary ?? ''}`).join('|')}
            </output>
            <output data-testid="progress">
                {navigation.steps.map((step) => `${step.step.id}=${step.progress}`).join('|')}
            </output>
            <output data-testid="current">{navigation.current.step.id}</output>
            <output data-testid="pending">
                {pending.map((change) => `${change.scope}:${change.key}=${change.edit.op === 'set' ? String(wireValueOf(change.edit.value)) : 'inherit'}`).join('|')}
            </output>
            <output data-testid="review">
                {reviewRows(state.draft).map((row) => (row.kind === 'setting'
                    ? `setting:${row.change.key}`
                    : `${row.item}:${row.row.current} → ${row.row.next}`)).join('|')}
            </output>
            <button type="button" data-testid="continue" onClick={navigation.continue}>continue</button>
            {navigation.steps.map((view) => (
                <button key={view.step.id} type="button" data-testid={`visit-${view.step.id}`} onClick={() => navigation.visit(view.step.id)}>
                    {`visit ${view.step.id}`}
                </button>
            ))}
            <button type="button" data-testid="skip" onClick={navigation.skip}>skip</button>
        </div>
    );
}

/** One step of the wizard, inside the providers the page gives it. */
export function StepPage({ runtime, step }: { readonly runtime: WizardRuntime; readonly step: StepId }): JSX.Element {
    return (
        <KitProvider kit={testKit()}>
            <WizardProvider runtime={runtime} initialStep={step}>
                <CurrentStep />
            </WizardProvider>
        </KitProvider>
    );
}
