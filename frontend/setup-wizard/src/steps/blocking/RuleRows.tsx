/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The rows of the shop's own rules in the Blocking card: a stored rule and a new one, each with its kind, a
 * "Placeholder" badge for an embed held back behind one, its addresses, the category it waits for and its switch;
 * and a suggested rule, with "Add a rule", which opens the "New rule" form with its name and category.
 *
 * A new rule says it is added when everything is saved, and can be removed until then.
 */
import type { JSX } from 'preact';
import { Badge, Button, SelectInput, Switch, useT, type SelectOption } from '@hryvinskyi/admin-setup-wizard';
import { newRef, ownRef, type BlockingEdit, type NewRule, type OwnRule, type SuggestedRule } from '../../domain/blocking-draft.ts';
import { withValue } from '../shared/category-options.ts';
import { RuleFrame } from './RuleFrame.tsx';

/** The glyph and the badge of each kind of rule; a kind this page does not know shows as itself, as a script. */
const KINDS: Readonly<Record<string, { readonly icon: string; readonly phrase: string }>> = Object.freeze({
    script: { icon: 'description', phrase: 'cookie_consent.blocking.kind.script' },
    embed: { icon: 'storefront', phrase: 'cookie_consent.blocking.kind.embed' },
    inline: { icon: 'edit_note', phrase: 'cookie_consent.blocking.kind.inline' },
});

export const kindIcon = (kind: string): string => KINDS[kind]?.icon ?? 'description';

export function KindBadge({ kind }: { readonly kind: string }): JSX.Element {
    const { t } = useT();
    const known = KINDS[kind];
    return <Badge>{known === undefined ? kind : t(known.phrase)}</Badge>;
}

/** How a stored rule came to be, as the row's line says it. */
const ORIGINS: Readonly<Record<string, string>> = Object.freeze({
    hand: 'cookie_consent.blocking.origin.hand',
    observed: 'cookie_consent.blocking.origin.observed',
    setup: 'cookie_consent.blocking.origin.setup',
});

interface RuleControlsProps {
    readonly rule: string;
    readonly title: string;
    readonly active: boolean;
    readonly category: string;
    readonly options: readonly SelectOption[];
    readonly disabled: boolean;
    readonly onEdit: (edit: BlockingEdit) => void;
}

function RuleControls(props: RuleControlsProps): JSX.Element {
    const { t } = useT();
    return (
        <>
            <SelectInput
                value={props.category}
                options={withValue(props.options, props.category)}
                label={t('cookie_consent.blocking.waits_for', props.title)}
                disabled={props.disabled}
                compact
                onChange={(category) => props.onEdit({ type: 'setCategory', rule: props.rule, category })}
            />
            <Switch
                size="small"
                checked={props.active}
                label={props.title}
                disabled={props.disabled}
                onChange={() => props.onEdit({ type: 'toggle', rule: props.rule })}
            />
        </>
    );
}

export interface OwnRuleRowProps {
    readonly rule: OwnRule;
    readonly options: readonly SelectOption[];
    readonly disabled: boolean;
    readonly onEdit: (edit: BlockingEdit) => void;
}

export function OwnRuleRow({ rule, options, disabled, onEdit }: OwnRuleRowProps): JSX.Element {
    const { t } = useT();
    const origin = ORIGINS[rule.origin];
    return (
        <RuleFrame
            id={ownRef(rule.id)}
            icon={kindIcon(rule.kind)}
            title={rule.title}
            badges={(
                <>
                    <KindBadge kind={rule.kind} />
                    {rule.placeholder ? <Badge>{t('cookie_consent.blocking.placeholder')}</Badge> : null}
                </>
            )}
            addresses={rule.addresses}
            meta={origin === undefined ? undefined : t(origin)}
            muted={!rule.active}
            controls={(
                <RuleControls
                    rule={ownRef(rule.id)}
                    title={rule.title}
                    active={rule.active}
                    category={rule.category}
                    options={options}
                    disabled={disabled}
                    onEdit={onEdit}
                />
            )}
        />
    );
}

export interface NewRuleRowProps {
    readonly rule: NewRule;
    readonly options: readonly SelectOption[];
    readonly disabled: boolean;
    readonly onEdit: (edit: BlockingEdit) => void;
}

export function NewRuleRow({ rule, options, disabled, onEdit }: NewRuleRowProps): JSX.Element {
    const { t } = useT();
    return (
        <RuleFrame
            id={newRef(rule.key)}
            icon={kindIcon(rule.kind)}
            title={rule.title}
            badges={(
                <>
                    <KindBadge kind={rule.kind} />
                    {rule.placeholder ? <Badge>{t('cookie_consent.blocking.placeholder')}</Badge> : null}
                    <Badge variant="override">{t('cookie_consent.blocking.new')}</Badge>
                </>
            )}
            addresses={rule.addresses}
            meta={t(rule.suggestion === null ? 'cookie_consent.blocking.origin.new' : 'cookie_consent.blocking.origin.suggested')}
            muted={!rule.active}
            controls={(
                <>
                    <RuleControls
                        rule={newRef(rule.key)}
                        title={rule.title}
                        active={rule.active}
                        category={rule.category}
                        options={options}
                        disabled={disabled}
                        onEdit={onEdit}
                    />
                    <Button variant="link" disabled={disabled} onClick={() => onEdit({ type: 'removeNew', key: rule.key })}>
                        {t('cookie_consent.blocking.remove')}
                    </Button>
                </>
            )}
        />
    );
}

/** The reason a rule is suggested, as its line says it; a reason this page does not know says nothing more. */
const REASONS: Readonly<Record<string, string>> = Object.freeze({
    known_tracker: 'cookie_consent.blocking.suggested.known_tracker',
});

export interface SuggestionRowProps {
    readonly suggestion: SuggestedRule;
    readonly categoryName: string;
    readonly disabled: boolean;
    readonly onAdd: (suggestion: SuggestedRule) => void;
}

export function SuggestionRow({ suggestion, categoryName, disabled, onAdd }: SuggestionRowProps): JSX.Element {
    const { t } = useT();
    const reason = REASONS[suggestion.reason];
    return (
        <RuleFrame
            id={`suggested:${suggestion.key}`}
            icon={kindIcon(suggestion.kind)}
            title={suggestion.title}
            badges={<Badge variant="recommended">{t('cookie_consent.blocking.suggested')}</Badge>}
            addresses={[]}
            meta={reason === undefined ? undefined : t(reason, categoryName)}
            muted
            controls={(
                <Button variant="tertiary" disabled={disabled} onClick={() => onAdd(suggestion)}>
                    {t('cookie_consent.blocking.add_rule')}
                </Button>
            )}
        />
    );
}
