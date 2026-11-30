/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/// <reference path="../published.d.ts" />

/*
 * What an extension part's file sees besides the published types: `parts`, the variable of the closure the server
 * wraps the joined part files in, to which the file assigns its factory under its own code. Only the check of the
 * extension parts reads this file; it must not join a check that has the runtime's own types, which declare
 * `parts` for themselves.
 */
declare const parts: Record<string, ExtensionFactory>;
