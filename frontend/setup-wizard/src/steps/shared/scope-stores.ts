/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The store id behind a scope id: category texts and the text help name store views by store id, the default text
 * being store 0. A website holds no texts of its own, so it has none.
 */
import { DEFAULT_SCOPE, type ScopeId } from '@hryvinskyi/admin-setup-wizard';
import { DEFAULT_STORE } from '../../domain/category-draft.ts';

const STORE_PREFIX = 'store:';

export function storeOf(scope: ScopeId | string): number | null {
    if (scope === DEFAULT_SCOPE) {
        return DEFAULT_STORE;
    }
    const rest = scope.startsWith(STORE_PREFIX) ? scope.slice(STORE_PREFIX.length) : '';
    return /^\d+$/.test(rest) ? Number(rest) : null;
}
