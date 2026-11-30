<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Catalog;

use Hryvinskyi\CookieConsent\Api\CategoryCodeGrammarInterface;
use Hryvinskyi\CookieConsent\Api\Data\KnownTrackerInterface;
use Hryvinskyi\CookieConsent\Api\KnownTrackerSourceInterface;
use Psr\Log\LoggerInterface;

/**
 * The catalogue pool: the catalogues of known trackers every module contributes, read in pool order
 *
 * One catalogue's fault is not the list's: a catalogue that throws, whose code is outside the category-code
 * grammar or already taken by an earlier catalogue, or that returns anything but a list of entries is left out as
 * a whole and logged as critical with its code; the others still answer. When two catalogues know the same storage
 * kind and pattern, the earlier one's entry is kept: a pattern is declared once per storage kind.
 */
class KnownTrackerSources implements KnownTrackerSourcesInterface
{
    /**
     * @param CategoryCodeGrammarInterface $grammar
     * @param LoggerInterface $logger
     * @param array<array-key,KnownTrackerSourceInterface> $sources the catalogue pool, from any module, in its order
     */
    public function __construct(
        private readonly CategoryCodeGrammarInterface $grammar,
        private readonly LoggerInterface $logger,
        private readonly array $sources = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function entries(): array
    {
        $entries = [];
        $seen = [];
        $codes = [];
        foreach ($this->sources as $name => $source) {
            foreach ($this->sourceEntries((string) $name, $source, $codes) as $entry) {
                $key = $entry->getStorageKind()->value . ' ' . $entry->getPattern();
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * The entries of one catalogue; none when the catalogue is at fault, which is logged
     *
     * @param string $name the catalogue's name in the pool, for the log when its own code cannot be read
     * @param KnownTrackerSourceInterface $source
     * @param array<string,true> $codes the codes of the catalogues read so far; this catalogue's is added
     * @return list<KnownTrackerInterface>
     */
    private function sourceEntries(string $name, KnownTrackerSourceInterface $source, array &$codes): array
    {
        $code = $name;
        try {
            $code = $source->getCode();
            if (!$this->grammar->isValid($code) || isset($codes[$code])) {
                $this->skip($code, 'its code is outside the grammar or already taken by another catalogue');

                return [];
            }
            $codes[$code] = true;
            $entries = $this->entriesOnly($source->trackers());
        } catch (\Throwable $e) {
            $this->skip($code, 'it failed', $e);

            return [];
        }
        if ($entries === null) {
            $this->skip($code, 'it returned something that is not a list of known trackers');

            return [];
        }

        return $entries;
    }

    /**
     * The value as a list of catalogue entries; null when it is anything else, or holds anything else
     *
     * @param mixed $entries what a catalogue returned
     * @return list<KnownTrackerInterface>|null
     */
    private function entriesOnly(mixed $entries): ?array
    {
        if (!is_array($entries) || !array_is_list($entries)) {
            return null;
        }
        $checked = [];
        foreach ($entries as $entry) {
            if (!$entry instanceof KnownTrackerInterface) {
                return null;
            }
            $checked[] = $entry;
        }

        return $checked;
    }

    /**
     * Log a catalogue that is left out
     *
     * @param string $code
     * @param string $why
     * @param \Throwable|null $exception
     * @return void
     */
    private function skip(string $code, string $why, ?\Throwable $exception = null): void
    {
        $context = ['source' => $code];
        if ($exception !== null) {
            $context['exception'] = $exception;
        }
        $this->logger->critical(
            'A catalogue of known trackers is left out because ' . $why . ': ' . $code,
            $context
        );
    }
}
