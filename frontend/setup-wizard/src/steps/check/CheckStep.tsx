/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Check step: a test visit to one store view's storefront in six checks, run on the settings as stored. The
 * store view is the one the current scope stands for, and the card says which. Above the checks, a notice counts the
 * changes not saved yet; the strip under the card's head says what the last run means; a failed check a step can fix
 * leads to that step. The side panel explains test mode and links to the storefront in it. Every "Open Advanced
 * settings" link leads to the default scope with the Test Mode group open, whatever scope the wizard works on: Test
 * Mode is set there only.
 *
 * The check cannot run while test mode is off, while the admin may not run it, or while the scope stands for no
 * store view; each says why in place. The run itself — the window, the requests, following it — is the session's;
 * the step only starts and stops it and words what it reports.
 */
import type { ComponentType, JSX } from 'preact';
import { useKit } from '@hryvinskyi/admin-ui';
import {
    Button,
    Card,
    Columns,
    Notice,
    useChangeCount,
    useDraftItem,
    useEditLock,
    useScope,
    useSession,
    useStepNavigation,
    useT,
    type RequestFailure,
    type ScopeId,
    type StepId,
    type Translator,
} from '@hryvinskyi/admin-setup-wizard';
import type { SessionState } from '../../application/check-session.ts';
import type { CheckRun } from '../../domain/check-result.ts';
import { STRIPS, stripOf } from '../../domain/check-standing.ts';
import { checkedStore, storeNumber } from '../../domain/checked-store.ts';
import type { FixCode } from '../../domain/check-verdict.ts';
import { categoryLabel, categoryOptions } from '../shared/category-options.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useDataFaults } from '../shared/use-data-faults.ts';
import { useSaveWatch } from '../shared/use-save-watch.ts';
import { BLOCKING_STEP } from '../step-ids.ts';
import { finishedTime } from './check-time.ts';
import { cardLine, failureKey, isTestModeOff } from './check-lines.ts';
import { CheckRows } from './CheckRows.tsx';
import { TestModePanel } from './TestModePanel.tsx';
import { UnsavedNotice } from './UnsavedNotice.tsx';
import { testModeLink } from './test-mode-link.ts';
import { useCheckSession } from './use-check-session.ts';
import type { VerdictWords } from './verdict-text.ts';

/** The step each fix code opens. */
const FIX_STEPS = { blocking: BLOCKING_STEP } as const satisfies Record<FixCode, StepId>;

/** The run the rows show: the session's, else the last one the page knows of (none while a new one starts). */
const shownRun = (state: SessionState, latest: CheckRun | null): CheckRun | null => {
    if (state.kind === 'run') {
        return state.run;
    }
    return state.kind === 'starting' ? null : latest;
};

interface StoreCheckProps {
    readonly plugin: ConsentPlugin;
    readonly store: ScopeId;
    readonly storeId: number;
    readonly storeLabel: string;
    readonly words: VerdictWords;
    readonly advanced: string | null;
}

