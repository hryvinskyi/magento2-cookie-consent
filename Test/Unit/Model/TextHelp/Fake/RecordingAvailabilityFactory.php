<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\TextHelp\Fake;

use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailability;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterface;
use Hryvinskyi\CookieConsent\Api\Data\TextHelpAvailabilityInterfaceFactory;
use Hryvinskyi\CookieConsent\Model\TextHelp\Availability;

/**
 * Stands in for the generated factory of the text-help availability: keeps every array it was handed and builds the
 * real availability from it
 *
 * Load it only after GeneratedAvailabilityFactoryStandIn::standIn() ran.
 */
class RecordingAvailabilityFactory extends TextHelpAvailabilityInterfaceFactory
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $created = [];

    public function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data = []): TextHelpAvailabilityInterface
    {
        $this->created[] = $data;
        $status = $data['status'] ?? null;
        $params = [];
        foreach (is_array($data['linkRouteParams'] ?? null) ? $data['linkRouteParams'] : [] as $name => $value) {
            $params[(string) $name] = is_string($value) ? $value : '';
        }

        return new Availability(
            $status instanceof TextHelpAvailability ? $status : TextHelpAvailability::Available,
            self::text($data, 'reason'),
            self::text($data, 'linkLabel'),
            self::text($data, 'linkRoute'),
            $params
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function text(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}
