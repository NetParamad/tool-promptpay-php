[EN](README.md) | [TH](README.th.md)

<h1 align="center">tool-promptpay (PHP)</h1>

<p align="center">
  PromptPay QR — ไลบรารี payload แบบ zero dependency สำหรับสร้างและอ่าน Thai QR Payment
</p>

<p align="center">
  <a href="https://packagist.org/packages/netparamad/tool-promptpay"><strong>packagist.org/packages/netparamad/tool-promptpay</strong></a>
</p>

<p align="center">
  เวอร์ชัน JavaScript / TypeScript: <a href="https://github.com/NetParamad/tool-promptpay"><strong>NetParamad/tool-promptpay</strong></a>
</p>

<p align="center">
  <a href="#ภาพรวม">ภาพรวม</a> ·
  <a href="#ฟีเจอร์">ฟีเจอร์</a> ·
  <a href="#ติดตั้ง">ติดตั้ง</a> ·
  <a href="#เริ่มต้นเร็ว">เริ่มต้นเร็ว</a> ·
  <a href="#การใช้งาน">การใช้งาน</a> ·
  <a href="#api">API</a> ·
  <a href="#เทคโนโลยีที่ใช้">เทคโนโลยี</a> ·
  <a href="#โครงสร้างโปรเจกต์">โครงสร้าง</a> ·
  <a href="#การพัฒนา">การพัฒนา</a> ·
  <a href="#ข้อควรระวัง">ข้อควรระวัง</a>
</p>

---

## ภาพรวม

`tool-promptpay` สร้างและอ่าน PromptPay QR payload — string แบบ EMVCo TLV ที่อยู่เบื้องหลัง Thai QR Payment โดย**ไม่ได้วาดรูป QR** ให้นำ payload ไปต่อกับไลบรารี QR ของ PHP ตัวไหนก็ได้

