TH | [EN](README.md)

# tool-promptpay (PHP)

PromptPay QR — ไลบรารี PHP แบบ zero dependency สำหรับสร้างและอ่าน payload ของ Thai QR Payment

เป็นแพ็กเกจ PHP ของ [tool-promptpay](https://github.com/NetParamad/tool-promptpay)
โดยสร้างเฉพาะ string ของ EMVCo TLV payload เท่านั้น การวาดรูป QR ใช้ไลบรารี QR
แยกต่างหาก ทั้งสองภาษาถูกตรวจด้วย [conformance vectors](tests/fixtures/vectors.json) ชุดเดียวกัน

- เจ้าของผลงาน: Paramad Choocherdrattana (NetParamad)
- GitHub: <https://github.com/NetParamad/tool-promptpay-php>

## ฟีเจอร์

- **PromptPay AnyID QR** — เบอร์มือถือ เลขบัตรประชาชน/เลขผู้เสียภาษี 13 หลัก หรือ e-Wallet 15 หลัก
- **Bill Payment QR** — tag 30 พร้อม Biller ID, `ref1`, `ref2` (ไม่บังคับ) และจำนวนเงิน
- **ระบุยอดหรือให้ผู้จ่ายกรอกเอง** — ไม่ใส่ `amount` เพื่อสร้าง QR แบบเปิดยอด
- **รับจำนวนเงินได้หลายแบบ** — `int`, `float` หรือ string รวมถึง `"1,250.50"`
- **อ่าน payload** — ฟิลด์ที่มีชนิดชัดเจน, อ่าน tag ระดับบนสุด, ตรวจ CRC และโครงสร้าง
- **ตรวจอย่างเดียว** — `validate()` คืน `{ valid, errors }` โดยไม่ต้องสร้าง object เต็ม
- **helper CRC-16/CCITT-FALSE** — `crc16()`, `verify()` และ `withCrc()`
- **ค่าเริ่มต้นที่ปลอดภัย** — input ผิด throw `InvalidArgumentException`; `parse()` ไม่ throw
- **ไม่มี dependency ตอน runtime** — PHP 8.1+ ไม่ต้องใช้ extension หรือแพ็กเกจเพิ่ม

## ติดตั้ง

```bash
composer require netparamad/tool-promptpay
```

ต้องใช้ **PHP >= 8.1**

## การใช้งาน

### สร้าง PromptPay QR payload

```php
<?php

use NetParamad\PromptPay\PromptPay;

// QR แบบระบุยอด (300.00 บาท)
$payload = PromptPay::generate(['id' => '0812345678', 'amount' => 300]);

// QR แบบให้ผู้จ่ายกรอกยอดเอง
$openAmount = PromptPay::generate(['id' => '0812345678']);

// จำนวนเงินเป็น string พร้อม comma ก็ได้
$payload = PromptPay::generate(['id' => '0812345678', 'amount' => '1,250.50']);
```

`id` ตรวจชนิดให้อัตโนมัติ:

| ชนิด | ตัวอย่าง |
| --- | --- |
| เบอร์มือถือ | `0812345678`, `081-234-5678`, `+66 81 234 5678`, `66812345678` |
| เลขบัตรประชาชน / เลขผู้เสียภาษี 13 หลัก | `1234567890123` |
| e-Wallet 15 หลัก | `123456789012345` |

นำ string ที่ได้ไปวาด QR ด้วยไลบรารี PHP ใดก็ได้ แพ็กเกจนี้ไม่วาดรูป QR, ไม่เรียก API
ของธนาคาร, ไม่เก็บข้อมูล และไม่ต้องใช้คีย์

### อ่าน payload

```php
use NetParamad\PromptPay\PromptPay;

$qr = PromptPay::parse($payload);

$qr->valid;                  // true
$qr->errors;                 // []
$qr->type;                   // 'promptpay' | 'bill-payment' | 'unknown'
$qr->isDynamic;              // true เมื่อมียอดเงินระบุไว้
$qr->amount;                 // '300.00' — decimal string ไม่ใช่ float
$qr->receiver->mobile;       // '0066812345678'
$qr->get('54');              // '300.00' — อ่าน tag ระดับบนสุดโดยตรง
```

`parse()` คืน `ParsedQr` สำหรับทุก string ที่ส่งเข้าไป payload ที่เสียจะมี `valid === false`
พร้อม `errors` เป็นข้อความภาษาไทย โดยไม่ throw

### ตรวจอย่างเดียว

```php
use NetParamad\PromptPay\PromptPay;

$result = PromptPay::validate($payload);

if (!$result->valid) {
    // เช่น ['tag 63: CRC ไม่ถูกต้อง']
    var_dump($result->errors);
}
```

### Bill Payment

```php
use NetParamad\PromptPay\PromptPay;

$payload = PromptPay::generate([
    'billerId' => '1234567890123', // 13–15 หลัก
    'ref1' => 'INV001',             // ไม่เกิน 20 ตัวอักษร ASCII เท่านั้น
    'ref2' => 'CUSTOMER01',         // ไม่บังคับ, ไม่เกิน 20 ตัวอักษร ASCII เท่านั้น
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

สร้าง payload และต่อท้ายด้วย CRC tag `63 04`

```php
// PromptPay input
[
    'id' => '0812345678',        // เบอร์มือถือ / 13 หลัก / 15 หลัก
    'amount' => 300,             // ไม่บังคับ: int|float|string ทศนิยมไม่เกิน 2 ตำแหน่ง
    'merchantName' => 'Shop',    // ไม่บังคับ: ASCII ไม่เกิน 25 ตัวอักษร
    'city' => 'Bangkok',         // ไม่บังคับ: ASCII ไม่เกิน 15 ตัวอักษร
]

// Bill Payment input
[
    'billerId' => '1234567890123', // 13–15 หลัก
    'ref1' => 'INV001',            // จำเป็น, ASCII ไม่เกิน 20 ตัวอักษร
    'ref2' => 'CUSTOMER01',        // ไม่บังคับ, ASCII ไม่เกิน 20 ตัวอักษร
    'amount' => 1250.5,            // ไม่บังคับ: int|float|string
    'merchantName' => 'Shop',
    'city' => 'Bangkok',
]
```

input ผิดจะ throw `InvalidArgumentException` พร้อมข้อความภาษาไทย เช่น
`เบอร์มือถือไม่ถูกต้อง: "123"` การส่งค่าที่ไม่ใช่ array จะเป็น `TypeError` ของ PHP

### `PromptPay::parse(string $payload): ParsedQr`

| Property | ชนิด | ความหมาย |
| --- | --- | --- |
| `$raw` | `string` | payload เดิม |
| `$valid` | `bool` | ไม่มีข้อผิดพลาด |
| `$errors` | `list<string>` | ข้อความผิดพลาดภาษาไทย |
| `$type` | `string` | `'promptpay'`, `'bill-payment'` หรือ `'unknown'` |
| `$isDynamic` | `bool` | tag 01 เป็น `'12'` |
| `$amount` | `?string` | decimal string ตามที่อยู่ใน tag 54 เช่น `'300.00'` |
| `$currency` | `?string` | `'764'` (THB) เมื่อ payload ถูกต้อง |
| `$receiver` | `Receiver` | readonly และ nullable: `mobile`, `nationalId`, `ewalletId`, `billerId` |
| `$ref1`, `$ref2` | `?string` | เลขอ้างอิง Bill Payment |
| `$merchantName`, `$city` | `?string` | ฟิลด์ร้านค้าจาก tag 59/60 |
| `$tags` | `list<TlvTag>` | tag ระดับบนสุด: readonly `id`, `length` (int), `value` |
| `get(string $id)` | `?string` | ค่าของ tag ระดับบนสุด; `null` เมื่อไม่มี |

### `PromptPay::validate(string $payload): ValidationResult`

ใช้เมื่อต้องการเฉพาะผลตรวจ Object ที่คืนเป็น readonly และมี `$valid` (`bool`) กับ
`$errors` (`list<string>`)

### Error contract

| Call | Contract |
| --- | --- |
| `PromptPay::generate($input)` | Throw `InvalidArgumentException` เมื่อค่าผิด (ข้อความภาษาไทย) |
| `PromptPay::parse($payload)` / `PromptPay::validate($payload)` | ไม่ throw สำหรับ string payload; ผิดพลาดจะได้ `$valid === false` พร้อม `$errors` |
| `Tlv::encodeTag()` / `Tlv::encode()` | Throw `TlvException` ซึ่ง extends `InvalidArgumentException` |

ข้อความ error เป็นภาษาไทยที่อ่านรู้เรื่อง อย่าเช็คจากข้อความ — ให้ catch ชนิด exception
หรือตรวจ `valid` กับ `errors`

### จำนวนเงิน

- input รับ `int`, `float` หรือ `string` โดย string อาจมี comma คั่นหลักพันอย่างถูกต้อง
  (`'1,250.50'`); `'1,2,3'`, `'12,34.5'` และช่องว่างกลางตัวเลขจะถูกปฏิเสธ
- string ถูก normalize โดยไม่ผ่านเลขทศนิยม floating-point ใช้ string หากต้องการความแม่นยำ
  เช่น จำนวนเงินที่อ่านจากฐานข้อมูล
- `$qr->amount` ที่ parse ได้เป็น **decimal string** (`'300.00'`) ไม่ใช่ float
- จำนวนเงินสูงสุด `9,999,999,999.99` บาท (tag 54 จำกัด 13 ตัวอักษร)

### Low-level helpers

| Method | หน้าที่ |
| --- | --- |
| `Crc::crc16(string $value): string` | CRC-16/CCITT-FALSE เป็น hex ตัวพิมพ์ใหญ่ 4 ตัว |
| `Crc::verify(string $payload): bool` | ตรวจ CRC tag `63 04` ท้าย payload |
| `Crc::withCrc(string $payload): string` | ต่อหรือแทนที่ CRC tag |
| `Tlv::encodeTag(string $id, string $value): string` | encode TLV หนึ่ง tag |
| `Tlv::encode(list<array{string, string}> $tags): string` | encode คู่ `[id, value]` ตามลำดับ |
| `Tlv::parse(string $payload): list<TlvTag>` | แยก payload เป็น tag ระดับบนสุด; throw `TlvException` |
| `Tlv::toTagMap(list<TlvTag> $tags): array` | แปลง tag list เป็น `id => value` (tag ซ้ำ ตัวหลังชนะ) |

เทียบเท่า helper ของ npm: `crc16`, `verifyCrc`, `withCrc`, `encodeTag`, `encodeTlv`,
`parseTlv` และ `toTagMap`

## Conformance

เทสต์ใช้ [conformance vectors](tests/fixtures/vectors.json) ชุดกลางที่ใช้ร่วมกัน
โดยเหมือนกับ
[`conformance/vectors.json`](https://github.com/NetParamad/tool-promptpay/blob/main/conformance/vectors.json)
ใน repo npm ทุกไบต์ เมื่อสัญญาเปลี่ยนให้อัปเดตทั้งสองที่พร้อมกัน

## Tech stack

| Area | Choice |
| --- | --- |
| ภาษา | PHP 8.1+ (`declare(strict_types=1)`) |
| Runtime dependencies | ไม่มี |
| Autoloading | Composer PSR-4, `NetParamad\PromptPay\` → `src/` |
| เทสต์ | [PHPUnit](https://phpunit.de/) 10/11 |
| มาตรฐาน | EMVCo Merchant-Presented QR + Thai QR Payment |

## โครงสร้างโปรเจกต์

```
src/
  PromptPay.php       generate / parse / validate
  ParsedQr.php        readonly result object
  Receiver.php        ฟิลด์บัญชีผู้รับ
  ValidationResult.php
  Tlv.php             TLV encode/decode
  TlvTag.php
  TlvException.php
  Crc.php             helper CRC-16/CCITT-FALSE
tests/
  PromptPayTest.php   พฤติกรรมและ error contract
  ConformanceTest.php shared vectors
  fixtures/vectors.json
```

## การพัฒนา

ต้องมี **PHP >= 8.1**, **Composer** และ PHPUnit (dev dependency)

```bash
git clone https://github.com/NetParamad/tool-promptpay-php.git
cd tool-promptpay-php
composer install
composer test
```

CI รันเทสต์บน PHP 8.1 ถึง 8.5

## ข้อควรระวัง

- `merchantName` / `city` / `ref1` / `ref2` ต้องเป็น ASCII — EMVCo กำหนดให้เป็น `ans`
  ข้อความภาษาไทยจึงถูกปฏิเสธ ไม่ได้ส่งออกเป็น QR ที่เครื่องสแกนอาจอ่านผิด
- ข้อมูลจาก `parse()` มาจาก **ตัว QR** ไม่ใช่การยืนยันการชำระเงิน — ให้ตรวจสอบกับ
  ธนาคารหรือผู้ให้บริการชำระเงิน
- CRC ถูกต้องไม่ได้แปลว่า QR ใช้ทำธุรกรรมได้จริง; ตรวจจำนวนเงินและผู้รับบน server
  ก่อนชำระเงิน

## License

MIT (see [LICENSE](LICENSE)).
