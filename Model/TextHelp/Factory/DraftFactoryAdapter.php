<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp\Factory;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterfaceFactory;
use Hryvinskyi\CookieConsent\Api\TextHelpDraftFactoryInterface;

/**
 * Delegates to the generated factory of the text-help draft contract
 */
class DraftFactoryAdapter implements TextHelpDraftFactoryInterface
{
    /**
     * @param TextHelpDraftInterfaceFactory $generated
     */
    public function __construct(private readonly TextHelpDraftInterfaceFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $name,
        StorageKind $storageKind,
        string $provider = '',
        string $initiatorHost = '',
        string $categoryCode = '',
        string $purpose = ''
    ): TextHelpDraftInterface {
        return $this->generated->create([
            'name' => $name,
            'storageKind' => $storageKind,
            'provider' => $provider,
            'initiatorHost' => $initiatorHost,
            'categoryCode' => $categoryCode,
            'purpose' => $purpose,
        ]);
    }
}
