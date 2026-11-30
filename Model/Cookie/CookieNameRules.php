<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Cookie;

use Hryvinskyi\CookieConsent\Api\Data\StorageKind;
use Hryvinskyi\CookieConsent\Api\Exception\InvalidPatternException;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;
use Hryvinskyi\CookieConsent\Api\TrackerPatternFactoryInterface;
use Magento\Framework\Session\Config\ConfigInterface as SessionConfigInterface;

/**
 * Decides whether a name may be configured as the consent cookie's, and if not, why
 *
 * The checks run in this order and the first that fails is the answer: the cookie-name grammar, the endings test
 * mode appends, the session cookie, a cookie the platform requires. The session cookie is the one the session
 * configuration of the running area names, and every name of the `sessionNames` list: the settings form runs in the
 * admin, whose session cookie is not the storefront's, so the storefront's is listed — PHP's default unless a
 * project lists its own. A required platform cookie is any cookie entry of the platform's catalogue marked
 * required whose pattern matches the name.
 */
class CookieNameRules
{
    /**
     * @var list<string>
     */
    private readonly array $sessionNames;

    /**
     * @param CookieNameGrammar $grammar
     * @param SessionConfigInterface $session
     * @param KnownTrackerSourceInterface $platform the platform's own cookies and storage keys
     * @param TrackerPatternFactoryInterface $patterns
     * @param array<array-key,mixed> $sessionNames more session cookie names, as texts
     * @throws \LogicException a listed session cookie name is not a text
     */
    public function __construct(
        private readonly CookieNameGrammar $grammar,
        private readonly SessionConfigInterface $session,
        private readonly KnownTrackerSourceInterface $platform,
        private readonly TrackerPatternFactoryInterface $patterns,
        array $sessionNames = []
    ) {
        $names = [];
        foreach ($sessionNames as $key => $name) {
            if (!is_string($name) || $name === '') {
                throw new \LogicException('The session cookie name "' . $key . '" is not a text.');
            }
            $names[] = $name;
        }
        $this->sessionNames = $names;
    }

    /**
     * Why the name cannot be configured; null when it can
     *
     * @param string $name
     * @return CookieNameProblem|null
     */
    public function problemWith(string $name): ?CookieNameProblem
    {
        if (!$this->grammar->isToken($name)) {
            return CookieNameProblem::Malformed;
        }
        if ($this->grammar->hasTestEnding($name)) {
            return CookieNameProblem::TestEnding;
        }
        if ($this->isSessionCookie($name)) {
            return CookieNameProblem::SessionCookie;
        }
        if ($this->isRequiredPlatformCookie($name)) {
            return CookieNameProblem::PlatformCookie;
        }

        return null;
    }

    /**
     * Whether the name is a session cookie's
     *
     * @param string $name
     * @return bool
     */
    private function isSessionCookie(string $name): bool
    {
        return $name === $this->session->getName() || in_array($name, $this->sessionNames, true);
    }

    /**
     * Whether a required cookie entry of the platform's catalogue matches the name
     *
     * @param string $name
     * @return bool
     */
    private function isRequiredPlatformCookie(string $name): bool
    {
        foreach ($this->platform->trackers() as $tracker) {
            if (!$tracker->isRequired() || $tracker->getStorageKind() !== StorageKind::Cookie) {
                continue;
            }
            try {
                if ($this->patterns->create($tracker->getPattern())->matches($name)) {
                    return true;
                }
            } catch (InvalidPatternException) {
                continue;
            }
        }

        return false;
    }
}
