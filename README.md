[TH](README.th.md) | EN

# tool-promptpay (PHP)

PromptPay QR — a zero-dependency PHP library for building and reading Thai QR Payment payloads.

This is the PHP package of [tool-promptpay](https://github.com/NetParamad/tool-promptpay).
It produces the EMVCo TLV payload string only; rendering the QR image is left to a
dedicated QR library. Both implementations are verified against the same
language-neutral [conformance vectors](tests/fixtures/vectors.json).

- Author: Paramad Choocherdrattana (NetParamad)
- GitHub: <https://github.com/NetParamad/tool-promptpay-php>

## Features

- **PromptPay AnyID QR** — mobile number, 13-digit national/tax ID, or 15-digit e-Wallet
- **Bill Payment QR** — tag 30 with Biller ID, `ref1`, optional `ref2`, and amount
- **Fixed or open amount** — omit `amount` to let the payer enter it
- **Flexible amount input** — `int`, `float`, or decimal string, including grouped `"1,250.50"`
- **Parse payloads** — typed fields, top-level tag access, CRC and structure checks
- **Validate only** — `validate()` returns `{ valid, errors }` without the parsed object
- **CRC-16/CCITT-FALSE helpers** — `crc16()`, `verify()`, and `withCrc()`
- **Safe defaults** — invalid input throws `InvalidArgumentException`; `parse()` never throws
- **Zero runtime dependencies** — PHP 8.1+ with no extensions or packages required

## Install

```bash
composer require netparamad/tool-promptpay
```

Requires **PHP >= 8.1**.

## Usage

### Build a PromptPay QR payload

```php
<?php

use NetParamad\PromptPay\PromptPay;

// Dynamic QR — amount is embedded (300.00 baht)
$payload = PromptPay::generate(['id' => '0812345678', 'amount' => 300]);

// Static QR — the payer enters the amount
$openAmount = PromptPay::generate(['id' => '0812345678']);

// Amounts can also be decimal strings, including grouped baht
$payload = PromptPay::generate(['id' => '0812345678', 'amount' => '1,250.50']);
```

`id` is detected automatically:

| Type | Examples |
| --- | --- |
| Mobile number | `0812345678`, `081-234-5678`, `+66 81 234 5678`, `66812345678` |
| National / tax ID, 13 digits | `1234567890123` |
| e-Wallet, 15 digits | `123456789012345` |

Pass the returned string to any PHP QR code renderer. This package does not draw QR
images, call bank APIs, store data, or require a key.

### Parse a QR payload

```php
use NetParamad\PromptPay\PromptPay;

$qr = PromptPay::parse($payload);

$qr->valid;                  // true
$qr->errors;                 // []
$qr->type;                   // 'promptpay' | 'bill-payment' | 'unknown'
$qr->isDynamic;              // true when an amount is fixed
$qr->amount;                 // '300.00' — decimal string, not a float
$qr->receiver->mobile;       // '0066812345678'
$qr->get('54');              // '300.00' — raw top-level tag access
```

`parse()` returns a `ParsedQr` object for every string input. A broken payload has
`valid === false` and a list of Thai `errors`; it does not throw.

### Validate only

```php
use NetParamad\PromptPay\PromptPay;

$result = PromptPay::validate($payload);

if (!$result->valid) {
    // e.g. ['tag 63: CRC ไม่ถูกต้อง']
    var_dump($result->errors);
}
```

### Bill Payment

```php
use NetParamad\PromptPay\PromptPay;

$payload = PromptPay::generate([
    'billerId' => '1234567890123', // 13–15 digits
    'ref1' => 'INV001',             // up to 20 characters, ASCII only
    'ref2' => 'CUSTOMER01',         // optional, up to 20 characters, ASCII only
    'amount' => 1250.5,
]);

$qr = PromptPay::parse($payload);
$qr->type;              // 'bill-payment'
$qr->receiver->billerId;
$qr->ref1;
$qr->ref2;
```

## API

### `PromptPay::generate(array $input): string`

Builds the payload and appends the `63 04` CRC tag.

```php
// PromptPay input
[
    'id' => '0812345678',        // mobile / 13 digits / 15 digits
    'amount' => 300,             // optional: int|float|string, at most 2 decimals
    'merchantName' => 'Shop',    // optional: at most 25 ASCII characters
    'city' => 'Bangkok',         // optional: at most 15 ASCII characters
]

// Bill Payment input
[
    'billerId' => '1234567890123', // 13–15 digits
    'ref1' => 'INV001',            // required, at most 20 ASCII characters
    'ref2' => 'CUSTOMER01',        // optional, at most 20 ASCII characters
    'amount' => 1250.5,            // optional: int|float|string
    'merchantName' => 'Shop',
    'city' => 'Bangkok',
]
```

Invalid domain input throws `InvalidArgumentException` with a Thai message, for
example `เบอร์มือถือไม่ถูกต้อง: "123"`. Passing a non-array is a PHP `TypeError`.

### `PromptPay::parse(string $payload): ParsedQr`

| Property | Type | Meaning |
| --- | --- | --- |
| `$raw` | `string` | Original payload |
| `$valid` | `bool` | No validation errors |
| `$errors` | `list<string>` | Human-readable Thai errors |
| `$type` | `string` | `'promptpay'`, `'bill-payment'`, or `'unknown'` |
| `$isDynamic` | `bool` | Tag 01 is `'12'` |
| `$amount` | `?string` | Decimal string as found in tag 54, e.g. `'300.00'` |
| `$currency` | `?string` | `'764'` (THB) for a valid payload |
| `$receiver` | `Receiver` | Readonly nullable `mobile`, `nationalId`, `ewalletId`, `billerId` |
| `$ref1`, `$ref2` | `?string` | Bill Payment references |
| `$merchantName`, `$city` | `?string` | Merchant fields from tags 59/60 |
| `$tags` | `list<TlvTag>` | Top-level tags: readonly `id`, `length` (int), `value` |
| `get(string $id)` | `?string` | Value of a top-level tag; `null` when absent |

### `PromptPay::validate(string $payload): ValidationResult`

A shortcut when you only need the result. The returned readonly object exposes
`$valid` (`bool`) and `$errors` (`list<string>`).

### Error contract

| Call | Contract |
| --- | --- |
| `PromptPay::generate($input)` | Throws `InvalidArgumentException` for invalid values (Thai message). |
| `PromptPay::parse($payload)` / `PromptPay::validate($payload)` | Never throw for a string payload; failures are `$valid === false` plus `$errors`. |
| `Tlv::encodeTag()` / `Tlv::encode()` | Throw `TlvException`, which extends `InvalidArgumentException`. |

Error messages are human-readable Thai. Do not branch on message text — catch the
exception type, or check `valid` and `errors`.

### Amounts

- Input accepts `int`, `float`, or `string`. String amounts may use properly grouped
  commas (`'1,250.50'`); `'1,2,3'`, `'12,34.5'`, and spaces inside the number are rejected.
- String input is normalised without floating-point arithmetic. Use a decimal string
  when exactness matters, e.g. an amount read from a database.
- Parsed `$qr->amount` is always a **decimal string** (`'300.00'`), never a float.
- The maximum amount is `9,999,999,999.99` baht (tag 54 is limited to 13 characters).

### Low-level helpers

| Method | Purpose |
| --- | --- |
| `Crc::crc16(string $value): string` | CRC-16/CCITT-FALSE as four uppercase hex characters |
| `Crc::verify(string $payload): bool` | Check the trailing `63 04` CRC tag |
| `Crc::withCrc(string $payload): string` | Append or replace the CRC tag |
| `Tlv::encodeTag(string $id, string $value): string` | Encode one TLV tag |
| `Tlv::encode(list<array{string, string}> $tags): string` | Encode `[id, value]` pairs in order |
| `Tlv::parse(string $payload): list<TlvTag>` | Split a payload into top-level tags; throws `TlvException` |
| `Tlv::toTagMap(list<TlvTag> $tags): array` | Turn a tag list into an `id => value` map (last duplicate wins) |

These mirror the npm helpers `crc16`, `verifyCrc`, `withCrc`, `encodeTag`, `encodeTlv`,
`parseTlv`, and `toTagMap`.

## Conformance

The test suite runs the shared language-neutral vectors in
[`tests/fixtures/vectors.json`](tests/fixtures/vectors.json). They are kept
byte-for-byte identical to
[`conformance/vectors.json`](https://github.com/NetParamad/tool-promptpay/blob/main/conformance/vectors.json)
in the npm repository. Update both copies together when the contract changes.

## Tech stack

| Area | Choice |
| --- | --- |
| Language | PHP 8.1+ (`declare(strict_types=1)`) |
| Runtime dependencies | None |
| Autoloading | Composer PSR-4, `NetParamad\PromptPay\` → `src/` |
| Tests | [PHPUnit](https://phpunit.de/) 10/11 |
| Standard | EMVCo Merchant-Presented QR + Thai QR Payment |

## Project structure

```
src/
  PromptPay.php       generate / parse / validate
  ParsedQr.php        readonly result object
  Receiver.php        receiver account fields
  ValidationResult.php
  Tlv.php             TLV encode/decode
  TlvTag.php
  TlvException.php
  Crc.php             CRC-16/CCITT-FALSE helpers
tests/
  PromptPayTest.php   runtime behaviour and error contract
  ConformanceTest.php shared vectors
  fixtures/vectors.json
```

## Development

Requirements: **PHP >= 8.1**, **Composer**, and PHPUnit via dev dependencies.

```bash
git clone https://github.com/NetParamad/tool-promptpay-php.git
cd tool-promptpay-php
composer install
composer test
```

CI runs the suite on PHP 8.1 through 8.5.

## Caveats

- `merchantName` / `city` / `ref1` / `ref2` must be ASCII — EMVCo defines these tags
  as `ans`, so Thai text is rejected rather than emitted as a QR scanners may misread.
- Data from `parse()` comes **from the QR**, not from a payment confirmation — verify
  with the bank or payment provider.
- A valid CRC does not make a QR business-valid; verify the amount and receiver on
  the server before paying.

## License

MIT (see [LICENSE](LICENSE)).
