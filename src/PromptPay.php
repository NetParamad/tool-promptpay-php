<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

use InvalidArgumentException;

/**
 * Build, parse, and validate Thai QR Payment payloads.
 *
 * This library produces the EMVCo TLV payload string only. Rendering a QR code
 * image is intentionally left to a dedicated QR library.
 */
final class PromptPay
{
    private const PROMPTPAY_AID = 'A000000677010111';
    private const BILL_PAYMENT_AID = 'A000000677010112';

    /** Thai QR Payment: tag 54 is at most 13 characters → 9,999,999,999.99 baht. */
    private const MAX_AMOUNT = 9999999999.99;
    private const MAX_AMOUNT_TEXT = '9,999,999,999.99';

    /** Separators accepted in an account number only — any other character fails validation. */
    private const ID_SEPARATOR = '/[\s\-()+.]/';

    private function __construct()
    {
    }

    /**
     * Build a PromptPay QR payload with a CRC.
     *
     * - `id` = mobile number / 13-digit national id / 15-digit e-Wallet → PromptPay AnyID
     * - `billerId` + `ref1` (+ optional `ref2`) → Bill Payment
     *
     * @param array<string, mixed> $input
     *
     * @throws InvalidArgumentException when a value is invalid
     */
    public static function generate(array $input): string
    {
        if (array_key_exists('billerId', $input)) {
            return self::buildBillPayment($input);
        }

        return self::buildPromptPay($input);
    }

    /**
     * Parse a payload into an object.
     *
     * Malformed payloads never throw: the result has `valid: false` and an
     * `errors` list.
     */
    public static function parse(string $payload): ParsedQr
    {
        try {
            $tags = Tlv::parse($payload);
        } catch (TlvException $error) {
            return new ParsedQr(
                raw: $payload,
                valid: false,
                errors: ['โครงสร้าง tag เสีย: ' . $error->getMessage()],
                type: 'unknown',
                isDynamic: false,
                amount: null,
                currency: null,
                receiver: new Receiver(),
                ref1: null,
                ref2: null,
                merchantName: null,
                city: null,
                tags: [],
            );
        }

        $map = Tlv::toTagMap($tags);
        $errors = [];

        if (($map['00'] ?? null) !== '01') {
            $errors[] = 'tag 00: payload format ต้องเป็น "01"';
        }

        $seen = [];
        foreach ($tags as $tag) {
            if (array_key_exists($tag->id, $seen)) {
                $errors[] = "tag {$tag->id}: พบ tag ซ้ำ";
            }
            $seen[$tag->id] = true;
        }

        if (!Crc::verify($payload)) {
            $errors[] = 'tag 63: CRC ไม่ถูกต้อง';
        }

        if (($map['53'] ?? null) !== '764') {
            $errors[] = 'tag 53: currency ต้องเป็น "764" (THB)';
        }

        $poi = $map['01'] ?? null;
        if ($poi !== '11' && $poi !== '12') {
            $errors[] = "tag 01: ต้องเป็น \"11\" (static) หรือ \"12\" (dynamic) (พบ \"" . ($poi ?? '') . '")';
        }

        $country = $map['58'] ?? null;
        if ($country !== 'TH') {
            $errors[] = "tag 58: country ต้องเป็น \"TH\" (พบ \"" . ($country ?? '') . '")';
        }

        $hasPromptPay = array_key_exists('29', $map);
        $hasBillPayment = array_key_exists('30', $map);
        if (!$hasPromptPay && !$hasBillPayment) {
            $errors[] = 'ไม่พบ tag 29 (PromptPay) หรือ tag 30 (Bill Payment)';
        }
        if ($hasPromptPay && $hasBillPayment) {
            $errors[] = 'พบทั้ง tag 29 และ tag 30 พร้อมกันไม่ได้';
        }

        $rawAmount = $map['54'] ?? null;
        $amount = null;
        if ($rawAmount !== null) {
            if (
                preg_match('/^\d+(\.\d{1,2})?$/D', $rawAmount) !== 1
                || (float) $rawAmount <= 0
            ) {
                $errors[] = "tag 54: จำนวนเงินไม่ถูกต้อง \"{$rawAmount}\"";
            } elseif (strlen($rawAmount) > 13) {
                $errors[] = "tag 54: จำนวนเงินยาวเกิน 13 ตัวอักษร \"{$rawAmount}\"";
            } elseif ((float) $rawAmount > self::MAX_AMOUNT) {
                $errors[] = 'tag 54: จำนวนเงินเกินขีดจำกัด (สูงสุด '
                    . self::MAX_AMOUNT_TEXT . " บาท) \"{$rawAmount}\"";
            } else {
                $amount = $rawAmount;
            }
        }

        $merchantName = $map['59'] ?? null;
        $city = $map['60'] ?? null;
        if ($merchantName !== null) {
            if (strlen($merchantName) > 25) {
                $errors[] = "tag 59: merchantName ยาวเกิน 25 ตัวอักษร \"{$merchantName}\"";
            }
            if (preg_match('/^[\x20-\x7E]+$/D', $merchantName) !== 1) {
                $errors[] = "tag 59: merchantName ต้องเป็นภาษาอังกฤษ/ASCII เท่านั้น \"{$merchantName}\"";
            }
        }
        if ($city !== null) {
            if (strlen($city) > 15) {
                $errors[] = "tag 60: city ยาวเกิน 15 ตัวอักษร \"{$city}\"";
            }
            if (preg_match('/^[\x20-\x7E]+$/D', $city) !== 1) {
                $errors[] = "tag 60: city ต้องเป็นภาษาอังกฤษ/ASCII เท่านั้น \"{$city}\"";
            }
        }

        $receiver = new Receiver();
        $ref1 = null;
        $ref2 = null;
        $merchantErrors = [];

        try {
            $merchant = self::readMerchantAccount($map);
            $receiver = $merchant['receiver'];
            $ref1 = $merchant['ref1'];
            $ref2 = $merchant['ref2'];
            $merchantErrors = $merchant['errors'];
        } catch (TlvException $error) {
            $merchantErrors = ['merchant account เสีย: ' . $error->getMessage()];
        }
        $errors = array_merge($errors, $merchantErrors);

        $type = $hasPromptPay ? 'promptpay' : ($hasBillPayment ? 'bill-payment' : 'unknown');

        return new ParsedQr(
            raw: $payload,
            valid: $errors === [],
            errors: $errors,
            type: $type,
            isDynamic: ($map['01'] ?? null) === '12',
            amount: $amount,
            currency: $map['53'] ?? null,
            receiver: $receiver,
            ref1: $ref1,
            ref2: $ref2,
            merchantName: $merchantName,
            city: $city,
            tags: $tags,
        );
    }

