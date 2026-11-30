<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Attention;

use Hryvinskyi\CookieConsent\Api\Data\AttentionItemInterface;
use Hryvinskyi\CookieConsent\Api\Data\AttentionSeverity;

/**
 * A thing that needs fixing, refused unless it is worded and its action is an admin route path, never an address
 */
class AttentionItem implements AttentionItemInterface
{
    private const CODE = '/\A[a-z][a-z0-9_]{0,63}\z/';

    /** Route id, controller and action: letters, digits and underscores, three parts */
    private const ROUTE = '/\A[A-Za-z0-9_]+\/[A-Za-z0-9_]+\/[A-Za-z0-9_]+\z/';

    /**
     * @var array<string, string>
     */
    private readonly array $actionParams;

    /**
     * @param string $code
     * @param AttentionSeverity $severity
     * @param string $title
     * @param string $detail
     * @param string $actionLabel
     * @param string $actionRoute
     * @param array<mixed> $actionParams each name a non-empty string, each value a string
     * @param int $sortOrder
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly string $code,
        private readonly AttentionSeverity $severity,
        private readonly string $title,
        private readonly string $detail,
        private readonly string $actionLabel,
        private readonly string $actionRoute,
        array $actionParams,
        private readonly int $sortOrder
    ) {
        if (preg_match(self::CODE, $code) !== 1) {
            throw new \InvalidArgumentException(
                'An attention item code is a lower-case letter, then up to 63 of a-z, 0-9 and _.'
            );
        }
        if (trim($title) === '' || trim($actionLabel) === '') {
            throw new \InvalidArgumentException('An attention item has a title and an action label.');
        }
        if (preg_match(self::ROUTE, $actionRoute) !== 1) {
            throw new \InvalidArgumentException(
                'An attention item\'s action is an admin route path, route/controller/action, never an address.'
            );
        }
        $params = [];
        foreach ($actionParams as $name => $value) {
            if (!is_string($name) || $name === '' || !is_string($value)) {
                throw new \InvalidArgumentException('An attention item\'s action parameters are named strings.');
            }
            $params[$name] = $value;
        }
        $this->actionParams = $params;
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getSeverity(): AttentionSeverity
    {
        return $this->severity;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function getDetail(): string
    {
        return $this->detail;
    }

    /**
     * @inheritDoc
     */
    public function getActionLabel(): string
    {
        return $this->actionLabel;
    }

    /**
     * @inheritDoc
     */
    public function getActionRoute(): string
    {
        return $this->actionRoute;
    }

    /**
     * @inheritDoc
     */
    public function getActionParams(): array
    {
        return $this->actionParams;
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
