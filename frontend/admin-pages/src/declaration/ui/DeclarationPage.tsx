/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Declaration's frame: the bar that picks whose texts are shown, with the revision and *View on the storefront*;
 * the strip's place under it; what the last change came to; and the card with its two tabs, *Trackers* and
 * *Categories*, each with its count.
 *
 * The page draws the Categories tab itself. The strip and the Trackers tab are slots: what fills them is handed the
 * frame — the scope, the revision, the categories, the category the trackers are filtered to — and may move the page
 * to the trackers of a category or tell it about a new revision. A slot left empty draws nothing.
 */
import type { ComponentChildren, JSX } from 'preact';
import { Button, CardState, MessageStrip, TabPanel, Tabs, useKit, type Logger } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { DeclarationEndpoints } from '../adapters/declaration-endpoints.ts';
import { TABS, type Remote, type RemoteKind, type TabName } from '../application/declaration-state.ts';
import { useDeclaration, type DeclarationControls } from '../application/use-declaration.ts';
import { DEFAULT_SCOPE, type CategoryRow, type DeclarationData, type Revision } from '../domain/model.ts';
import { shownText } from '../domain/preview.ts';
import { CategoriesPanel } from './CategoriesPanel.tsx';
import { OUTCOME_TONES, outcomeText } from './category-words.ts';
import { languageName } from './language-name.ts';
import { ScopeBar } from './ScopeBar.tsx';

/** What a slot of the frame is handed. */
export interface DeclarationFrame {
    readonly scope: number;
    readonly revision: Revision;
    readonly categories: readonly CategoryRow[];
    /** The category the Trackers tab is filtered to; null for every category. */
    readonly trackerFilter: string | null;
    /** Opens the Trackers tab on one category's trackers, or on all of them. */
    showTrackers(code: string | null): void;
    /** Tells the page about a revision learnt elsewhere, so its header shows it. */
    revisionChanged(revision: Revision): void;
    /** Tells the page how many trackers the Trackers tab lists, so the tab's count follows. */
    trackersCounted(count: number): void;
    /** Shows the texts of a scope: 0 for the default texts, else a store view's id. */
    chooseScope(scope: number): void;
}

export interface DeclarationSlots {
    readonly strip?: ((frame: DeclarationFrame) => ComponentChildren) | undefined;
    readonly trackers?: ((frame: DeclarationFrame) => ComponentChildren) | undefined;
}

export interface DeclarationPageProps {
    readonly data: DeclarationData;
    readonly endpoints: DeclarationEndpoints;
    readonly logger: Logger;
    readonly slots?: DeclarationSlots | undefined;
    /** How long the page waits after a move before it saves the order. */
    readonly orderDelayMs?: number | undefined;
}

const TABS_ID = 'cookie-consent-declaration-tabs';

function Skeleton(): JSX.Element {
    const { t } = usePage().translator;
    return (
        <div class="cc-declaration__skeleton" aria-busy="true" aria-label={t('declaration.loading')}>
            {[0, 1, 2, 3].map((line) => <span key={line} class="cc-declaration__skeleton-line" />)}
        </div>
    );
}

interface CategoriesTabProps {
    readonly controls: DeclarationControls;
    readonly data: DeclarationData;
    readonly scopeName: string;
    readonly defaultLanguage: string;
}

function CategoriesTab({ controls, data, scopeName, defaultLanguage }: CategoriesTabProps): JSX.Element {
    const { t } = usePage().translator;
    const states: { [K in RemoteKind]: (remote: Remote<readonly CategoryRow[], K>) => JSX.Element } = {
        loading: () => <Skeleton />,
        failed: () => (
            <CardState
                kind="failed"
                title={t('declaration.failed.title')}
                text={t('declaration.failed.text')}
                action={{ label: t('declaration.retry'), onClick: controls.retry }}
            />
        ),
        loaded: (remote) => (
            <CategoriesPanel
                rows={remote.value}
                controls={controls}
                limits={data.limits}
                scopeName={scopeName}
                defaultLanguage={defaultLanguage}
            />
        ),
    };
    return drawRemote(states, controls.state.categories);
}