    /**
     * Validate a payload without inspecting the whole parsed object.
     */
    public static function validate(string $payload): ValidationResult
    {
        $parsed = self::parse($payload);

        return new ValidationResult($parsed->valid, $parsed->errors);
    }

    /**
     * @param array<string, mixed> $input
     */
    private static function buildPromptPay(array $input): string
    {
        $field = self::anyIdField($input['id'] ?? null);
        $hasAmount = array_key_exists('amount', $input);

        $tags = [
            ['00', '01'],
            ['01', $hasAmount ? '12' : '11'],
            [
                '29',
                Tlv::encode([
                    ['00', self::PROMPTPAY_AID],
                    [$field['tag'], $field['value']],
                ]),
            ],
            ['53', '764'],
        ];

        if ($hasAmount) {
            $tags[] = ['54', self::formatAmount($input['amount'])];
        }
        $tags[] = ['58', 'TH'];

        $merchantName = $input['merchantName'] ?? null;
        if ($merchantName !== null && $merchantName !== '') {
            self::assertString('merchantName', $merchantName);
            self::assertAscii('merchantName', $merchantName);
            self::assertMaxLength('merchantName', $merchantName, 25);
            $tags[] = ['59', $merchantName];
        }

        $city = $input['city'] ?? null;
        if ($city !== null && $city !== '') {
            self::assertString('city', $city);
            self::assertAscii('city', $city);
            self::assertMaxLength('city', $city, 15);
            $tags[] = ['60', $city];
        }

        return Crc::withCrc(Tlv::encode($tags));
    }

