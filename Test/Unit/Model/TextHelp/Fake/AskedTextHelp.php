<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;

/**
 * Text help that answers every suggestion with one result and keeps each draft and store it was asked for
 */
class AskedTextHelp implements TextHelpInterface
{
    /**
     * @var list<array{0: TextHelpDraftInterface, 1: int}>
     */
    public array $asked = [];

    public function __construct(private readonly TextHelpResultInterface $result)
    {
    }

    public function isPresent(): bool
    {
        return true;
    }

    public function presentation(TextHelpPlace $place): ?TextHelpPresentationInterface
    {
        return null;
    }

    public function availability(TextHelpAction $action): TextHelpAvailabilityInterface
    {
        throw new \LogicException('A suggestion does not ask for availability.');
    }

    public function suggest(TextHelpDraftInterface $draft, int $storeId): TextHelpResultInterface
    {
        $this->asked[] = [$draft, $storeId];

        return $this->result;
    }

    public function translate(
        string $text,
        TextHelpTextKind $kind,
        int $fromStoreId,
        int $toStoreId
    ): TextHelpResultInterface {
        throw new \LogicException('A suggestion does not translate.');
    }
}
