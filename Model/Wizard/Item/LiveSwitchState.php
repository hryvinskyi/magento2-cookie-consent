<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard\Item;

use Hryvinskyi\AdminSetupWizard\Api\Data\ScopeType;
use Hryvinskyi\AdminSetupWizard\Api\ScopedValuesReaderInterface;
use Hryvinskyi\AdminSetupWizard\Api\ScopeTreeInterface;
use Hryvinskyi\CookieConsent\Api\SetupProgressInterface;
use Hryvinskyi\CookieConsent\Model\Config\ConsentSettings;

/**
 * The banner's switch as the setup wizard reads it: what the default scope reads, whether setup was finished, every
 * website and store view with the value it reads and whether that value is its own, and why a scope's switch cannot
 * be changed
 *
 * The switch is held at the default scope, per website and per store view. A scope that holds a value of its own
 * keeps it whatever the scopes above it say; one that holds none reads its website's, else the default scope's. A
 * value the deployment configuration fixes counts as the scope's own, as the configuration page shows it.
 *
 * @phpstan-type ScopeSwitch array{id: string, name: string, own: bool, value: bool}
 * @phpstan-type LiveSwitch array{stored: bool, setupFinished: bool, scopes: list<ScopeSwitch>}
 */
class LiveSwitchState
{
    /** Where the switch is stored */
    public const PATH = ConsentSettings::XML_PATH_ENABLED;

    /**
     * @param ScopedValuesReaderInterface $scopedValues
     * @param SetupProgressInterface $setupProgress
     */
    public function __construct(
        private readonly ScopedValuesReaderInterface $scopedValues,
        private readonly SetupProgressInterface $setupProgress
    ) {
    }

    /**
     * The switch as it is stored now
     *
     * @return LiveSwitch
     */
    public function read(): array
    {
        $values = $this->scopedValues->read([self::PATH], ScopeType::Store);
        $own = $values->getOwn(self::PATH, ScopeType::Store);
        $scopes = [];
        foreach ($values->getScopes() as $scope) {
            if ($scope['id'] === ScopeTreeInterface::DEFAULT_SCOPE) {
                continue;
            }
            $scopes[] = [
                'id' => $scope['id'],
                'name' => $scope['name'],
                'own' => array_key_exists($scope['id'], $own),
                'value' => $this->isOn($values->getEffective(self::PATH, ScopeType::Store, $scope['id'])),
            ];
        }

        return [
            'stored' => $this->isOn(
                $values->getEffective(self::PATH, ScopeType::Store, ScopeTreeInterface::DEFAULT_SCOPE)
            ),
            'setupFinished' => $this->setupProgress->isSetUp(),
            'scopes' => $scopes,
        ];
    }

    /**
     * Whether the switch reads on at a scope of the tree; null for a scope outside it
     *
     * @param LiveSwitch $switch the switch as read
     * @param string $scopeId the default scope, a website or a store view
     * @return bool|null
     */
    public function storedAt(array $switch, string $scopeId): ?bool
    {
        if ($scopeId === ScopeTreeInterface::DEFAULT_SCOPE) {
            return $switch['stored'];
        }
        foreach ($switch['scopes'] as $scope) {
            if ($scope['id'] === $scopeId) {
                return $scope['value'];
            }
        }

        return null;
    }

    /**
     * Why a scope's switch cannot be changed, in the admin user's language; null when it can
     *
     * @param string $scopeId the default scope, a website or a store view
     * @return string|null
     */
    public function lockAt(string $scopeId): ?string
    {
        $locks = $this->scopedValues->read([self::PATH], ScopeType::Store)
            ->getLocks([self::PATH => ScopeType::Store]);

        return $locks[$scopeId] ?? null;
    }

    /**
     * Whether a stored value of the switch says on
     *
     * @param string|null $value
     * @return bool
     */
    private function isOn(?string $value): bool
    {
        return $value !== null && trim($value) === '1';
    }
}