    /**
     * @param array<string, mixed> $input
     */
    private static function buildBillPayment(array $input): string
    {
        $rawBillerId = $input['billerId'] ?? null;
        $ref1 = $input['ref1'] ?? null;
        self::assertString('billerId', $rawBillerId);
        self::assertString('ref1', $ref1);

        $billerId = self::stripIdSeparators($rawBillerId);
        if (preg_match('/^\d{13,15}$/D', $billerId) !== 1) {
            throw new InvalidArgumentException(
                "Biller ID ไม่ถูกต้อง: \"{$rawBillerId}\" (ต้องเป็น 13–15 หลัก)",
            );
        }

        self::assertRequired('ref1', $ref1);
        self::assertAscii('ref1', $ref1);
        self::assertMaxLength('ref1', $ref1, 20);

        $ref2 = $input['ref2'] ?? null;
        $hasRef2 = $ref2 !== null && $ref2 !== '';
        if ($hasRef2) {
            self::assertString('ref2', $ref2);
            self::assertAscii('ref2', $ref2);
            self::assertMaxLength('ref2', $ref2, 20);
        }

        $billTags = [
            ['00', self::BILL_PAYMENT_AID],
            ['01', $billerId],
            ['02', $ref1],
        ];
        if ($hasRef2) {
            $billTags[] = ['03', $ref2];
        }

        $tags = [
            ['00', '01'],
            ['01', array_key_exists('amount', $input) ? '12' : '11'],
            ['30', Tlv::encode($billTags)],
            ['53', '764'],
        ];

        if (array_key_exists('amount', $input)) {
            $tags[] = ['54', self::formatAmount($input['amount'])];
        }
        $tags[] = ['58', 'TH'];

        $merchantName = $input['merchantName'] ?? null;
        if ($merchantName !== null && $merchantName !== '') {
            self::assertString('merchantName', $merchantName);
            self::assertAscii('merchantName', $merchantName);
            self::assertMaxLength('merchantName', $merchantName, 25);
            $tags[] = ['59', $merchantName];
        }

        $city = $input['city'] ?? null;
        if ($city !== null && $city !== '') {
            self::assertString('city', $city);
            self::assertAscii('city', $city);
            self::assertMaxLength('city', $city, 15);
            $tags[] = ['60', $city];
        }

        return Crc::withCrc(Tlv::encode($tags));
    }

    /**
     * Parse and validate the nested receiver account inside tag 29 or tag 30.
     *
     * @param array<string, string> $map
     *
     * @return array{receiver: Receiver, ref1: ?string, ref2: ?string, errors: list<string>}
     */
    private static function readMerchantAccount(array $map): array
    {
        $errors = [];
        $mobile = null;
        $nationalId = null;
        $ewalletId = null;
        $billerId = null;
        $ref1 = null;
        $ref2 = null;

        if (array_key_exists('29', $map)) {
            $anyTags = Tlv::parse($map['29']);
            self::checkSubTagDuplicates('tag 29', $anyTags, $errors);
            $anyId = Tlv::toTagMap($anyTags);

            $aid = $anyId['00'] ?? null;
            if ($aid !== self::PROMPTPAY_AID) {
                $errors[] = 'tag 29: ไม่รู้จัก AID "' . ($aid ?? '') . '"';
            }
            $mobile = $anyId['01'] ?? null;
            $nationalId = $anyId['02'] ?? null;
            $ewalletId = $anyId['03'] ?? null;

            $hasAccount = ($mobile !== null && $mobile !== '')
                || ($nationalId !== null && $nationalId !== '')
                || ($ewalletId !== null && $ewalletId !== '');
            if (!$hasAccount) {
                $errors[] = 'tag 29: ไม่พบข้อมูลบัญชีผู้รับ';
            }
            if (
                $mobile !== null && $mobile !== ''
                && preg_match('/^0066\d{9}$/D', $mobile) !== 1
            ) {
                $errors[] = "tag 29: เบอร์มือถือไม่ถูกต้อง \"{$mobile}\"";
            }
            if (
                $nationalId !== null && $nationalId !== ''
                && preg_match('/^\d{13}$/D', $nationalId) !== 1
            ) {
                $errors[] = "tag 29: เลข 13 หลักไม่ถูกต้อง \"{$nationalId}\"";
            }
            if (
                $ewalletId !== null && $ewalletId !== ''
                && preg_match('/^\d{15}$/D', $ewalletId) !== 1
            ) {
                $errors[] = "tag 29: e-Wallet ID ไม่ถูกต้อง \"{$ewalletId}\"";
            }
        }

        if (array_key_exists('30', $map)) {
            $billTags = Tlv::parse($map['30']);
            self::checkSubTagDuplicates('tag 30', $billTags, $errors);
            $billPayment = Tlv::toTagMap($billTags);

            $aid = $billPayment['00'] ?? null;
            if ($aid !== self::BILL_PAYMENT_AID) {
                $errors[] = 'tag 30: ไม่รู้จัก AID "' . ($aid ?? '') . '"';
            }
            $billerId = $billPayment['01'] ?? null;
            $ref1 = $billPayment['02'] ?? null;
            $ref2 = $billPayment['03'] ?? null;

            if (
                $billerId === null || $billerId === ''
                || preg_match('/^\d{13,15}$/D', $billerId) !== 1
            ) {
                $errors[] = 'tag 30: Biller ID ไม่ถูกต้อง';
            }
            if ($ref1 === null || $ref1 === '') {
                $errors[] = 'tag 30: ไม่พบ ref1';
            } else {
                if (preg_match('/^[\x20-\x7E]+$/D', $ref1) !== 1) {
                    $errors[] = "tag 30: ref1 ต้องเป็นภาษาอังกฤษ/ASCII เท่านั้น \"{$ref1}\"";
                }
                if (strlen($ref1) > 20) {
                    $errors[] = 'tag 30: ref1 ยาวเกิน 20 ตัวอักษร';
                }
            }
            if ($ref2 !== null && $ref2 !== '') {
                if (preg_match('/^[\x20-\x7E]+$/D', $ref2) !== 1) {
                    $errors[] = "tag 30: ref2 ต้องเป็นภาษาอังกฤษ/ASCII เท่านั้น \"{$ref2}\"";
                }
                if (strlen($ref2) > 20) {
                    $errors[] = 'tag 30: ref2 ยาวเกิน 20 ตัวอักษร';
                }
            }
        }

        return [
            'receiver' => new Receiver($mobile, $nationalId, $ewalletId, $billerId),
            'ref1' => $ref1,
            'ref2' => $ref2,
            'errors' => $errors,
        ];
    }

