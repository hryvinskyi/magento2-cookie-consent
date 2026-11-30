<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

/**
 * What the settings document of a test request carries besides what every visitor's carries
 *
 * Asked only while the document is built for a test request: an ordinary visitor's document is built without it.
 * Each answer is merged into its section of the document after the section's own keys, so a key here must be one
 * the section does not have.
 */
interface TestDocumentAdditionInterface
{
    /**
     * Addresses added to `endpoints`, by key
     *
     * @param int $storeId
     * @return array<string, string>
     * @throws \LogicException the store cannot be resolved
     */
    public function endpoints(int $storeId): array;

    /**
     * UI module addresses added to `ui.modules`, by the UI loader's entry
     *
     * @return array<string, string>
     * @throws \Magento\Framework\Exception\LocalizedException a file id cannot be resolved
     */
    public function modules(): array;

    /**
     * Sections added to `ui`, by key: each a map of phrase keys to the store's wording
     *
     * @param int $storeId
     * @return array<string, array<string, string>>
     * @throws \RuntimeException the store's language cannot be entered
     */
    public function ui(int $storeId): array;
}
