/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * Where a refusal of a tracker write is said: under the field it is about, or in the drawer when it is about
 * something no field holds (a fixed field changed, a tracker that is gone).
 */
import type { RefusalReason } from './tracker-model.ts';

export type RefusalPlace = 'pattern' | 'category' | 'provider' | 'providerUrl' | 'purpose' | 'retention' | 'drawer';

export const REFUSAL_PLACES = {
    pattern_invalid: 'pattern',
    pattern_taken: 'pattern',
    category_unknown: 'category',
    provider_invalid: 'provider',
    provider_url_invalid: 'providerUrl',
    purpose_invalid: 'purpose',
    retention_invalid: 'retention',
    kind_changed: 'drawer',
    origin_changed: 'drawer',
    required_changed: 'drawer',
    required_locked: 'drawer',
    origin_invalid: 'drawer',
    confidence_invalid: 'drawer',
    text_store: 'drawer',
    unknown_tracker: 'drawer',
} as const satisfies Record<RefusalReason, RefusalPlace>;
