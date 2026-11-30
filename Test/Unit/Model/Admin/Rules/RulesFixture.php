<?php
/**
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Admin\Rules;

use Hryvinskyi\CookieConsent\Api\Data\ContributedRuleRowInterface;
use Hryvinskyi\CookieConsent\Api\Data\ObservationState;
use Hryvinskyi\CookieConsent\Api\Data\RuleOrigin;
use Hryvinskyi\CookieConsent\Api\Data\RuleSourceStatus;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Api\Data\ShareBasis;
use Hryvinskyi\CookieConsent\Model\Consent\CategoryCodeGrammar;
use Hryvinskyi\CookieConsent\Model\Data\TagManagement;
use Hryvinskyi\CookieConsent\Model\Rule\ContributedRuleRow;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\Data\RuleActivity;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\Data\SeenAddress;
use Hryvinskyi\CookieConsent\Model\Rule\Hit\Data\UncoveredHost;
use Hryvinskyi\CookieConsent\Model\Rule\RuleSourceDescription;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\BlockingRuleFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\CategoryFake;

/**
 * The Blocking rules page's shared contract fixture (`Test/_contract/admin-pages/rules-data.json`), which the page's
 * browser tests read too, and the stored rules, their activity, the contributed rows and the hosts it is presented
 * from
 */
class RulesFixture
{
    private const CONTRACT = __DIR__ . '/../../../../_contract/admin-pages/rules-data.json';

    /**
     * The fixture's data part, or a part of it
     *
     * @param string ...$path
     * @return array<mixed>
     */
    public static function data(string ...$path): array
    {
        $decoded = json_decode((string) file_get_contents(self::CONTRACT), true, 512, JSON_THROW_ON_ERROR);
        $value = is_array($decoded) ? ($decoded['data'] ?? null) : null;
        foreach ($path as $key) {
            $value = is_array($value) ? ($value[$key] ?? null) : null;
        }
        if (!is_array($value)) {
            throw new \LogicException('rules-data.json holds no data at ' . implode('.', $path));
        }

        return $value;
    }

    /**
     * The stored rules of the contract, in id order
     *
     * @return list<BlockingRuleFake>
     */
    public static function storedRules(): array
    {
        $targets = [
            'script' => RuleTarget::ScriptSrc,
            'embed' => RuleTarget::EmbedSrc,
            'inline' => RuleTarget::ScriptInline,
        ];
        $rules = [];
        foreach (self::data('rules') as $row) {
            self::assertRow($row);
            $rule = new BlockingRuleFake(
                $targets[self::text($row, 'kind')],
                self::list($row, 'patterns')[0] ?? '',
                self::text($row, 'category'),
                self::text($row, 'label'),
                $row['active'] === true,
                is_int($row['id']) ? $row['id'] : null,
                RuleOrigin::from(self::text($row, 'origin')),
                is_int($row['createdAt']) ? $row['createdAt'] : null
            );
            $rule->withPatterns(self::list($row, 'patterns'));
            $rule->setPlaceholder($row['placeholder'] === true);
            $rule->setPlaceholderTitle(self::text($row, 'placeholderTitle'));
            $rules[] = $rule;
        }
        usort(
            $rules,
            static fn (BlockingRuleFake $left, BlockingRuleFake $right): int => $left->getId() <=> $right->getId()
        );

        return $rules;
    }

    /**
     * What each stored rule of the contract held back, by rule id
     *
     * @return array<int, RuleActivity>
     */
    public static function activity(): array
    {
        $activity = [];
        foreach (self::data('rules') as $row) {
            self::assertRow($row);
            $seen = [];
            foreach (is_array($row['seen']) ? $row['seen'] : [] as $address) {
                self::assertRow($address);
                $seen[] = new SeenAddress(
                    self::text($address, 'address'),
                    self::list($address, 'paths'),
                    is_int($address['morePaths']) ? $address['morePaths'] : 0,
                    1,
                    '2026-11-13'
                );
            }
            $id = is_int($row['id']) ? $row['id'] : 0;
            $activity[$id] = new RuleActivity(
                $id,
                is_int($row['heldBack']) ? $row['heldBack'] : 0,
                is_float($row['share']) ? $row['share'] : 0.0,
                ShareBasis::from(self::text($row, 'basis')),
                $seen,
                $row['stale'] === true,
                is_string($row['replacement']) ? $row['replacement'] : null
            );
        }

        return $activity;
    }

