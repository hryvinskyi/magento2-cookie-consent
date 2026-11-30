/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * What a page says when a request failed. Two kinds need the person to do something else than try again — the
 * session ended, or their role does not allow the request — and have words of their own every page shares; any other
 * kind keeps the words of the place that failed ("The numbers could not be loaded").
 */
import type { RequestErrorKind, RequestFailure, Translator } from '@hryvinskyi/admin-ui';

/** The phrase key of each kind's own words; null for a kind that keeps the place's words. */
const KIND_PHRASES = {
    network: null,
    timeout: null,
    rejected: null,
    server: null,
    expired: 'page.failure.expired',
    forbidden: 'page.failure.forbidden',
} as const satisfies Record<RequestErrorKind, string | null>;

/** Whether trying again can help: not when the session ended or the role forbids it. */
export const canRetry = (failure: RequestFailure): boolean => KIND_PHRASES[failure.kind] === null;

/** The words for a failure: the kind's own, or the place's when the kind has none. */
export function failureText(failure: RequestFailure, t: Translator['t'], placeText: string): string {
    const key = KIND_PHRASES[failure.kind];
    return key === null ? placeText : t(key);
}
