<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Rule\Fixture;

use Hryvinskyi\CookieConsent\Api\BlockingRuleDataFactoryInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\BlockingRuleSourceInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceDescriptionInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\RulePatternFactoryInterface;
use Hryvinskyi\CookieConsent\Api\RuleSourceDescriptionFactoryInterface;

/**
 * A rule source a test contributes that describes itself, built the way a module's source is: it holds the scripts
 * of one neutral tag host back until marketing is allowed, through the container's factory ports
 */
class DescribedRuleSource implements BlockingRuleSourceInterface, BlockingRuleSourceDescriptionInterface
{
    public const CODE = 'described';
    public const HOST = 'www.example-tags.net';

    /**
     * @param RulePatternFactoryInterface $patterns
     * @param BlockingRuleDataFactoryInterface $ruleData
     * @param RuleSourceDescriptionFactoryInterface $descriptions
     */
    public function __construct(
        private readonly RulePatternFactoryInterface $patterns,
        private readonly BlockingRuleDataFactoryInterface $ruleData,
        private readonly RuleSourceDescriptionFactoryInterface $descriptions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function rules(int $storeId): array
    {
        return [
            $this->ruleData->create($this->patterns->create(RuleTarget::ScriptSrc, self::HOST), 'marketing', 'Tags'),
        ];
    }

    /**
     * @inheritDoc
     */
    public function describe(int $storeId): RuleSourceDescriptionInterface
    {
        return $this->descriptions->create(
            'Example tags',
            RuleSourceStatus::HeldBack,
            'marketing',
            'Held back until marketing is allowed.',
            [self::HOST],
            'Example tags wait for marketing.'
        );
    }
}
