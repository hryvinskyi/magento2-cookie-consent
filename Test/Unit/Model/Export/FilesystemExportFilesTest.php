<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Export;

use Hryvinskyi\CookieConsent\Model\Export\FilesystemExportFiles;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadFactory;
use Magento\Framework\Filesystem\Directory\WriteFactory;
use Magento\Framework\Filesystem\DriverPool;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Export files through the platform's real filesystem, rooted in a directory of the test's own: random names in
 * `var/hryvinskyi_cookie_consent/exports`, closed to everyone but the owner and the group, and no name that leaves
 * the directory
 */
class FilesystemExportFilesTest extends TestCase
{
    /**
     * @var string a directory of the test's own, standing for the platform's root
     */
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/export-files-' . bin2hex(random_bytes(6));
        mkdir($this->root . '/var', 0777, true);
    }

    protected function tearDown(): void
    {
        $directory = $this->root . '/var/' . FilesystemExportFiles::DIRECTORY;
        foreach (glob($directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        foreach ([$directory, dirname($directory), $this->root . '/var', $this->root] as $path) {
            if (is_dir($path)) {
                rmdir($path);
            }
        }
    }

    public function testANewFileIsEmptyUnderARandomNameAndClosedToOthers(): void
    {
        $files = $this->files();

        $first = $files->create();
        $second = $files->create();

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}\.csv$/', $first);
        self::assertNotSame($first, $second);
        $path = $this->root . '/var/hryvinskyi_cookie_consent/exports/' . $first;
        self::assertSame($path, $files->path($first));
        self::assertSame('', file_get_contents($path));
        clearstatcache();
        self::assertSame(0660, fileperms($path) & 0777);
        self::assertSame(0770, fileperms(dirname($path)) & 0777);
    }

    public function testBytesAreAddedAtTheEnd(): void
    {
        $files = $this->files();
        $name = $files->create();

        $files->append($name, "one\r\n");
        $files->append($name, "two\r\n");

        self::assertSame("one\r\ntwo\r\n", file_get_contents($files->path($name)));
        self::assertTrue($files->exists($name));
        self::assertGreaterThan(0, $files->modifiedAt($name));
    }

    public function testAFileThatIsGoneIsNotCreatedAgainByAnAppend(): void
    {
        $files = $this->files();
        $name = $files->create();
        $files->delete($name);
        $files->delete($name);

        $this->expectException(\RuntimeException::class);

        try {
            $files->append($name, 'late');
        } finally {
            self::assertFalse($files->exists($name));
        }
    }

    public function testOnlyExportFilesAreListed(): void
    {
        $files = $this->files();
        self::assertSame([], $files->names(), 'No directory yet is no files.');
        $name = $files->create();
        file_put_contents($this->root . '/var/hryvinskyi_cookie_consent/exports/notes.txt', 'x');

        self::assertSame([$name], $files->names());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignNames(): array
    {
        return [
            'a path upwards' => ['../../env.php'],
            'a name of another kind' => ['report.csv'],
            'upper-case hexadecimal' => [str_repeat('A', 32) . '.csv'],
            'a trailing line feed' => [str_repeat('a', 32) . ".csv\n"],
        ];
    }

    #[DataProvider('foreignNames')]
    public function testANameThatIsNotAnExportFilesIsRefused(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->files()->path($name);
    }

    private function files(): FilesystemExportFiles
    {
        $pool = new DriverPool();

        return new FilesystemExportFiles(
            new Filesystem(new DirectoryList($this->root), new ReadFactory($pool), new WriteFactory($pool))
        );
    }
}
