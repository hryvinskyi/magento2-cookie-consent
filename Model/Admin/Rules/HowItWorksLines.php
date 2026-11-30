<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;

/**
 * The sentences the contributing sources add to the Blocking rules page's *How it works* panel
 *
 * First each source's own sentence, in the order of the rows, then the note of each module that manages the tags of
 * a row, in the same order. A sentence is listed once however many rows carry it, and an empty one is left out.
 */
class HowItWorksLines
{
    /**
     * The sentences
     *
     * @param list<ContributedRuleRowInterface> $rows
     * @return list<string>
     */
    public function of(array $rows): array
    {
        $lines = [];
        foreach ([
            static fn (ContributedRuleRowInterface $row): string => $row->getHowItWorks(),
            static fn (ContributedRuleRowInterface $row): string => $row->getManagedNote(),
        ] as $sentenceOf) {
            foreach ($rows as $row) {
                $sentence = trim($sentenceOf($row));
                if ($sentence !== '' && !in_array($sentence, $lines, true)) {
                    $lines[] = $sentence;
                }
            }
        }

        return $lines;
    }
}
