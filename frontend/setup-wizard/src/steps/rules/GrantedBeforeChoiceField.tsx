/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The categories that run before a visitor's choice under "Ask first": one switch per category the store can grant,
 * named as visitors read it, each writing the setting's list of codes.
 */
import type { JSX } from 'preact';
import { Switch, textOf, useT, type SettingBinding } from '@hryvinskyi/admin-setup-wizard';
import { grantedCodes, withGranted, type GrantableCategory } from '../../domain/granted-before-decision.ts';
import { CardField } from '../shared/CardField.tsx';

const ROW = { display: 'flex', gap: '12px', alignItems: 'center' };

export function GrantedBeforeChoiceField({ setting, offered }: {
    readonly setting: SettingBinding;
    readonly offered: readonly GrantableCategory[];
}): JSX.Element {
    const { t } = useT();
    const stored = textOf(setting.value);
    const granted = grantedCodes(stored);
    return (
        <CardField
            setting={setting}
            label={t('cookie_consent.rules.granted.label')}
            help={t('cookie_consent.rules.granted.help')}
            labelFor={false}
        >
            {(control) => (
                <div data-role="granted" style={{ display: 'grid', gap: '8px' }}>
                    {offered.length === 0 ? <p class="hui-muted">{t('cookie_consent.rules.granted.none')}</p> : null}
                    {offered.map((category) => {
                        const id = `${control.id}-${category.code}`;
                        const name = category.name === '' ? category.code : category.name;
                        return (
                            <div key={category.code} style={ROW}>
                                <Switch
                                    id={id}
                                    checked={granted.includes(category.code)}
                                    onChange={(on) => setting.set(withGranted(stored, category.code, on, offered))}
                                    disabled={control.disabled}
                                    describedBy={control.describedBy}
                                />
                                <label for={id}>{name}</label>
                            </div>
                        );
                    })}
                </div>
            )}
        </CardField>
    );
}
