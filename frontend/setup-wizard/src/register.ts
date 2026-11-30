/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent wizard's step plug-in, loaded by the page as `@hryvinskyi/cookie-consent-setup`: its default export
 * reads the plug-in's data once and registers the draft items and the steps. Importing it does nothing else.
 *
 * The banner preview's host is an ES module of its own, loaded by the specifier the data names (the page's import
 * map resolves it) the first time a preview is drawn. `createRegister` takes the loader, so a test hands its own.
 *
 * The steps are registered in the order the wizard shows them; a step added later joins this list at its place.
 *
 * The draft items are registered in the order they must be saved, because the wizard sends `normal` items in
 * registration order: the categories first — saving them may raise the consent revision by itself, and a tracker or a
 * rule may wait for a category saved in the same go — then the trackers and the blocking rules, and the revision
 * last, so its compare-and-raise sees the revision the categories left and one save never raises it twice. The
 * banner's switch is saved `last`, after everything else settled, so visitors start seeing the banner only with
 * settings that are stored. The check item holds no change and is never saved; it is there for its endpoints.
 *
 * Besides the steps, the plug-in fills four places of the frame's own parts: the review's "Switch on" card, the
 * primary button's "Save and switch on", the saved panel, and the header's "Banner on" / "Banner off".
 */
import type { PluginRegister } from '@hryvinskyi/admin-setup-wizard';
import { browserScheduler, browserTestWindows } from './adapters/browser-check.ts';
import { previewHost, type ModuleLoader } from './adapters/preview-host.ts';
import { createCheckMemory } from './application/check-memory.ts';
import type { Scheduler, TestWindowOpener } from './application/check-session.ts';
import { parseConsentData } from './data/consent-data.ts';
import { createBlockingItem } from './items/blocking.ts';
import { saveLabelKey } from './domain/live-switch.ts';
import { createCategoriesItem } from './items/categories.ts';
import { createCheckItem } from './items/check.ts';
import { createLiveItem } from './items/live.ts';
import { createRevisionItem } from './items/revision.ts';
import { createTrackersItem } from './items/trackers.ts';
import { bannerIssues, bannerSummary } from './steps/banner/banner-settings.ts';
import { createBannerStep } from './steps/banner/BannerStep.tsx';
import { blockingSummary } from './steps/blocking/blocking-step-summary.ts';
import { createBlockingStep } from './steps/blocking/BlockingStep.tsx';
import { categoriesSummary } from './steps/categories/categories-summary.ts';
import { createCategoriesStep } from './steps/categories/CategoriesStep.tsx';
import { checkNeedsAttention, checkSummary } from './steps/check/check-summary.ts';
import { createCheckStep } from './steps/check/CheckStep.tsx';
import { bannerHeaderBadge, createBannerState } from './steps/review/banner-badge.tsx';
import { savedPanel } from './steps/review/saved-panel.ts';
import { createSwitchOnSection } from './steps/review/SwitchOnSection.tsx';
import { createRulesStep } from './steps/rules/RulesStep.tsx';
import { rulesSummary } from './steps/rules/rules-settings.ts';
import { createScopeStep } from './steps/scope/ScopeStep.tsx';
import type { ConsentPlugin } from './steps/shared/plugin.ts';
import {
    BANNER_STEP,
    BLOCKING_STEP,
    CATEGORIES_STEP,
    CHECK_STEP,
    RULES_STEP,
    SCOPE_STEP,
    TEXTS_STEP,
    TRACKERS_STEP,
} from './steps/step-ids.ts';
import { createSuggestionMarks } from './steps/texts/suggestion-marks.ts';
import { textsIssues, textsNeedAttention, textsSummary } from './steps/texts/texts-settings.ts';
import { createTextsPreview } from './steps/texts/TextsPreview.tsx';
import { createTextsStep } from './steps/texts/TextsStep.tsx';
import { trackersNeedAttention, trackersSummary } from './steps/trackers/trackers-summary.ts';
import { createTrackersStep } from './steps/trackers/TrackersStep.tsx';

export const PLUGIN_ID = 'cookie_consent';

/** What the registration needs from the page beyond the SDK. */
export interface PluginEnvironment {
    /** Loads an ES module by a specifier the page's import map resolves. */
    readonly loadModule: ModuleLoader;
    /** Opens the storefront check's test window. */
    readonly testWindows: TestWindowOpener;
    /** The clock and the timer the check follows a run by. */
    readonly scheduler: Scheduler;
}

/** The review section the "Switch on" card is registered as. */
export const SWITCH_ON_SECTION = 'cookie_consent.switch_on';

