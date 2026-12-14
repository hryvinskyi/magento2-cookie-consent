/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The consent model as three radio cards — "Ask first", "Allow until refused", "Notice only" — each with its line,
 * and under them the sentence that says what happens under the chosen model at this scope, naming the categories
 * that run before a choice when the model's meaning says so.
 */
import type { JSX } from 'preact';
import { RadioCards, textOf, useT, type SettingBinding } from '@hryvinskyi/admin-setup-wizard';
import { CONSENT_MODELS, meaningOf, type ModelMeaning } from '../../domain/consent-model.ts';
import { CardField } from '../shared/CardField.tsx';

export function ConsentModelField({ setting, chosen, granted }: {
    readonly setting: SettingBinding;
    /** What the chosen model means at this scope; null when the stored value is not a model. */
    readonly chosen: ModelMeaning | null;
    /** The names of the categories run before a choice, for `%1` of the status. */
    readonly granted: string;
}): JSX.Element {
    const { t } = useT();
    const value = textOf(setting.value);
    return (
        <CardField setting={setting} label={t('cookie_consent.rules.model.label')} labelFor={false}>
            {(control) => (
                <div>
                    <RadioCards
                        name="cookie-consent-model"
                        label={t('cookie_consent.rules.model.label')}
                        value={value}
                        disabled={control.disabled}
                        describedBy={control.describedBy}
                        options={CONSENT_MODELS.map((model) => ({
                            value: model,
                            label: t(meaningOf(model).label),
                            description: t(meaningOf(model).description),
                        }))}
                        onChange={(next) => setting.set(next)}
                    />
                    {chosen === null ? null : (
                        <p class="cookie-consent-rules__status" data-role="model-status" role="status">
                            {t(chosen.status, granted)}
                        </p>
                    )}
                </div>
            )}
        </CardField>
    );
}
