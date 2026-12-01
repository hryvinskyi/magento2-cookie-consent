<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime\File;

use Hryvinskyi\CookieConsent\Model\Runtime\ClosureAssemblerInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\PartPoolInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RequiredPartsInterface;
use Hryvinskyi\CookieConsent\Model\Runtime\RuntimeUnavailableException;
use Magento\Framework\View\Asset\ContentProcessorException;
use Magento\Framework\View\Asset\File\FallbackContext;
use Magento\Framework\View\Asset\LocalInterface;
use Magento\Framework\View\Asset\PreProcessor\Chain;
use Magento\Framework\View\Asset\PreProcessorInterface;

/**
 * Builds the runtime file's content in the asset pipeline: the closure of every declared part, read through the
 * asset's own design, in place of the placeholder the module ships
 *
 * The file is the same for every store, so no part is asked whether it is active and no slice is read; a deployment
 * may run where no store configuration can be read. Every other asset passes through untouched, and that check
 * comes first: the pipeline hands every JavaScript file to this preprocessor.
 *
 * A failure that leaves no closure to publish — a pool that lacks a required part, a part file that cannot be read, a
 * pool that cannot be built, anything else — becomes a content-processor error naming its cause, and the placeholder
 * is never published as the runtime. That is the error the platform's static deployment ends a package's deployment
 * on: the rest of that package's files and its map are not deployed. Run in one process, the deployment stops there
 * and fails; run in parallel jobs, only the job of that theme and locale ends, and the command still ends
 * successfully. The platform logs any other exception and skips the file, so even a deployment in one process would
 * then end successfully without the runtime.
 *
 * A minifier that fails is not such a failure: the closure assembler logs it, with the asset's path, and hands back
 * the closure unminified, which is published.
 *
 * The pool, the required parts and the closure assembler reach it as lazy proxies: the pipeline builds every
 * JavaScript preprocessor the first time it processes any script, and remembers a half-built list when one of
 * them fails to build, so nothing that can fail or cost is built until the runtime file itself is asked for.
 */
class RuntimeFilePreProcessor implements PreProcessorInterface
{
    /**
     * @param RuntimeFileInterface $runtimeFile
     * @param PartPoolInterface $pool
     * @param RequiredPartsInterface $requiredParts
     * @param ClosureAssemblerInterface $closureAssembler
     */
    public function __construct(
        private readonly RuntimeFileInterface $runtimeFile,
        private readonly PartPoolInterface $pool,
        private readonly RequiredPartsInterface $requiredParts,
        private readonly ClosureAssemblerInterface $closureAssembler
    ) {
    }

    /**
     * Replace the runtime file's content with the closure of every declared part
     *
     * @param Chain $chain
     * @return void
     * @throws ContentProcessorException the runtime file cannot be built
     */
    public function process(Chain $chain): void
    {
        $asset = $chain->getAsset();
        if (!$this->runtimeFile->isAsset($asset)) {
            return;
        }

        try {
            $content = $this->closure($asset);
        } catch (\Throwable $e) {
            // This phrase has no line in the module's dictionaries, on purpose: the cause it carries is a technical
            // message in English, and a deployment may have loaded a locale's dictionary before this file is built,
            // so a translated opening would put two languages in one line. It stays a phrase because the exception
            // takes one.
            throw new ContentProcessorException(
                __('The consent runtime file cannot be built: %1', $e->getMessage()),
                $e instanceof \Exception ? $e : null
            );
        }
        $chain->setContent($content);
    }

    /**
     * The closure of every declared part, read through the asset's design
     *
     * @param LocalInterface $asset
     * @return string
     * @throws RuntimeUnavailableException a required part is not declared, or a file is missing or empty
     */
    private function closure(LocalInterface $asset): string
    {
        $parts = $this->pool->parts();
        $missing = $this->requiredParts->missingFrom(array_keys($parts));
        if ($missing !== []) {
            throw new RuntimeUnavailableException(
                'the required parts ' . implode(', ', $missing) . ' are not declared.'
            );
        }

        return $this->closureAssembler->assemble($parts, $this->design($asset), ['file' => $asset->getPath()]);
    }

    /**
     * The area, theme and locale the asset is built for
     *
     * @param LocalInterface $asset
     * @return array{area:string,theme:string,locale:string}
     * @throws RuntimeUnavailableException the asset names no design
     */
    private function design(LocalInterface $asset): array
    {
        $context = $asset->getContext();
        if (!$context instanceof FallbackContext) {
            throw new RuntimeUnavailableException('the asset "' . $asset->getPath() . '" names no design.');
        }

        return [
            'area' => (string) $context->getAreaCode(),
            'theme' => (string) $context->getThemePath(),
            'locale' => (string) $context->getLocale(),
        ];
    }
}
