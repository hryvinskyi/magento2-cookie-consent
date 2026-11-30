<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Rule;

use Hryvinskyi\CookieConsent\Api\Data\BlockingRuleDataInterface;
use Hryvinskyi\CookieConsent\Api\Data\RuleTarget;
use Hryvinskyi\CookieConsent\Model\Rule\RuleSetDocument;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RuleEntryFactoryFake;
use Hryvinskyi\CookieConsent\Test\Unit\Fake\RulePatternFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The cached document of a store's rules is written in one exact shape and read back only when it is exactly that
 */
class RuleSetDocumentTest extends TestCase
{
    private const RULE = '{"target":"script_src","pattern":"example.com","category":"marketing","label":"",'
        . '"rule":null,"placeholder":true,"title":"","provider":""}';

    public function testRulesAreWrittenAndReadBackInTheirOrderWithEveryField(): void
    {
        $rules = [
            $this->rule(RuleTarget::ScriptSrc, '*.example.com/js/', 'marketing', 'Vidéo'),
            $this->rule(RuleTarget::ScriptInline, 'pixel("init"', 'marketing', ''),
            $this->rule(
                RuleTarget::EmbedSrc,
                'video.example.com/embed',
                'marketing',
                'Example videos',
                7,
                true,
                'Example video',
                'Example Video'
            ),
            $this->rule(RuleTarget::EmbedSrc, 'maps.example.com', 'preferences', 'Map', 8, false),
        ];
        $document = $this->document()->write($rules);

        self::assertSame(
            '{"v":2,"rules":[{"target":"script_src","pattern":"*.example.com/js/","category":"marketing",'
            . '"label":"Vidéo","rule":null,"placeholder":true,"title":"","provider":""},'
            . '{"target":"script_inline","pattern":"pixel(\\"init\\"","category":"marketing","label":"","rule":null,'
            . '"placeholder":true,"title":"","provider":""},'
            . '{"target":"embed_src","pattern":"video.example.com/embed","category":"marketing",'
            . '"label":"Example videos",'
            . '"rule":7,"placeholder":true,"title":"Example video","provider":"Example Video"},'
            . '{"target":"embed_src","pattern":"maps.example.com","category":"preferences","label":"Map",'
            . '"rule":8,"placeholder":false,"title":"","provider":""}]}',
            $document
        );
        $read = $this->document()->read((string) $document);
        self::assertNotNull($read);
        self::assertSame($this->summary($rules), $this->summary($read));
    }

    public function testNoRulesAreADocumentToo(): void
    {
        $document = $this->document()->write([]);

        self::assertSame('{"v":2,"rules":[]}', $document);
        self::assertSame([], $this->document()->read((string) $document));
    }

    public function testALabelThatIsNotUtf8IsNotWritten(): void
    {
        self::assertNull(
            $this->document()->write([$this->rule(RuleTarget::ScriptSrc, 'example.com', 'marketing', "\xC3\x28")])
        );
    }

    #[DataProvider('malformed')]
    public function testAnythingButACurrentDocumentReadsAsNothing(string $document): void
    {
        self::assertNull($this->document()->read($document));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformed(): array
    {
        $entry = static fn (string $replace, string $with): string => '{"v":2,"rules":['
            . str_replace($replace, $with, self::RULE) . ']}';

        return [
            'not JSON' => ['not json'],
            'a scalar' => ['1'],
            'the previous version' => ['{"v":1,"rules":[]}'],
            'a rule of the previous version' => ['{"v":2,"rules":[{"target":"script_src","pattern":"example.com",'
                . '"category":"marketing","label":""}]}'],
            'the version as a string' => ['{"v":"2","rules":[]}'],
            'no version' => ['{"rules":[]}'],
            'no rules' => ['{"v":2}'],
            'a key added' => ['{"v":2,"rules":[],"x":1}'],
            'rules as an object' => ['{"v":2,"rules":{"a":' . self::RULE . '}}'],
            'a rule that is not an object' => ['{"v":2,"rules":["example.com"]}'],
            'a rule key missing' => [$entry(',"provider":""', '')],
            'a rule key added' => [$entry('"provider":""', '"provider":"","x":1')],
            'an unknown target' => [$entry('script_src', 'image_src')],
            'a pattern of another type' => [$entry('"pattern":"example.com"', '"pattern":1')],
            'a label of another type' => [$entry('"label":""', '"label":null')],
            'a rule id that is a string' => [$entry('"rule":null', '"rule":"7"')],
            'a rule id that is not positive' => [$entry('"rule":null', '"rule":0')],
            'a placeholder flag that is a number' => [$entry('"placeholder":true', '"placeholder":1')],
            'a title of another type' => [$entry('"title":""', '"title":false')],
            'a provider of another type' => [$entry('"provider":""', '"provider":null')],
            'a pattern outside its grammar' => [$entry('"pattern":"example.com"', '"pattern":"exa mple"')],
            'a category code outside its grammar' => [$entry('"category":"marketing"', '"category":"Marketing"')],
            'one good rule and one bad one' => ['{"v":2,"rules":[' . self::RULE . ','
                . str_replace('"pattern":"example.com"', '"pattern":""', self::RULE) . ']}'],
            'nested deeper than a document' => [$entry('"label":""', '"label":["x"]')],
        ];
    }

    private function document(): RuleSetDocument
    {
        return new RuleSetDocument(new RulePatternFactoryFake(), new RuleEntryFactoryFake());
    }

    private function rule(
        RuleTarget $target,
        string $pattern,
        string $code,
        string $label,
        ?int $ruleId = null,
        bool $placeholder = true,
        string $title = '',
        string $provider = ''
    ): BlockingRuleDataInterface {
        return (new RuleEntryFactoryFake())->create(
            (new RulePatternFactoryFake())->create($target, $pattern),
            $code,
            $label,
            $ruleId,
            $placeholder,
            $title,
            $provider
        );
    }

    /**
     * @param list<BlockingRuleDataInterface> $rules
     * @return list<array{string, string, string, string, int|null, bool, string, string}>
     */
    private function summary(array $rules): array
    {
        return array_map(
            static fn (BlockingRuleDataInterface $rule): array => [
                $rule->getPattern()->getTarget()->value,
                $rule->getPattern()->getValue(),
                $rule->getCategoryCode(),
                $rule->getLabel(),
                $rule->getRuleId(),
                $rule->hasPlaceholder(),
                $rule->getPlaceholderTitle(),
                $rule->getProvider(),
            ],
            $rules
        );
    }
}
