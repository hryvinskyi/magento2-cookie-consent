<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Check;

use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeAddresses;
use Hryvinskyi\CookieConsent\Model\Runtime\TestDocumentAdditionInterface;
use Hryvinskyi\CookieConsent\Model\Text\PhraseTranslatorInterface;
use Hryvinskyi\ThemeAssets\Api\AssetPathResolverInterface;

/**
 * What a test page needs for the storefront check: the report endpoint's address, the check agent's module address
 * and the phrases of the agent's status line in the store's wording
 *
 * `endpoints.check` is the report endpoint under the store's base link address, so the agent posts to its own
 * origin. It names the store view the page was rendered for as that store view's own addresses do, so the report is
 * taken in that store view and a page another store view rendered is told apart from the run's. `ui.modules.check`
 * is the agent's module under the current design; `ui.check` holds `step` ("step %1 of %2", the agent puts the
 * numbers in) and `finished`.
 */
class CheckDocumentAddition implements TestDocumentAdditionInterface
{
    public const ENTRY = 'check';
    public const REPORT_PATH = 'cookie-consent/check/report';

    private const STEP = 'Consent check · step %1 of %2';
    private const FINISHED = 'Check finished: you can close this window';
    private const AREA = ['area' => 'frontend'];

    /**
     * @param StorefrontInterface $storefront
     * @param AssetPathResolverInterface $assets
     * @param PhraseTranslatorInterface $phrases
     */
    public function __construct(
        private readonly StorefrontInterface $storefront,
        private readonly AssetPathResolverInterface $assets,
        private readonly PhraseTranslatorInterface $phrases
    ) {
    }

    /**
     * @inheritDoc
     */
    public function endpoints(int $storeId): array
    {
        try {
            $address = $this->storefront->linkBase($storeId) . self::REPORT_PATH;

            return [self::ENTRY => $this->storefront->reach($storeId, $address)];
        } catch (CheckRefusedException $e) {
            throw new \LogicException('Store ' . $storeId . ' cannot be resolved.', 0, $e);
        }
    }

    /**
     * @inheritDoc
     */
    public function modules(): array
    {
        return [
            self::ENTRY => $this->assets->createAsset(RuntimeAddresses::UI_MODULES[self::ENTRY], self::AREA)->getUrl(),
        ];
    }

    /**
     * @inheritDoc
     */
    public function ui(int $storeId): array
    {
        $wording = $this->phrases->inStore($storeId, [self::STEP, self::FINISHED]);

        return [
            self::ENTRY => [
                'step' => $wording[self::STEP] ?? self::STEP,
                'finished' => $wording[self::FINISHED] ?? self::FINISHED,
            ],
        ];
    }
}
