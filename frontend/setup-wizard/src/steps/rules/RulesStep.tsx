/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The Rules step: the Rules card — how visitors are asked, which categories run before a choice under "Ask first",
 * the privacy signal, how long a choice lasts, what withdrawing consent does, how long records are kept — with its
 * origin and the actions that override or inherit the whole card; the consent revision under it; and the "Built in"
 * panel beside it, which follows the chosen model and the categories it runs before a choice.
 *
 * Records are kept alike for every website, so away from the default scope that field shows its value and where it
 * is set, and cannot be changed.
 */
import type { ComponentType, JSX } from 'preact';
import {
    Card,
    Columns,
    flagOf,
    OriginLine,
    RadioCards,
    SelectInput,
    Switch,
    textOf,
    useSetting,
    useT,
    useWizard,
    type SelectOption,
    type SettingBinding,
    useDraftItem,
} from '@hryvinskyi/admin-setup-wizard';
import { cardOf, cardSpecOf } from '../../domain/card-ownership.ts';
import { isConsentModel, meaningOf } from '../../domain/consent-model.ts';
import { grantableCategories, grantedOf } from '../../domain/granted-before-decision.ts';
import { CardField } from '../shared/CardField.tsx';
import type { ConsentPlugin } from '../shared/plugin.ts';
import { useCard } from '../shared/use-card.ts';
import { useDataFaults } from '../shared/use-data-faults.ts';
import { RULES_STEP } from '../step-ids.ts';
import { BuiltInPanel } from './BuiltInPanel.tsx';
import { ConsentModelField } from './ConsentModelField.tsx';
import { GrantedBeforeChoiceField } from './GrantedBeforeChoiceField.tsx';
import {
    GRANTED_BEFORE_DECISION,
    LIFETIME,
    MODEL,
    PRIVACY_SIGNAL,
    RELOAD_ON_WITHDRAW,
    RETENTION,
} from './rules-settings.ts';
import { RevisionNotice } from './RevisionNotice.tsx';

const RULES_CARD = cardSpecOf(RULES_STEP);

/** The setting's options, with its value first when the configuration holds one the options do not list. */
function optionsOf(setting: SettingBinding): readonly SelectOption[] {
    const value = textOf(setting.value);
    const options = setting.definition.options;
    return options.some((option) => option.value === value) || value === ''
        ? options
        : [{ value, label: value }, ...options];
}

function ChoiceField({ setting, label, help }: {
    readonly setting: SettingBinding;
    readonly label: string;
    readonly help: string;
}): JSX.Element {
    return (
        <CardField setting={setting} label={label} help={help}>
            {(control) => (
                <SelectInput
                    id={control.id}
                    value={textOf(setting.value)}
                    options={optionsOf(setting)}
                    onChange={(next) => setting.set(next)}
                    disabled={control.disabled}
                    describedBy={control.describedBy}
                    width="medium"
                />
            )}
        </CardField>
    );
}

export function createRulesStep(plugin: ConsentPlugin): ComponentType {
    return function RulesStep(): JSX.Element {
        useDataFaults(plugin.faults);
        const { view } = useWizard();
        const { t } = useT();
        const card = useCard(cardOf(RULES_CARD, view.definitions().map(({ key, step }) => ({ key, step }))), plugin);
        const model = useSetting(MODEL);
        const signal = useSetting(PRIVACY_SIGNAL);
        const lifetime = useSetting(LIFETIME);
        const reload = useSetting(RELOAD_ON_WITHDRAW);
        const retention = useSetting(RETENTION);
        const grantedSetting = useSetting(GRANTED_BEFORE_DECISION);
        const offered = grantableCategories(useDraftItem(plugin.categories).state);
        const granted = grantedOf(textOf(grantedSetting.value), offered);
        const names = granted.map((category) => (category.name === '' ? category.code : category.name)).join(', ');
        const chosen = textOf(model.value);
        const meaning = isConsentModel(chosen) ? meaningOf(chosen, granted.length > 0) : null;
        return (
            <Columns aside={<BuiltInPanel meaning={meaning} granted={names} />}>
                <Card
                    icon="checklist"
                    title={t('cookie_consent.rules.card.title')}
                    aside={card.settable ? (
                        <OriginLine origin={card.origin} onOverride={card.override} onInherit={card.inherit} />
                    ) : undefined}
                >
                    <p class="hui-muted">{t('cookie_consent.rules.card.subtitle')}</p>
                    <ConsentModelField setting={model} chosen={meaning} granted={names} />
                    {chosen === 'opt_in' ? <GrantedBeforeChoiceField setting={grantedSetting} offered={offered} /> : null}
                    <CardField
                        setting={signal}
                        label={t('cookie_consent.rules.signal.label')}
                        help={t('cookie_consent.rules.signal.help')}
                    >
                        {(control) => (
                            <Switch
                                id={control.id}
                                checked={flagOf(signal.value)}
                                onChange={(next) => signal.set(next)}
                                disabled={control.disabled}
                                describedBy={control.describedBy}
                            />
                        )}
                    </CardField>
                    <ChoiceField
                        setting={lifetime}
                        label={t('cookie_consent.rules.lifetime.label')}
                        help={t('cookie_consent.rules.lifetime.help')}
                    />
                    <CardField setting={reload} label={t('cookie_consent.rules.withdraw.label')} labelFor={false}>
                        {(control) => (
                            <RadioCards
                                name="cookie-consent-withdraw"
                                label={t('cookie_consent.rules.withdraw.label')}
                                variant="plain"
                                direction="column"
                                value={flagOf(reload.value) ? 'reload' : 'next'}
                                disabled={control.disabled}
                                describedBy={control.describedBy}
                                options={[
                                    {
                                        value: 'next',
                                        label: t('cookie_consent.rules.withdraw.next.label'),
                                        description: t('cookie_consent.rules.withdraw.next.description'),
                                    },
                                    {
                                        value: 'reload',
                                        label: t('cookie_consent.rules.withdraw.reload.label'),
                                        description: t('cookie_consent.rules.withdraw.reload.description'),
                                    },
                                ]}
                                onChange={(next) => reload.set(next === 'reload')}
                            />
                        )}
                    </CardField>
                    <ChoiceField
                        setting={retention}
                        label={t('cookie_consent.rules.retention.label')}
                        help={t(retention.withinReach
                            ? 'cookie_consent.rules.retention.help'
                            : 'cookie_consent.rules.retention.default_only')}
                    />
                </Card>
                <RevisionNotice item={plugin.revision} />
            </Columns>
        );
    };
}
