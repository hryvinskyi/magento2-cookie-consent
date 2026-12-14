/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The "Built in" panel beside the Rules card: the guarantees that hold under the chosen consent model, each with a
 * check, and the one it gives up, with a warning — so the panel follows the model as the merchant changes it.
 */
import type { JSX } from 'preact';
import { Icon, Panel, useT } from '@hryvinskyi/admin-setup-wizard';
import type { ModelMeaning } from '../../domain/consent-model.ts';

const LINE = { display: 'flex', gap: '10px', alignItems: 'flex-start', margin: 0 };

export function BuiltInPanel({ meaning, granted }: {
    readonly meaning: ModelMeaning | null;
    /** The names of the categories run before a choice, for `%1` of the guarantee given up. */
    readonly granted: string;
}): JSX.Element {
    const { t } = useT();
    return (
        <Panel title={t('cookie_consent.rules.built_in.title')} icon="lock" live>
            <ul data-role="built-in" style={{ listStyle: 'none', margin: 0, padding: 0, display: 'grid', gap: '10px' }}>
                {(meaning?.holds ?? []).map((line) => (
                    <li key={line} data-holds="true" style={LINE}>
                        <Icon name="check_circle" size={18} filled />
                        <span>{t(line)}</span>
                    </li>
                ))}
                {meaning?.breaks == null ? null : (
                    <li data-holds="false" style={LINE}>
                        <Icon name="warning" size={18} filled />
                        <span>{t(meaning.breaks, granted)}</span>
                    </li>
                )}
            </ul>
            <p class="hui-muted">{t('cookie_consent.rules.built_in.note')}</p>
        </Panel>
    );
}