    /**
     * The contributed rows of the contract: a managed one, one for a store view only, one that is off
     *
     * @return list<ContributedRuleRowInterface>
     */
    public static function contributed(): array
    {
        $grammar = new CategoryCodeGrammar();

        return [
            new ContributedRuleRow(
                'tag_manager',
                new RuleSourceDescription(
                    $grammar,
                    'Example tag manager',
                    RuleSourceStatus::PassedThrough,
                    '',
                    'Its tags get the choice through the consent signal and are not held back here.',
                    ['tags.example.net/loader.js']
                ),
                [],
                true,
                new TagManagement(
                    ['tags.example.net'],
                    'Example data layer',
                    'Example data layer passes the choice to the tags it loads, so they are not held back here.'
                )
            ),
            new ContributedRuleRow(
                'chat',
                new RuleSourceDescription(
                    $grammar,
                    'Example chat',
                    RuleSourceStatus::HeldBack,
                    'preferences',
                    'Its widget waits until preferences are allowed.',
                    ['chat.example.net/widget.js'],
                    'Example chat starts as soon as preferences are allowed.'
                ),
                [2],
                false
            ),
            new ContributedRuleRow(
                'beta',
                new RuleSourceDescription(
                    $grammar,
                    'Example beta tags',
                    RuleSourceStatus::Off,
                    '',
                    'Switched off in its own settings.',
                    []
                ),
                [],
                true
            ),
        ];
    }

    /**
     * The hosts of the contract that set trackers without a rule
     *
     * @return list<UncoveredHost>
     */
    public static function uncovered(): array
    {
        return [
            new UncoveredHost(
                'snippets.example.net',
                ['_sn_user_*', '_sn_session_*'],
                ObservationState::Before,
                0.31,
                ShareBasis::Visits,
                'Example Snippets',
                'statistics'
            ),
            new UncoveredHost(
                'pixel.example.com',
                ['_px_id'],
                ObservationState::Refused,
                0.14,
                ShareBasis::Reports,
                'pixel.example.com'
            ),
        ];
    }

    /**
     * The four shipped categories, the necessary one essential
     *
     * @return list<CategoryFake>
     */
    public static function categories(): array
    {
        return [
            CategoryFake::shipped('necessary', true, 0),
            CategoryFake::shipped('preferences', false, 10),
            CategoryFake::shipped('statistics', false, 20),
            CategoryFake::shipped('marketing', false, 30),
        ];
    }

    /**
     * The categories' names the admin reads, by code
     *
     * @return array<string, string>
     */
    public static function categoryNames(): array
    {
        return [
            'necessary' => 'Necessary',
            'preferences' => 'Preferences',
            'statistics' => 'Statistics',
            'marketing' => 'Marketing',
        ];
    }

    /**
     * @param mixed $row
     * @phpstan-assert array<mixed> $row
     */
    private static function assertRow(mixed $row): void
    {
        if (!is_array($row)) {
            throw new \LogicException('rules-data.json holds a row that is no object.');
        }
    }

    /**
     * @param array<mixed> $row
     */
    private static function text(array $row, string $key): string
    {
        $value = $row[$key] ?? null;
        if (!is_string($value)) {
            throw new \LogicException('rules-data.json holds no text at ' . $key);
        }

        return $value;
    }

    /**
     * @param array<mixed> $row
     * @return list<string>
     */
    private static function list(array $row, string $key): array
    {
        $value = $row[$key] ?? null;
        if (!is_array($value)) {
            throw new \LogicException('rules-data.json holds no list at ' . $key);
        }

        return array_values(array_filter($value, 'is_string'));
    }
}
