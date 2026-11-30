/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Records page: the export of what the filters match, then one card with the find field, the filters, the list
 * and its pager, the notice under it, and the drawer a record opens in. A deletion done says how many records went.
 *
 * *Export CSV* shows only for an admin who may export, and is unavailable while the list loads, while nothing matches
 * and while an export is still being built.
 */
import type { JSX } from 'preact';
import { Button, MessageStrip, type Logger } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { RecordsEndpoints } from '../adapters/records-endpoints.ts';
import type { Scheduler, Visibility } from '../application/ports.ts';
import { useRecords } from '../application/use-records.ts';
import { pageNumber } from '../domain/cursor-trail.ts';
import type { RecordsData } from '../domain/model.ts';
import { isPreparing } from '../domain/records-view.ts';
import { ExportStrip } from './ExportStrip.tsx';
import { FindField } from './FindField.tsx';
import { RecordDrawer } from './RecordDrawer.tsx';
import { RecordFilters } from './RecordFilters.tsx';
import { RecordsList } from './RecordsList.tsx';
import { RecordsNotice } from './RecordsNotice.tsx';

export interface RecordsPageProps {
    readonly data: RecordsData;
    readonly endpoints: RecordsEndpoints;
    readonly scheduler: Scheduler;
    readonly visibility: Visibility;
    readonly logger: Logger;
}

export function RecordsPage({ data, endpoints, scheduler, visibility, logger }: RecordsPageProps): JSX.Element {
    const { translator } = usePage();
    const { t, tn } = translator;
    const controls = useRecords(data, { endpoints, scheduler, visibility, logger });
    const { state } = controls;
    const loaded = state.list.kind === 'loaded' ? state.list.value : null;
    const exportUnavailable = loaded === null || loaded.total === 0 || isPreparing(state.exports.current) || state.exports.busy;

    return (
        <div class="cc-records">
            {state.deleted === null ? null : (
                <MessageStrip tone="success" role="status">{tn('records.delete.done', state.deleted)}</MessageStrip>
            )}
            {data.permissions.export ? (
                <>
                    <ExportStrip exports={state.exports} onCancel={controls.cancelExport} onRetry={controls.startExport} />
                    <div class="cc-records__toolbar">
                        <Button
                            variant="secondary"
                            icon="description"
                            disabled={exportUnavailable}
                            busy={isPreparing(state.exports.current)}
                            onClick={controls.startExport}
                        >
                            {isPreparing(state.exports.current) ? t('records.export.busyButton') : t('records.export.button')}
                        </Button>
                    </div>
                </>
            ) : null}
            <section class="hui-card cc-records__card" aria-label={t('records.card.label')}>
                <FindField
                    find={state.find}
                    notice={data.notice}
                    onType={controls.typeFind}
                    onFind={controls.find}
                    onClear={controls.clearFind}
                />
                <RecordFilters
                    filters={state.filters}
                    stores={data.stores}
                    methods={data.methods}
                    list={loaded}
                    onChange={controls.changeFilters}
                    onClear={controls.clearFilters}
                />
                <RecordsList
                    list={state.list}
                    filters={state.filters}
                    page={pageNumber(state.trail)}
                    pageSize={data.pageSize}
                    live={data.live}
                    marked={state.marked}
                    onOpen={controls.openRow}
                    onNext={controls.nextPage}
                    onPrevious={controls.previousPage}
                    onRetry={controls.retryList}
                    onClearFilters={controls.clearFilters}
                />
            </section>
            <RecordsNotice notice={data.notice} store={state.filters.store} rules={data.links.rules} />
            <RecordDrawer
                drawer={state.drawer}
                mayDelete={data.permissions.delete}
                onClose={controls.closeDrawer}
                onRetry={controls.openRow}
                onAskDeletion={controls.askDeletion}
                onKeep={controls.keepHistory}
                onDelete={controls.deleteHistory}
            />
        </div>
    );
}
