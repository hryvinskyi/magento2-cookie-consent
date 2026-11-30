/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How long a visitor's choice lasts, in the unit a person reads: whole months where the days come to them (the
 * settings offer 6, 12 and 13 months as 183, 365 and 395 days), else days.
 */

const DAYS_PER_MONTH = 30.4375;
/** How far from whole months the days may be and still read as months. */
const TOLERANCE_DAYS = 2;

export interface Lifetime {
    readonly unit: 'months' | 'days';
    readonly count: number;
}

export function lifetimeOf(days: number): Lifetime {
    const months = Math.round(days / DAYS_PER_MONTH);
    return months >= 1 && Math.abs(months * DAYS_PER_MONTH - days) <= TOLERANCE_DAYS
        ? { unit: 'months', count: months }
        : { unit: 'days', count: days };
}