นี่คือแพ็กเกจ PHP ของไลบรารี npm [tool-promptpay](https://github.com/NetParamad/tool-promptpay) ไม่มี dependency ตอน runtime เขียนสำหรับ PHP 8.1+ แบบ strict types และ PSR-4 autoloading พร้อม API แบบฟังก์ชันที่เหมือนกับแพ็กเกจ JavaScript ทั้งสองเวอร์ชันถูกตรวจด้วย [conformance vectors](#conformance) ชุดกลางเดียวกัน

```php
use function NetParamad\PromptPay\generate;

$payload = generate(['id' => '0812345678', 'amount' => 300]);
// '00020101021229370016A0000006770101110113006681234567853037645406300.005802TH6304B12B'
```

- เจ้าของผลงาน: Paramad Choocherdrattana (NetParamad)
- GitHub: <https://github.com/NetParamad/tool-promptpay-php>
- Packagist: <https://packagist.org/packages/netparamad/tool-promptpay>
- npm: <https://www.npmjs.com/package/tool-promptpay>

## ฟีเจอร์

- **สร้าง PromptPay AnyID QR** — เบอร์มือถือ เลขบัตรประชาชน/เลขผู้เสียภาษี 13 หลัก หรือ e-Wallet 15 หลัก เดาชนิดให้จากฟิลด์ `id` เดียว
- **Bill Payment QR** — tag 30 พร้อม Biller ID, `ref1`, `ref2` (ไม่บังคับ) และจำนวนเงิน
- **ระบุยอดหรือให้ผู้จ่ายกรอกเอง** — ใส่ `amount` เพื่อสร้าง dynamic QR หรือไม่ใส่เพื่อให้ผู้จ่ายกรอกยอด
- **รับจำนวนเงินได้หลายแบบ** — `int`, `float` หรือ `string` รวมถึง `'1,250.50'` จากฟอร์ม
- **อ่าน payload ได้ทุกแบบ** — TLV tags, CRC, สกุลเงิน บัญชีผู้รับ refs ชื่อร้านและเมือง พร้อม `get(tag)` สำหรับอ่าน tag ดิบ
- **ตรวจอย่างเดียว** — `validate()` คืน `ValidationResult` ที่มี `valid` และ `errors` โดยไม่ต้องสร้าง object เต็ม
- **helper CRC-16/CCITT-FALSE** — `Crc::crc16()`, `Crc::verify()` และ `Crc::withCrc()` สำหรับ payload ที่ประกอบเอง
- **ค่าเริ่มต้นที่ปลอดภัย** — input ผิด throw `InvalidArgumentException` ส่วน `parse()` ไม่ throw เลย
- **ตรวจตามมาตรฐาน** — โครงสร้าง top-level, tag ซ้ำ, CRC, สกุลเงิน, tag 01/58, tag 29/30 ซ้ำกัน, รูปแบบบัญชีผู้รับ, ความยาว tag 54 และ merchant/reference field ที่ต้องเป็น ASCII
- **API แบบฟังก์ชัน** — เรียก `generate()`, `parse()` และ `validate()` ผ่าน namespaced functions; class `PromptPay` ยังใช้ได้สำหรับคนที่ชอบ static method
- **ล็อก output ด้วย golden test** — golden test และ conformance vectors ปัก payload ที่ generate ออกมา ถ้ารูปแบบเปลี่ยนโดยไม่ตั้งใจ CI จะ fail
- **อ่านจำนวนเงินอย่างปลอดภัย** — จำนวนเงินที่ parse ได้เป็น decimal string ไม่ใช่ float

## ติดตั้ง

```bash
composer require netparamad/tool-promptpay
```

ต้องใช้ **PHP 8.1+** ไม่มี runtime dependency หรือ extension ที่จำเป็น

## เริ่มต้นเร็ว

สคริปต์ที่ครบในตัว — payload ที่คืนมาคือ string ที่นำไปให้ตัววาด QR:

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use function NetParamad\PromptPay\generate;

$payload = generate(['id' => '0812345678', 'amount' => 300]);

echo $payload;
// 00020101021229370016A0000006770101110113006681234567853037645406300.005802TH6304B12B
```

ตัวอย่างที่รันได้มีอยู่ใน [`examples/`](examples): `quickstart.php` แสดงการสร้าง → อ่าน → ตรวจ และ `render-qr.php` แปลง payload เป็น SVG ด้วย BaconQrCode

## การใช้งาน

### สร้าง PromptPay QR

```php
use function NetParamad\PromptPay\generate;

// QR แบบระบุยอด
$payload = generate(['id' => '0812345678', 'amount' => 300]);

// QR แบบให้ผู้จ่ายกรอกยอดเอง
$openAmount = generate(['id' => '0812345678']);

// amount รับเป็น string ได้ด้วย
generate(['id' => '0812345678', 'amount' => '1,250.50']);
```

`id` ตรวจชนิดให้อัตโนมัติ:

| ชนิด | ตัวอย่าง |
| --- | --- |
| เบอร์มือถือ | `0812345678`, `081-234-5678`, `+66812345678`, `66812345678` |
| เลขบัตรประชาชน / เลขผู้เสียภาษี 13 หลัก | `1234567890123` |
| e-Wallet 15 หลัก | `123456789012345` |

### เอา payload ไปสร้างรูป QR

การวาดรูปไม่อยู่ในแพ็กเกจนี้โดยตั้งใจ — เลือกไลบรารี QR ที่ตรงกับโปรเจกต์ของคุณ และต้องเอา string จาก `generate()` ไปวาดเท่านั้น ห้ามประกอบ payload เอง

| สภาพแวดล้อม | ตัววาด QR |
| --- | --- |
| PHP 8.1+ — SVG | [`bacon/bacon-qr-code`](https://github.com/Bacon/BaconQrCode) → `Writer::writeString()` |
| PHP 8.1+ — PNG ผ่าน GD | `bacon/bacon-qr-code` → `GDLibRenderer` |
| PHP 8.2+ — SVG / PNG | [`chillerlan/php-qrcode`](https://github.com/chillerlan/php-qrcode) → `QRCode::render()` |

PHP 8.1+ แบบ SVG (BaconQrCode):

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

PNG ผ่าน GD (ต้องมี `ext-gd`):

```php
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

$writer = new Writer(new GDLibRenderer(300));
$writer->writeFile($payload, 'promptpay-qr.png');
```

ตัวอย่าง SVG ที่รันได้อยู่ใน [`examples/render-qr.php`](examples/render-qr.php)

### อ่าน QR payload

```php
use function NetParamad\PromptPay\parse;

$qr = parse($payload);

$qr->valid                 // true
$qr->type                  // 'promptpay' | 'bill-payment' | 'unknown'
$qr->amount                // '300.00' — decimal string
$qr->receiver->mobile      // '0066812345678'
$qr->get('54')             // '300.00' — อ่าน tag ระดับบนสุด
```

`parse()` ไม่ throw เลย payload ที่เสียจะคืน `valid === false` พร้อมข้อความ error ภาษาไทยใน `$qr->errors`

### ตรวจอย่างเดียว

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
    'billerId' => '1234567890123', // 13–15 หลัก
    'ref1' => 'INV001',            // ไม่เกิน 20 ตัวอักษร, ASCII เท่านั้น
    'ref2' => 'CUSTOMER01',        // ไม่บังคับ, ASCII เท่านั้น
    'amount' => 1250.5,
]);
```

## API

API หลักคือ namespaced functions สามตัว ซึ่งส่งต่อไปยัง class `PromptPay` และ readonly result object ของมัน

```php
use function NetParamad\PromptPay\generate;
use function NetParamad\PromptPay\parse;
use function NetParamad\PromptPay\validate;
```

### `generate(array $input): string`

สร้าง payload พร้อม tag CRC `63 04`

```php
// PromptPay input
[
    'id' => '0812345678',        // เบอร์มือถือ / 13 หลัก / 15 หลัก
    'amount' => 300,             // ไม่บังคับ: int|float|string, ทศนิยมไม่เกิน 2 ตำแหน่ง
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

input ผิดจะ throw `InvalidArgumentException` พร้อมข้อความภาษาไทย เช่น `เบอร์มือถือไม่ถูกต้อง: "123"` การส่งค่าที่ไม่ใช่ array จะเป็น `TypeError` ของ PHP

ถ้าชอบแบบ class: `PromptPay::generate($input)` เทียบเท่ากับ `generate($input)`

### `parse(string $payload): ParsedQr`

| Property | ชนิด | ความหมาย |
| --- | --- | --- |
| `$raw` | `string` | payload เดิม |
| `$valid` | `bool` | ไม่มีข้อผิดพลาด |
| `$errors` | `list<string>` | ข้อความผิดพลาดภาษาไทย |
| `$type` | `string` | `'promptpay'`, `'bill-payment'` หรือ `'unknown'` |
| `$isDynamic` | `bool` | tag 01 เป็น `'12'` (ระบุยอดแล้ว) |
| `$amount` | `?string` | decimal string ตามที่อยู่ใน tag 54 เช่น `'300.00'` |
| `$currency` | `?string` | `'764'` (THB) เมื่อ payload ถูกต้อง |
| `$receiver` | `Receiver` | readonly และ nullable: `mobile`, `nationalId`, `ewalletId`, `billerId` |
| `$ref1`, `$ref2` | `?string` | เลขอ้างอิง Bill Payment |
| `$merchantName`, `$city` | `?string` | ฟิลด์ร้านค้าจาก tag 59/60 |
| `$tags` | `list<TlvTag>` | tag ระดับบนสุด: readonly `id`, `length` (int), `value` |
| `get(string $id)` | `?string` | ค่าของ tag ระดับบนสุด; `null` เมื่อไม่มี |

### `validate(string $payload): ValidationResult`

ทางลัดเมื่อสนใจแค่ผลตรวจ Object ที่คืนเป็น readonly และมี `$valid` (`bool`) กับ `$errors` (`list<string>`)

### สัญญาของ error

| การเรียก | สัญญา |
| --- | --- |
| `generate($input)` | throw `InvalidArgumentException` เมื่อ input ไม่ถูกต้องตามโดเมน (ข้อความภาษาไทย) |
| `parse($payload)` / `validate($payload)` | ไม่ throw สำหรับ string payload; ความล้มเหลวรายงานผ่าน `$valid === false` และ `$errors` |
| `Tlv::encodeTag()` / `Tlv::encode()` | throw `TlvException` (extends `InvalidArgumentException`) เมื่อ tag id หรือ declared length ไม่ถูกต้อง |

ข้อความ error เป็นภาษาไทยสำหรับมนุษย์ ห้าม branch ตามข้อความ — ให้ catch ชนิด exception หรือตรวจ `valid` กับ `errors` แทน

จำนวนเงินแบบ string รับ comma ที่จัดกลุ่มถูกต้อง: `'1,250.50'` และ `'1250.50'` ใช้ได้ ส่วน `'1,2,3'`, `'12,34.5'` และการมีช่องว่างในตัวเลขจะถูกปฏิเสธ

### จำนวนเงิน

- input รับ `int`, `float` หรือ `string` โดย string ถูก normalize โดยไม่ผ่านเลขทศนิยม floating-point ใช้ decimal string เมื่อต้องการความแม่นยำ (เช่น จำนวนเงินที่อ่านจากฐานข้อมูล)
- `$qr->amount` ที่ parse ได้เป็น **decimal string** (`'300.00'`) ไม่ใช่ float
- จำนวนเงินสูงสุด `9,999,999,999.99` บาท (tag 54 จำกัด 13 ตัวอักษร)

### Helper ระดับล่าง

| Method | หน้าที่ |
| --- | --- |
| `Crc::crc16(string $value): string` | CRC-16/CCITT-FALSE เป็น hex ตัวพิมพ์ใหญ่ 4 ตัว |
| `Crc::verify(string $payload): bool` | ตรวจ CRC tag `63 04` ท้าย payload |
| `Crc::withCrc(string $payload): string` | ต่อหรือแทนที่ CRC tag |
| `Tlv::encodeTag(string $id, string $value): string` | encode TLV หนึ่ง tag |
| `Tlv::encode(list<array{string, string}> $tags): string` | encode รายการคู่ `[id, value]` ตามลำดับ |
| `Tlv::parse(string $payload): list<TlvTag>` | แยก payload เป็น tag ระดับบนสุด; throw `TlvException` |
| `Tlv::toTagMap(list<TlvTag> $tags): array` | แปลง tag list เป็น map `id => value` (tag ซ้ำ ตัวหลังชนะ) |

เทียบเท่า helper ของ npm: `crc16`, `verifyCrc`, `withCrc`, `encodeTag`, `encodeTlv`, `parseTlv` และ `toTagMap`

## เทคโนโลยีที่ใช้

| ส่วน | ที่เลือกใช้ |
| --- | --- |
| ภาษา | PHP 8.1+ (`declare(strict_types=1)`) |
| Runtime dependency | ไม่มี |
| Autoloading | Composer PSR-4 (`NetParamad\PromptPay\` → `src/`) + ไฟล์ฟังก์ชัน |
| เทสต์ | [PHPUnit](https://phpunit.de/) 10/11 |
| มาตรฐาน | EMVCo Merchant-Presented QR + Thai QR Payment |

## โครงสร้างโปรเจกต์

```
src/
  functions.php     generate / parse / validate function API
  PromptPay.php     generate / parse / validate, AnyID และ Bill Payment
  ParsedQr.php      readonly parsed result
  Receiver.php      ฟิลด์บัญชีผู้รับ
  ValidationResult.php
  Tlv.php           encode/decode TLV, TlvException
  TlvTag.php
  TlvException.php
  Crc.php           helper CRC-16/CCITT-FALSE
examples/
  quickstart.php    สร้าง อ่าน และตรวจ payload
  render-qr.php     render payload เป็น SVG ด้วย BaconQrCode
tests/
  PromptPayTest.php   round-trip, edge case, error contract
  FunctionsTest.php   namespaced function API
  ConformanceTest.php shared language-neutral vectors
  RenderQrTest.php    ตัวอย่างการวาด QR (ไม่บังคับ)
  fixtures/vectors.json
README.md           เอกสารภาษาอังกฤษ
README.th.md        เอกสารภาษาไทย
```

## การพัฒนา

ต้องมี **PHP >= 8.1** และ **Composer**

```bash
git clone https://github.com/NetParamad/tool-promptpay-php.git
cd tool-promptpay-php
composer install
composer test
```

### สคริปต์

| คำสั่ง | หน้าที่ |
| --- | --- |
| `composer test` | รันชุดเทสต์ PHPUnit |
| `composer validate --strict` | ตรวจ `composer.json` |
| `php examples/quickstart.php` | รันตัวอย่าง quick start |
| `php examples/render-qr.php > promptpay-qr.svg` | render payload ตัวอย่างเป็น SVG (BaconQrCode เป็น dev dependency) |

### Conformance

ชุดเทสต์ PHPUnit รัน `tests/fixtures/vectors.json` ด้วย — vectors แบบไม่มีภาษาเฉพาะที่ใช้ร่วมกับ [conformance vectors](https://github.com/NetParamad/tool-promptpay/blob/main/conformance/vectors.json) ของแพ็กเกจ npm ทั้งสองไฟล์เหมือนกันทุกไบต์ และ CI ตรวจว่าตรงกัน เมื่อสัญญาเปลี่ยนให้อัปเดตทั้งสองที่พร้อมกัน

## ข้อควรระวัง

- `merchantName` / `city` / `ref1` / `ref2` ต้องเป็น ASCII — EMVCo กำหนด tag เหล่านี้เป็น `ans` ข้อความภาษาไทยจึงถูกปฏิเสธ ไม่ปล่อย QR ที่เครื่องอ่านตีความผิดออกไป
- จำนวนเงินสูงสุด `9,999,999,999.99` บาท (tag 54 ยาวได้ไม่เกิน 13 ตัวอักษร)
- ค่าที่ได้จาก `parse()` เป็น **ข้อมูลจาก QR** ไม่ใช่หลักฐานการชำระเงิน — ต้องยืนยันกับธนาคารหรือผู้ให้บริการ
- ไลบรารีนี้ไม่เรียก API ธนาคาร ไม่เก็บข้อมูล และไม่ต้องใช้ key ใด ๆ
- ตรวจ CRC ผ่านแล้วยังไม่แปลว่า QR ถูกต้องตามธุรกิจ ควรตรวจยอดเงินและบัญชีผู้รับฝั่งเซิร์ฟเวอร์ก่อนจ่ายเงิน

## สัญญาอนุญาต

MIT (ดู [LICENSE](LICENSE))
