<?php

declare(strict_types=1);

namespace NetParamad\PromptPay\Tests;

use InvalidArgumentException;
use NetParamad\PromptPay\Crc;
use NetParamad\PromptPay\PromptPay;
use NetParamad\PromptPay\TlvTag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs the language-neutral vectors shared with the TypeScript package.
 *
 * The file under tests/fixtures/ must stay byte-for-byte identical to
 * tool-promptpay/conformance/vectors.json.
 */
final class ConformanceTest extends TestCase
{
    /** @var array<string, mixed>|null */
    private static ?array $vectors = null;

    /**
     * @return array<string, mixed>
     */
    private static function vectors(): array
    {
        if (self::$vectors === null) {
            $json = file_get_contents(__DIR__ . '/fixtures/vectors.json');
            self::assertIsString($json);
            self::$vectors = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        }

        return self::$vectors;
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function crc16Provider(): iterable
    {
        foreach (self::vectors()['crc16'] as $vector) {
            yield $vector['name'] => [$vector];
        }
    }

    /**
     * @param array<string, mixed> $vector
     */
    #[DataProvider('crc16Provider')]
    public function testCrc16(array $vector): void
    {
        self::assertSame($vector['expected'], Crc::crc16($vector['input']));
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function withCrcProvider(): iterable
    {
        foreach (self::vectors()['withCrc'] as $vector) {
            yield $vector['name'] => [$vector];
        }
    }

    /**
     * @param array<string, mixed> $vector
     */
    #[DataProvider('withCrcProvider')]
    public function testWithCrc(array $vector): void
    {
        self::assertSame($vector['expected'], Crc::withCrc($vector['input']));
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function generateProvider(): iterable
    {
        foreach (self::vectors()['generate'] as $vector) {
            yield $vector['name'] => [$vector];
        }
    }

    /**
     * @param array<string, mixed> $vector
     */
    #[DataProvider('generateProvider')]
    public function testGenerate(array $vector): void
    {
        self::assertSame($vector['expected'], PromptPay::generate($vector['input']));
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function generateErrorsProvider(): iterable
    {
        foreach (self::vectors()['generateErrors'] as $vector) {
            yield $vector['name'] => [$vector];
        }
    }

    /**
     * @param array<string, mixed> $vector
     */
    #[DataProvider('generateErrorsProvider')]
    public function testGenerateRejectsInvalidInput(array $vector): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($vector['errorContains']);

        PromptPay::generate($vector['input']);
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function parseProvider(): iterable
    {
        foreach (self::vectors()['parse'] as $vector) {
            yield $vector['name'] => [$vector];
        }
    }

    /**
     * @param array<string, mixed> $vector
     */
    #[DataProvider('parseProvider')]
    public function testParse(array $vector): void
    {
        $qr = PromptPay::parse($vector['payload']);

        $actual = [
            'valid' => $qr->valid,
            'type' => $qr->type,
            'isDynamic' => $qr->isDynamic,
            'amount' => $qr->amount,
            'currency' => $qr->currency,
            'receiver' => [
                'mobile' => $qr->receiver->mobile,
                'nationalId' => $qr->receiver->nationalId,
                'ewalletId' => $qr->receiver->ewalletId,
                'billerId' => $qr->receiver->billerId,
            ],
            'ref1' => $qr->ref1,
            'ref2' => $qr->ref2,
            'merchantName' => $qr->merchantName,
            'city' => $qr->city,
            'tags' => array_map(
                static fn (TlvTag $tag): array => [
                    'id' => $tag->id,
                    'length' => $tag->length,
                    'value' => $tag->value,
                ],
                $qr->tags,
            ),
            'errors' => $qr->errors,
        ];

        self::assertSame($vector['payload'], $qr->raw);
        self::assertSame($vector['expected'], $actual);

        $lastValues = [];
        foreach ($qr->tags as $tag) {
            $lastValues[$tag->id] = $tag->value;
        }
        foreach ($lastValues as $id => $value) {
            self::assertSame($value, $qr->get((string) $id));
        }
        self::assertNull($qr->get('__missing__'));
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>}>
     */
    public static function validateProvider(): iterable
    {
        foreach (self::vectors()['validate'] as $vector) {
            yield $vector['name'] => [$vector];
        }
    }

    /**
     * @param array<string, mixed> $vector
     */
    #[DataProvider('validateProvider')]
    public function testValidate(array $vector): void
    {
        $result = PromptPay::validate($vector['payload']);

        self::assertSame($vector['expected']['valid'], $result->valid);
        self::assertSame($vector['expected']['errors'], $result->errors);
    }
}
