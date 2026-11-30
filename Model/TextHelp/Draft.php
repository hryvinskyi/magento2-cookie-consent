<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\TextHelp;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;

/**
 * What is known of a tracker a purpose is asked for; a draft without a name cannot be built
 */
class Draft implements TextHelpDraftInterface
{
    /**
     * @param string $name
     * @param StorageKind $storageKind
     * @param string $provider
     * @param string $initiatorHost
     * @param string $categoryCode
     * @param string $purpose
     * @throws \InvalidArgumentException the name is empty or only white space
     */
    public function __construct(
        private readonly string $name,
        private readonly StorageKind $storageKind,
        private readonly string $provider = '',
        private readonly string $initiatorHost = '',
        private readonly string $categoryCode = '',
        private readonly string $purpose = ''
    ) {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('A text-help draft needs the name or pattern of its tracker.');
        }
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getStorageKind(): StorageKind
    {
        return $this->storageKind;
    }

    /**
     * @inheritDoc
     */
    public function getProvider(): string
    {
        return $this->provider;
    }

    /**
     * @inheritDoc
     */
    public function getInitiatorHost(): string
    {
        return $this->initiatorHost;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    /**
     * @inheritDoc
     */
    public function getPurpose(): string
    {
        return $this->purpose;
    }
}
