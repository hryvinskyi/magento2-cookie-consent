/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The day a revision began, written the admin user's way ("2 September 2026" in British English). The server sends
 * the moment as ISO 8601; a moment it cannot read, or a locale the browser does not know, gives no date at all, and
 * the notice then names the revision without one.
 */
export function revisionDate(iso: string | null, locale: string): string | null {
    if (iso === null) {
        return null;
    }
    const moment = new Date(iso);
    if (Number.isNaN(moment.getTime())) {
        return null;
    }
    try {
        return new Intl.DateTimeFormat(locale.replace('_', '-'), { dateStyle: 'long', timeZone: 'UTC' }).format(moment);
    } catch (error) {
        if (error instanceof RangeError) {
            return null;
        }
        throw error;
    }
}