export const createRegister = (environment: PluginEnvironment): PluginRegister => (sdk) => {
    const { data, faults } = parseConsentData(sdk.extensionData(PLUGIN_ID));
    const code = data.limits.code;
    const categories = createCategoriesItem(sdk.translator, {
        acceptsCode: (candidate) => code === null || code.test(candidate),
        nameLimit: data.limits.categoryName,
        descriptionLimit: data.limits.categoryDescription,
    });
    const trackers = createTrackersItem(sdk.translator);
    const blocking = createBlockingItem(sdk.translator);
    const revision = createRevisionItem(sdk.translator);
    const live = createLiveItem(sdk.translator);
    const check = createCheckItem();
    const plugin: ConsentPlugin = {
        data,
        faults,
        categories,
        trackers,
        blocking,
        revision,
        live,
        check,
        suggestions: createSuggestionMarks(),
        preview: data.preview === null ? null : previewHost(data.preview, environment.loadModule),
        checks: createCheckMemory(),
        testWindows: environment.testWindows,
        scheduler: environment.scheduler,
    };

    sdk.registerDraftItem(categories);
    sdk.registerDraftItem(trackers);
    sdk.registerDraftItem(blocking);
    sdk.registerDraftItem(revision);
    sdk.registerDraftItem(live);
    sdk.registerDraftItem(check);

    sdk.registerStep({
        id: SCOPE_STEP,
        icon: 'language',
        title: 'cookie_consent.scope.title',
        intro: 'cookie_consent.scope.intro',
        component: createScopeStep(plugin, { bannerState: createBannerState(plugin) }),
        summary: (context) => (context.view.scope.type === 'default'
            ? context.t.t('cookie_consent.scope.default.name')
            : context.view.scope.name),
    });
    sdk.registerStep({
        id: RULES_STEP,
        after: SCOPE_STEP,
        icon: 'checklist',
        title: 'cookie_consent.rules.title',
        intro: 'cookie_consent.rules.intro',
        component: createRulesStep(plugin),
        summary: rulesSummary,
    });
    sdk.registerStep({
        id: CATEGORIES_STEP,
        after: RULES_STEP,
        icon: 'label',
        title: 'cookie_consent.categories.title',
        intro: 'cookie_consent.categories.intro',
        component: createCategoriesStep(plugin),
        summary: (context) => categoriesSummary(context, context.itemState(categories)),
    });
    sdk.registerStep({
        id: TRACKERS_STEP,
        after: CATEGORIES_STEP,
        icon: 'search',
        title: 'cookie_consent.trackers.title',
        intro: 'cookie_consent.trackers.intro',
        component: createTrackersStep(plugin),
        summary: (context) => trackersSummary(context, context.itemState(trackers)),
        attention: (context) => trackersNeedAttention(context.itemState(trackers)),
    });
    sdk.registerStep({
        id: BLOCKING_STEP,
        after: TRACKERS_STEP,
        icon: 'block',
        title: 'cookie_consent.blocking.title',
        intro: 'cookie_consent.blocking.intro',
        skippable: true,
        component: createBlockingStep(plugin),
        summary: (context) => blockingSummary(context, context.itemState(blocking), data.rows),
    });
    sdk.registerStep({
        id: BANNER_STEP,
        after: BLOCKING_STEP,
        icon: 'tune',
        title: 'cookie_consent.banner.title',
        intro: 'cookie_consent.banner.intro',
        component: createBannerStep(plugin),
        issues: bannerIssues,
        summary: bannerSummary,
    });
    sdk.registerStep({
        id: TEXTS_STEP,
        after: BANNER_STEP,
        icon: 'translate',
        title: 'cookie_consent.texts.title',
        intro: 'cookie_consent.texts.intro',
        component: createTextsStep(plugin, { preview: createTextsPreview(plugin) }),
        issues: textsIssues(data),
        summary: (context) => textsSummary(context, context.itemState(categories), data),
        attention: (context) => textsNeedAttention(context, context.itemState(categories), data),
    });
    sdk.registerStep({
        id: CHECK_STEP,
        after: TEXTS_STEP,
        icon: 'fact_check',
        title: 'cookie_consent.check.title',
        intro: 'cookie_consent.check.intro',
        skippable: true,
        component: createCheckStep(plugin),
        summary: (context) => checkSummary(context, plugin),
        attention: (context) => checkNeedsAttention(context, plugin),
        subscribe: plugin.checks.subscribe,
    });

    sdk.registerReviewSection({ id: SWITCH_ON_SECTION, component: createSwitchOnSection(plugin) });
    sdk.registerSaveLabel((context) => {
        const key = saveLabelKey(context.itemState(live));
        return key === null ? null : context.t.t(key);
    });
    sdk.registerSavedPanel(savedPanel(plugin));
    sdk.registerHeaderBadge(bannerHeaderBadge(plugin));
};

const register: PluginRegister = createRegister({
    loadModule: (specifier) => import(specifier),
    testWindows: { open: () => browserTestWindows(window).open() },
    scheduler: browserScheduler,
});

export default register;
