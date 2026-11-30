<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Data;

use Hryvinskyi\CookieConsent\Api\Data\TagManagementInterface;

/**
 * What a module that loads tags itself says about a store view, refused at creation unless it is whole
 *
 * A host is a host name: dot-separated labels of letters, digits and hyphens, each from 1 to 63 characters and
 * neither starting nor ending with a hyphen, at most 253 characters in all. It is lower-cased and kept once, in the
 * order first given; there is at least one. The label is not empty.
 */
class TagManagement implements TagManagementInterface
{
    private const MAX_HOST_LENGTH = 253;
    private const LABEL = '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?';

    /**
     * @var list<string>
     */
    private readonly array $hosts;

    /**
     * @param array<mixed> $hosts
     * @param string $managedBy
     * @param string $note
     * @throws \InvalidArgumentException
     */
    public function __construct(
        array $hosts,
        private readonly string $managedBy,
        private readonly string $note = ''
    ) {
        if ($managedBy === '') {
            throw new \InvalidArgumentException('A tag management has the label a managed row shows.');
        }

        $unique = [];
        foreach ($hosts as $host) {
            if (!is_string($host) || !$this->isHostName(strtolower($host))) {
                throw new \InvalidArgumentException('A tag management host is a host name.');
            }
            $unique[strtolower($host)] = true;
        }
        if ($unique === []) {
            throw new \InvalidArgumentException('A tag management names at least one host.');
        }
        $this->hosts = array_map('strval', array_keys($unique));
    }

    /**
     * @inheritDoc
     */
    public function getHosts(): array
    {
        return $this->hosts;
    }

    /**
     * @inheritDoc
     */
    public function getManagedBy(): string
    {
        return $this->managedBy;
    }

    /**
     * @inheritDoc
     */
    public function getNote(): string
    {
        return $this->note;
    }

    /**
     * Whether a lower-case string is a host name
     *
     * @param string $host
     * @return bool
     */
    private function isHostName(string $host): bool
    {
        return strlen($host) <= self::MAX_HOST_LENGTH
            && preg_match('/^' . self::LABEL . '(?:\.' . self::LABEL . ')*$/D', $host) === 1;
    }
}
