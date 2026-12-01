<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Model\Runtime;

use Hryvinskyi\CookieConsent\Api\RuntimePartInterface;
use Magento\Framework\Code\Minifier\AdapterInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads the parts' files and the composition root through the view-file fallback and joins them into one minified
 * closure
 *
 * The closure is `(function () {\n    var parts = {};\n`, the part files in the order given joined by a line break, a
 * line break and the composition root, then `\n})();\n`: the composition root is appended here and is no part, so no
 * part can come after it.
 *
 * A part file or the composition root that reads as empty makes the closure unavailable: it throws, naming the file,
 * and the caller decides what that means and how to say it. The result is minified always, through the platform's
 * script minifier, which strips comments and whitespace and renames nothing; a minifier that fails leaves the
 * closure unminified and is logged, with the context the caller gave for whose closure it is.
 */
class ClosureAssembler implements ClosureAssemblerInterface
{
    private const OPENING = "(function () {\n    var parts = {};\n";
    private const CLOSING = "\n})();\n";

    /**
     * @param PartSourceInterface $source
     * @param AdapterInterface $minifier
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly PartSourceInterface $source,
        private readonly AdapterInterface $minifier,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function assemble(array $parts, array $design, array $context = []): string
    {
        $fileIds = array_values(array_map(
            static fn (RuntimePartInterface $part): string => $part->getFileId(),
            $parts
        ));
        $fileIds[] = self::MAIN_FILE_ID;
        $sources = [];
        foreach ($fileIds as $fileId) {
            $source = $this->source->read($fileId, $design);
            if (trim($source) === '') {
                throw new RuntimeUnavailableException('the file "' . $fileId . '" is missing or empty.');
            }
            $sources[] = $source;
        }

        return $this->minified(self::OPENING . implode("\n", $sources) . self::CLOSING, $context);
    }

    /**
     * The closure minified; the closure itself when the minifier fails, logged with whose closure it is
     *
     * @param string $script
     * @param array<string,scalar> $context
     * @return string
     */
    private function minified(string $script, array $context): string
    {
        try {
            $minified = (string) $this->minifier->minify($script);
        } catch (\Throwable $e) {
            $this->logger->error(
                'The consent runtime could not be minified and is used as it is.',
                ['exception' => $e] + $context
            );

            return $script;
        }
        if (trim($minified) === '') {
            $this->logger->error(
                'The consent runtime minifier returned nothing; the runtime is used as it is.',
                $context
            );

            return $script;
        }

        return $minified;
    }
}
