<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Wizard;

use Hryvinskyi\AdminSetupWizard\Api\WizardContributionInterface;
use Psr\Log\LoggerInterface;

/**
 * The consent wizard's plug-in data, put together from a pool of data sections
 *
 * The data is one object for the plug-in `cookie_consent`: the version of its shape under `v`, then each section under
 * its key, in the order of the pool. A step adds its data by adding a section to the pool, never by editing this
 * class. A section that throws, gives a key that cannot be printed beside the others, or is not a section at all is
 * logged and left out: the wizard still opens, without that section.
 *
 * The wording, plug-ins, imports and styles of the wizard are declared as data in a contribution of their own; this
 * one gives none.
 */
class ConsentWizardData implements WizardContributionInterface
{
    public const PLUGIN_ID = 'cookie_consent';
    public const VERSION = 1;

    private const VERSION_KEY = 'v';
    private const KEY_PATTERN = '/^[a-z][A-Za-z0-9_]{0,31}$/D';

    /**
     * @param LoggerInterface $logger
     * @param array<array-key,mixed> $sections the data sections, keyed by section name
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $sections = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getPhrases(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getPlugins(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getImports(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getStyles(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getExtensionData(): array
    {
        $data = [self::VERSION_KEY => self::VERSION];
        foreach ($this->sections as $name => $section) {
            $read = $this->read((string) $name, $section, $data);
            if ($read !== null) {
                $data[$read[0]] = $read[1];
            }
        }

        return [self::PLUGIN_ID => $data];
    }

    /**
     * One section's key and data, or null when it is left out
     *
     * @param string $name the section's name in the pool
     * @param mixed $section
     * @param array<string,mixed> $data what is put together so far
     * @return array{0: string, 1: array<string, mixed>}|null
     */
    private function read(string $name, mixed $section, array $data): ?array
    {
        if (!$section instanceof DataSectionInterface) {
            $this->logger->error(
                'A consent wizard data section is left out: it is not a data section.',
                ['section' => $name]
            );

            return null;
        }

        try {
            $key = $section->getKey();
            if (preg_match(self::KEY_PATTERN, $key) !== 1 || array_key_exists($key, $data)) {
                $this->logger->error(
                    'A consent wizard data section is left out: its key cannot be printed beside the others.',
                    ['section' => $name, 'key' => $key]
                );

                return null;
            }

            return [$key, $section->getData()];
        } catch (\Throwable $failure) {
            $this->logger->error(
                'A consent wizard data section is left out: it could not be read.',
                ['section' => $name, 'exception' => $failure]
            );

            return null;
        }
    }
}
