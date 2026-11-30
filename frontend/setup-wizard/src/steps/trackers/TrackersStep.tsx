/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Trackers step: the declaration in one table of three kinds of rows — the trackers declared, the known ones not
 * declared yet, and the names waiting in Observed — with the notices that say what needs a category ("Show them")
 * and what can be added ("Add all"), and filter chips by category. Adding and classifying are edits: nothing is
 * stored before "Save all".
 *
 * Trackers are the same for every website, so away from the default scope the table shows them and cannot change
 * them, under the shared note that says so. When the server sent only the newest waiting names, a line says how many
 * more wait in Observed, with a link to that page when it is there.
 */
import type { ComponentType, JSX } from 'preact';
import { useState } from 'preact/hooks';
import { FilterChip, FilterChips } from '@hryvinskyi/admin-ui';
import {
    Card,
    DEFAULT_SCOPE,
    Notice,
    useDraftItem,
    useEditLock,
    useScope,
    useT,
    useWizard,
} from '@hryvinskyi/admin-setup-wizard';
import { needingCategory, type TrackerEdit } from '../../domain/tracker-draft.ts';
import { chipCounts, effectiveFilter, filterRows, trackerRows, type TrackerFilter } from '../../domain/tracker-table.ts';
import { categoryOptions } from '../shared/category-options.ts';
import { DefaultOnlyNotice } from '../shared/DefaultOnlyNotice.tsx';
import { lifetimeLabel } from '../shared/lifetime.ts';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useDataFaults } from '../shared/use-data-faults.ts';
import { TrackerTable } from './TrackerTable.tsx';

const sameFilter = (a: TrackerFilter, b: TrackerFilter): boolean =>
    a.kind === b.kind && (a.kind !== 'category' || (b.kind === 'category' && a.code === b.code));

export function createTrackersStep(plugin: ConsentPlugin): ComponentType {
    return function TrackersStep(): JSX.Element {
        useDataFaults(plugin.faults);
        const trackers = useDraftItem(plugin.trackers);
        const categories = useDraftItem(plugin.categories);
        const { view } = useWizard();
        const { scope } = useScope();
        const locked = useEditLock();
        const { t, tn } = useT();
        const [chosen, choose] = useState<TrackerFilter>({ kind: 'all' });
        const state = trackers.state;
        const disabled = locked || scope.id !== DEFAULT_SCOPE;
        const options = categoryOptions(categories.state, true, t('cookie_consent.category.untitled'));
        const rows = trackerRows(state);
        const counts = chipCounts(rows, options.map((option) => option.value));
        const filter = effectiveFilter(chosen, state);
        const shown = filterRows(rows, filter);
        const needs = needingCategory(state).length;
        const notAdded = state.stored.known.length - state.added.length;
        const more = state.stored.waitingTotal - state.stored.waiting.length;
        const observed = plugin.data.links.observed;
        const edit = (change: TrackerEdit): void => {
            trackers.edit(change);
        };
        const chip = (label: string, value: TrackerFilter, count: number, tone?: 'warning'): JSX.Element => (
            <FilterChip
                label={label}
                count={count}
                tone={tone}
                pressed={sameFilter(filter, value)}
                onToggle={() => choose(value)}
            />
        );

        return (
            <>
                <DefaultOnlyNotice />
                <Card icon="search" title={t('cookie_consent.trackers.card.title')}>
                    <p class="hui-muted" data-role="trackers-subtitle">
                        {t(
                            'cookie_consent.trackers.card.subtitle',
                            tn('cookie_consent.trackers.count.declared', state.stored.declared.length),
                            tn('cookie_consent.trackers.count.known', state.stored.known.length),
                            tn('cookie_consent.trackers.count.waiting', state.stored.waitingTotal),
                        )}
                    </p>
                    {needs > 0 ? (
                        <Notice
                            tone="warning"
                            action={filter.kind === 'needs' ? undefined : { label: t('cookie_consent.trackers.show_them'), onClick: () => choose({ kind: 'needs' }) }}
                        >
                            {tn('cookie_consent.trackers.strip.need', needs)}
                        </Notice>
                    ) : (
                        <Notice tone="success" role="status">{tn('cookie_consent.trackers.strip.all_set', rows.length)}</Notice>
                    )}
                    {notAdded > 0 ? (
                        <Notice
                            tone="info"
                            action={disabled ? undefined : { label: t('cookie_consent.trackers.add_all'), onClick: () => edit({ type: 'addAllKnown' }) }}
                        >
                            {tn('cookie_consent.trackers.strip.known', notAdded)}
                        </Notice>
                    ) : null}
                    <FilterChips label={t('cookie_consent.trackers.filter')}>
                        {chip(t('cookie_consent.trackers.filter.all'), { kind: 'all' }, counts.all)}
                        {counts.needs > 0 ? chip(t('cookie_consent.trackers.filter.needs'), { kind: 'needs' }, counts.needs, 'warning') : null}
                        {options.map((option) => (
                            <span key={option.value} style={{ display: 'contents' }}>
                                {chip(option.label, { kind: 'category', code: option.value }, counts.categories.get(option.value) ?? 0)}
                            </span>
                        ))}
                    </FilterChips>
                    <TrackerTable rows={shown} options={options} lifetime={lifetimeLabel(view)} disabled={disabled} onEdit={edit} />
                    {shown.length === 0 ? <p class="hui-muted" style={{ textAlign: 'center' }}>{t('cookie_consent.trackers.empty')}</p> : null}
                    {more > 0 ? (
                        <p class="hui-muted" data-role="more-waiting">
                            {tn('cookie_consent.trackers.more_waiting', more)}
                            {observed === null ? null : (
                                <>
                                    {' '}
                                    <a href={observed} data-role="open-observed">{t('cookie_consent.trackers.open_observed')}</a>
                                </>
                            )}
                        </p>
                    ) : null}
                </Card>
            </>
        );
    };
}
