<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

use Magento\Framework\Phrase;

/**
 * How a select's options word a stored value none of them lists
 *
 * A deployment file or the command line can store a value the select does not offer. The configuration page shows
 * it as one more option so that saving the page writes it back unchanged; this says what that option reads.
 */
interface UnlistedOptionLabelInterface
{
    /**
     * The label of the extra option that carries a stored value no option lists
     *
     * @param string $stored the stored value, trimmed
     * @return Phrase
     */
    public function unlistedLabel(string $stored): Phrase;
}