/** One store view's check; keyed by the store view, so another scope starts a session of its own. */
function StoreCheck({ plugin, store, storeId, storeLabel, words, advanced }: StoreCheckProps): JSX.Element {
    const { t } = words;
    const { locale } = useKit();
    const slice = useDraftItem(plugin.check).state;
    const navigation = useStepNavigation();
    const locked = useEditLock();
    const entry = plugin.checks.entry(store, slice.runs.get(store) ?? null);
    const session = useCheckSession(plugin, store, storeId, entry.latest);
    const state = session.state;
    const run = shownRun(state, entry.latest);
    const running = state.kind === 'starting' || (state.kind === 'run' && state.run.outcome === 'running' && state.lost === null);
    const savedSince = entry.savedSince && run !== null && entry.finished?.runId === run.runId;
    const strip = run === null ? null : stripOf(run, savedSince);
    const testMode = plugin.data.check.testMode;
    const line = cardLine(run, state.kind === 'starting', finishedTime(run?.finishedAt ?? null, locale) ?? '');
    const failure = state.kind === 'failed' ? state.failure : state.kind === 'run' ? state.lost : null;

    return (
        <Card
            icon="fact_check"
            title={t.t('cookie_consent.check.card.title')}
            aside={(
                <span style={{ display: 'flex', gap: '8px' }}>
                    {running && state.kind === 'run' ? <Button variant="tertiary" onClick={session.stop}>{t.t('cookie_consent.check.stop')}</Button> : null}
                    <Button
                        variant="secondary"
                        icon={run === null ? 'fact_check' : 'refresh'}
                        busy={running}
                        disabled={!testMode || !slice.allowed || locked}
                        onClick={session.run}
                    >
                        {t.t(running ? 'cookie_consent.check.running' : run === null ? 'cookie_consent.check.run' : 'cookie_consent.check.run_again')}
                    </Button>
                </span>
            )}
        >
            <p class="hui-muted" data-role="check-line">
                {t.t(line.key, ...line.params)}
            </p>
            <p class="hui-muted" data-role="check-store">{t.t('cookie_consent.check.card.store', storeLabel)}</p>
            {slice.allowed ? null : <Notice tone="warning">{t.t('cookie_consent.check.not_allowed')}</Notice>}
            {testMode ? null : <TestModeOff t={t} advanced={advanced} />}
            {state.kind === 'blocked' ? <Notice tone="error">{t.t('cookie_consent.check.blocked')}</Notice> : null}
            {failure === null || (isTestModeOff(failure) && !testMode) ? null : <FailureNotice t={t} failure={failure} advanced={advanced} />}
            {strip === null ? null : (
                <span data-role="check-strip" data-strip={strip}>
                    <Notice tone={STRIPS[strip].tone}>{t.t(STRIPS[strip].key)}</Notice>
                </span>
            )}
            <CheckRows
                run={run}
                words={words}
                onFix={(fix) => navigation.visit(FIX_STEPS[fix])}
            />
        </Card>
    );
}

/** A request of the check that failed: test mode switched off since the page was built, or what else went wrong. */
function FailureNotice({ t, failure, advanced }: {
    readonly t: Translator;
    readonly failure: RequestFailure;
    readonly advanced: string | null;
}): JSX.Element {
    return isTestModeOff(failure)
        ? <TestModeOff t={t} advanced={advanced} />
        : <Notice tone="error">{t.t(failureKey(failure))}</Notice>;
}

function TestModeOff({ t, advanced }: { readonly t: Translator; readonly advanced: string | null }): JSX.Element {
    return (
        <Notice tone="warning">
            {t.t('cookie_consent.check.test_mode_off')}
            {advanced === null ? null : (
                <>
                    {' '}
                    <a href={advanced} data-role="open-advanced">{t.t('cookie_consent.check.open_advanced')}</a>
                </>
            )}
        </Notice>
    );
}

export function createCheckStep(plugin: ConsentPlugin): ComponentType {
    const sources = [plugin.checks.subscribe];
    return function CheckStep(): JSX.Element {
        useDataFaults(plugin.faults);
        useChangeCount(sources);
        useSaveWatch(plugin.checks);
        const { scope, tree } = useScope();
        const categories = useDraftItem(plugin.categories);
        const navigation = useStepNavigation();
        const { session } = useSession();
        const t = useT();
        const check = plugin.data.check;
        const advanced = testModeLink(session.links.advanced, check.testModeAnchor);
        const store = checkedStore(scope, check.resolve);
        const storeId = store === null ? null : storeNumber(store);
        const options = categoryOptions(categories.state, true, t.t('cookie_consent.category.untitled'));
        const words: VerdictWords = {
            t,
            categoryName: (code) => categoryLabel(options, code),
            storeName: (code) => tree.scopes.find((item) => item.type === 'store' && item.code === code)?.name ?? code,
            stepNumber: (step) => navigation.steps.find((view) => view.step.id === step)?.number ?? null,
        };
        const storeLabel = store !== null && tree.has(store) ? tree.get(store).name : '';

        return (
            <Columns aside={<TestModePanel t={t} testMode={check.testMode} address={store === null ? null : check.addresses.get(store) ?? null} advanced={advanced} />}>
                <UnsavedNotice plugin={plugin} />
                {store === null || storeId === null ? (
                    <Card icon="fact_check" title={t.t('cookie_consent.check.card.title')}>
                        <p class="hui-muted">{t.t('cookie_consent.check.card.no_store')}</p>
                    </Card>
                ) : (
                    <StoreCheck
                        key={store}
                        plugin={plugin}
                        store={store}
                        storeId={storeId}
                        storeLabel={storeLabel}
                        words={words}
                        advanced={advanced}
                    />
                )}
            </Columns>
        );
    };
}
