/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The dates of the Observed page in the admin's locale: a calendar day the inbox counts in (`YYYY-MM-DD`, a UTC day)
 * is shown as that day whatever the time zone, so a day never shifts to its neighbour; a moment (when a name was
 * decided, unix seconds) is shown in the configured time zone.
 */

export interface ObservedTime {
    /** A calendar day with the month written out: `9 November`, the year added when it is not this year's. */
    calendarDay(day: string, now: number): string;
    /** Whether a calendar day is today in UTC, the inbox's day. */
    isToday(day: string, now: number): boolean;
    /** The day of a moment: `6 November 2026`. */
    moment(at: number): string;
}

const tagOf = (locale: string): string => locale.replace('_', '-');

/** The moment `YYYY-MM-DD` begins in UTC, in milliseconds; NaN for a value that is not a day. */
const utcDay = (day: string): number => (/^\d{4}-\d{2}-\d{2}$/.test(day) ? Date.parse(day) : Number.NaN);

const utcKey = (at: number): string => new Date(at * 1000).toISOString().slice(0, 10);

export function createObservedTime(locale: string, timeZone: string): ObservedTime {
    const tag = tagOf(locale);
    const thisYear = new Intl.DateTimeFormat(tag, { day: 'numeric', month: 'long', timeZone: 'UTC' });
    const otherYear = new Intl.DateTimeFormat(tag, { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
    const moments = new Intl.DateTimeFormat(tag, { day: 'numeric', month: 'long', year: 'numeric', timeZone });

    return Object.freeze({
        calendarDay(day: string, now: number): string {
            const start = utcDay(day);
            if (Number.isNaN(start)) {
                return day;
            }
            return (day.slice(0, 4) === utcKey(now).slice(0, 4) ? thisYear : otherYear).format(start);
        },
        isToday: (day: string, now: number): boolean => day === utcKey(now),
        moment: (at: number): string => moments.format(at * 1000),
    });
}
