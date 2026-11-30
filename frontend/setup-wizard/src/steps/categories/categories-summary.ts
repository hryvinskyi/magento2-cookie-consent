/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The Categories step's summary line: how many categories visitors are offered, as the draft stands. */
import type { StepSummaryContext } from '@hryvinskyi/admin-setup-wizard';
import type { CategoriesState } from '../../domain/category-draft.ts';

export const categoriesSummary = (context: StepSummaryContext, state: CategoriesState): string =>
    context.t.t('cookie_consent.categories.summary', context.t.n(state.current.filter((category) => category.active).length));
