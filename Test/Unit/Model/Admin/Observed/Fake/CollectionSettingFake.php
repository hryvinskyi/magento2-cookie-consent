<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Observed\Fake;

use Hryvinskyi\AdminSetupWizard\Api\Data\ScopedValuesInterface;
use Hryvinskyi\AdminSetupWizard\Api\Data\ScopeIdInterface;
use Hryvinskyi\AdminSetupWizard\Api\Data\ScopeType;
use Hryvinskyi\AdminSetupWizard\Api\ScopedValuesReaderInterface;
use Hryvinskyi\AdminSetupWizard\Api\SectionWriterInterface;

/**
 * The setting that switches collection on, across the default scope and the websites: a scope without a value of
 * its own inherits the default scope's, and the default scope without one keeps collection off. A save of the
 * observations group stores the scope's own value, as the platform's save does.
 */
class CollectionSettingFake implements ScopedValuesReaderInterface, SectionWriterInterface
{
    /** @var list<array{scope: string, section: string, groups: array<string, mixed>}> */
    public array $writes = [];

    /**
     * @param array<string, string> $websites website scope id → its name
     * @param array<string, string> $own scope id → its own value
     */
    public function __construct(
        public array $websites = ['website:1' => 'Main Website', 'website:2' => 'Wholesale'],
        public array $own = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(array $paths, ScopeType $reach): ScopedValuesInterface
    {
        return new class ($this) implements ScopedValuesInterface {
            public function __construct(private readonly CollectionSettingFake $fake)
            {
            }

            public function getScopes(): array
            {
                $scopes = [['id' => 'default', 'type' => 'default', 'name' => 'Default Config', 'code' => '',
                    'parent' => null]];
                foreach ($this->fake->websites as $id => $name) {
                    $scopes[] = ['id' => $id, 'type' => 'website', 'name' => $name, 'code' => $id,
                        'parent' => 'default'];
                }

                return $scopes;
            }

            public function getType(string $scopeId): ScopeType
            {
                return $scopeId === 'default' ? ScopeType::Default : ScopeType::Website;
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
                return $this->fake->own[$scopeId] ?? $this->fake->own['default'] ?? '0';
            }

            public function getBuiltIn(string $path): string
            {
                return '0';
            }

            public function getLocks(array $reaches): array
            {
                return [];
            }
        };
    }

    /**
     * @inheritDoc
     */
    public function write(ScopeIdInterface $scope, string $section, array $groups): void
    {
        $this->writes[] = ['scope' => $scope->toString(), 'section' => $section, 'groups' => $groups];
        $value = $groups;
        foreach (['observations', 'fields', 'enabled', 'value'] as $key) {
            $value = is_array($value) ? ($value[$key] ?? null) : null;
        }
        if (is_string($value)) {
            $this->own[$scope->toString()] = $value;
        }
    }
}
