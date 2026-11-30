/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a contributed row's controls show in the draft at one scope: its own setting's value, or, while that holds
 * none, its fallback setting's. A setting the page does not hold has no value to show.
 */
import { parseSettingKey, textOf, type SettingsView } from '@hryvinskyi/admin-setup-wizard';
import { isHeldBack, shownValue, type ContributedRow } from '../../domain/contributed-row.ts';

/** The text value of a setting by its key; null for no key, or one the page does not hold. */
export function settingText(view: SettingsView, key: string | null): string | null {
    const parsed = key === null ? null : parseSettingKey(key);
    return parsed === null || view.definition(parsed) === undefined ? null : textOf(view.value(parsed));
}

export const switchShown = (view: SettingsView, row: ContributedRow): string =>
    shownValue(settingText(view, row.switchSetting) ?? '', settingText(view, row.switchFallback));

export const categoryShown = (view: SettingsView, row: ContributedRow): string =>
    shownValue(settingText(view, row.categorySetting) ?? '', settingText(view, row.categoryFallback));

export const heldBackIn = (view: SettingsView) => (row: ContributedRow): boolean => isHeldBack(row, switchShown(view, row));
