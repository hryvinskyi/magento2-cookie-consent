/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { createFormat, isTimeZone } from './format.ts';

/** 14 November 2026, 23:30 UTC: already the 15th in Berlin, still the 14th in New York. */
const LATE = 1_794_699_000;

describe('formatting in the admin\'s locale and time zone', () => {
    it('shows a moment on its day and at its time in the configured time zone', () => {
        const berlin = createFormat('en_GB', 'Europe/Berlin');
        const newYork = createFormat('en_US', 'America/New_York');

        assert.equal(berlin.day(LATE), '15 November 2026');
        assert.equal(berlin.time(LATE), '00:30');
        assert.equal(newYork.day(LATE), 'November 14, 2026');
        assert.equal(newYork.time(LATE), '06:30 PM');
    });

    it('tells whether two moments share a day in the time zone, not in UTC', () => {
        const berlin = createFormat('en_GB', 'Europe/Berlin');
        const utc = createFormat('en_GB', 'UTC');
        const afternoon = LATE - 9 * 3600;

        assert.equal(utc.sameDay(LATE, afternoon), true);
        assert.equal(berlin.sameDay(LATE, afternoon), false);
    });

    it('shows a calendar day as written, whatever the time zone', () => {
        for (const zone of ['Pacific/Kiritimati', 'Pacific/Pago_Pago', 'Europe/Berlin']) {
            const format = createFormat('en_GB', zone);
            assert.equal(format.weekday('2026-11-08'), 'Sun 8', zone);
            assert.equal(format.dayMonth('2026-11-08'), '8 Nov', zone);
        }
        assert.equal(createFormat('en_GB', 'UTC').dayMonth('not a day'), 'not a day');
    });

    it('formats counts and whole percents for the locale', () => {
        assert.equal(createFormat('en_GB', 'UTC').number(15480), '15,480');
        assert.equal(createFormat('de_DE', 'UTC').number(15480), '15.480');
        assert.equal(createFormat('en_GB', 'UTC').percent(52), '52%');
        assert.equal(createFormat('de_DE', 'UTC').percent(52), '52\u00a0%');
    });

    it('knows a time zone by its name', () => {
        assert.equal(isTimeZone('Europe/Berlin'), true);
        assert.equal(isTimeZone('UTC'), true);
        assert.equal(isTimeZone('Mars/Olympus'), false);
        assert.equal(isTimeZone(''), false);
    });
});
