<?php

declare(strict_types=1);

namespace NetParamad\PromptPay;

/**
 * Build a PromptPay QR payload with a CRC.
 *
 * - `id` = mobile number / 13-digit national id / 15-digit e-Wallet → PromptPay AnyID
 * - `billerId` + `ref1` (+ optional `ref2`) → Bill Payment
 *
 * @param array<string, mixed> $input
 *
 * @throws \InvalidArgumentException when a value is invalid
 *
 * @see PromptPay::generate()
 */
function generate(array $input): string
{
    return PromptPay::generate($input);
}

/**
 * Parse a payload into a ParsedQr object.
 *
 * Malformed payloads never throw: the result has `valid: false` and an
 * `errors` list.
 *
 * @see PromptPay::parse()
 */
function parse(string $payload): ParsedQr
{
    return PromptPay::parse($payload);
}

/**
 * Validate a payload without inspecting the whole parsed object.
 *
 * @see PromptPay::validate()
 */
function validate(string $payload): ValidationResult
{
    return PromptPay::validate($payload);
}
