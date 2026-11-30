/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How long a visitor's choice lasts at a scope, as the Rules step's setting words it: the label of its option, or the
 * stored value itself when the options do not list it.
 */
import { requireSettingKey, textOf, type SettingsView } from '@hryvinskyi/admin-setup-wizard';

export const LIFETIME = requireSettingKey('lifetime');

export function lifetimeLabel(view: SettingsView): string {
    const lifetime = textOf(view.value(LIFETIME));
    return view.definition(LIFETIME)?.options.find((option) => option.value === lifetime)?.label ?? lifetime;
}
