/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/** The name a category's name or description field goes by among the Texts step's fields. */
export const categoryField = (category: string, field: 'name' | 'description'): string =>
    `category:${category}:${field}`;
