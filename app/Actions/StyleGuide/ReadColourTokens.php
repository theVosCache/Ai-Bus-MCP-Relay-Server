<?php

declare(strict_types=1);

namespace App\Actions\StyleGuide;

use Illuminate\Support\Facades\File;

/**
 * Reads the colour tokens (--color-name: #RRGGBB) from the Tailwind theme in resources/css/app.css, so the style guide
 * always shows the colours the pages really use.
 */
final class ReadColourTokens
{
    /**
     * @return array<string, string> token name (without --color-) => upper-case hex
     */
    public function execute(): array
    {
        preg_match_all('/--color-([a-z0-9-]+):\s*(#[0-9A-Fa-f]{6})\s*;/', File::get(resource_path('css/app.css')), $matches, PREG_SET_ORDER);

        $tokens = [];
        foreach ($matches as [, $name, $hex]) {
            $tokens[$name] = strtoupper($hex);
        }

        return $tokens;
    }

    /**
     * The WCAG contrast ratio of two colours, such as 8.5 for 8.5:1.
     */
    public static function contrast(string $foreground, string $background): float
    {
        $lighter = max(self::luminance($foreground), self::luminance($background));
        $darker = min(self::luminance($foreground), self::luminance($background));

        return round(($lighter + 0.05) / ($darker + 0.05), 1);
    }

    private static function luminance(string $hex): float
    {
        $channels = array_map(function (int $offset) use ($hex): float {
            $value = hexdec(substr($hex, $offset, 2)) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, [1, 3, 5]);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
