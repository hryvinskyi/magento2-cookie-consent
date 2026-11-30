<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Suggestion;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\ObservationAdvisorInterface;
use Psr\Log\LoggerInterface;

/**
 * The advisor pool: the advisors every module contributes, asked in pool order
 *
 * One advisor's fault is not the pool's: an item that is not an advisor, whose code is outside the category-code
 * grammar or already taken by an earlier advisor, whose attempt limit is negative, or that throws when asked for
 * either, is left out and logged as critical with its name in the pool; the others are still asked. The pool is
 * read once per process: it comes from the container's configuration, which does not change while a process runs.
 */
class AdvisorPool implements AdvisorPoolInterface
{
    /**
     * @var array<string,ObservationAdvisorInterface>|null
     */
    private ?array $checked = null;

    /**
     * @var array<string,int>
     */
    private array $limits = [];

    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param LoggerInterface $logger
     * @param array<array-key,mixed> $advisors the advisor pool, from any module, in its order
     */
    public function __construct(
        private readonly CategoryCodeGrammarInterface $grammar,
        private readonly LoggerInterface $logger,
        private readonly array $advisors = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function advisors(): array
    {
        if ($this->checked !== null) {
            return $this->checked;
        }

        $checked = [];
        $this->limits = [];
        foreach ($this->advisors as $name => $advisor) {
            if (!$advisor instanceof ObservationAdvisorInterface) {
                $this->skip((string) $name, 'it is not an observation advisor');

                continue;
            }
            $code = $this->codeOf((string) $name, $advisor);
            if ($code === null) {
                continue;
            }
            if (isset($checked[$code])) {
                $this->skip((string) $name, 'its code is already taken by an earlier advisor');

                continue;
            }
            $checked[$code] = $advisor;
        }

        return $this->checked = $checked;
    }

    /**
     * @inheritDoc
     */
    public function maxAttempts(): array
    {
        $limits = [];
        foreach (array_keys($this->advisors()) as $code) {
            $limits[$code] = $this->limits[$code] ?? 0;
        }

        return $limits;
    }

    /**
     * The advisor's code when it can be asked; null, and logged, when it cannot
     *
     * @param string $name the item's name in the pool
     * @param ObservationAdvisorInterface $advisor
     * @return string|null
     */
    private function codeOf(string $name, ObservationAdvisorInterface $advisor): ?string
    {
        try {
            $code = $advisor->getCode();
            $limit = $advisor->getMaxAttempts();
        } catch (\Throwable $e) {
            $this->skip($name, 'it failed to say its code or its attempt limit', $e);

            return null;
        }
        if (!$this->grammar->isValid($code) || $limit < 0) {
            $this->skip($name, 'its code is outside the grammar or its attempt limit is negative');

            return null;
        }
        $this->limits[$code] ??= $limit;

        return $code;
    }

    /**
     * Log an advisor that is left out
     *
     * @param string $name
     * @param string $why
     * @param \Throwable|null $exception
     * @return void
     */
    private function skip(string $name, string $why, ?\Throwable $exception = null): void
    {
        $context = ['advisor' => $name];
        if ($exception !== null) {
            $context['exception'] = $exception;
        }
        $this->logger->critical('An observation advisor is left out because ' . $why . ': ' . $name, $context);
    }
}
