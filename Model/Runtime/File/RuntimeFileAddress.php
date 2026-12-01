<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\File;

/**
 * Recognises the runtime file's address by the path the file is deployed under: the module's directory and the file
 * path of RuntimeFileInterface::FILE_ID, or its minified name
 *
 * Whatever precedes the module's directory — host, static path, version segment, area, theme, locale — differs
 * between stores and deployments and is not looked at; the module's directory must be a whole path segment, so a
 * directory that only ends in the module's name is not it. The query string and a fragment are dropped first.
 */
class RuntimeFileAddress implements RuntimeFileAddressInterface
{
    private const MINIFIED_SIGN = '.min';
    private const EXTENSION = '.js';

    /**
     * @inheritDoc
     */
    public function isAddress(string $address): bool
    {
        $path = preg_replace('/[?#].*$/s', '', $address) ?? $address;
        foreach ($this->deployedPaths() as $deployed) {
            if ($path === $deployed || str_ends_with($path, '/' . $deployed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The file's deployed path, plain and minified
     *
     * @return list<string>
     */
    private function deployedPaths(): array
    {
        [$module, $filePath] = explode('::', RuntimeFileInterface::FILE_ID, 2);
        $plain = $module . '/' . $filePath;

        return [
            $plain,
            substr($plain, 0, -strlen(self::EXTENSION)) . self::MINIFIED_SIGN . self::EXTENSION,
        ];
    }
}
