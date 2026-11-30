/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * A UI module whose mount fails, as one broken by a theme or a failed deployment would.
 */

/**
 * @returns {never}
 */
export default function mount() {
    throw new Error('This module cannot be mounted');
}
