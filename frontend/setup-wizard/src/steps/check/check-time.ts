/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * When a run finished, written the admin user's way: the date and the time in the browser's own time zone ("15 Nov
 * 2026, 10:14" in British English). A moment it cannot read, or a locale the browser does not know, gives no time.
 */
export function finishedTime(iso: string | null, locale: string): string | null {
    if (iso === null) {
        return null;
    }
    const moment = new Date(iso);
    if (Number.isNaN(moment.getTime())) {
        return null;
    }
    try {
        return new Intl.DateTimeFormat(locale.replace('_', '-'), { dateStyle: 'medium', timeStyle: 'short' }).format(moment);
    } catch (error) {
        if (error instanceof RangeError) {
            return null;
        }
        throw error;
    }
}
