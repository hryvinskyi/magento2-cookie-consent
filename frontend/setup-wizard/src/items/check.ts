/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The storefront check as a draft item: it holds no change of the wizard's and is never pending, so it has no review
 * row and the frame never saves it. It is an item for its endpoints — start, inspect, status, stop and latest — which
 * reach the page as addresses of the current session and are renewed after the person signs in again. Its slice says
 * whether the admin may run the check, and each store view's newest finished run when the page was built.
 */
import { defineDraftItem, requireDraftItemId, success, type JsonObject, type RegisteredDraftItem } from '@hryvinskyi/admin-setup-wizard';
import { readCheckSlice, type CheckSlice } from '../data/check-data.ts';

export const CHECK_ITEM = requireDraftItemId('check');

/** The item takes no edit. */
export type CheckEdit = never;

export function createCheckItem(): RegisteredDraftItem<CheckSlice, CheckEdit> {
    return defineDraftItem<CheckSlice, CheckEdit, CheckSlice>({
        id: CHECK_ITEM,
        read: (slice: JsonObject, path: string): CheckSlice => readCheckSlice(slice, path),
        edit: (state) => success(state),
        isPending: () => false,
        reviewRows: () => [],
        discard: (state) => state,
        discardRow: (state) => state,
        save: async (state) => state,
        rebase: (current) => ({ state: current, refused: new Map() }),
    });
}
