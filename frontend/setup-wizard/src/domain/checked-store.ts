/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The store view the Check step checks at a scope: the store view itself at a store view, the website's default
 * store view at a website, the default website's default store view at the default scope. The server says which store
 * view each scope above the store views stands for; a scope it names none for has nothing to check.
 */

export interface CheckScope<Id extends string = string> {
    readonly id: Id;
    readonly type: 'default' | 'website' | 'store';
}

/** The scope id of the store view checked at `scope`; null when there is none. */
export const checkedStore = <Id extends string>(scope: CheckScope<Id>, resolve: ReadonlyMap<Id, Id>): Id | null =>
    (scope.type === 'store' ? scope.id : resolve.get(scope.id) ?? null);

/** The number of a store view's scope id (`store:2` → 2); null for any other scope id. */
export function storeNumber(scope: string): number | null {
    const match = /^store:(\d+)$/.exec(scope);
    return match?.[1] === undefined ? null : Number(match[1]);
}
