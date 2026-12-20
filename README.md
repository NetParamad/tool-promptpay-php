[EN](README.md) | [TH](README.th.md)

<h1 align="center">tool-promptpay (PHP)</h1>

<p align="center">
  PromptPay QR — a zero-dependency payload library for building and reading Thai QR Payment payloads.
</p>

<p align="center">
  <a href="https://packagist.org/packages/netparamad/tool-promptpay"><strong>packagist.org/packages/netparamad/tool-promptpay</strong></a>
</p>

<p align="center">
  JavaScript / TypeScript version: <a href="https://github.com/NetParamad/tool-promptpay"><strong>NetParamad/tool-promptpay</strong></a>
</p>

<p align="center">
  <a href="#overview">Overview</a> ·
  <a href="#features">Features</a> ·
  <a href="#install">Install</a> ·
  <a href="#quick-start">Quick start</a> ·
  <a href="#usage">Usage</a> ·
  <a href="#api">API</a> ·
  <a href="#tech-stack">Tech stack</a> ·
  <a href="#project-structure">Structure</a> ·
  <a href="#development">Development</a> ·
  <a href="#caveats">Caveats</a>
</p>

---

## Overview

`tool-promptpay` builds and reads PromptPay QR payloads — the EMVCo TLV string behind a Thai QR Payment code. It does **not** render the QR image; pass the payload to any PHP QR library.

