/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/// <reference path="../published.d.ts" />

/*
 * The configuration page's preview script, only as far as its own types go.
 */

/**
 * The key of each sentence the preview's warnings are built from: one per pair an own colour can give way in, and one
 * per colour scheme variant a warning may name
 */
type WarningKey = PaletteIssue['pair'] | PaletteScheme;
