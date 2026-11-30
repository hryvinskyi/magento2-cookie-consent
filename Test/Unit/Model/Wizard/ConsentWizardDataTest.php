<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Wizard;

use Hryvinskyi\CookieConsent\Model\Wizard\ConsentWizardData;
use Hryvinskyi\CookieConsent\Model\Wizard\DataSectionInterface;
use PHPUnit\Framework\TestCase;

/**
 * The consent wizard's plug-in data is one object under the plug-in id: its version, then every section of the pool
 * under its key, in pool order; a section that throws, cannot be printed beside the others or is no section is logged
 * and left out, and the rest is still given
 */
class ConsentWizardDataTest extends TestCase
{
    use ConsentWizardScenario;
    use TrackersBlockingScenario;

    /**
     * The sections of the setup steps, over the fixture's shop, give the fixture's extension data
     *
     * @return void
     */
    public function testExtensionDataIsTheContractDocument(): void
    {
        $data = new ConsentWizardData($this->logger(), [
            'locales' => $this->localesSection(),
            'limits' => $this->limitsSection(),
            'textHelp' => $this->textHelpSection($this->presentTextHelp()),
            'rows' => $this->rowsSection(),
            'preview' => $this->previewSection(),
            'links' => $this->section('links', $this->contractSection('links')),
            'check' => $this->section('check', $this->contractSection('check')),
        ]);

        $this->assertContract($data->getExtensionData(), 'extensionData');
        self::assertSame([], $this->logger()->records);
        self::assertSame([], $this->rowLogger()->records);
    }

    /**
     * A throwing section, one keyed `v`, one with a key taken, one with a key that cannot be printed and an item that
     * is no section are each logged and left out; the sections around them are given
     *
     * @return void
     */
    public function testFaultySectionsAreLoggedAndLeftOut(): void
    {
        $data = new ConsentWizardData($this->logger(), [
            'first' => $this->section('first', ['a' => 1]),
            'broken' => $this->section('broken', new \RuntimeException('database gone')),
            'version' => $this->section('v', ['b' => 2]),
            'again' => $this->section('first', ['c' => 3]),
            'shouting' => $this->section('Shouting', ['d' => 4]),
            'stranger' => new \stdClass(),
            'last' => $this->section('last', ['e' => 5]),
        ]);

        self::assertSame(
            ['cookie_consent' => ['v' => 1, 'first' => ['a' => 1], 'last' => ['e' => 5]]],
            $data->getExtensionData()
        );
        self::assertSame(
            ['broken', 'version', 'again', 'shouting', 'stranger'],
            array_map(
                static fn (array $record): mixed => $record['context']['section'] ?? null,
                $this->logger()->records
            )
        );
        self::assertInstanceOf(\RuntimeException::class, $this->logger()->records[0]['context']['exception'] ?? null);
    }

    /**
     * With no section the data is the version alone, and the contribution gives no wording, plug-in, import or style
     *
     * @return void
     */
    public function testWithoutSectionsOnlyTheVersionIsGiven(): void
    {
        $data = new ConsentWizardData($this->logger());

        self::assertSame(['cookie_consent' => ['v' => 1]], $data->getExtensionData());
        self::assertSame([], $data->getPhrases());
        self::assertSame([], $data->getPlugins());
        self::assertSame([], $data->getImports());
        self::assertSame([], $data->getStyles());
    }

    /**
     * The fixture's document of a section whose own test builds it over the fixture's shop
     *
     * @param string $key
     * @return array<string, mixed>
     */
    private function contractSection(string $key): array
    {
        $document = $this->contract('extensionData', 'cookie_consent', $key);
        self::assertIsArray($document);
        $section = [];
        foreach ($document as $name => $value) {
            $section[(string) $name] = $value;
        }

        return $section;
    }

    /**
     * A section with the key and data, or one that throws when its data is read
     *
     * @param string $key
     * @param array<string, mixed>|\Throwable $data
     * @return DataSectionInterface
     */
    private function section(string $key, array|\Throwable $data): DataSectionInterface
    {
        return new class ($key, $data) implements DataSectionInterface {
            /**
             * @param string $key
             * @param array<string, mixed>|\Throwable $data
             */
            public function __construct(private readonly string $key, private readonly array|\Throwable $data)
            {
            }

            public function getKey(): string
            {
                return $this->key;
            }

            public function getData(): array
            {
                if ($this->data instanceof \Throwable) {
                    throw $this->data;
                }

                return $this->data;
            }
        };
    }
}
