<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Api\Data;

/**
 * What a text to translate is, with the length and line-break rule the core applies to that text
 *
 * The limits are those the core's own rules check when the text is saved: a tracker's purpose and retention, a
 * category's name and description, and the banner's configurable texts. A translated text is cut to its kind's
 * limit and loses its line breaks unless the kind allows them, so a translation always fits where it is saved.
 *
 * @api
 */
enum TextHelpTextKind: string
{
    /** What a tracker is for */
    case Purpose = 'purpose';

    /** How long a tracker keeps what it stores */
    case Retention = 'retention';

    /** The banner's title */
    case BannerTitle = 'banner_title';

    /** The banner's message */
    case BannerMessage = 'banner_message';

    /** The label of one of the banner's buttons */
    case ButtonLabel = 'button_label';

    /** The text of the banner's link */
    case LinkText = 'link_text';

    /** A category's name */
    case CategoryName = 'category_name';

    /** A category's description */
    case CategoryDescription = 'category_description';

    /**
     * The longest text of this kind, in characters
     *
     * @return int
     */
    public function maxLength(): int
    {
        return match ($this) {
            self::Purpose, self::BannerMessage, self::CategoryDescription => 1000,
            self::Retention, self::CategoryName => 100,
            self::BannerTitle => 120,
            self::ButtonLabel, self::LinkText => 60,
        };
    }

    /**
     * Whether a text of this kind may hold a line break
     *
     * @return bool
     */
    public function allowsLineBreaks(): bool
    {
        return match ($this) {
            self::Purpose, self::BannerMessage, self::CategoryDescription => true,
            self::Retention, self::BannerTitle, self::ButtonLabel, self::LinkText, self::CategoryName => false,
        };
    }
}
