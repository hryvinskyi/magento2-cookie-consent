<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\ViewModel\Head;

use Hryvinskyi\CookieConsent\Api\Head\HeadSortOrderInterface;
use Hryvinskyi\CookieConsent\Model\Request\CurrentStoreInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\Delivery\RuntimeElementInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\SettingsDocumentInterface;
use Hryvinskyi\HeadTagManager\Api\HeadTagManagerInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Psr\Log\LoggerInterface;

/**
 * Registers the consent runtime's two head elements with the head tag manager: the settings document, then the
 * runtime script
 *
 * Both carry `data-consent-category="necessary"`, which a gate that rewrites scripts leaves alone. The runtime
 * element also carries the attributes of the `criticalScriptAttributes` argument, which is where a project
 * spells whatever its script optimisers read as "run early, untouched"; this module spells none. The delivery
 * setting decides between the store's script printed inline and the address of the static runtime file.
 *
 * Both elements depend on the store and on whether the request is a test request, a flag the page cache varies on;
 * nothing about the visitor. When the store's runtime is unavailable, neither element is registered; the runtime
 * element's own answer has logged why. When the settings or the runtime element cannot be built, or the head tag
 * manager cannot build either element, neither element is registered and one critical line is logged: a settings
 * document without its runtime, or the reverse, does nothing but cost bytes, and the page itself still renders.
 */
class RuntimeRegistrar implements ArgumentInterface
{
    public const SETTINGS_ELEMENT_ID = 'hryvinskyi-cookie-consent-config';
    public const SETTINGS_KEY = 'hryvinskyi_cookie_consent_settings';
    public const RUNTIME_KEY = 'hryvinskyi_cookie_consent_runtime';

    /** The marker a gate that rewrites scripts leaves alone */
    public const OPT_OUT_ATTRIBUTE = 'data-consent-category';
    public const OPT_OUT_VALUE = 'necessary';

    private const SCRIPT = 'script';
    private const SETTINGS_TYPE = 'application/json';

    /**
     * @var array<string, string>
     */
    private readonly array $criticalScriptAttributes;

    /**
     * @param CurrentStoreInterface $currentStore
     * @param RuntimeElementInterface $runtimeElement
     * @param SettingsDocumentInterface $settings
     * @param HeadTagManagerInterface $headTagManager
     * @param LoggerInterface $logger
     * @param array<array-key,mixed> $criticalScriptAttributes attribute name to text value
     * @throws \LogicException an argument is not what di.xml must declare
     */
    public function __construct(
        private readonly CurrentStoreInterface $currentStore,
        private readonly RuntimeElementInterface $runtimeElement,
        private readonly SettingsDocumentInterface $settings,
        private readonly HeadTagManagerInterface $headTagManager,
        private readonly LoggerInterface $logger,
        array $criticalScriptAttributes = []
    ) {
        $attributes = [];
        foreach ($criticalScriptAttributes as $name => $value) {
            if (!is_string($name) || preg_match('/^[a-z][a-z0-9_.:-]*$/D', $name) !== 1 || !is_string($value)) {
                throw new \LogicException(
                    'The critical script attribute "' . $name . '" is not an attribute name with a text value.'
                );
            }
            $attributes[$name] = $value;
        }
        $this->criticalScriptAttributes = $attributes;
    }

    /**
     * Register both elements for the current store
     *
     * @return void
     */
    public function register(): void
    {
        $storeId = $this->currentStore->id();
        try {
            $runtime = $this->runtimeElement->forStore($storeId);
            if ($runtime === null) {
                return;
            }
            $settings = $this->settings->forStore($storeId);
        } catch (\Exception $e) {
            $this->logger->critical(
                'The consent runtime is not printed: its element or its settings cannot be built.',
                ['store' => $storeId, 'exception' => $e]
            );

            return;
        }

        try {
            $this->headTagManager->createElement(self::SCRIPT, [
                'attributes' => [
                    'type' => self::SETTINGS_TYPE,
                    'id' => self::SETTINGS_ELEMENT_ID,
                    self::OPT_OUT_ATTRIBUTE => self::OPT_OUT_VALUE,
                ],
                'content' => $settings,
                'sort_order' => HeadSortOrderInterface::SETTINGS,
            ], self::SETTINGS_KEY);
            $this->headTagManager->createElement(self::SCRIPT, [
                'attributes' => array_merge(
                    $this->criticalScriptAttributes,
                    $runtime['attributes'],
                    [self::OPT_OUT_ATTRIBUTE => self::OPT_OUT_VALUE]
                ),
                'content' => $runtime['content'],
                'sort_order' => HeadSortOrderInterface::RUNTIME,
            ], self::RUNTIME_KEY);
        } catch (\Exception $e) {
            $this->headTagManager->removeElement(self::SETTINGS_KEY);
            $this->headTagManager->removeElement(self::RUNTIME_KEY);
            $this->logger->critical(
                'The consent runtime is not printed: the head tag manager cannot build its elements.',
                ['store' => $storeId, 'exception' => $e]
            );
        }
    }
}
