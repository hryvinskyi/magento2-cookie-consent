<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Guard;

use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\Data\GuardMode;
use Hryvinskyi\CookieConsent\Model\Config\GuardSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * Decides a cookie write: where the module does not manage consent on the store for this request, everything is
 * written and nothing behind the modes is asked; otherwise the store's guard mode decides, through the item kept for it
 *
 * A decision that throws — the policy cannot be built, a cache is down, a mode has no item — steps aside: the
 * cookie is written, so a failing guard never turns into a missing session cookie. The first such failure of a
 * request is logged, with the exception's class, code and place only, and the rest of the request's failures are
 * not, so a broken guard writes one line a request and not one a cookie.
 *
 * A cookie written while a decision is being made — by whatever the decision itself runs — is written without a
 * decision of its own, so a decision never waits on itself.
 */
class CookieGuard implements CookieGuardInterface, ResetAfterRequestInterface
{
    /**
     * Whether a decision of this request has failed and been logged
     *
     * @var bool
     */
    private bool $failed = false;

    /**
     * Whether a decision is being made
     *
     * @var bool
     */
    private bool $deciding = false;

    /**
     * @param CurrentStoreInterface $store
     * @param ConsentActivityInterface $activity
     * @param GuardSettingsInterface $guardSettings
     * @param LoggerInterface $logger
     * @param array<string,CookieModeInterface> $modes each guard mode's value to what it decides
     */
    public function __construct(
        private readonly CurrentStoreInterface $store,
        private readonly ConsentActivityInterface $activity,
        private readonly GuardSettingsInterface $guardSettings,
        private readonly LoggerInterface $logger,
        private readonly array $modes = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function allows(string $name): bool
    {
        if ($this->deciding) {
            return true;
        }

        $this->deciding = true;
        try {
            return $this->decide($name);
        } catch (\Throwable $e) {
            $this->stepAside($e);

            return true;
        } finally {
            $this->deciding = false;
        }
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->failed = false;
        $this->deciding = false;
    }

    /**
     * The decision on the current store
     *
     * @param string $name
     * @return bool
     * @throws \Throwable
     */
    private function decide(string $name): bool
    {
        $storeId = $this->store->id();
        if (!$this->activity->isActive($storeId)) {
            return true;
        }

        return $this->mode($this->guardSettings->getMode($storeId))->allows($name, $storeId);
    }

    /**
     * The item kept for the mode
     *
     * @param GuardMode $mode
     * @return CookieModeInterface
     * @throws \LogicException no item is kept for the mode
     */
    private function mode(GuardMode $mode): CookieModeInterface
    {
        $item = $this->modes[$mode->value] ?? null;
        if (!$item instanceof CookieModeInterface) {
            throw new \LogicException('The cookie guard has no rule for the mode "' . $mode->value . '".');
        }

        return $item;
    }

    /**
     * Log the first failed decision of the request
     *
     * @param \Throwable $e
     * @return void
     */
    private function stepAside(\Throwable $e): void
    {
        if ($this->failed) {
            return;
        }
        $this->failed = true;

        $this->logger->error(
            'The cookie guard could not decide a cookie write and let it through; later failures of this request'
            . ' are not logged.',
            ['exception_class' => $e::class, 'code' => $e->getCode(), 'at' => $e->getFile() . ':' . $e->getLine()]
        );
    }
}
