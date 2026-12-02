<?php

namespace App\Services;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeGenerator
{
    public function svg(string $payload, int $size = 184): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(
                size: $size,
                margin: 1,
                fill: Fill::uniformColor(
                    new Rgb(255, 255, 255),
                    new Rgb(23, 63, 50), // RALLY Deep Forest Green #173F32
                ),
            ),
            new SvgImageBackEnd,
        );

        $writer = new Writer($renderer);
        $rawSvg = $writer->writeString($payload);

        // Strip XML prolog so SVG embeds cleanly inline in HTML5 Blade templates
        return trim((string) preg_replace('/<\?xml.*?\?>\s*/s', '', $rawSvg));
    }
}
