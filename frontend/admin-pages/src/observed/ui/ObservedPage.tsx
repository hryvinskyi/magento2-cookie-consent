/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Observed page: whether names are collected, the message about the last act, then one card with the three tabs
 * — *New*, *Added to the declaration*, *Ignored* — and, on *New*, the *Set without consent* filter and the search;
 * under it the privacy notice with the days a name is kept; the drawer a waiting name opens in.
 *
 * While collection is off, the card that starts it comes first, and the tabs stay only while the inbox holds names
 * decided earlier — so a tracker added automatically can still be undone or reviewed. When the list cannot be
 * loaded, the strip says that the reports are safe and offers *Try again*; the header and the tabs' counts stay.
 */
import type { JSX } from 'preact';
import { FilterChip, Notice, TabPanel, Tabs, TextInput, type Logger } from '@hryvinskyi/admin-ui';
import { PageFailure } from '../../shared/ui/PageFailure.tsx';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { ObservedEndpoints, Scheduler } from '../application/ports.ts';
import { useObserved, type ObservedControls } from '../application/use-observed.ts';
import { STATUSES, type ObservedData, type Status } from '../domain/model.ts';
import { rowOf } from '../domain/observed-view.ts';
import { CollectionBar } from './CollectionBar.tsx';
import { DecidedList } from './DecidedList.tsx';
import { InboxPanel } from './InboxPanel.tsx';
import { NoticeStrip } from './NoticeStrip.tsx';
import { ObservedDrawer } from './ObservedDrawer.tsx';
import { OffCard } from './OffCard.tsx';
import { TAB_PHRASES } from './observed-words.ts';

export interface ObservedPageProps {
    readonly data: ObservedData;
    readonly endpoints: ObservedEndpoints;
    readonly scheduler: Scheduler;
    readonly logger: Logger;
}

const TABS_ID = 'cc-observed-tabs';

const isStatus = (raw: string): raw is Status => STATUSES.some((status) => status === raw);

interface PanelProps {
    readonly controls: ObservedControls;
    readonly sampleEvery: number;
}

/** What each tab shows. */
const PANELS = {
    waiting: ({ controls, sampleEvery }: PanelProps) => <InboxPanel controls={controls} sampleEvery={sampleEvery} />,
    declared: ({ controls }: PanelProps) => <DecidedList controls={controls} />,
    ignored: ({ controls }: PanelProps) => <DecidedList controls={controls} />,
} as const satisfies Record<Status, (props: PanelProps) => JSX.Element>;

export function ObservedPage({ data, endpoints, scheduler, logger }: ObservedPageProps): JSX.Element {
    const { translator } = usePage();
    const { t, tn } = translator;
    const controls = useObserved(data, { endpoints, scheduler, logger });
    const { state } = controls;
    const { counts, collection } = state;
    const decidedBefore = counts.waiting + counts.declared + counts.ignored > 0;
    const showCard = state.listing.kind !== 'failed' && (collection.on || decidedBefore);
    const listing = state.listing.kind === 'loaded' ? state.listing.value : null;
    const drawerRow = state.drawer.kind === 'open' && listing !== null ? rowOf(listing.rows, state.drawer.id) : null;
    const Panel = PANELS[state.tab];

    return (
        <div class="cc-observed">
            <CollectionBar collection={collection} />
            <NoticeStrip
                notice={state.notice}
                raise={state.raise}
                onAskRaise={controls.askRaise}
                onConfirmRaise={controls.confirmRaise}
                onCancelRaise={controls.cancelRaise}
                onDismiss={controls.dismissNotice}
            />
            {state.listing.kind === 'failed' ? (
                <PageFailure
                    failure={state.listing.failure}
                    text={t('observed.failed.list')}
                    retryLabel={t('observed.retry')}
                    onRetry={controls.retryList}
                />
            ) : null}
            {collection.on ? null : <OffCard starting={state.writing === 'start'} onStart={controls.startCollecting} />}
            {showCard ? (
                <>
                    <section class="hui-card cc-observed__card" aria-label={t('observed.card.label')}>
                        <div class="cc-observed__card-head">
                            <Tabs
                                id={TABS_ID}
                                label={t('observed.tabs.label')}
                                value={state.tab}
                                tabs={STATUSES.map((status) => ({
                                    value: status,
                                    label: t(TAB_PHRASES[status]),
                                    count: counts[status],
                                    countTone: status === 'waiting' && counts.waiting > 0 ? 'accent' : 'neutral',
                                }))}
                                onChange={(value) => {
                                    if (isStatus(value)) {
                                        controls.changeTab(value);
                                    }
                                }}
                            />
                            {state.tab === 'waiting' && (counts.waiting > 0 || state.flagged || state.search !== '') ? (
                                <div class="cc-observed__filters">
                                    <FilterChip
                                        label={t('observed.filter.flagged')}
                                        pressed={state.flagged}
                                        onToggle={controls.toggleFlagged}
                                        count={counts.flagged}
                                        tone="error"
                                        size="control"
                                    />
                                    <TextInput
                                        id="cc-observed-search"
                                        type="search"
                                        value={state.search}
                                        onInput={controls.typeSearch}
                                        placeholder={t('observed.filter.search')}
                                        label={t('observed.filter.search')}
                                        width="medium"
                                    />
                                </div>
                            ) : null}
                        </div>
                        <TabPanel id={TABS_ID} value={state.tab}>
                            <Panel controls={controls} sampleEvery={collection.sampleEvery} />
                        </TabPanel>
                    </section>
                    <Notice tone="info" icon="lock" muted>{tn('observed.privacy', collection.keepDays)}</Notice>
                </>
            ) : null}
            {state.drawer.kind === 'open' && drawerRow !== null && listing !== null ? (
                <ObservedDrawer controls={controls} drawer={state.drawer} row={drawerRow} rows={listing.rows} total={listing.total} />
            ) : null}
        </div>
    );
}
