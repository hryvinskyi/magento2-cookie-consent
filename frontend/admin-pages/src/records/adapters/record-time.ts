/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The times of consent records as the Records page shows them, in the admin's locale and the configured time zone,
 * to the second — a record is proof of a moment — and the zone's offset from UTC at that moment, so a time read out
 * to a visitor or an authority says which clock it is on.
 */

export interface RecordTime {
    /** A moment with a short month: `14 Nov 2026, 13:58:12`. */
    short(at: number): string;
    /** A moment with the month written out, joined as the locale joins a day and a time: `14 November 2026 at 13:58:12`. */
    long(at: number): string;
    /** The day of a moment: `14 November 2026`. */
    day(at: number): string;
    /** The time zone's offset from UTC at a moment, in minutes east of UTC. */
    offsetMinutes(at: number): number;
}

const tagOf = (locale: string): string => locale.replace('_', '-');

export function createRecordTime(locale: string, timeZone: string): RecordTime {
    const tag = tagOf(locale);
    const clock = { hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23', timeZone } as const;
    const shorts = new Intl.DateTimeFormat(tag, { day: 'numeric', month: 'short', year: 'numeric', ...clock });
    const longs = new Intl.DateTimeFormat(tag, { day: 'numeric', month: 'long', year: 'numeric', ...clock });
    const days = new Intl.DateTimeFormat(tag, { day: 'numeric', month: 'long', year: 'numeric', timeZone });
    const wall = new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'numeric',
        day: 'numeric',
        hour: 'numeric',
        minute: 'numeric',
        second: 'numeric',
        hourCycle: 'h23',
        timeZone,
    });
    const part = (parts: readonly Intl.DateTimeFormatPart[], type: Intl.DateTimeFormatPartTypes): number =>
        Number(parts.find((entry) => entry.type === type)?.value ?? 0);

    return Object.freeze({
        short: (at: number): string => shorts.format(at * 1000),
        long: (at: number): string => longs.format(at * 1000),
        day: (at: number): string => days.format(at * 1000),
        offsetMinutes(at: number): number {
            const parts = wall.formatToParts(at * 1000);
            const asUtc = Date.UTC(
                part(parts, 'year'),
                part(parts, 'month') - 1,
                part(parts, 'day'),
                part(parts, 'hour'),
                part(parts, 'minute'),
                part(parts, 'second'),
            );
            return Math.round((asUtc - at * 1000) / 60_000);
        },
    });
}
