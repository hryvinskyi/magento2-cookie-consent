/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers tab: the chips *All*, *Needs text* and *Changed* with a count each (drawn when there is something to
 * filter), a search over name, provider and purpose, *Add tracker*, the table of trackers, and the drawer a row opens
 * in. Loading shows placeholder rows with the tabs in place; a read that failed says so with *Try again*; a list the
 * chips or the search leave empty says no tracker matches and offers every tracker back.
 */
import type { JSX } from 'preact';
import { Button, CardState, FilterChip, FilterChips, TextInput, useKit } from '@hryvinskyi/admin-ui';
import { canRetry, failureText } from '../../../shared/failure.ts';
import { usePage } from '../../../shared/ui/page-context.tsx';
import { shownText } from '../../domain/preview.ts';
import type { DeclarationFrame } from '../../ui/DeclarationPage.tsx';
import { languageName } from '../../ui/language-name.ts';
import { useTrackers } from '../application/use-trackers.ts';
import { countsOf, FILTERS, visibleRows, type Counts, type Filter } from '../domain/tracker-listing.ts';
import type { TrackerRow } from '../domain/tracker-model.ts';
import { TrackerDrawer } from './TrackerDrawer.tsx';
import type { TrackersEnv } from './tracker-env.ts';
import { TrackersTable } from './TrackersTable.tsx';

const FILTER_PHRASES = {
    all: 'declaration.trackers.chips.all',
    text: 'declaration.trackers.chips.text',
    changed: 'declaration.trackers.chips.changed',
} as const satisfies Record<Filter, string>;

const SEARCH_ID = 'cc-trackers-search';

export interface TrackersPanelProps {
    readonly env: TrackersEnv;
    readonly frame: DeclarationFrame;
}

/** A chip other than *All* is drawn while it has trackers to filter, or is the filter that applies. */
const chipShown = (filter: Filter, counts: Counts, pressed: Filter): boolean =>
    filter === 'all' || counts[filter] > 0 || pressed === filter;

export function TrackersPanel({ env, frame }: TrackersPanelProps): JSX.Element {
    const { t } = usePage().translator;
    const { locale } = useKit();
    const { store } = env;
    const state = useTrackers(store);
    const remote = state.listing;

    if (remote.kind === 'failed') {
        return (
            <CardState
                kind="failed"
                title={t('declaration.trackers.failed.title')}
                text={failureText(remote.failure, t, t('declaration.trackers.failed.text'))}
                action={canRetry(remote.failure) ? { label: t('declaration.trackers.retry'), onClick: store.retry } : undefined}
            />
        );
    }

    const rows: readonly TrackerRow[] = remote.kind === 'loaded' ? remote.value.trackers : [];
    const counts = countsOf(rows);
    const visible = visibleRows(rows, { filter: state.filter, query: state.query, category: frame.trackerFilter, scope: state.scope });
    const narrowed = state.filter !== 'all' || state.query.trim() !== '' || frame.trackerFilter !== null;
    const categoryRow = frame.trackerFilter === null ? undefined : frame.categories.find((category) => category.code === frame.trackerFilter);
    const categoryName = categoryRow === undefined ? (frame.trackerFilter ?? '') : shownText(categoryRow, state.scope, null).name;
    const defaultLanguage = languageName(env.defaultLocale, locale);
    const loading = remote.kind === 'loading';
    const drawer = state.drawer;
    const chips = FILTERS.filter((filter) => chipShown(filter, counts, state.filter));
    const showAll = (): void => {
        store.clearView();
        frame.showTrackers(null);
    };

    return (
        <div class="cc-trackers">
            <div class="cc-trackers__toolbar">
                {loading || (counts.text === 0 && counts.changed === 0 && frame.trackerFilter === null) ? null : (
                    <FilterChips label={t('declaration.trackers.chips.label')}>
                        {chips.map((filter) => (
                            <FilterChip
                                key={filter}
                                size="control"
                                label={t(FILTER_PHRASES[filter])}
                                count={counts[filter]}
                                pressed={state.filter === filter && frame.trackerFilter === null}
                                onToggle={() => {
                                    frame.showTrackers(null);
                                    store.chooseFilter(filter);
                                }}
                            />
                        ))}
                        {frame.trackerFilter === null ? null : (
                            <FilterChip
                                size="control"
                                label={t('declaration.trackers.category', categoryName)}
                                pressed
                                onToggle={() => frame.showTrackers(null)}
                            />
                        )}
                    </FilterChips>
                )}
                <span class="hui-actions cc-trackers__tools">
                    <TextInput
                        id={SEARCH_ID}
                        type="search"
                        value={state.query}
                        onInput={store.typeQuery}
                        label={t('declaration.trackers.search.label')}
                        placeholder={t('declaration.trackers.search.placeholder')}
                        width="medium"
                    />
                    <Button variant="secondary" icon="add" onClick={store.add} disabled={state.busy || loading}>
                        {t('declaration.trackers.add')}
                    </Button>
                </span>
            </div>
            {!loading && rows.length === 0 ? (
                <CardState
                    kind="empty"
                    title={t('declaration.trackers.empty.title')}
                    text={t('declaration.trackers.empty.text')}
                />
            ) : !loading && visible.length === 0 ? (
                <CardState
                    kind="no-match"
                    title={t('declaration.trackers.noMatch.title')}
                    action={{ label: t('declaration.trackers.noMatch.action'), onClick: showAll }}
                />
            ) : (
                <TrackersTable
                    rows={visible}
                    categories={frame.categories}
                    scope={state.scope}
                    lifetimeDays={remote.kind === 'loaded' ? remote.value.lifetimeDays : 0}
                    defaultLanguage={defaultLanguage}
                    folded={state.folded}
                    narrowed={narrowed}
                    openId={drawer.kind === 'open' ? drawer.draft.id : null}
                    loading={loading}
                    onToggle={store.toggleGroup}
                    onOpen={store.open}
                />
            )}
            {drawer.kind === 'open' && remote.kind === 'loaded' ? (
                <TrackerDrawer env={env} frame={frame} drawer={drawer} listing={remote.value} scope={state.scope} busy={state.busy} />
            ) : null}
        </div>
    );
}
