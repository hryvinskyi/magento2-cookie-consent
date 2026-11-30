<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Declaration;

use Hryvinskyi\CookieConsent\ViewModel\Admin\PagePhrasesInterface;

/**
 * The Declaration island's whole wording: the page's own, and the Trackers tab's
 *
 * Each part keeps its own contract of keys; the island reads one document.
 */
class DeclarationIslandPhrases implements PagePhrasesInterface
{
    /**
     * @param DeclarationPhrases $page
     * @param TrackerPhrases $trackers
     */
    public function __construct(
        private readonly DeclarationPhrases $page,
        private readonly TrackerPhrases $trackers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getPhrases(): array
    {
        $phrases = $this->page->getPhrases() + $this->trackers->getPhrases();
        ksort($phrases, SORT_STRING);

        return $phrases;
    }
}
