<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Policy;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\ConsentCookieCodecInterface;
use Hryvinskyi\CookieConsent\Api\ConsentFactoryInterface;
use Hryvinskyi\CookieConsent\Api\ConsentJudgeInterface;
use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\Data\ConsentInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Api\VisitorConsentInterface;
use Hryvinskyi\CookieConsent\Model\Cache\MemoInterface;
use Hryvinskyi\CookieConsent\Model\Request\ConsentCookieInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Request\PrivacySignalInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Psr\Clock\ClockInterface;

/**
 * The cookie, decoded and judged under the current store's policy, at the clock's time, with the privacy signal
 * where the store applies it; kept per store for the rest of the request
 *
 * Where the module does not manage consent on the store for the request, the consent is undecided and allows every
 * category. In a test request it manages consent whatever the store's setting says, and the cookie read is the
 * test request's own.
 */
class VisitorConsent implements VisitorConsentInterface, MemoInterface, ResetAfterRequestInterface
{
    /**
     * @var array<int, ConsentInterface>
     */
    private array $consents = [];

    /**
     * @param CurrentStoreInterface $currentStore
     * @param ConsentActivityInterface $activity
     * @param ConsentSettingsInterface $settings
     * @param StorefrontPolicyInterface $policies
     * @param ConsentCookieInterface $cookie
     * @param ConsentCookieCodecInterface $codec
     * @param ConsentJudgeInterface $judge
     * @param ClockInterface $clock
     * @param PrivacySignalInterface $privacySignal
     * @param ConsentFactoryInterface $consentFactory
     */
    public function __construct(
        private readonly CurrentStoreInterface $currentStore,
        private readonly ConsentActivityInterface $activity,
        private readonly ConsentSettingsInterface $settings,
        private readonly StorefrontPolicyInterface $policies,
        private readonly ConsentCookieInterface $cookie,
        private readonly ConsentCookieCodecInterface $codec,
        private readonly ConsentJudgeInterface $judge,
        private readonly ClockInterface $clock,
        private readonly PrivacySignalInterface $privacySignal,
        private readonly ConsentFactoryInterface $consentFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function current(): ConsentInterface
    {
        $storeId = $this->currentStore->id();

        return $this->consents[$storeId] ??= $this->judged($storeId);
    }

    /**
     * @inheritDoc
     */
    public function forget(): void
    {
        $this->consents = [];
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->forget();
    }

    /**
     * The consent of the request's visitor on a store
     *
     * @param int $storeId
     * @return ConsentInterface
     */
    private function judged(int $storeId): ConsentInterface
    {
        $policy = $this->policies->forStore($storeId);
        if (!$this->activity->isActive($storeId)) {
            return $this->consentFactory->undecided($policy->getCodes());
        }

        return $this->judge->judge(
            $policy,
            $this->codec->decode($this->cookie->value()),
            $this->clock->now()->getTimestamp(),
            $this->settings->appliesPrivacySignal($storeId) && $this->privacySignal->isRaised()
        );
    }
}
