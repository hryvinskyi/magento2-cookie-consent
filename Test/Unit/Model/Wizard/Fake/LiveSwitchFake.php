<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\AdminSetupWizard\Api\ConfigFieldPathInterface;
use Hryvinskyi\AdminSetupWizard\Api\Data\ScopedValuesInterface;
use Hryvinskyi\AdminSetupWizard\Api\Data\ScopeIdInterface;
use Hryvinskyi\AdminSetupWizard\Api\Data\ScopeType;
use Hryvinskyi\AdminSetupWizard\Api\ScopedValuesReaderInterface;
use Hryvinskyi\AdminSetupWizard\Api\SectionWriterInterface;
use Hryvinskyi\AdminSetupWizard\Api\SettingAccessInterface;
use Hryvinskyi\CookieConsent\Api\SetupProgressInterface;

/**
 * The banner's switch of a shop, two websites and three store views unless a test says otherwise, stored in memory:
 * the values each scope holds of its own, read with the configuration's inheritance (store view, then website, then
 * default), what the deployment configuration fixes, the user's access and setup's progress; every section write is
 * recorded and applied
 */
class LiveSwitchFake implements
    ScopedValuesReaderInterface,
    SectionWriterInterface,
    SetupProgressInterface,
    SettingAccessInterface,
    ConfigFieldPathInterface
{
    /**
     * Whether the user may open the section the switch sits in
     *
     * @var bool
     */
    public bool $allowed = true;

    /** @var array<string, string> website scope id → its name */
    public array $websites = ['website:1' => 'Main Website', 'website:2' => 'Wholesale'];

    /**
     * Store view scope id → its name and its website's scope id; a store view whose website is not in `websites` is
     * not in the shop
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public array $stores = [
        'store:1' => ['English', 'website:1'],
        'store:2' => ['Deutsch', 'website:1'],
        'store:3' => ['Trade', 'website:2'],
    ];

    /** @var array<string, string> scope id → its own raw value */
    public array $own = [];

    /** @var array<string, string> scope id → why the switch is fixed there */
    public array $locks = [];

    /** @var list<array{scope: string, section: string, groups: array<string, mixed>}> */
    public array $writes = [];

    /**
     * Whether setup was finished
     *
     * @var bool
     */
    public bool $finished = false;

    /**
     * How often setup was marked finished
     *
     * @var int
     */
    public int $finishedCalls = 0;

    /**
     * A field refusal the next write throws, if any
     *
     * @var \Throwable|null
     */
    public ?\Throwable $refusal = null;

    /**
     * @inheritDoc
     */
    public function read(array $paths, ScopeType $reach): ScopedValuesInterface
    {
        return new class ($this) implements ScopedValuesInterface {
            /**
             * @param LiveSwitchFake $fake
             */
            public function __construct(private readonly LiveSwitchFake $fake)
            {
            }

            public function getScopes(): array
            {
                $scopes = [['id' => 'default', 'type' => 'default', 'name' => 'Default Config', 'code' => '',
                    'parent' => null]];
                foreach ($this->fake->websites as $id => $name) {
                    $scopes[] = ['id' => $id, 'type' => 'website', 'name' => $name, 'code' => $id,
                        'parent' => 'default'];
                    foreach ($this->fake->stores as $storeId => [$storeName, $websiteId]) {
                        if ($websiteId === $id) {
                            $scopes[] = ['id' => $storeId, 'type' => 'store', 'name' => $storeName,
                                'code' => $storeId, 'parent' => $id];
                        }
                    }
                }

                return $scopes;
            }

            public function getType(string $scopeId): ?ScopeType
            {
                return null;
            }

            public function reaches(string $scopeId, ScopeType $reach): bool
            {
                return true;
            }

            public function getOwn(string $path, ScopeType $reach): array
            {
                return $this->fake->own;
            }

            public function getEffective(string $path, ScopeType $reach, string $scopeId): string
            {
                $websiteId = $this->fake->stores[$scopeId][1] ?? $scopeId;

                return $this->fake->own[$scopeId] ?? $this->fake->own[$websiteId] ?? $this->fake->own['default']
                    ?? '0';
            }

            public function getBuiltIn(string $path): string
            {
                return '0';
            }

            public function getLocks(array $reaches): array
            {
                return $this->fake->locks;
            }
        };
    }

    /**
     * @inheritDoc
     */
    public function write(ScopeIdInterface $scope, string $section, array $groups): void
    {
        if ($this->refusal !== null) {
            throw $this->refusal;
        }
        $this->writes[] = ['scope' => $scope->toString(), 'section' => $section, 'groups' => $groups];
        $value = $groups;
        foreach (['general', 'fields', 'enabled', 'value'] as $key) {
            $value = is_array($value) ? ($value[$key] ?? null) : null;
        }
        if (is_string($value)) {
            $this->own[$scope->toString()] = $value;
        }
    }

    /**
     * @inheritDoc
     */
    public function isAllowed(string $configPath): bool
    {
        return $this->allowed;
    }

    /**
     * @inheritDoc
     */
    public function locate(string $configPath): string
    {
        return $configPath;
    }

    /**
     * @inheritDoc
     */
    public function markSetupFinished(): void
    {
        $this->finishedCalls++;
        $this->finished = true;
    }

    /**
     * @inheritDoc
     */
    public function getSetupFinishedAt(): ?int
    {
        return $this->finished ? 1763197200 : null;
    }

    /**
     * @inheritDoc
     */
    public function isSetUp(): bool
    {
        return $this->finished;
    }
}
