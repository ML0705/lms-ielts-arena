<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * [M1 - Người 1] Sinh ảnh Distortion CAPTCHA (chữ đen biến dạng + nhiễu đốm mực trên nền trắng).
 */
class CaptchaController extends Controller
{
    private const CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const LENGTH = 5;

    public function image(): Response
    {
        $code = '';
        $maxIndex = strlen(self::CHARSET) - 1;

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::CHARSET[random_int(0, $maxIndex)];
        }

        session(['captcha_code' => $code]);

        return $this->distortionSvgResponse($code);
    }

    private function distortionSvgResponse(string $code): Response
    {
        $width = 220;
        $height = 68;
        $seed = random_int(1, 9999);
        $baseFreqX = number_format(random_int(55, 80) / 1000, 3, '.', '');
        $baseFreqY = number_format(random_int(85, 120) / 1000, 3, '.', '');
        $scale = random_int(5, 7);

        $speckles = '';
        for ($i = 0; $i < 85; $i++) {
            $cx = random_int(8, $width - 8);
            $cy = random_int(8, $height - 8);
            $rx = number_format(random_int(8, 26) / 10, 1, '.', '');
            $ry = number_format(random_int(8, 24) / 10, 1, '.', '');
            $rot = random_int(0, 180);
            $speckles .= "<ellipse cx=\"{$cx}\" cy=\"{$cy}\" rx=\"{$rx}\" ry=\"{$ry}\" fill=\"#111111\" transform=\"rotate({$rot} {$cx} {$cy})\"/>";
        }

        $chars = '';
        $startX = 24;
        $stepX = 36;
        foreach (str_split($code) as $i => $ch) {
            $x = $startX + $i * $stepX + random_int(-3, 3);
            $y = 48 + random_int(-5, 5);
            $angle = random_int(-16, 16);
            $skew = random_int(-10, 10);
            $fontSize = random_int(36, 42);
            $safeCh = htmlspecialchars($ch, ENT_XML1, 'UTF-8');
            $chars .= "<text x=\"{$x}\" y=\"{$y}\" fill=\"#111111\" font-family=\"'Arial Black', Impact, Arial, sans-serif\" font-size=\"{$fontSize}\" font-weight=\"900\" transform=\"rotate({$angle} {$x} {$y}) skewX({$skew})\">{$safeCh}</text>";
        }

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$width}" height="{$height}" viewBox="0 0 {$width} {$height}">
    <defs>
        <filter id="captcha-distort" x="-10%" y="-15%" width="120%" height="130%">
            <feTurbulence type="fractalNoise" baseFrequency="{$baseFreqX} {$baseFreqY}" numOctaves="2" seed="{$seed}" result="noise"/>
            <feDisplacementMap in="SourceGraphic" in2="noise" scale="{$scale}" xChannelSelector="R" yChannelSelector="G"/>
        </filter>
    </defs>
    <rect width="{$width}" height="{$height}" fill="#ffffff"/>
    <g filter="url(#captcha-distort)">
        {$speckles}
        {$chars}
    </g>
</svg>
SVG;

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
