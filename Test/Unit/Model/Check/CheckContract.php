<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CookieConsent\Test\Unit\Model\Check;

/**
 * The storefront check's shared contract loop, read as test input: the report bodies the agent sends, the answers
 * the server gives, a report out of order and a refused one
 *
 * @phpstan-type Exchange array{body: array<string, mixed>, answer: array<string, mixed>}
 * @phpstan-type Refusal array{token: string, body: array<string, mixed>, status: int, answer: array<string, mixed>}
 */
class CheckContract
{
    /** @var array<mixed> */
    private array $document;

    public function __construct()
    {
        $document = json_decode(
            (string) file_get_contents(__DIR__ . '/../../../_contract/check-loop.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        if (!is_array($document)) {
            throw new \UnexpectedValueException('The check contract is not a JSON object.');
        }
        $this->document = $document;
    }

    public function token(): string
    {
        return $this->text($this->member($this->document, 'request'), 'token');
    }

    /**
     * @return list<string>
     */
    public function pages(): array
    {
        $pages = $this->member($this->member($this->document, 'run'), 'pages');

        return array_values(array_filter($pages, 'is_string'));
    }

    /**
     * Every exchange of the loop, in order
     *
     * @return list<Exchange>
     */
    public function loop(): array
    {
        $loop = [];
        foreach ($this->member($this->document, 'loop') as $exchange) {
            if (!is_array($exchange)) {
                throw new \UnexpectedValueException('An exchange of the check contract is not an object.');
            }
            $loop[] = ['body' => $this->map($exchange, 'body'), 'answer' => $this->map($exchange, 'answer')];
        }

        return $loop;
    }

    /**
     * The status every check ends with, by check code
     *
     * @return array<string, string>
     */
    public function results(): array
    {
        $results = [];
        foreach ($this->member($this->document, 'results') as $code => $status) {
            $results[(string) $code] = is_string($status) ? $status : '';
        }

        return $results;
    }

    public function recordedConsentId(): string
    {
        return $this->text($this->document, 'recordedConsentId');
    }

    /**
     * The report sent out of order, after the first exchange
     *
     * @return Refusal
     */
    public function outOfOrder(): array
    {
        return $this->refusal($this->member($this->document, 'outOfOrder'), $this->token());
    }

    /**
     * The report sent with a token that names no run
     *
     * @return Refusal
     */
    public function refused(): array
    {
        $refused = $this->member($this->document, 'refused');

        return $this->refusal($refused, $this->text($refused, 'token'));
    }

    /**
     * @param array<mixed> $refusal
     * @param string $token
     * @return Refusal
     */
    private function refusal(array $refusal, string $token): array
    {
        $status = $refusal['status'] ?? null;

        return [
            'token' => $token,
            'body' => $this->map($refusal, 'body'),
            'status' => is_int($status) ? $status : 0,
            'answer' => $this->map($refusal, 'answer'),
        ];
    }

    /**
     * @param array<mixed> $object
     * @param string $name
     * @return array<mixed>
     */
    private function member(array $object, string $name): array
    {
        $member = $object[$name] ?? null;
        if (!is_array($member)) {
            throw new \UnexpectedValueException('The check contract has no "' . $name . '" object.');
        }

        return $member;
    }

    /**
     * @param array<mixed> $object
     * @param string $name
     * @return array<string, mixed>
     */
    private function map(array $object, string $name): array
    {
        $map = [];
        foreach ($this->member($object, $name) as $key => $value) {
            $map[(string) $key] = $value;
        }

        return $map;
    }

    /**
     * @param array<mixed> $object
     * @param string $name
     * @return string
     */
    private function text(array $object, string $name): string
    {
        $text = $object[$name] ?? null;
        if (!is_string($text)) {
            throw new \UnexpectedValueException('The check contract has no "' . $name . '" text.');
        }

        return $text;
    }
}
