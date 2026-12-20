<?php

declare(strict_types=1);

namespace NetParamad\PromptPay\Tests;

use InvalidArgumentException;
use NetParamad\PromptPay\Crc;
use NetParamad\PromptPay\PromptPay;
use NetParamad\PromptPay\Tlv;
use NetParamad\PromptPay\TlvException;
use NetParamad\PromptPay\TlvTag;
use NetParamad\PromptPay\ValidationResult;
use PHPUnit\Framework\TestCase;

final class PromptPayTest extends TestCase
{
    public function testBuildsTheGoldenPayload(): void
    {
        self::assertSame(
            '00020101021229370016A0000006770101110113006681234567853037645406300.005802TH6304B12B',
            PromptPay::generate(['id' => '0812345678', 'amount' => 300]),
        );
    }

    public function testRoundTripsAgeneratedPayload(): void
    {
        $payload = PromptPay::generate(['id' => '0812345678', 'amount' => 300]);
        $qr = PromptPay::parse($payload);

        self::assertTrue($qr->valid);
        self::assertSame([], $qr->errors);
        self::assertSame('promptpay', $qr->type);
        self::assertTrue($qr->isDynamic);
        self::assertSame('300.00', $qr->amount);
        self::assertSame('764', $qr->currency);
        self::assertSame('0066812345678', $qr->receiver->mobile);
        self::assertSame($payload, $qr->raw);
    }

    public function testAmountIsReturnedAsStringNotFloat(): void
    {
        $qr = PromptPay::parse(PromptPay::generate(['id' => '0812345678', 'amount' => 300]));

        self::assertIsString($qr->amount);
        self::assertSame('300.00', $qr->amount);
        self::assertSame('300.00', $qr->get('54'));
    }

    public function testFloatAmountsAreFormattedWithTwoDecimals(): void
    {
        $qr = PromptPay::parse(PromptPay::generate(['id' => '0812345678', 'amount' => 1250.5]));

        self::assertSame('1250.50', $qr->amount);
        self::assertSame('1250.50', $qr->get('54'));
    }

    public function testAmountFromAnExternalPayloadIsNotRoundedThroughFloat(): void
    {
        $payload = PromptPay::generate(['id' => '0812345678', 'amount' => '9999999999.99']);
        $qr = PromptPay::parse($payload);

        self::assertTrue($qr->valid);
        self::assertSame('9999999999.99', $qr->amount);
    }

    public function testReadsTopLevelTagsWithGet(): void
    {
        $qr = PromptPay::parse(PromptPay::generate(['id' => '0812345678', 'amount' => 50]));

        self::assertSame('01', $qr->get('00'));
        self::assertSame('12', $qr->get('01'));
        self::assertSame('764', $qr->get('53'));
        self::assertSame('50.00', $qr->get('54'));
        self::assertNull($qr->get('99'));
    }

    public function testParseNeverThrowsForMalformedInput(): void
    {
        foreach (['', 'not-a-qr', 'garbage', '000201', "000201\xFF"] as $payload) {
            $qr = PromptPay::parse($payload);

            self::assertFalse($qr->valid, 'Payload should be invalid: ' . $payload);
            self::assertNotEmpty($qr->errors);
            self::assertSame($payload, $qr->raw);
            self::assertNull($qr->amount);
        }
    }

    public function testValidateReturnsTheSameErrorsAsParse(): void
    {
        $payload = PromptPay::generate(['id' => '0812345678']);
        $payload = substr($payload, 0, -1) . '0';

        $result = PromptPay::validate($payload);
        $parsed = PromptPay::parse($payload);

        self::assertInstanceOf(ValidationResult::class, $result);
        self::assertFalse($result->valid);
        self::assertSame($parsed->errors, $result->errors);
        self::assertContains('tag 63: CRC ไม่ถูกต้อง', $result->errors);
    }

    public function testRejectsNonAsciiMerchantFields(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ASCII');

        PromptPay::generate(['id' => '0812345678', 'merchantName' => 'ร้านทดสอบ']);
    }

    public function testWrongTypesThrowInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('id ต้องเป็น string');

        PromptPay::generate(['id' => 812345678]);
    }

    public function testMissingInputKeysAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('id ต้องเป็น string');

        PromptPay::generate([]);
    }

    public function testCrcVerificationAcceptsLowercaseHex(): void
    {
        $payload = PromptPay::generate(['id' => '0812345678']);
        $lowercase = substr($payload, 0, -4) . strtolower(substr($payload, -4));

        self::assertTrue(Crc::verify($lowercase));
        self::assertTrue(PromptPay::parse($lowercase)->valid);
    }

    public function testWithCrcIsIdempotent(): void
    {
        $payload = PromptPay::generate(['id' => '0812345678', 'city' => 'BKK6304ABCD']);

        self::assertSame($payload, Crc::withCrc($payload));
        self::assertSame('BKK6304ABCD', PromptPay::parse($payload)->city);
    }

    public function testTlvEncodeAndParseRoundTrip(): void
    {
        $encoded = Tlv::encode([['00', '01'], ['53', '764'], ['58', 'TH']]);

        self::assertSame('00020153037645802TH', $encoded);
        $tags = Tlv::parse($encoded);
        self::assertCount(3, $tags);
        self::assertInstanceOf(TlvTag::class, $tags[0]);
        self::assertSame(['00', 2, '01'], [$tags[0]->id, $tags[0]->length, $tags[0]->value]);
        self::assertSame(['53' => '764', '58' => 'TH'], array_intersect_key(
            Tlv::toTagMap($tags),
            ['53' => true, '58' => true],
        ));
    }

    public function testTlvParseRejectsATruncatedHeader(): void
    {
        $this->expectException(TlvException::class);
        $this->expectExceptionMessage('Incomplete tag header at position 0');

        Tlv::parse('0');
    }

    public function testTlvParseRejectsANonNumericTagId(): void
    {
        $this->expectException(TlvException::class);
        $this->expectExceptionMessage('Invalid tag id "0A"');

        Tlv::parse('0A01x');
    }

    public function testTlvParseRejectsValueLongerThanRemainingInput(): void
    {
        $this->expectException(TlvException::class);
        $this->expectExceptionMessage('declares 5 chars but only 2 remain');

        Tlv::parse('0005ab');
    }

    public function testTlvEncodeRejectsAnInvalidTagId(): void
    {
        $this->expectException(TlvException::class);
        $this->expectExceptionMessage('Tag id must be two digits');

        Tlv::encodeTag('1', 'x');
    }

    public function testTlvEncodeRejectsValuesLongerThan99Bytes(): void
    {
        $this->expectException(TlvException::class);
        $this->expectExceptionMessage('longer than 99 chars');

        Tlv::encodeTag('59', str_repeat('x', 100));
    }

    public function testTlvEncodeRejectsMalformedPairs(): void
    {
        $this->expectException(TlvException::class);
        $this->expectExceptionMessage('[id, value] pair');

        Tlv::encode([['00' => '01']]);
    }

    public function testTlvExceptionIsAnInvalidArgumentException(): void
    {
        self::assertTrue(is_subclass_of(TlvException::class, InvalidArgumentException::class));
    }
}
