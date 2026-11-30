/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Overview: before setup, the hero that starts it; after, the store-view bar, the status card, the Choices card
 * and the table by store view in the main column, and what needs attention and the privacy signal beside them (under
 * them on a narrow page). The status card and the attention list do not depend on the numbers, so they stay while
 * the numbers load or fail.
 */
import type { JSX } from 'preact';
import { Columns, type Logger } from '@hryvinskyi/admin-ui';
import { PageFailure } from '../../shared/ui/PageFailure.tsx';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { OverviewEndpoints } from '../adapters/overview-endpoints.ts';
import { useOverview } from '../application/use-overview.ts';
import type { OverviewData } from '../domain/model.ts';
import { showsStoreTable } from '../domain/overview-view.ts';
import { ChoicesCard } from './ChoicesCard.tsx';
import { SetupHero } from './SetupHero.tsx';
import { AttentionPanel, PrivacyPanel } from './SidePanels.tsx';
import { StatusCard } from './StatusCard.tsx';
import { StoreBar } from './StoreBar.tsx';
import { StoreTable } from './StoreTable.tsx';

export interface OverviewPageProps {
    readonly data: OverviewData;
    readonly endpoints: OverviewEndpoints;
    readonly logger: Logger;
}

export function OverviewPage({ data, endpoints, logger }: OverviewPageProps): JSX.Element {
    const { t } = usePage().translator;
    const overview = useOverview(endpoints, data, logger);
    const { state } = overview;
    const { status, attention } = state.status;
    const loaded = state.choices.kind === 'loaded' ? state.choices.value : null;
    const failure = state.statusFailure === null ? null : (
        <PageFailure
            failure={state.statusFailure}
            text={t('overview.status.failed')}
            retryLabel={t('overview.retry')}
            onRetry={overview.retryStatus}
        />
    );
    if (!status.setUp) {
        return (
            <div class="cc-overview">
                {failure}
                <SetupHero setup={data.links.setup} />
            </div>
        );
    }
    return (
        <div class="cc-overview">
            <StoreBar stores={data.stores} store={state.store} onChange={overview.chooseStore} />
            {failure}
            <StatusCard status={status} setup={data.links.setup} />
            <Columns
                aside={(
                    <>
                        <AttentionPanel items={attention} />
                        {loaded === null || !loaded.hasNumbers ? null : <PrivacyPanel choices={loaded} />}
                    </>
                )}
            >
                <ChoicesCard
                    choices={state.choices}
                    period={state.period}
                    status={status}
                    settings={data.links.settings}
                    onPeriod={overview.choosePeriod}
                    onRetry={overview.retryChoices}
                />
                {loaded === null || !showsStoreTable(loaded) ? null : <StoreTable choices={loaded} stores={data.stores} />}
            </Columns>
        </div>
    );
}