function drawRemote<K extends RemoteKind>(
    states: { [P in RemoteKind]: (remote: Remote<readonly CategoryRow[], P>) => JSX.Element },
    remote: Remote<readonly CategoryRow[], K>,
): JSX.Element {
    return states[remote.kind](remote);
}

export function DeclarationPage({ data, endpoints, logger, slots, orderDelayMs }: DeclarationPageProps): JSX.Element {
    const { locale } = useKit();
    const { translator } = usePage();
    const { t } = translator;
    const controls = useDeclaration(endpoints, data, logger, {
        firstTab: slots?.trackers === undefined ? 'categories' : 'trackers',
        orderDelayMs,
    });
    const { state } = controls;
    const rows = state.categories.kind === 'loaded' ? state.categories.value : [];
    const defaultLanguage = languageName(data.defaultLocale, locale);
    const scopeName = state.scope === DEFAULT_SCOPE
        ? defaultLanguage
        : data.stores.find((store) => store.id === state.scope)?.name ?? defaultLanguage;
    const frame: DeclarationFrame = {
        scope: state.scope,
        revision: state.revision,
        categories: rows,
        trackerFilter: state.trackerFilter,
        showTrackers: controls.showTrackers,
        revisionChanged: controls.revisionChanged,
        trackersCounted: controls.trackersCounted,
        chooseScope: controls.chooseScope,
    };
    const nameOf = (code: string): string => {
        const row = rows.find((candidate) => candidate.code === code);
        const name = row === undefined ? '' : shownText(row, state.scope, null).name;
        return name === '' ? t('declaration.category.untitled') : name;
    };
    const outcome = state.outcome;
    const inCard = outcome?.kind === 'refused' && (outcome.code !== null || state.editing?.draft.isNew === true);
    const panels: { [K in TabName]: () => ComponentChildren } = {
        trackers: () => slots?.trackers?.(frame) ?? null,
        categories: () => <CategoriesTab controls={controls} data={data} scopeName={scopeName} defaultLanguage={defaultLanguage} />,
    };
    const counts: { [K in TabName]: number } = { trackers: state.trackerCount ?? data.trackers, categories: rows.length };
    const adding = state.editing?.draft.isNew === true;
    return (
        <div class="cc-declaration">
            <ScopeBar
                stores={data.stores}
                scope={state.scope}
                defaultLocale={data.defaultLocale}
                revision={state.revision}
                storefront={data.storefront}
                onChange={controls.chooseScope}
            />
            {slots?.strip?.(frame) ?? null}
            {outcome === null || inCard ? null : (
                <MessageStrip
                    tone={OUTCOME_TONES[outcome.kind]}
                    role={OUTCOME_TONES[outcome.kind] === 'success' ? 'status' : 'alert'}
                    action={{ label: t('declaration.dismiss'), onClick: controls.dismiss }}
                >
                    {outcomeText(outcome, translator, nameOf)}
                </MessageStrip>
            )}
            <section class="hui-card cc-declaration__card">
                <div class="cc-declaration__card-head">
                    <Tabs
                        id={TABS_ID}
                        label={t('declaration.tabs.label')}
                        value={state.tab}
                        tabs={TABS.map((tab) => ({ value: tab, label: t(`declaration.tabs.${tab}`), count: counts[tab] }))}
                        onChange={(value) => controls.chooseTab(TABS.find((tab) => tab === value) ?? 'categories')}
                    />
                    {state.tab === 'categories' && state.categories.kind === 'loaded' ? (
                        <span class="hui-actions cc-declaration__card-actions">
                            <Button onClick={controls.startAdd} disabled={adding || state.busy}>{t('declaration.categories.add')}</Button>
                        </span>
                    ) : null}
                </div>
                <TabPanel id={TABS_ID} value={state.tab}>
                    {panels[state.tab]()}
                </TabPanel>
            </section>
        </div>
    );
}
