<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Runtime\File\Fake;

use Magento\Framework\View\Asset\ContextInterface;
use Magento\Framework\View\Asset\LocalInterface;

/**
 * A module's JavaScript view file in a design context, as the asset repository hands one to the pipeline
 */
class LocalAssetFake implements LocalInterface
{
    /**
     * @param string $module
     * @param string $filePath
     * @param ContextInterface $context
     */
    public function __construct(
        private readonly string $module,
        private readonly string $filePath,
        private readonly ContextInterface $context
    ) {
    }

    public function getSourceFile()
    {
        return '';
    }

    public function getContent()
    {
        return '';
    }

    public function getFilePath()
    {
        return $this->filePath;
    }

    public function getContext()
    {
        return $this->context;
    }

    public function getModule()
    {
        return $this->module;
    }

    public function getPath()
    {
        return $this->context->getPath() . '/' . $this->module . '/' . $this->filePath;
    }

    public function getUrl()
    {
        return $this->context->getBaseUrl() . $this->getPath();
    }

    public function getContentType()
    {
        return 'js';
    }

    public function getSourceContentType()
    {
        return 'js';
    }
}
