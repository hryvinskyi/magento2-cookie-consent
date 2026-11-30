<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard\Fake;

use Hryvinskyi\AdminSetupWizard\Api\Data\SettingDescriptorInterface;
use Hryvinskyi\AdminSetupWizard\Api\Exception\UnknownSettingException;
use Hryvinskyi\AdminSetupWizard\Api\SettingDescriptorsInterface;
use Hryvinskyi\AdminSetupWizard\Model\Setting\SettingDescriptor;

/**
 * The settings of one wizard, each a yes/no setting on the path given
 */
class SettingDescriptorsFake implements SettingDescriptorsInterface
{
    /**
     * @param string $wizardId
     * @param array<string, string> $paths each setting key to its config path
     */
    public function __construct(private readonly string $wizardId, private readonly array $paths)
    {
    }

    public function forWizard(string $wizardId): array
    {
        if ($wizardId !== $this->wizardId) {
            return [];
        }
        $descriptors = [];
        foreach (array_keys($this->paths) as $key) {
            $descriptors[] = $this->get($wizardId, $key);
        }

        return $descriptors;
    }

    public function get(string $wizardId, string $key): SettingDescriptorInterface
    {
        $path = $wizardId === $this->wizardId ? ($this->paths[$key] ?? null) : null;
        if ($path === null) {
            throw new UnknownSettingException($wizardId, $key);
        }

        return new SettingDescriptor($key, $path, 'flag', 'blocking');
    }
}
