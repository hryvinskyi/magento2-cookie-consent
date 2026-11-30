<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Config\Source;

/**
 * Adds a stored value no option lists to a select's options, so that showing the select never changes it
 *
 * A select posts one of its options. When the stored value is none of them — a deployment file or the command line
 * set it — the page would otherwise post the first option on the next save and silently replace it. The value is
 * compared without surrounding whitespace; the extra option carries it exactly as stored. Nothing stored, or an
 * empty value, adds nothing.
 */
class UnlistedStoredOption
{
    /**
     * The options, followed by one carrying the stored value when none of them holds it
     *
     * @param array<mixed> $options the select's options, each an array with a value and a label
     * @param mixed $stored the value the select shows
     * @param UnlistedOptionLabelInterface $labels how the extra option is worded
     * @return array<mixed>
     */
    public function keep(array $options, mixed $stored, UnlistedOptionLabelInterface $labels): array
    {
        if (!is_scalar($stored)) {
            return $options;
        }
        $raw = (string) $stored;
        $value = trim($raw);
        if ($value === '' || $this->lists($options, $value)) {
            return $options;
        }

        $options[] = ['value' => $raw, 'label' => $labels->unlistedLabel($value)];

        return $options;
    }

    /**
     * Whether one of the options holds the value
     *
     * @param array<mixed> $options
     * @param string $value
     * @return bool
     */
    private function lists(array $options, string $value): bool
    {
        foreach ($options as $option) {
            if (is_array($option)
                && is_scalar($option['value'] ?? null)
                && trim((string) $option['value']) === $value
            ) {
                return true;
            }
        }

        return false;
    }
}
