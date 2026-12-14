/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The settings of the Rules card, by the keys the module's wizard declares them under, and the step's summary line:
 * whether the privacy signal is respected, and how long a choice lasts.
 */
import { flagOf, requireSettingKey, type StepSummaryContext } from '@hryvinskyi/admin-setup-wizard';
import { LIFETIME, lifetimeLabel } from '../shared/lifetime.ts';

export { LIFETIME };
export const MODEL = requireSettingKey('model');
export const GRANTED_BEFORE_DECISION = requireSettingKey('granted_before_decision');
export const PRIVACY_SIGNAL = requireSettingKey('privacy_signal');
export const RELOAD_ON_WITHDRAW = requireSettingKey('reload_on_withdraw');
export const RETENTION = requireSettingKey('retention');

/** "Signal respected, 12 months": the lifetime as its option is labelled, its stored value when it is not listed. */
export function rulesSummary(context: StepSummaryContext): string {
    return context.t.t(
        flagOf(context.view.value(PRIVACY_SIGNAL))
            ? 'cookie_consent.rules.summary.respected'
            : 'cookie_consent.rules.summary.ignored',
        lifetimeLabel(context.view),
    );
}
