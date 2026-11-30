<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Overview;

/**
 * The arithmetic of the choice figures: the split's total, "No choice", and every share as a whole percent
 *
 * Each share is computed once, from the counts, and rounded once. The four shares of the split are rounded together
 * by the largest remainder, so they add up to exactly 100 whenever there is a total; any other share is rounded
 * half up on its own. Nothing is divided by zero: an empty whole gives a share of 0. A part larger than its whole is
 * refused: the counts it would come from contradict each other, and no rounding hides that.
 *
 * With asked visits, the total is the asked visits, and "No choice" what is left of them once the three choices are
 * taken away; should the choices outnumber the asked visits — both are estimates of their own — the total is the
 * choices and "No choice" is 0. Without asked visits, the total is the three choices and "No choice" is 0. The
 * privacy-signal share is the signal decisions out of the total and those decisions together.
 *
 * @phpstan-type Split array{
 *     total: int,
 *     no_choice: int,
 *     accept_all_share: int,
 *     custom_share: int,
 *     reject_all_share: int,
 *     no_choice_share: int,
 *     signal_share: int
 * }
 */
class ChoiceShares
{
    /** A whole, in percent */
    public const WHOLE = 100;

    /**
     * The split of the three choices and, when visits were counted, the asked visits
     *
     * @param int $acceptAll
     * @param int $custom
     * @param int $rejectAll
     * @param int|null $asked the asked visits; null when the split is counted against the decisions
     * @param int $signal the privacy-signal decisions
     * @return Split
     * @throws \InvalidArgumentException for a negative count
     */
    public function split(int $acceptAll, int $custom, int $rejectAll, ?int $asked, int $signal): array
    {
        $this->checkCounts([$acceptAll, $custom, $rejectAll, $asked ?? 0, $signal]);
        $chosen = $acceptAll + $custom + $rejectAll;
        $total = max($asked ?? 0, $chosen);
        $noChoice = $total - $chosen;
        $shares = $this->together([$acceptAll, $custom, $rejectAll, $noChoice], $total);

        return [
            'total' => $total,
            'no_choice' => $noChoice,
            'accept_all_share' => $shares[0],
            'custom_share' => $shares[1],
            'reject_all_share' => $shares[2],
            'no_choice_share' => $shares[3],
            'signal_share' => $total === 0 ? 0 : $this->share($signal, $total + $signal),
        ];
    }

    /**
     * A part of a whole as a whole percent, rounded half up; 0 for an empty whole
     *
     * @param int $part
     * @param int $whole
     * @return int
     * @throws \InvalidArgumentException for a negative count, or a part larger than its whole
     */
    public function share(int $part, int $whole): int
    {
        $this->checkCounts([$part, $whole]);
        if ($part > $whole) {
            throw new \InvalidArgumentException(
                sprintf('A part of %d cannot be a share of a whole of %d.', $part, $whole)
            );
        }
        if ($whole === 0) {
            return 0;
        }

        return intdiv(2 * self::WHOLE * $part + $whole, 2 * $whole);
    }

    /**
     * Parts that add up to the whole, as whole percents that add up to 100
     *
     * Each part is floored, and the points left over go to the largest remainders, the earlier part first among
     * equal ones.
     *
     * @param list<int> $parts adding up to the whole
     * @param int $whole
     * @return list<int>
     */
    private function together(array $parts, int $whole): array
    {
        if ($whole === 0) {
            return array_fill(0, count($parts), 0);
        }
        $shares = [];
        $remainders = [];
        foreach ($parts as $index => $part) {
            $shares[$index] = intdiv(self::WHOLE * $part, $whole);
            $remainders[$index] = (self::WHOLE * $part) % $whole;
        }
        $order = array_keys($remainders);
        usort(
            $order,
            static fn (int $a, int $b): int => [$remainders[$b], $a] <=> [$remainders[$a], $b]
        );
        $left = self::WHOLE - array_sum($shares);
        foreach (array_slice($order, 0, max(0, $left)) as $index) {
            $shares[$index]++;
        }

        return array_values($shares);
    }

    /**
     * Refuse a negative count
     *
     * @param list<int> $counts
     * @return void
     * @throws \InvalidArgumentException
     */
    private function checkCounts(array $counts): void
    {
        foreach ($counts as $count) {
            if ($count < 0) {
                throw new \InvalidArgumentException('A count of choices cannot be negative.');
            }
        }
    }
}
