<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

// Turns a web address into a QR code picture (SVG).
// It only draws the picture. The session rules live in ShareSession.
class QrCodeMaker
{
    public static function svg(string $text, int $size = 240): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($text);

        // Remove the XML line at the top so the picture can sit inside a web page.
        return preg_replace('/^<\?xml.*?\?>\s*/s', '', $svg);
    }
}
