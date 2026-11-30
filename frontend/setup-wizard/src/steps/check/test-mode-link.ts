/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Where the Check step sends the merchant to switch test mode on: the advanced settings at the default scope, with
 * the group that holds Test Mode open. Test Mode is a default-scope setting the configuration page shows at no other
 * scope, so the link never follows the scope the wizard works on. Null while the page has no link to the advanced
 * settings at the default scope.
 */
import { DEFAULT_SCOPE, type ScopeId } from '@hryvinskyi/admin-setup-wizard';

export function testModeLink(advanced: ReadonlyMap<ScopeId, string>, anchor: string): string | null {
    const page = advanced.get(DEFAULT_SCOPE);
    if (page === undefined) {
        return null;
    }
    const hash = page.indexOf('#');
    const base = hash === -1 ? page : page.slice(0, hash);
    return anchor === '' ? base : `${base}#${anchor}`;
}
