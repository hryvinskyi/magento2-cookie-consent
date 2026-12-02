/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/// <reference path="../published.d.ts" />

/*
 * The module's own UI modules, only as far as their own types go: how they split the `BannerOptions` among
 * themselves. Nothing outside these modules relies on these names.
 */

/** The keys of the wording among the `BannerOptions`: every `text…` key but the own text colour */
type TextKey = Exclude<Extract<keyof BannerOptions, `text${string}`>, OwnColourKey>;

/**
 * The `BannerOptions` a layer that keeps its look reads (the cookie declaration, an embed's placeholder): the look and
 * its settings, never the wording or the privacy page, and never the own colours, which paint only the layers over
 * the page
 */
type LookOptions = Omit<BannerOptions, Extract<keyof BannerOptions, `text${string}` | 'privacyUrl' | OwnColourKey>>;
