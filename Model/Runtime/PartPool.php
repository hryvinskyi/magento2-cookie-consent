<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;

/**
 * The parts the global di.xml declares, each item `{part, sortOrder}`, checked and ordered when the pool is built
 *
 * A declaration error fails loudly and names the item: a part that is not a RuntimePartInterface, a sort order
 * that is not a whole number, a code outside the part-code grammar, a code two items share, the composition root's
 * own name, or a file id whose base name is not the code. Any of them would otherwise print a runtime whose
 * composition root cannot find the part it was told about.
 */
class PartPool implements PartPoolInterface
{
    /** A lower-case letter, then lower-case letters, digits, `_` and `-`; 64 characters at most */
    private const CODE = '/^[a-z][a-z0-9_-]{0,63}$/D';

    /** A module's view file: `Vendor_Module::` and a path */
    private const FILE_ID = '/^[A-Z][A-Za-z0-9]*_[A-Z][A-Za-z0-9]*::(?:[A-Za-z0-9_.-]+\/)*([A-Za-z0-9_.-]+)\.js$/D';

    /** The composition root is appended by the assembler and is never a part */
    private const COMPOSITION_ROOT = 'main';

    /**
     * @var array<string, RuntimePartInterface>
     */
    private readonly array $byCode;

    /**
     * Check every item and order the parts
     *
     * @param array<array-key,mixed> $parts each item `{part: RuntimePartInterface, sortOrder: int}`
     * @throws \LogicException an item is not a well-formed part declaration
     */
    public function __construct(array $parts = [])
    {
        $declared = [];
        foreach ($parts as $name => $item) {
            $part = $this->part((string) $name, $item);
            $code = $part->getCode();
            if (isset($declared[$code])) {
                throw new \LogicException(
                    'The runtime part "' . $name . '" has the code "' . $code . '", which another part has.'
                );
            }
            $declared[$code] = ['part' => $part, 'sortOrder' => $this->sortOrder((string) $name, $item)];
        }
        uksort($declared, static function (string $left, string $right) use ($declared): int {
            return [$declared[$left]['sortOrder'], $left] <=> [$declared[$right]['sortOrder'], $right];
        });
        $this->byCode = array_map(static fn (array $entry): RuntimePartInterface => $entry['part'], $declared);
    }

    /**
     * @inheritDoc
     */
    public function parts(): array
    {
        return $this->byCode;
    }

    /**
     * The part of an item, its code and file id checked
     *
     * @param string $name
     * @param mixed $item
     * @return RuntimePartInterface
     * @throws \LogicException
     */
    private function part(string $name, mixed $item): RuntimePartInterface
    {
        $part = is_array($item) ? ($item['part'] ?? null) : null;
        if (!$part instanceof RuntimePartInterface) {
            throw new \LogicException(
                'The runtime part "' . $name . '" is not declared as {part, sortOrder} with a ' .
                RuntimePartInterface::class . '.'
            );
        }
        $code = $part->getCode();
        if (preg_match(self::CODE, $code) !== 1 || $code === self::COMPOSITION_ROOT) {
            throw new \LogicException(
                'The runtime part "' . $name . '" has the code "' . $code . '", which is not a part code.'
            );
        }
        if (preg_match(self::FILE_ID, $part->getFileId(), $match) !== 1 || $match[1] !== $code) {
            throw new \LogicException(
                'The runtime part "' . $name . '" points at "' . $part->getFileId() .
                '", which is not a module\'s file named "' . $code . '.js".'
            );
        }

        return $part;
    }

    /**
     * The sort order of an item: a whole number, as di.xml's `number` type passes it
     *
     * @param string $name
     * @param mixed $item
     * @return int
     * @throws \LogicException
     */
    private function sortOrder(string $name, mixed $item): int
    {
        $order = is_array($item) ? ($item['sortOrder'] ?? null) : null;
        if (is_int($order)) {
            return $order;
        }
        if (is_string($order) && preg_match('/^-?\d{1,9}$/D', $order) === 1) {
            return (int) $order;
        }

        throw new \LogicException('The runtime part "' . $name . '" has no whole-number sortOrder.');
    }
}
