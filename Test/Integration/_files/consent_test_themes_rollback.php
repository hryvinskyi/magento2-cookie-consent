<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

/*
 * Removes every trace of the test's themes the process and the sandbox would otherwise keep: the theme records, the
 * theme models cached by full path and by id, the loaded list of physical themes, and the component registrations,
 * which the registrar keeps for the life of the process.
 */

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\View\Design\Theme\ListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Theme\Model\ResourceModel\Theme as ThemeResource;
use Magento\Theme\Model\Theme;
use Magento\Theme\Model\Theme\Collection;

$objectManager = Bootstrap::getObjectManager();
$cache = $objectManager->get(CacheInterface::class);
$themeResource = $objectManager->get(ThemeResource::class);
if (!$cache instanceof CacheInterface || !$themeResource instanceof ThemeResource) {
    throw new LogicException('The application cache or the theme resource cannot be built.');
}
foreach (['child', 'override', 'plain'] as $name) {
    $theme = $objectManager->create(Theme::class);
    if (!$theme instanceof Theme) {
        throw new LogicException('A theme record cannot be built.');
    }
    $themeResource->load($theme, 'HryvinskyiConsentTest/' . $name, 'theme_path');
    $cache->remove('themefrontend/HryvinskyiConsentTest/' . $name);
    $themeId = $theme->getId();
    if (is_numeric($themeId)) {
        $cache->remove('theme-by-id-' . $themeId);
        $theme->delete();
    }
}

$physicalThemes = $objectManager->get(ListInterface::class);
if ($physicalThemes instanceof Collection) {
    $physicalThemes->clear();
}

$paths = new ReflectionProperty(ComponentRegistrar::class, 'paths');
$registered = (array) $paths->getValue();
$themes = (array) ($registered[ComponentRegistrar::THEME] ?? []);
foreach (['plain', 'override', 'child'] as $name) {
    unset($themes['frontend/HryvinskyiConsentTest/' . $name]);
}
$registered[ComponentRegistrar::THEME] = $themes;
$paths->setValue(null, $registered);
