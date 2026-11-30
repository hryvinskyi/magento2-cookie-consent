/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Blocking step: the Blocking rules card — the rows other modules contribute, the shop's own rules, the new ones,
 * and the rules suggested from the declared and known trackers — with "Add a rule", which opens the "New rule" form
 * (pre-filled from a suggestion's "Add a rule"). Without any row it says there are no rules yet and leads to the
 * Trackers step. Beside it, the placeholder sample and "How it works".
 *
 * Rules are the same for every website, so away from the default scope the card shows them and cannot change them,
 * under the shared note that says so. The step is optional: the rest of the setup works without rules.
 */
import type { ComponentType, JSX } from 'preact';
import { useState } from 'preact/hooks';
import { CardState } from '@hryvinskyi/admin-ui';
import {
    Button,
    Card,
    Columns,
    DEFAULT_SCOPE,
    useDraftItem,
    useEditLock,
    useScope,
    useStepNavigation,
    useT,
} from '@hryvinskyi/admin-setup-wizard';
import { draftFrom, openSuggestions, type BlockingEdit, type RuleDraft, type SuggestedRule } from '../../domain/blocking-draft.ts';
import { categoryLabel, categoryOptions } from '../shared/category-options.ts';
import { DefaultOnlyNotice } from '../shared/DefaultOnlyNotice.tsx';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useDataFaults } from '../shared/use-data-faults.ts';
import { TRACKERS_STEP } from '../step-ids.ts';
import { HowItWorksPanel, PlaceholderPanel } from './BlockingPanels.tsx';
import { ContributedRuleRow } from './ContributedRuleRow.tsx';
import { NewRuleForm, type AddAnswer } from './NewRuleForm.tsx';
import { NewRuleRow, OwnRuleRow, SuggestionRow } from './RuleRows.tsx';

/** The "New rule" form, closed or open with the draft it opened with; a new key remounts it with a fresh draft. */
type Form = { readonly open: false } | { readonly open: true; readonly initial: RuleDraft; readonly key: number };

export function createBlockingStep(plugin: ConsentPlugin): ComponentType {
    return function BlockingStep(): JSX.Element {
        useDataFaults(plugin.faults);
        const blocking = useDraftItem(plugin.blocking);
        const categories = useDraftItem(plugin.categories);
        const navigation = useStepNavigation();
        const { scope } = useScope();
        const locked = useEditLock();
        const { t } = useT();
        const [form, setForm] = useState<Form>({ open: false });
        const state = blocking.state;
        const disabled = locked || scope.id !== DEFAULT_SCOPE;
        const options = categoryOptions(categories.state, false, t('cookie_consent.category.untitled'));
        const suggestions = openSuggestions(state);
        const rows = plugin.data.rows;
        const empty = rows.length + state.own.length + state.added.length + suggestions.length === 0;
        const edit = (change: BlockingEdit): void => {
            blocking.edit(change);
        };
        const open = (suggestion: SuggestedRule | null): void => setForm({
            open: true,
            initial: draftFrom(suggestion, options[0]?.value ?? ''),
            key: (form.open ? form.key : 0) + 1,
        });
        const add = (draft: RuleDraft): AddAnswer => {
            const answer = blocking.edit({ type: 'add', draft });
            if (answer.status === 'applied') {
                setForm({ open: false });
                return 'added';
            }
            return 'taken';
        };

        return (
            <Columns aside={<><PlaceholderPanel /><HowItWorksPanel /></>}>
                <DefaultOnlyNotice />
                <Card
                    icon="block"
                    title={t('cookie_consent.blocking.card.title')}
                    aside={(
                        <Button variant="tertiary" disabled={disabled} onClick={() => open(null)}>
                            {t('cookie_consent.blocking.add_rule')}
                        </Button>
                    )}
                >
                    <p class="hui-muted">{t('cookie_consent.blocking.card.subtitle')}</p>
                    {form.open && !disabled ? (
                        <NewRuleForm
                            key={form.key}
                            initial={form.initial}
                            options={options}
                            onAdd={add}
                            onCancel={() => setForm({ open: false })}
                        />
                    ) : null}
                    <div data-role="rules">
                        {rows.map((row) => <ContributedRuleRow key={row.source} row={row} options={options} disabled={disabled} />)}
                        {state.own.map((rule) => <OwnRuleRow key={rule.id} rule={rule} options={options} disabled={disabled} onEdit={edit} />)}
                        {state.added.map((rule) => <NewRuleRow key={rule.key} rule={rule} options={options} disabled={disabled} onEdit={edit} />)}
                        {suggestions.map((suggestion) => (
                            <SuggestionRow
                                key={suggestion.key}
                                suggestion={suggestion}
                                categoryName={categoryLabel(options, suggestion.category)}
                                disabled={disabled}
                                onAdd={open}
                            />
                        ))}
                    </div>
                    {empty && !form.open ? (
                        <CardState
                            kind="empty"
                            title={t('cookie_consent.blocking.empty.title')}
                            text={t('cookie_consent.blocking.empty.text')}
                            action={{ label: t('cookie_consent.blocking.empty.to_trackers'), onClick: () => navigation.visit(TRACKERS_STEP) }}
                        />
                    ) : null}
                </Card>
            </Columns>
        );
    };
}
