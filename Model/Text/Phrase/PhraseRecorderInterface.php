<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Text\Phrase;

use Magento\Framework\Phrase\RendererInterface;

/**
 * A phrase renderer that also tells which source phrases it rendered
 */
interface PhraseRecorderInterface extends RendererInterface
{
    /**
     * The source phrases rendered so far, each once, in the order first rendered
     *
     * @return list<string>
     */
    public function phrases(): array;
}
