<?php

declare(strict_types=1);

// Optional QR rendering example. Requires: composer require bacon/bacon-qr-code

require __DIR__ . '/../vendor/autoload.php';

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

use function NetParamad\PromptPay\generate;

$payload = generate([
    'id' => '0812345678',
    'amount' => 300,
]);

$renderer = new ImageRenderer(
    new RendererStyle(300),
    new SvgImageBackEnd(),
);

$svg = (new Writer($renderer))->writeString($payload);

header('Content-Type: image/svg+xml; charset=UTF-8');
echo $svg;
