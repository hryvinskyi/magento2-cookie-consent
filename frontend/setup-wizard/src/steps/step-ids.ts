/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The ids of the consent wizard's steps. They are also the names of the cards those steps edit, which is how the
 * scope overview finds a card's settings, and of the steps the draft items place their rows and issues on.
 */
import { requireStepId } from '@hryvinskyi/admin-setup-wizard';

export const SCOPE_STEP = requireStepId('scope');
export const RULES_STEP = requireStepId('rules');
export const CATEGORIES_STEP = requireStepId('categories');
export const TRACKERS_STEP = requireStepId('trackers');
export const BLOCKING_STEP = requireStepId('blocking');
export const BANNER_STEP = requireStepId('banner');
export const TEXTS_STEP = requireStepId('texts');
export const CHECK_STEP = requireStepId('check');
