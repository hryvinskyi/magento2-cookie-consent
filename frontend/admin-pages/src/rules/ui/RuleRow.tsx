/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * One rule of the merchant's own, as a row of the list: its icon by kind, its name with its kind, *Placeholder* and
 * *No match in 30 days* badges, its addresses, what it held back and where it came from, the category it waits for
 * as a select and the switch, both saved at once, and the chevron. The whole row opens the rule in the drawer; the
 * select and the switch do not. A change that could not be saved says so under the row.
 */
import type { JSX } from 'preact';
import { Badge, Icon, Notice, SelectInput, Switch } from '@hryvinskyi/admin-ui';
import { usePage } from '../../shared/ui/page-context.tsx';
import type { Problem } from '../application/rules-state.ts';
import type { CategoryOption, Kind, Rule } from '../domain/model.ts';
import { categoryChoices, hitOf, nameOf } from '../domain/rule-view.ts';
import { hitText, problemText, sourceText } from './rules-words.ts';

/** The glyph of each kind of rule. */
const KIND_ICONS = {
    script: 'description',
    embed: 'public',
    inline: 'edit_note',
} as const satisfies Record<Kind, string>;

export const KIND_PHRASES = {
    script: 'rules.kind.script',
    embed: 'rules.kind.embed',
    inline: 'rules.kind.inline',
} as const satisfies Record<Kind, string>;

/** The id of the button that opens a rule, where focus returns to from the drawer. */
export const openerId = (id: number): string => `cc-rules-open-${id}`;

export interface RuleRowProps {
    readonly rule: Rule;
    readonly categories: readonly CategoryOption[];
    readonly days: number;
    readonly staleDays: number;
    /** This visit added the rule. */
    readonly justAdded: boolean;
    /** The rule is open in the drawer. */
    readonly open: boolean;
    /** A write is on its way: the row's controls wait. */
    readonly busy: boolean;
    readonly problem: Problem | null;
    readonly onOpen: () => void;
    readonly onToggle: (on: boolean) => void;
    readonly onCategory: (category: string) => void;
    readonly onDismissProblem: () => void;
}

export function RuleRow(props: RuleRowProps): JSX.Element {
    const { rule } = props;
    const page = usePage();
    const { translator, format } = page;
    const { t } = translator;
    const name = nameOf(rule);
    const meta = [
        hitText(hitOf(rule, props.justAdded), props.days, translator, format),
        sourceText(rule, translator, format),
    ].filter((part) => part !== '').join(' · ');
    const halt = (event: Event): void => event.stopPropagation();
    return (
        <li class="cc-rules__row" data-rule={rule.id} data-active={rule.active ? 'yes' : 'no'} data-open={props.open ? 'yes' : 'no'}>
            <div class="cc-rules__line" onClick={props.onOpen}>
                <span class="cc-rules__tile" aria-hidden="true"><Icon name={KIND_ICONS[rule.kind]} size={20} /></span>
                <span class="cc-rules__body">
                    <span class="cc-rules__head">
                        <button
                            type="button"
                            class="cc-rules__name"
                            id={openerId(rule.id)}
                            onClick={(event) => {
                                event.stopPropagation();
                                props.onOpen();
                            }}
                        >
                            {name}
                        </button>
                        <Badge>{t(KIND_PHRASES[rule.kind])}</Badge>
                        {rule.kind === 'embed' && rule.placeholder ? <Badge>{t('rules.badge.placeholder')}</Badge> : null}
                        {rule.stale && rule.active ? (
                            <span class="hui-badge hui-badge--warn">
                                <Icon name="warning" size={14} filled />
                                {t('rules.badge.stale', props.staleDays)}
                            </span>
                        ) : null}
                    </span>
                    <span class="cc-rules__match">{rule.patterns.join(' · ')}</span>
                    {meta === '' ? null : <span class="cc-rules__meta">{meta}</span>}
                </span>
                <span class="hui-actions cc-rules__controls" onClick={halt}>
                    <span class="cc-rules__select">
                        <SelectInput
                            compact
                            width="auto"
                            label={t('rules.row.waitsFor', name)}
                            value={rule.category}
                            options={categoryChoices(props.categories, rule.category).map((category) => ({
                                value: category.code,
                                label: category.name,
                            }))}
                            disabled={props.busy}
                            onChange={props.onCategory}
                        />
                    </span>
                    <Switch size="small" label={name} checked={rule.active} disabled={props.busy} onChange={props.onToggle} />
                </span>
                <Icon name="chevron_right" size={20} class="cc-rules__chevron" />
            </div>
            {props.problem === null ? null : (
                <div class="cc-rules__problem">
                    <Notice tone="error" action={{ label: t('rules.dismiss'), onClick: props.onDismissProblem }}>
                        {problemText(props.problem, translator, 'rules.failed.write')}
                    </Notice>
                </div>
            )}
        </li>
    );
}