    /**
     * @param list<TlvTag> $tags
     * @param list<string> $errors
     */
    private static function checkSubTagDuplicates(string $prefix, array $tags, array &$errors): void
    {
        $seen = [];
        foreach ($tags as $tag) {
            if (array_key_exists($tag->id, $seen)) {
                $errors[] = "{$prefix}: พบ sub-tag {$tag->id} ซ้ำ";
            }
            $seen[$tag->id] = true;
        }
    }

    /**
     * @return array{tag: string, value: string}
     */
    private static function anyIdField(mixed $id): array
    {
        self::assertString('id', $id);
        $digits = self::stripIdSeparators($id);

        if (preg_match('/^(0\d{9}|66\d{9}|0066\d{9})$/D', $digits) === 1) {
            return ['tag' => '01', 'value' => self::normalizeMobile($digits)];
        }
        if (preg_match('/^\d{13}$/D', $digits) === 1) {
            return ['tag' => '02', 'value' => $digits];
        }
        if (preg_match('/^\d{15}$/D', $digits) === 1) {
            return ['tag' => '03', 'value' => $digits];
        }

        throw new InvalidArgumentException(
            "PromptPay ID ไม่ถูกต้อง: \"{$id}\" (รองรับเบอร์มือถือ, เลข 13 หลัก, หรือ e-Wallet 15 หลัก)",
        );
    }

    private static function normalizeMobile(string $raw): string
    {
        $digits = self::stripIdSeparators($raw);

        if (preg_match('/^0066\d{9}$/D', $digits) === 1) {
            return $digits;
        }
        if (preg_match('/^66\d{9}$/D', $digits) === 1) {
            return '00' . $digits;
        }
        if (preg_match('/^0\d{9}$/D', $digits) === 1) {
            return '0066' . substr($digits, 1);
        }

        throw new InvalidArgumentException(
            "เบอร์มือถือไม่ถูกต้อง: \"{$raw}\" (ต้องเป็น 10 หลัก ขึ้นต้นด้วย 0 หรือ +66 ตามด้วย 9 หลัก)",
        );
    }

    private static function stripIdSeparators(string $input): string
    {
        $stripped = preg_replace(self::ID_SEPARATOR, '', $input);

        return $stripped ?? $input;
    }

