<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\File\Deploy;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\ClosureAssemblerInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\File\RuntimeFileInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Magento\Deploy\Package\Package;
use Magento\Deploy\Package\PackageFile;
use Magento\Deploy\Package\Processor\ProcessorInterface;

/**
 * Gives a deployment package its own runtime file when its theme overrides a file the runtime file is built from
 *
 * A strategy that deploys a module's file once and lets every theme share it (the compact strategy) would serve a
 * theme the runtime file built from the module's parts, without the theme's override of a part. A package whose own
 * files, or the files of a theme it inherits from, hold a part's file or the composition root is given a copy of the
 * runtime file for its own area, theme and locale, so the file is built through that design's fallback and the
 * deployment's map points the theme's pages at it. A package that overrides none of them keeps sharing the module's
 * file. The copy is made whatever file types the run deploys, because the deployment's map is written either way: a
 * run that skips JavaScript and left the copy out would point the theme's pages back at the module's shared file.
 * The platform's LESS pre-processor re-owns a root stylesheet whose imports a theme overrides the same way:
 * the copy is a `clone` of the inherited package file, given the package's design.
 *
 * Every package of every deployment passes through here, so the pool reaches it as a lazy proxy. A failure while
 * the pool is read is not caught: the deployment runs package pre-processors outside any handler, so it stops there.
 */
class OverriddenPartsProcessor implements ProcessorInterface
{
    /**
     * @param PartPoolInterface $pool
     */
    public function __construct(
        private readonly PartPoolInterface $pool
    ) {
    }

    /**
     * Add a copy of the inherited runtime file to the package when its themes override one of its sources
     *
     * @param Package $package
     * @param array<mixed> $options
     * @return bool
     */
    public function process(Package $package, array $options): bool
    {
        $inherited = $package->getParentFiles('js');
        $runtimeFile = $inherited[RuntimeFileInterface::FILE_ID] ?? null;
        if (!$runtimeFile instanceof PackageFile
            || !$this->overridesASource(array_merge($inherited, $package->getFilesByType('js')))
        ) {
            return true;
        }

        $copy = clone $runtimeFile;
        $copy->setArea($package->getArea());
        $copy->setTheme($package->getTheme());
        $copy->setLocale($package->getLocale());
        $copy->setPackage($package);

        return true;
    }

    /**
     * Whether a theme's file stands in for a part's file or the composition root
     *
     * A module ships its view files with no theme; a theme's file carries the theme it belongs to.
     *
     * @param array<mixed> $files by file id
     * @return bool
     */
    private function overridesASource(array $files): bool
    {
        foreach ($this->sourceFileIds() as $fileId) {
            $file = $files[$fileId] ?? null;
            if ($file instanceof PackageFile && (string) $file->getTheme() !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * The files the runtime file is built from: every declared part's file and the composition root
     *
     * @return list<string>
     */
    private function sourceFileIds(): array
    {
        $fileIds = array_values(array_map(
            static fn (RuntimePartInterface $part): string => $part->getFileId(),
            $this->pool->parts()
        ));
        $fileIds[] = ClosureAssemblerInterface::MAIN_FILE_ID;

        return $fileIds;
    }
}