This is the PHP package of the npm library [tool-promptpay](https://github.com/NetParamad/tool-promptpay). It is zero-dependency at runtime, written for PHP 8.1+ with strict types and PSR-4 autoloading, and exposes a function-first API that mirrors the JavaScript package. Both implementations are checked against the same language-neutral [conformance vectors](#conformance).

```php
use function NetParamad\PromptPay\generate;

$payload = generate(['id' => '0812345678', 'amount' => 300]);
// '00020101021229370016A0000006770101110113006681234567853037645406300.005802TH6304B12B'
```

- Author: Paramad Choocherdrattana (NetParamad)
- GitHub: <https://github.com/NetParamad/tool-promptpay-php>
- Packagist: <https://packagist.org/packages/netparamad/tool-promptpay>
- npm: <https://www.npmjs.com/package/tool-promptpay>

## Features

- **Build PromptPay AnyID QRs** — mobile number, national ID / tax ID (13 digits), or e-Wallet ID (15 digits), auto-detected from one `id` field.
- **Bill Payment QRs** — tag 30 with Biller ID, `ref1`, optional `ref2`, and amount.
- **Fixed or open amount** — pass `amount` for a dynamic QR; omit it and the payer enters the amount.
- **Flexible amount input** — `int`, `float`, or `string`, including `'1,250.50'` from a form.
- **Parse any payload** — TLV tags, CRC, currency, receiver, refs, merchant name and city, plus raw `get(tag)` access.
- **Validate only** — `validate()` returns a `ValidationResult` with `valid` and `errors` without building the full object.
- **CRC-16/CCITT-FALSE helpers** — `Crc::crc16()`, `Crc::verify()`, and `Crc::withCrc()` for payloads you assemble yourself.
- **Safe defaults** — invalid input throws `InvalidArgumentException`; `parse()` never throws.
- **Spec checks** — verifies top-level structure, duplicate tags, CRC, currency, point-of-initiation/country tags, tag 29/30 exclusivity, receiver format, tag 54 length, and ASCII merchant/reference fields.
- **Function-first API** — call `generate()`, `parse()`, and `validate()` through namespaced functions; the `PromptPay` class remains available for callers who prefer static methods.
- **Regression-locked output** — golden and shared conformance tests pin generated payloads, so an accidental format change fails CI.
- **Money-safe parsing** — parsed amounts are returned as decimal strings, never floats.

## Install

```bash
composer require netparamad/tool-promptpay
```

Requires **PHP 8.1+**. There are no runtime dependencies or required extensions.

## Quick start

A complete script — the returned payload is the string you hand to a QR renderer:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use function NetParamad\PromptPay\generate;

$payload = generate(['id' => '0812345678', 'amount' => 300]);

echo $payload;
// 00020101021229370016A0000006770101110113006681234567853037645406300.005802TH6304B12B
```

More runnable examples are in [`examples/`](examples): `quickstart.php` shows build → parse → validate, and `render-qr.php` turns the payload into an SVG with BaconQrCode.

## Usage

### Build a PromptPay QR

```php
use function NetParamad\PromptPay\generate;

// QR with a fixed amount
$payload = generate(['id' => '0812345678', 'amount' => 300]);

// QR where the payer enters the amount
$openAmount = generate(['id' => '0812345678']);

// amount also accepts a string
generate(['id' => '0812345678', 'amount' => '1,250.50']);
```

`id` is auto-detected:

| Type | Examples |
| --- | --- |
| Mobile number | `0812345678`, `081-234-5678`, `+66812345678`, `66812345678` |
| National ID / Tax ID (13 digits) | `1234567890123` |
| e-Wallet ID (15 digits) | `123456789012345` |

### Turn the payload into a QR image

Rendering is intentionally not part of this package — pick the QR library that fits your project. Always render the string returned by `generate()`; never hand-build the payload.

| Environment | Renderer |
| --- | --- |
| PHP 8.1+ — SVG | [`bacon/bacon-qr-code`](https://github.com/Bacon/BaconQrCode) → `Writer::writeString()` |
| PHP 8.1+ — PNG via GD | `bacon/bacon-qr-code` → `GDLibRenderer` |
| PHP 8.2+ — SVG / PNG | [`chillerlan/php-qrcode`](https://github.com/chillerlan/php-qrcode) → `QRCode::render()` |

PHP 8.1+ with SVG (BaconQrCode):

```bash
composer require bacon/bacon-qr-code
```

```php
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use function NetParamad\PromptPay\generate;

$payload = generate(['id' => '0812345678', 'amount' => 300]);

$renderer = new ImageRenderer(
    new RendererStyle(300),
    new SvgImageBackEnd(),
);
$writer = new Writer($renderer);

$svg = $writer->writeString($payload);
file_put_contents('promptpay-qr.svg', $svg);
```

PNG via GD (requires `ext-gd`):

```php
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

$writer = new Writer(new GDLibRenderer(300));
$writer->writeFile($payload, 'promptpay-qr.png');
```

A runnable SVG example is in [`examples/render-qr.php`](examples/render-qr.php).

### Parse a QR payload

```php
use function NetParamad\PromptPay\parse;

$qr = parse($payload);

$qr->valid                 // true
$qr->type                  // 'promptpay' | 'bill-payment' | 'unknown'
$qr->amount                // '300.00' — decimal string
$qr->receiver->mobile      // '0066812345678'
$qr->get('54')             // '300.00' — raw tag access
```

`parse()` never throws. A broken payload returns `valid === false` with Thai error messages in `$qr->errors`.

### Validate only

```php
use function NetParamad\PromptPay\validate;

$result = validate($payload);

if (!$result->valid) {
    var_dump($result->errors); // ['tag 63: CRC ไม่ถูกต้อง']
}
```

### Bill Payment

```php
use function NetParamad\PromptPay\generate;

$payload = generate([
    'billerId' => '1234567890123', // 13–15 digits
    'ref1' => 'INV001',            // up to 20 characters, ASCII only
    'ref2' => 'CUSTOMER01',        // optional, ASCII only
    'amount' => 1250.5,
]);
```

## API

The primary API is three namespaced functions. They delegate to the `PromptPay` class and its readonly result objects.

```php
use function NetParamad\PromptPay\generate;
use function NetParamad\PromptPay\parse;
use function NetParamad\PromptPay\validate;
```

### `generate(array $input): string`

Builds a payload and appends the `63 04` CRC tag.

```php
// PromptPay input
[
    'id' => '0812345678',        // mobile number / 13 digits / 15 digits
    'amount' => 300,             // optional: int|float|string, at most 2 decimal places
    'merchantName' => 'Shop',    // optional: up to 25 characters, ASCII only
    'city' => 'Bangkok',         // optional: up to 15 characters, ASCII only
]

// Bill Payment input
[
    'billerId' => '1234567890123', // 13–15 digits
    'ref1' => 'INV001',            // required, up to 20 characters, ASCII only
    'ref2' => 'CUSTOMER01',        // optional, up to 20 characters, ASCII only
    'amount' => 1250.5,            // optional: int|float|string
    'merchantName' => 'Shop',
    'city' => 'Bangkok',
]
```

Invalid input throws `InvalidArgumentException` with a Thai message, for example `เบอร์มือถือไม่ถูกต้อง: "123"`. Passing a non-array is a PHP `TypeError`.

Prefer the class? `PromptPay::generate($input)` is equivalent to `generate($input)`.

### `parse(string $payload): ParsedQr`

| Property | Type | Meaning |
| --- | --- | --- |
| `$raw` | `string` | Original payload |
| `$valid` | `bool` | No validation errors |
| `$errors` | `list<string>` | Human-readable Thai errors |
| `$type` | `string` | `'promptpay'`, `'bill-payment'`, or `'unknown'` |
| `$isDynamic` | `bool` | Tag 01 is `'12'` (amount is fixed) |
| `$amount` | `?string` | Decimal string as found in tag 54, e.g. `'300.00'` |
| `$currency` | `?string` | `'764'` (THB) for a valid payload |
| `$receiver` | `Receiver` | Readonly nullable `mobile`, `nationalId`, `ewalletId`, `billerId` |
| `$ref1`, `$ref2` | `?string` | Bill Payment references |
| `$merchantName`, `$city` | `?string` | Merchant fields from tags 59/60 |
| `$tags` | `list<TlvTag>` | Top-level tags: readonly `id`, `length` (int), `value` |
| `get(string $id)` | `?string` | Value of a top-level tag; `null` when absent |

### `validate(string $payload): ValidationResult`

A shortcut when you only need the result. The returned readonly object exposes `$valid` (`bool`) and `$errors` (`list<string>`).

### Error contract

| Call | Contract |
| --- | --- |
| `generate($input)` | Throws `InvalidArgumentException` for invalid domain input (Thai message). |
| `parse($payload)` / `validate($payload)` | Never throw for a string payload; failures are reported as `$valid === false` plus `$errors`. |
| `Tlv::encodeTag()` / `Tlv::encode()` | Throw `TlvException` (extends `InvalidArgumentException`) when a tag id or declared length is invalid. |

Error messages are human-readable Thai. Do not branch on message text — catch the exception type, or check `valid` and `errors`.

String amounts also accept properly grouped commas: `'1,250.50'` and `'1250.50'` are valid; `'1,2,3'`, `'12,34.5'`, and spaces inside the number are rejected.

### Amounts

- Input accepts `int`, `float`, or `string`. String input is normalised without floating-point arithmetic, so use a decimal string when exactness matters (for example, an amount read from a database).
- Parsed `$qr->amount` is always a **decimal string** (`'300.00'`), never a float.
- The maximum amount is `9,999,999,999.99` baht (tag 54 is limited to 13 characters).

### Low-level helpers

| Method | Purpose |
| --- | --- |
| `Crc::crc16(string $value): string` | CRC-16/CCITT-FALSE as four uppercase hex characters |
| `Crc::verify(string $payload): bool` | Check the trailing `63 04` CRC tag |
| `Crc::withCrc(string $payload): string` | Append or replace the CRC tag |
| `Tlv::encodeTag(string $id, string $value): string` | Encode one TLV tag |
| `Tlv::encode(list<array{string, string}> $tags): string` | Encode a list of `[id, value]` pairs |
| `Tlv::parse(string $payload): list<TlvTag>` | Split a payload into top-level tags; throws `TlvException` |
| `Tlv::toTagMap(list<TlvTag> $tags): array` | Turn a tag list into an `id => value` map (last duplicate wins) |

These mirror the npm helpers `crc16`, `verifyCrc`, `withCrc`, `encodeTag`, `encodeTlv`, `parseTlv`, and `toTagMap`.

## Tech stack

| Area | Choice |
| --- | --- |
| Language | PHP 8.1+ (`declare(strict_types=1)`) |
| Runtime deps | None |
| Autoloading | Composer PSR-4 (`NetParamad\PromptPay\` → `src/`) + function file |
| Tests | [PHPUnit](https://phpunit.de/) 10/11 |
| Standard | EMVCo Merchant-Presented QR + Thai QR Payment |

## Project structure

```
src/
  functions.php     generate / parse / validate function API
  PromptPay.php     generate / parse / validate implementation, AnyID and Bill Payment
  ParsedQr.php      readonly parsed result
  Receiver.php      receiver account fields
  ValidationResult.php
  Tlv.php           TLV encode/decode, TlvException
  TlvTag.php
  TlvException.php
  Crc.php           CRC-16/CCITT-FALSE helpers
examples/
  quickstart.php    build, parse, and validate a payload
  render-qr.php     render the payload as SVG with BaconQrCode
tests/
  PromptPayTest.php   round-trips, edge cases, error contract
  FunctionsTest.php   namespaced function API
  ConformanceTest.php shared language-neutral vectors
  RenderQrTest.php    optional QR rendering example
  fixtures/vectors.json
README.md           English documentation
README.th.md        Thai documentation
```

## Development

Requirements: **PHP >= 8.1** and **Composer**.

```bash
git clone https://github.com/NetParamad/tool-promptpay-php.git
cd tool-promptpay-php
composer install
composer test
```

### Scripts

| Command | Description |
| --- | --- |
| `composer test` | Run the PHPUnit suite |
| `composer validate --strict` | Validate `composer.json` |
| `php examples/quickstart.php` | Run the quick-start example |
| `php examples/render-qr.php > promptpay-qr.svg` | Render an example payload as SVG (BaconQrCode is a dev dependency) |

### Conformance

The PHPUnit suite also runs `tests/fixtures/vectors.json` — language-neutral vectors shared with the npm package's [conformance vectors](https://github.com/NetParamad/tool-promptpay/blob/main/conformance/vectors.json). They are kept byte-for-byte identical, and CI verifies the two copies stay in sync. Update both copies together when the contract changes.

## Caveats

- `merchantName` / `city` / `ref1` / `ref2` must be ASCII — EMVCo defines these tags as `ans`, so Thai text is rejected rather than emitted as a QR that scanners may misread.
- Maximum amount is `9,999,999,999.99` baht (tag 54 is limited to 13 characters).
- Data from `parse()` comes **from the QR**, not from a payment confirmation — verify with the bank or payment provider.
- The library does not call bank APIs, store data, or require any key.
- A valid CRC does not make a QR business-valid; verify the amount and receiver on the server before paying.

## License

MIT (see [LICENSE](LICENSE)).
