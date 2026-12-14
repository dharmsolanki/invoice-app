<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class Qr
{
    /**
     * Text/link ka QR, inline SVG string me (page me seedha chipkane layak).
     */
    public static function svg(string $text, int $size = 160): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($text);

        return trim(preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg));
    }
}