/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The text help words itself: its labels arrive translated in its data section, with positional placeholders
 * (`%1 of %2`) the page fills in one pass, the admin's own phrase format.
 */
export const fillPlaceholders = (label: string, ...values: readonly (string | number)[]): string =>
    label.replace(/%(\d+)/g, (placeholder, position: string) => {
        const value = values[Number(position) - 1];
        return value === undefined ? placeholder : String(value);
    });
