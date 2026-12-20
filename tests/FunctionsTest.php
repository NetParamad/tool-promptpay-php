<?php

declare(strict_types=1);

namespace NetParamad\PromptPay\Tests;

use InvalidArgumentException;
use NetParamad\PromptPay\ParsedQr;
use NetParamad\PromptPay\PromptPay;
use NetParamad\PromptPay\ValidationResult;
use PHPUnit\Framework\TestCase;

use function NetParamad\PromptPay\generate;
use function NetParamad\PromptPay\parse;
use function NetParamad\PromptPay\validate;

final class FunctionsTest extends TestCase
{
    public function testGenerateFunctionMatchesTheClass(): void
    {
        $input = ['id' => '0812345678', 'amount' => 300];

        self::assertSame(PromptPay::generate($input), generate($input));
        self::assertSame(
            '00020101021229370016A0000006770101110113006681234567853037645406300.005802TH6304B12B',
            generate($input),
        );
    }

    public function testParseFunctionReturnsAParsedQr(): void
    {
        $payload = generate(['id' => '0812345678', 'amount' => 300]);
        $qr = parse($payload);

        self::assertInstanceOf(ParsedQr::class, $qr);
        self::assertTrue($qr->valid);
        self::assertSame('300.00', $qr->amount);
        self::assertSame('0066812345678', $qr->receiver->mobile);
    }

    public function testValidateFunctionReturnsAValidationResult(): void
    {
        $payload = generate(['id' => '0812345678']);

        $valid = validate($payload);
        self::assertInstanceOf(ValidationResult::class, $valid);
        self::assertTrue($valid->valid);
        self::assertSame([], $valid->errors);

        $invalid = validate('not-a-qr');
        self::assertFalse($invalid->valid);
        self::assertNotEmpty($invalid->errors);
    }

    public function testGenerateFunctionRejectsInvalidInput(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('PromptPay ID');

        generate(['id' => '123']);
    }
}
