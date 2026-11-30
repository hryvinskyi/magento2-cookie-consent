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
use Hryvinskyi\CookieConsent\Api\TextHelpProviderInterface;
use Hryvinskyi\CookieConsent\Model\TextHelp\Presentation;

/**
 * Answers what it was given, or throws it, and keeps every argument it was called with
 */
class ScriptedTextHelpProvider implements TextHelpProviderInterface
{
    /**
     * @var list<array<int,mixed>>
     */
    public array $calls = [];

    /**
     * @param string $label marks the presentation, so a test can tell providers apart
     * @param TextHelpAvailabilityInterface|null $availability
     * @param TextHelpResultInterface|null $suggestion
     * @param TextHelpResultInterface|null $translation
     * @param \Throwable|null $throw thrown by every method when given
     */
    public function __construct(
        private readonly string $label = 'Suggest',
        private readonly ?TextHelpAvailabilityInterface $availability = null,
        private readonly ?TextHelpResultInterface $suggestion = null,
        private readonly ?TextHelpResultInterface $translation = null,
        private readonly ?\Throwable $throw = null
    ) {
    }

    public function presentation(TextHelpPlace $place): TextHelpPresentationInterface
    {
        $this->record(['presentation', $place]);

        return new Presentation(
            $this->label,
            'Again',
            'Translate',
            'Working',
            '%1 of %2',
            'Suggested',
            'Read it',
            $place === TextHelpPlace::SetupTexts ? '' : 'Discard',
            'Not set up',
            'Set up',
            'helper/setup/index',
            ['section' => $place->value]
        );
    }

    public function availability(TextHelpAction $action): TextHelpAvailabilityInterface
    {
        $this->record(['availability', $action]);

        return $this->availability ?? (new TextHelpAvailabilityFactoryFake())->available();
    }

    public function suggest(TextHelpDraftInterface $draft, int $storeId): TextHelpResultInterface
    {
        $this->record(['suggest', $draft, $storeId]);

        return $this->suggestion ?? (new TextHelpResultFactoryFake())->suggested('A purpose.');
    }

    public function translate(
        string $text,
        TextHelpTextKind $kind,
        int $fromStoreId,
        int $toStoreId
    ): TextHelpResultInterface {
        $this->record(['translate', $text, $kind, $fromStoreId, $toStoreId]);

        return $this->translation ?? (new TextHelpResultFactoryFake())->translated('Ein Text.');
    }

    /**
     * @param array<int,mixed> $call
     */
    private function record(array $call): void
    {
        $this->calls[] = $call;
        if ($this->throw !== null) {
            throw $this->throw;
        }
    }
}
