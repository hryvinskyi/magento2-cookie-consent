<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront\Fixture;

use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileInterface;
use Magento\Framework\App\View\Deployment\Version;
use Magento\Framework\View\Asset\Repository;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Assert;

/**
 * Where a storefront page's runtime element should point and where it does
 *
 * The expected address is the platform's own asset repository's address of the runtime file for the storefront's
 * current design, followed by the static content version as `?v=`; it is worked out here without the module's
 * address builder. The runtime elements of a page are its script elements that load an address and carry the
 * necessary category, the marker every element the module prints carries.
 */
class RuntimeFileElement
{
    /** Where the deployed runtime file's address ends, written out rather than derived from the file id */
    public const DEPLOYED_PATH = '/Hryvinskyi_CookieConsent/js/runtime.js';

    private const SCRIPT = '#<script\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>#i';
    private const SOURCE = '#\bsrc="([^"]*)"#';
    private const NECESSARY = 'data-consent-category="necessary"';

    /**
     * The address of the runtime file's asset for the storefront's current design, without a query
     *
     * @return string
     */
    public static function assetAddress(): string
    {
        $repository = Bootstrap::getObjectManager()->get(Repository::class);
        Assert::assertInstanceOf(Repository::class, $repository);

        return $repository->createAsset(RuntimeFileInterface::FILE_ID, ['area' => 'frontend'])->getUrl();
    }

    /**
     * The static content version the deployment reports
     *
     * @return string
     */
    public static function staticVersion(): string
    {
        $version = Bootstrap::getObjectManager()->get(Version::class);
        Assert::assertInstanceOf(Version::class, $version);

        return (string) $version->getValue();
    }

    /**
     * The addresses the page's runtime elements load, in page order, entities decoded
     *
     * @param string $html
     * @return list<string>
     */
    public static function sources(string $html): array
    {
        preg_match_all(self::SCRIPT, $html, $tags, PREG_SET_ORDER);
        $sources = [];
        foreach ($tags as $tag) {
            if (str_contains($tag[1], self::NECESSARY) && preg_match(self::SOURCE, $tag[1], $source) === 1) {
                $sources[] = html_entity_decode($source[1], ENT_QUOTES | ENT_HTML5);
            }
        }

        return $sources;
    }

    /**
     * Where the page's first runtime element that loads an address starts; null when it has none
     *
     * @param string $html
     * @return int|null
     */
    public static function position(string $html): ?int
    {
        preg_match_all(self::SCRIPT, $html, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($tags as $tag) {
            if (str_contains($tag[1][0], self::NECESSARY) && preg_match(self::SOURCE, $tag[1][0]) === 1) {
                return $tag[0][1];
            }
        }

        return null;
    }
}
