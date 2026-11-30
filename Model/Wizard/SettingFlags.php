<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard;

use Hryvinskyi\AdminSetupWizard\Api\Exception\InvalidDeclarationException;
use Hryvinskyi\AdminSetupWizard\Api\Exception\UnknownSettingException;
use Hryvinskyi\AdminSetupWizard\Api\SettingDescriptorsInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Reads yes/no settings of the consent wizard at the default scope, where the wizard's Blocking step edits them
 *
 * The value is the one the configuration resolves: a stored value, or the shipped default.
 */
class SettingFlags
{
    /**
     * @param SettingDescriptorsInterface $descriptors
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly SettingDescriptorsInterface $descriptors,
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Whether every one of the settings is on at the default scope; true for none
     *
     * @param list<string> $keys setting keys of the consent wizard
     * @return bool
     * @throws UnknownSettingException a key is no setting of the wizard
     * @throws InvalidDeclarationException the wizard's settings cannot be used
     */
    public function allOn(array $keys): bool
    {
        foreach ($keys as $key) {
            $path = $this->descriptors->get(ContributedRuleSwitches::WIZARD_ID, $key)->getPath();
            if (!$this->scopeConfig->isSetFlag($path, ScopeConfigInterface::SCOPE_TYPE_DEFAULT)) {
                return false;
            }
        }

        return true;
    }
}
