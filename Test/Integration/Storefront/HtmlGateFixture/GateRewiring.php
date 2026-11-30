<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Integration\Storefront\HtmlGateFixture;

use Hryvinskyi\CookieConsent\Api\StoreRuleSetInterface;
use Hryvinskyi\CookieConsent\Model\Html\HtmlGate as Rewriter;
use Hryvinskyi\CookieConsent\Model\Html\HtmlTagScanner;
use Hryvinskyi\CookieConsent\Plugin\HtmlGate;
use Magento\Framework\Interception\PluginList\PluginList;
use Magento\Framework\Interception\PluginListInterface;
use Magento\Framework\ObjectManager\ConfigInterface;
use Magento\TestFramework\ObjectManager;
use Psr\Log\LoggerInterface;

/**
 * Builds the gate's plugin anew around a scanner and a logger a test chose, and puts everything back afterwards
 *
 * The plugin list keeps every plugin it made, so the plugins it holds are forgotten too: the next result asks the
 * container again, and the container builds the plugin, the rewriter and the scanner from the instances planted.
 */
class GateRewiring
{
    /**
     * The classes whose shared instances are replaced or rebuilt
     */
    private const REBUILT = [HtmlGate::class, Rewriter::class, HtmlTagScanner::class];

    /**
     * @var string|null
     */
    private ?string $loggerType = null;

    /**
     * @param ObjectManager $objectManager
     */
    public function __construct(private readonly ObjectManager $objectManager)
    {
    }

    /**
     * Plant the scanner, and the logger when one is given, then make the plugin list build the gate again
     *
     * With a rule set given, the plugin is built here, by the container, over that rule set and the planted
     * scanner and logger, and kept as the instance the plugin list takes; everything else on the page still reads
     * the installation's rules.
     *
     * @param ScannerProbe $scanner
     * @param RecordingLogger|null $logger
     * @param StoreRuleSetInterface|null $rules the rule set the plugin reads, when not the installation's
     * @return void
     */
    public function plant(
        ScannerProbe $scanner,
        ?RecordingLogger $logger = null,
        ?StoreRuleSetInterface $rules = null
    ): void {
        $this->forget();
        $this->objectManager->addSharedInstance($scanner, HtmlTagScanner::class);
        if ($logger !== null) {
            $this->loggerType = $this->preferenceOf(LoggerInterface::class);
            $this->objectManager->addSharedInstance($logger, $this->loggerType);
        }
        if ($rules !== null) {
            $this->objectManager->addSharedInstance(
                $this->objectManager->create(HtmlGate::class, ['rules' => $rules]),
                HtmlGate::class
            );
        }
    }

    /**
     * Remove what was planted and make the plugin list build the real gate again
     *
     * @return void
     */
    public function restore(): void
    {
        if ($this->loggerType !== null) {
            $this->objectManager->removeSharedInstance($this->loggerType);
            $this->loggerType = null;
        }
        $this->objectManager->removeSharedInstance(HtmlTagScanner::class);
        $this->forget();
    }

    /**
     * Forget the gate's shared instances and every plugin the plugin list made
     *
     * @return void
     */
    private function forget(): void
    {
        foreach (self::REBUILT as $class) {
            $this->objectManager->removeSharedInstance($class);
        }
        $pluginList = $this->objectManager->get(PluginListInterface::class);
        if (!$pluginList instanceof PluginList) {
            throw new \LogicException('The container does not resolve the platform\'s plugin list.');
        }
        (new \ReflectionProperty(PluginList::class, '_pluginInstances'))->setValue($pluginList, []);
    }

    /**
     * The class the container builds for a type
     *
     * @param string $type
     * @return string
     */
    private function preferenceOf(string $type): string
    {
        $config = $this->objectManager->get(ConfigInterface::class);
        if (!$config instanceof ConfigInterface) {
            throw new \LogicException('The container does not resolve its configuration.');
        }

        return $config->getPreference($type);
    }
}
