<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Gate;

use Hryvinskyi\CookieConsent\Model\Gate\SkipPathMatcher;
use Hryvinskyi\CookieConsent\Test\Unit\Vector\Vectors;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The cases of the shared skip-path vector, which the storefront runtime's guard runs as well: the store's lines
 * are joined to its base path into the paths the browser is sent, and a page is a never-block page exactly when the
 * case says so
 */
class SkipPathMatcherTest extends TestCase
{
    /**
     * @param list<string> $lines
     * @param list<string> $paths
     */
    #[DataProvider('cases')]
    public function testTheLinesJoinToThePathsTheBrowserIsSent(array $lines, string $base, array $paths): void
    {
        self::assertSame($paths, (new SkipPathMatcher())->join($base, $lines));
    }

    /**
     * @param list<string> $lines
     * @param list<string> $paths
     */
    #[DataProvider('cases')]
    public function testThePageIsANeverBlockPageExactlyWhenTheCaseSaysSo(
        array $lines,
        string $base,
        array $paths,
        string $request,
        bool $skipped
    ): void {
        $matcher = new SkipPathMatcher();

        self::assertSame($skipped, $matcher->matches($request, $matcher->join($base, $lines)));
        self::assertSame($skipped, $matcher->matches($request, $paths));
    }

    /**
     * @return array<string, array{0: list<string>, 1: string, 2: list<string>, 3: string, 4: bool}>
     */
    public static function cases(): array
    {
        $cases = [];
        foreach (Vectors::records(Vectors::load('skip-path'), 'cases') as $case) {
            $cases[Vectors::string($case, 'name')] = [
                Vectors::strings($case, 'lines'),
                Vectors::string($case, 'base'),
                Vectors::strings($case, 'paths'),
                Vectors::string($case, 'request'),
                Vectors::bool($case, 'skipped'),
            ];
        }

        return $cases;
    }
}
