<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Html\Fake;

use Hryvinskyi\CookieConsent\Api\Data\RuleMatchInterface;
use Hryvinskyi\CookieConsent\Api\RuleSetInterface;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleMatchFactoryFake;

/**
 * Answers every question with one match, or with none, and records each question as [target, subject]
 */
class RuleSetFake implements RuleSetInterface
{
    /**
     * @var list<array{0: string, 1: string}>
     */
    public array $asked = [];

    /**
     * @param string|null $category the category of every answer; null for a rule set that matches nothing
     * @param string $label
     */
    public function __construct(private readonly ?string $category = null, private readonly string $label = '')
    {
    }

    public function forScript(string $src): ?RuleMatchInterface
    {
        return $this->answer('script_src', $src);
    }

    public function forInlineScript(string $text): ?RuleMatchInterface
    {
        return $this->answer('script_inline', $text);
    }

    public function forEmbed(string $src): ?RuleMatchInterface
    {
        return $this->answer('embed_src', $src);
    }

    private function answer(string $target, string $subject): ?RuleMatchInterface
    {
        $this->asked[] = [$target, $subject];

        return $this->category === null ? null : (new RuleMatchFactoryFake())->create($this->category, $this->label);
    }
}
