<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Model\Suggestion\Fixture;

use Hryvinskyi\CookieConsent\Api\ObservationAdvisingInterface;
use Hryvinskyi\CookieConsent\Model\Suggestion\AdvisingPass;
use Hryvinskyi\CookieConsent\Model\Suggestion\DecisionSweep;
use Hryvinskyi\CookieConsent\Model\Suggestion\ObservationAdvising;
use Magento\Framework\ObjectManagerInterface;

/**
 * The advising run as the container builds it, except that both of its walks see only the observations a test made
 *
 * A run decides on what it looks at and may close or declare it; with the due query and the query of observations
 * to decide on again both kept to the test's observations, the sandbox's own are never looked at, closed or
 * declared, whatever the sandbox's settings are. Everything else — advisors, settings, policy, clock — is the
 * container's.
 */
class TestScopedAdvising
{
    /**
     * @param ObjectManagerInterface $objectManager
     */
    public function __construct(private readonly ObjectManagerInterface $objectManager)
    {
    }

    /**
     * A new run that sees only the test's observations
     *
     * @return ObservationAdvisingInterface
     */
    public function create(): ObservationAdvisingInterface
    {
        $sweep = $this->objectManager->create(
            DecisionSweep::class,
            ['decidable' => $this->objectManager->create(TestDecidableObservations::class)]
        );
        $pass = $this->objectManager->create(
            AdvisingPass::class,
            ['due' => $this->objectManager->create(TestDueObservations::class), 'sweep' => $sweep]
        );
        $advising = $this->objectManager->create(ObservationAdvising::class, ['pass' => $pass]);
        if (!$advising instanceof ObservationAdvisingInterface) {
            throw new \LogicException('The container did not build an advising run.');
        }

        return $advising;
    }
}
