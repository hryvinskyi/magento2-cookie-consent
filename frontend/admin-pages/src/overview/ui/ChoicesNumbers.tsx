/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The numbers of the Choices card: the split as a stacked bar, the line that says what they are counted against
 * when visits were not counted throughout, the share of the decisions with a choice that allowed each category, and
 * the bars per day or per week. Every chart is followed by its numbers as a table for a screen reader (the kit's).
 */
import type { JSX } from 'preact';
import { DayBars, StackedBar, type Translator } from '@hryvinskyi/admin-ui';
import type { Format } from '../../shared/format.ts';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Choices } from '../domain/model.ts';
import {
    barLabels,
    basisLine,
    basisWords,
    granularityOf,
    PART_NAMES,
    partsOf,
    PERIOD_NAMES,
    type BarLabel,
    type BasisLine,
    type BasisLineKind,
} from '../domain/overview-view.ts';

const CHART_WORDS = {
    day: { title: 'overview.chart.day', column: 'overview.chart.dayColumn' },
    week: { title: 'overview.chart.week', column: 'overview.chart.weekColumn' },
} as const;

interface BasisNoteContext {
    readonly t: Translator['t'];
    readonly format: Format;
    readonly settings: string | null;
}

type BasisNotes = { [K in BasisLineKind]: (line: BasisLine<K>, context: BasisNoteContext) => JSX.Element | null };

const BASIS_NOTES: BasisNotes = {
    none: () => null,
    notCounted: (_line, { t, settings }) => (
        <p class="cc-overview__basis">
            {t('overview.basis.notCounted')}
            {settings === null ? null : <> <a href={settings}>{t('overview.basis.countVisits')}</a></>}
        </p>
    ),
    countedSince: (line, { t, format }) => <p class="cc-overview__basis">{t('overview.basis.countedSince', format.day(line.at))}</p>,
};

function basisNote<K extends BasisLineKind>(line: BasisLine<K>, context: BasisNoteContext): JSX.Element | null {
    return BASIS_NOTES[line.kind](line, context);
}

export function ChoicesNumbers({ choices, settings }: { readonly choices: Choices; readonly settings: string | null }): JSX.Element {
    const { translator, format } = usePage();
    const { t, tn, list } = translator;
    const words = basisWords(choices.basis);
    const parts = partsOf(choices.split, choices.basis);
    const within = t(PERIOD_NAMES[choices.days].within);
    const granularity = granularityOf(choices.days);
    const labels = barLabels(choices.days, choices.buckets.length);
    const dayText = (day: string, label: BarLabel): string => (label === 'weekday' ? format.weekday(day) : format.dayMonth(day));
    return (
        <div class="hui-card__body cc-overview__numbers">
            <StackedBar
                title={t('overview.choices.title')}
                summary={list(parts.map((part) => t('overview.choices.partShare', t(PART_NAMES[part.part]), format.percent(part.share))))}
                parts={parts.map((part) => ({ label: t(PART_NAMES[part.part]), value: part.value, display: tn(words.partCount, part.value) }))}
            />
            {basisNote(basisLine(choices), { t, format, settings })}
            {choices.categories.length === 0 ? null : (
                <div class="cc-overview__section">
                    <div class="cc-overview__section-head">
                        <h4 class="cc-overview__section-title">{t('overview.categories.title')}</h4>
                        <span class="cc-overview__section-note">{tn('overview.categories.base', choices.categoryBase)}</span>
                    </div>
                    <ul class="cc-overview__categories">
                        {choices.categories.map((category) => (
                            <li key={category.code} class="cc-overview__category">
                                <span>{category.name}</span>
                                <span class="cc-overview__track" aria-hidden="true">
                                    <span class="cc-overview__fill" style={{ width: `${String(category.share)}%` }} />
                                </span>
                                <span class="cc-overview__category-share">{format.percent(category.share)}</span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            <div class="cc-overview__section">
                <div class="cc-overview__section-head">
                    <h4 class="cc-overview__section-title">{t(CHART_WORDS[granularity].title)}</h4>
                    <span class="cc-overview__section-note">{t(words.chartHeight)}</span>
                </div>
                <DayBars
                    title={t(CHART_WORDS[granularity].title)}
                    summary={t(words.chartSummary[granularity], within)}
                    periodLabel={t(CHART_WORDS[granularity].column)}
                    series={parts.map((part) => t(PART_NAMES[part.part]))}
                    days={choices.buckets.map((bucket, index) => {
                        const label = labels[index] ?? 'blank';
                        const name = format.dayMonth(bucket.day);
                        return {
                            label: label === 'blank' ? '' : dayText(bucket.day, label),
                            name,
                            title: t(words.barTitle, name, format.number(bucket.split.total), format.percent(bucket.split.acceptAllShare)),
                            values: partsOf(bucket.split, choices.basis).map((part) => part.value),
                        };
                    })}
                />
            </div>
        </div>
    );
}
