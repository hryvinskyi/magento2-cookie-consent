/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The waiting names: the bar for the ticked rows, the table — names set without consent first, with the red edge and
 * the state pill, then the most widely seen — *Show N more* while the server has more, and the line that says how the
 * counts were made: the order, the sample, and what a share of `reports` is a share of. Clicking a row opens it; a
 * row a bulk declaration left ticked says why it was not added.
 *
 * Names, hosts and suggested texts are drawn as text.
 */
import type { JSX } from 'preact';
import { Badge, Button, CardState, DataTable, StatePill, type TableColumn } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { ObservedControls } from '../application/use-observed.ts';
import type { Listing, ObservedRow } from '../domain/model.ts';
import { barWidth, basisOf, isFlagged, sharePercent } from '../domain/observed-view.ts';
import { BulkBar } from './BulkBar.tsx';
import { categoryName, useObservedEnv } from './observed-env.tsx';
import {
    EMPTY_PHRASES,
    FLAG_PILLS,
    FOOTER_PHRASES,
    KIND_PHRASES,
    refusalText,
    sampleKindOf,
    SHARE_PHRASES,
} from './observed-words.ts';

export const TABLE_ID = 'cc-observed-inbox';

/** The placeholder rows drawn while the list loads. */
const LOADING_ROWS = 6;

export interface InboxPanelProps {
    readonly controls: ObservedControls;
    readonly sampleEvery: number;
}

export function InboxPanel({ controls, sampleEvery }: InboxPanelProps): JSX.Element {
    const { translator, format } = usePage();
    const { t, tn } = translator;
    const env = useObservedEnv();
    const { state } = controls;
    const listing: Listing | null = state.listing.kind === 'loaded' ? state.listing.value : null;
    const filtered = state.flagged || state.search.trim() !== '';

    const columns: readonly TableColumn<ObservedRow>[] = [
        {
            key: 'name',
            header: t('observed.col.name'),
            width: 'minmax(0,1.5fr)',
            narrowWidth: 'minmax(0,1.4fr)',
            cell: (row) => {
                const refusal = state.refusals.get(row.id);
                const kind = t(KIND_PHRASES[row.kind]);
                const retention = row.suggestion?.retention ?? '';
                return (
                    <span class="cc-observed__cell">
                        <span class="cc-observed__name">{row.name}</span>
                        <span class="cc-observed__sub">{retention === '' ? kind : t('observed.row.kindKept', kind, retention)}</span>
                        {refusal === undefined ? null : (
                            <span class="cc-observed__refused" role="alert">{t('observed.row.refused', refusalText(refusal, t))}</span>
                        )}
                    </span>
                );
            },
        },
        {
            key: 'setBy',
            header: t('observed.col.setBy'),
            width: 'minmax(0,1.2fr)',
            narrowWidth: 'minmax(0,1fr)',
            cell: (row) => (
                <span class="cc-observed__cell">
                    <span class="cc-observed__by">{setByOf(row, t)}</span>
                    <span class="cc-observed__host">{row.host === '' ? t('observed.row.ownPages') : row.host}</span>
                </span>
            ),
        },
        {
            key: 'seen',
            header: t('observed.col.seen'),
            width: '150px',
            narrowWidth: '112px',
            cell: (row) => (
                <span class="cc-observed__cell">
                    <span class="cc-observed__visits">{tn('observed.row.visits', row.sightings)}</span>
                    <span class="cc-observed__share">
                        <span class="cc-observed__track"><span class="cc-observed__fill" style={{ width: `${barWidth(row.share)}%` }} /></span>
                        {t(SHARE_PHRASES[row.basis], format.percent(sharePercent(row.share)))}
                    </span>
                </span>
            ),
        },
        {
            key: 'when',
            header: t('observed.col.when'),
            width: '190px',
            narrowWidth: '168px',
            cell: (row) => <StatePill tone={FLAG_PILLS[row.flag].tone}>{t(FLAG_PILLS[row.flag].phrase)}</StatePill>,
        },
        {
            key: 'suggested',
            header: t('observed.col.suggested'),
            width: '150px',
            narrowWidth: '108px',
            cell: (row) => row.suggestion === null
                ? <span class="cc-observed__muted">{t('observed.row.noMatch')}</span>
                : <Badge>{categoryName(env, row.suggestion.category)}</Badge>,
        },
    ];

    const empty = listing !== null && listing.rows.length === 0;
    const remaining = listing === null ? 0 : Math.max(0, listing.total - listing.rows.length);
    const kind = sampleKindOf(sampleEvery);

    return (
        <div class="cc-observed__inbox">
            {state.selection.size === 0 ? null : (
                <BulkBar
                    selected={state.selection.size}
                    category={state.bulkCategory}
                    writing={state.writing}
                    onCategory={controls.chooseBulkCategory}
                    onAdd={controls.declareSelected}
                    onIgnore={controls.ignoreSelected}
                    onClear={controls.clearSelection}
                />
            )}
            {empty && filtered ? (
                <CardState kind="no-match" title={t('observed.noMatch.title')} action={{ onClick: controls.clearFilters }} />
            ) : null}
            {empty && !filtered ? (
                <CardState
                    kind="empty"
                    icon="check_circle"
                    title={t(EMPTY_PHRASES.waiting.title)}
                    text={t(EMPTY_PHRASES.waiting.text)}
                />
            ) : null}
            {empty ? null : (
                <DataTable
                    id={TABLE_ID}
                    label={t('observed.table.label')}
                    columns={columns}
                    items={(listing?.rows ?? []).map((row) => ({ kind: 'row', row }))}
                    rowKey={(row) => String(row.id)}
                    rowName={(row) => row.name}
                    onOpen={(row) => controls.openRow(row.id)}
                    openKey={state.drawer.kind === 'open' ? String(state.drawer.id) : null}
                    flagOf={(row) => (isFlagged(row.flag) ? 'error' : undefined)}
                    selection={{ selected: state.selection, onChange: controls.select }}
                    loading={listing === null ? LOADING_ROWS : 0}
                />
            )}
            {listing !== null && listing.more ? (
                <div class="cc-observed__more">
                    <Button variant="secondary" onClick={controls.showMore} busy={state.loadingMore}>
                        {tn('observed.more', Math.min(remaining, env.pageSize))}
                    </Button>
                    {state.moreFailure === null ? null : <span class="cc-observed__refused" role="alert">{t('observed.failed.more')}</span>}
                </div>
            ) : null}
            {listing !== null && listing.rows.length > 0 ? (
                <p class="cc-observed__footer">
                    {t('observed.footer.order')} {t(FOOTER_PHRASES[kind], sampleEvery)}
                    {basisOf(listing.rows) === 'reports' ? (
                        <>
                            {' '}{t('observed.footer.reports')}
                            {env.links.settings === null ? null : (
                                <>
                                    {' '}<a href={env.links.settings}>{t('observed.footer.countVisits')}</a>
                                </>
                            )}
                        </>
                    ) : null}
                </p>
            ) : null}
        </div>
    );
}

/** Who sets a name: the catalogue's provider, the shop for its own pages, else not known. */
function setByOf(row: ObservedRow, t: (key: string) => string): string {
    const provider = row.suggestion?.provider ?? '';
    if (provider !== '') {
        return provider;
    }
    return row.host === '' ? t('observed.row.byShop') : t('observed.row.byUnknown');
}