    /**
     * Format a baht amount as an EMVCo tag 54 value without floating-point
     * rounding for string input.
     */
    private static function formatAmount(mixed $amount): string
    {
        if (is_int($amount)) {
            if ($amount <= 0) {
                throw new InvalidArgumentException(
                    "จำนวนเงินไม่ถูกต้อง: {$amount} (ต้องมากกว่า 0)",
                );
            }

            return self::assertAmountLength($amount . '.00', (string) $amount);
        }

        if (is_float($amount)) {
            if (!is_finite($amount) || $amount <= 0) {
                throw new InvalidArgumentException(
                    'จำนวนเงินไม่ถูกต้อง: ' . self::stringify($amount) . ' (ต้องมากกว่า 0)',
                );
            }

            $formatted = self::assertFormattedAmount(
                sprintf('%.2F', $amount),
                self::stringify($amount),
            );
            if (abs((float) $formatted - $amount) > 1e-9) {
                throw new InvalidArgumentException(
                    'จำนวนเงินมีทศนิยมเกิน 2 ตำแหน่ง: ' . self::stringify($amount),
                );
            }
            if ((float) $formatted <= 0) {
                throw new InvalidArgumentException(
                    'จำนวนเงินต้องมากกว่า 0: ' . self::stringify($amount),
                );
            }

            return self::assertAmountLength($formatted, self::stringify($amount));
        }

        if (is_string($amount)) {
            $trimmed = trim($amount);
            $plain = preg_match('/^\d+(\.\d{1,2})?$/D', $trimmed) === 1;
            $grouped = preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/D', $trimmed) === 1;
            if (!$plain && !$grouped) {
                throw new InvalidArgumentException(
                    "จำนวนเงินไม่ถูกต้อง: \"{$amount}\" (ต้องเป็นตัวเลขมากกว่า 0, คั่นหลักพันด้วย comma เป็นกลุ่มละ 3 หลัก, ทศนิยมไม่เกิน 2 ตำแหน่ง)",
                );
            }

            $normalized = str_replace(',', '', $trimmed);
            $parts = explode('.', $normalized, 2);
            $integerPart = ltrim($parts[0], '0');
            if ($integerPart === '') {
                $integerPart = '0';
            }
            $fractionPart = str_pad($parts[1] ?? '', 2, '0', STR_PAD_RIGHT);
            if ($integerPart === '0' && $fractionPart === '00') {
                throw new InvalidArgumentException(
                    "จำนวนเงินไม่ถูกต้อง: \"{$amount}\" (ต้องมากกว่า 0)",
                );
            }

            return self::assertAmountLength(
                $integerPart . '.' . $fractionPart,
                $amount,
            );
        }

        throw new InvalidArgumentException(
            'จำนวนเงินไม่ถูกต้อง: ' . self::stringify($amount),
        );
    }

    /** Guard against exponential/Infinity values from float formatting. */
    private static function assertFormattedAmount(string $formatted, string $original): string
    {
        if (preg_match('/^\d+\.\d{2}$/D', $formatted) !== 1) {
            throw new InvalidArgumentException(
                'จำนวนเงินเกินขีดจำกัดของ QR (สูงสุด ' . self::MAX_AMOUNT_TEXT
                    . " บาท): {$original}",
            );
        }

        return $formatted;
    }

    /** EMVCo tag 54 accepts at most 13 characters, e.g. `9999999999.99`. */
    private static function assertAmountLength(string $formatted, string $original): string
    {
        if (strlen($formatted) > 13) {
            throw new InvalidArgumentException(
                'จำนวนเงินเกินขีดจำกัดของ QR (สูงสุด ' . self::MAX_AMOUNT_TEXT
                    . " บาท): {$original}",
            );
        }

        return $formatted;
    }

    /** EMVCo tag 59/60 are `ans` (ASCII) only. */
    private static function assertAscii(string $label, string $value): void
    {
        if (preg_match('/^[\x20-\x7E]+$/D', $value) !== 1) {
            throw new InvalidArgumentException(
                "{$label} ต้องเป็นภาษาอังกฤษ/ASCII เท่านั้น: \"{$value}\"",
            );
        }
    }

    private static function assertMaxLength(string $label, string $value, int $max): void
    {
        if (strlen($value) > $max) {
            throw new InvalidArgumentException("{$label} ยาวเกิน {$max} ตัวอักษร");
        }
    }

    private static function assertRequired(string $label, string $value): void
    {
        if ($value === '') {
            throw new InvalidArgumentException("{$label} ห้ามว่าง");
        }
    }

    /** @phpstan-assert string $value */
    private static function assertString(string $label, mixed $value): void
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException("{$label} ต้องเป็น string");
        }
    }

    private static function stringify(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return get_debug_type($value);
    }
}
