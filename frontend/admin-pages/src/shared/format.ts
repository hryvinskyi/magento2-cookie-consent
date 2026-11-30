/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Numbers and dates as the admin reads them: in the admin user's interface locale and the configured time zone,
 * through `Intl`.
 *
 * Two kinds of date arrive from the server and are never mixed up:
 *
 * - a moment (unix seconds: when the banner went on) is shown in the configured time zone;
 * - a calendar day (`YYYY-MM-DD`: a bar of a chart, counted in UTC days) is the day itself, shown as written
 *   whatever the time zone, so a day never shifts to its neighbour.
 */

export interface Format {
    /** A count: `12,340`. */
    number(value: number): string;
    /** A whole percent (0 to 100): `54%`. */
    percent(share: number): string;
    /** The day of a moment: `14 October 2026`. */
    day(at: number): string;
    /** The time of day of a moment: `13:40`. */
    time(at: number): string;
    /** Whether a moment falls on the same day as `now`, both in the configured time zone. */
    sameDay(at: number, now: number): boolean;
    /** A calendar day with its weekday: `Sun 8`. */
    weekday(day: string): string;
    /** A calendar day with its month: `8 Nov`. */
    dayMonth(day: string): string;
}

/** `en_US` → `en-US`, the tag `Intl` takes. */
const tagOf = (locale: string): string => locale.replace('_', '-');

/** Whether `Intl` knows the time zone. */
export function isTimeZone(raw: string): raw is string {
    if (raw === '') {
        return false;
    }
    try {
        new Intl.DateTimeFormat('en', { timeZone: raw });
        return true;
    } catch {
        return false;
    }
}

/** The moment `YYYY-MM-DD` begins in UTC, in milliseconds; NaN for a value that is not a day. */
const utcDay = (day: string): number => (/^\d{4}-\d{2}-\d{2}$/.test(day) ? Date.parse(`${day}T00:00:00Z`) : Number.NaN);

export function createFormat(locale: string, timeZone: string): Format {
    const tag = tagOf(locale);
    const numbers = new Intl.NumberFormat(tag);
    const percents = new Intl.NumberFormat(tag, { style: 'percent', maximumFractionDigits: 0 });
    const days = new Intl.DateTimeFormat(tag, { day: 'numeric', month: 'long', year: 'numeric', timeZone });
    const times = new Intl.DateTimeFormat(tag, { hour: '2-digit', minute: '2-digit', timeZone });
    const keys = new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone });
    const weekdays = new Intl.DateTimeFormat(tag, { weekday: 'short', day: 'numeric', timeZone: 'UTC' });
    const dayMonths = new Intl.DateTimeFormat(tag, { day: 'numeric', month: 'short', timeZone: 'UTC' });
    const calendar = (formatter: Intl.DateTimeFormat, day: string): string => {
        const start = utcDay(day);
        return Number.isNaN(start) ? day : formatter.format(start);
    };

    return Object.freeze({
        number: (value: number): string => numbers.format(value),
        percent: (share: number): string => percents.format(share / 100),
        day: (at: number): string => days.format(at * 1000),
        time: (at: number): string => times.format(at * 1000),
        sameDay: (at: number, now: number): boolean => keys.format(at * 1000) === keys.format(now * 1000),
        weekday: (day: string): string => calendar(weekdays, day),
        dayMonth: (day: string): string => calendar(dayMonths, day),
    });
}
