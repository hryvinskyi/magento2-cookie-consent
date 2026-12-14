<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\BannerSettingsInterface;
use Hryvinskyi\CookieConsent\Api\ConsentActivityInterface;
use Hryvinskyi\CookieConsent\Api\ConsentSettingsInterface;
use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Api\StorefrontPolicyInterface;
use Hryvinskyi\CookieConsent\Model\Banner\BannerOptionsInterface;
use Hryvinskyi\CookieConsent\Model\Config\DeveloperSettingsInterface;
use Hryvinskyi\CookieConsent\Model\Cookie\CookieAttributesInterface;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * Builds the settings document from the store's policy, its settings, the consent cookie's attributes, the
 * runtime's addresses, the banner's options and the slices of the active parts
 *
 * `log` is the installation's console log setting; `test` says whether this request is a test request, a flag the
 * page cache varies on, so a test page view never shares its document with an ordinary one. `ui.trigger` is how
 * the store's visitors reopen their choice. The keys are those the browser's parser reads, in its order.
 * `ui.options` holds the banner's options, and is an empty object when there are none; so is `parts` when no
 * active part has a slice: an empty PHP array would be printed as a list, which the parser refuses.
 *
 * `active` lists the codes of the store's active parts in pool order: the parts the page starts, whatever else the
 * script holds. A part whose slice is empty is in `active` and left out of `parts`, so the list cannot be derived
 * from the slices. Both come from one answer of the active parts, so every key of `parts` is in `active`. The
 * serializer passed in is the tag-safe JSON one, so the document cannot end the element it is printed into.
 *
 * A test request's document also carries what the test addition adds, after the keys of each section it adds to:
 * `endpoints`, `ui.modules` and `ui`. The addition is never asked while the document is built for an ordinary
 * request, so an ordinary visitor's document is the same with an addition configured as without one.
 */
class SettingsDocument implements SettingsDocumentInterface
{
    public const VERSION = 2;

    /**
     * @param StorefrontPolicyInterface $policies
     * @param ConsentSettingsInterface $settings
     * @param CookieAttributesInterface $cookies
     * @param RuntimeAddressesInterface $addresses
     * @param ActivePartsInterface $activeParts
     * @param BannerOptionsInterface $bannerOptions
     * @param BannerSettingsInterface $bannerSettings
     * @param DeveloperSettingsInterface $developerSettings
     * @param ConsentActivityInterface $activity
     * @param SerializerInterface $serializer
     * @param TestDocumentAdditionInterface|null $testAddition what a test request's document adds
     */
    public function __construct(
        private readonly StorefrontPolicyInterface $policies,
        private readonly ConsentSettingsInterface $settings,
        private readonly CookieAttributesInterface $cookies,
        private readonly RuntimeAddressesInterface $addresses,
        private readonly ActivePartsInterface $activeParts,
        private readonly BannerOptionsInterface $bannerOptions,
        private readonly BannerSettingsInterface $bannerSettings,
        private readonly DeveloperSettingsInterface $developerSettings,
        private readonly ConsentActivityInterface $activity,
        private readonly SerializerInterface $serializer,
        private readonly ?TestDocumentAdditionInterface $testAddition = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): string
    {
        $policy = $this->policies->forStore($storeId);
        $categories = [];
        foreach ($policy->getCategories() as $category) {
            $categories[] = ['code' => $category->getCode(), 'essential' => $category->isEssential()];
        }
        $cookie = $this->cookies->forStore($storeId);
        $ui = $this->addresses->ui();
        $test = $this->activity->isTestRequest();
        $addition = $test ? $this->testAddition : null;
        $active = $this->activeParts->forStore($storeId);
        $document = $this->serializer->serialize([
            'v' => self::VERSION,
            'model' => $policy->getModel()->value,
            'revision' => $policy->getRevision(),
            'lifetime' => $policy->getLifetime(),
            'policyHash' => $policy->getHash(),
            'privacySignal' => $this->settings->appliesPrivacySignal($storeId),
            'reloadOnWithdraw' => $this->settings->reloadsOnWithdraw($storeId),
            'log' => $this->developerSettings->logsToConsole(),
            'test' => $test,
            'categories' => $categories,
            'grantedBeforeDecision' => $policy->getGrantedBeforeDecision(),
            'cookie' => [
                'name' => $cookie->getName(),
                'path' => $cookie->getPath(),
                'domain' => $cookie->getDomain(),
                'secure' => $cookie->isSecure(),
                'sameSite' => $cookie->getSameSite(),
            ],
            'endpoints' => [...$this->addresses->endpoints($storeId), ...($addition?->endpoints($storeId) ?? [])],
            'ui' => [
                'modules' => [...$ui['modules'], ...($addition?->modules() ?? [])],
                'styles' => $ui['styles'],
                'trigger' => $this->bannerSettings->getTrigger($storeId)->value,
                'options' => $this->objectWhenEmpty($this->bannerOptions->forStore($storeId)),
                ...($addition?->ui($storeId) ?? []),
            ],
            'active' => array_keys($active),
            'parts' => $this->slices($active),
        ]);
        if (!is_string($document)) {
            throw new \InvalidArgumentException('The runtime settings of store ' . $storeId . ' cannot be serialised.');
        }

        return $document;
    }

    /**
     * Each active part's non-empty slice by code; an empty object when there is none
     *
     * @param array<string,array{part:RuntimePartInterface,slice:array<array-key,mixed>}> $active the active parts
     * @return array<string, array<array-key, mixed>>|object
     */
    private function slices(array $active): array|object
    {
        $slices = [];
        foreach ($active as $code => $entry) {
            if ($entry['slice'] !== []) {
                $slices[$code] = $entry['slice'];
            }
        }

        return $this->objectWhenEmpty($slices);
    }

    /**
     * The map as it is; an empty object when it is empty, which an empty PHP array would not print as
     *
     * @template T of array<string, mixed>
     * @param T $map
     * @return T|object
     */
    private function objectWhenEmpty(array $map): array|object
    {
        return $map === [] ? (object) [] : $map;
    }
}
