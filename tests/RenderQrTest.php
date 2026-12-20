<?php

declare(strict_types=1);

namespace NetParamad\PromptPay\Tests;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PHPUnit\Framework\TestCase;

use function NetParamad\PromptPay\generate;

final class RenderQrTest extends TestCase
{
    public function testGeneratedPayloadCanBeRenderedAsSvg(): void
    {
        $payload = generate(['id' => '0812345678', 'amount' => 300]);

        $renderer = new ImageRenderer(
            new RendererStyle(300),
            new SvgImageBackEnd(),
        );

        $svg = (new Writer($renderer))->writeString($payload);
        $otherSvg = (new Writer($renderer))->writeString(
            generate(['id' => '0899999999']),
        );

        self::assertStringContainsString('<svg', $svg);
        self::assertStringContainsString('viewBox="0 0 300 300"', $svg);
        self::assertNotSame($svg, $otherSvg);
    }
}
