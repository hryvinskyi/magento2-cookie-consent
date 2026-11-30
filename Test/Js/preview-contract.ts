/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * A compile-time check, run by the type check and never executed: the banner preview host is assignable to the
 * declarations an admin screen builds against, so the published declarations cannot drift from the module.
 */
import { createBannerPreview as implemented } from '../../view/adminhtml/web/js/preview/banner-preview.js';
import type * as Published from './types/banner-preview';

export const published: typeof Published.createBannerPreview = implemented;
