<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAction;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpDraftInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPlace;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpPresentationInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpResultInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpTextKind;
use Hryvinskyi\CookieConsent\Api\TextHelpInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;

/**
 * Text help as a test scripts it: present or not, its words, its availability and the result of a translation; keeps
 * every place, action and translation it was asked for
 */
class TextHelpFake implements TextHelpInterface
{
    /**
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @var list<array{0: string, 1: TextHelpTextKind, 2: int, 3: int}>
     */
    public array $translations = [];

    public function __construct(
        private readonly ?TextHelpPresentationInterface $presentation = null,
        private readonly ?TextHelpAvailabilityInterface $availability = null,
        private readonly ?TextHelpResultInterface $result = null
    ) {
    }

    public function isPresent(): bool
    {
        return $this->presentation !== null;
    }

    public function presentation(TextHelpPlace $place): ?TextHelpPresentationInterface
    {
        $this->asked[] = 'place:' . $place->value;

        return $this->presentation;
    }

    public function availability(TextHelpAction $action): TextHelpAvailabilityInterface
    {
        $this->asked[] = 'action:' . $action->value;

        return $this->availability ?? new Availability(TextHelpAvailability::NotConfigured);
    }

    public function suggest(TextHelpDraftInterface $draft, int $storeId): TextHelpResultInterface
    {
        throw new \LogicException('The wizard only translates.');
    }

    public function translate(
        string $text,
        TextHelpTextKind $kind,
        int $fromStoreId,
        int $toStoreId
    ): TextHelpResultInterface {
        $this->translations[] = [$text, $kind, $fromStoreId, $toStoreId];

        return $this->result ?? throw new \LogicException('No translation is scripted.');
    }
}
