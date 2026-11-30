<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Observed;

use Hryvinskyi\AdminSetupWizard\Api\ScopeIdFactoryInterface;
use Hryvinskyi\AdminSetupWizard\Api\ScopeTreeInterface;
use Hryvinskyi\AdminSetupWizard\Api\SectionWriterInterface;

/**
 * Switches the collection of observed names on for the whole installation, as the configuration page would
 *
 * The setting is written at the default scope through the configuration page's own save, so the field's save rules
 * run and the configuration is read anew. A website that keeps its own value off still does not collect: the
 * answer names it, `{"collection": {...}, "offWebsites": [name]}`, so the page can say where collection stays off.
 */
class CollectionSwitch
{
    private const SECTION = 'hryvinskyi_cookie_consent';
    private const GROUP = 'observations';
    private const FIELD = 'enabled';

    /**
     * @param SectionWriterInterface $sectionWriter
     * @param ScopeIdFactoryInterface $scopeIds
     * @param CollectionState $state
     */
    public function __construct(
        private readonly SectionWriterInterface $sectionWriter,
        private readonly ScopeIdFactoryInterface $scopeIds,
        private readonly CollectionState $state
    ) {
    }

    /**
     * Switch collection on at the default scope and answer how it stands after
     *
     * @return array{collection: array{on: bool, sampleEvery: int, keepDays: int}, offWebsites: list<string>}
     * @throws \Magento\Framework\Exception\LocalizedException When the setting refuses the value
     * @throws \Exception When the save fails for another reason
     */
    public function start(): array
    {
        $this->sectionWriter->write(
            $this->scopeIds->create(ScopeTreeInterface::DEFAULT_SCOPE),
            self::SECTION,
            [self::GROUP => ['fields' => [self::FIELD => ['value' => CollectionState::ON]]]]
        );

        return ['collection' => $this->state->state(), 'offWebsites' => $this->state->offWebsites()];
    }
}
