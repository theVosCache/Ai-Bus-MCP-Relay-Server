<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\StyleGuide\ReadColourTokens;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * The style guide: the relay's design tokens and components, drawn with the same Tailwind theme and Blade components
 * the pages use.
 */
final class StyleGuideController extends Controller
{
    /**
     * Each swatch: token name, Tailwind class that paints it (written out so Tailwind finds it), what it is for, and
     * whether its contrast on the page background is shown.
     *
     * @var array<string, list<array{0: string, 1: string, 2: string, 3: bool}>>
     */
    private const array SWATCHES = [
        'Surfaces' => [
            ['bg', 'bg-bg', 'Page background', false],
            ['surface-2', 'bg-surface-2', 'Sidebar, demo wells', false],
            ['surface', 'bg-surface', 'Cards', false],
            ['raised', 'bg-raised', 'Hover, type badges', false],
            ['line', 'bg-line', 'Inputs, strong lines', false],
            ['line-soft', 'bg-line-soft', 'Card edges, dividers', false],
        ],
        'Text' => [
            ['fg', 'bg-fg', 'Headings and body', true],
            ['muted', 'bg-muted', 'Secondary text', true],
            ['faint', 'bg-faint', 'Labels, timestamps', true],
        ],
        'Accent and states' => [
            ['accent', 'bg-accent', 'Main action, live, done', true],
            ['accent-ink', 'bg-accent-ink', 'Text on green', false],
            ['blue', 'bg-blue', 'Open', true],
            ['amber', 'bg-amber', 'Claimed, warnings', true],
            ['violet', 'bg-violet', 'Answered', true],
            ['red', 'bg-red', 'Failed, danger', true],
        ],
    ];

    public function __invoke(ReadColourTokens $readColourTokens): View
    {
        $tokens = $readColourTokens->execute();
        $background = $tokens['bg'] ?? '#000000';

        $swatches = [];
        foreach (self::SWATCHES as $group => $items) {
            foreach ($items as [$name, $class, $use, $showContrast]) {
                $hex = $tokens[$name] ?? '';
                $swatches[$group][] = [
                    'name' => "--color-{$name}",
                    'class' => $class,
                    'use' => $use,
                    'value' => $hex.($showContrast && $hex !== '' ? ' · '.number_format(ReadColourTokens::contrast($hex, $background), 1).':1 on bg' : ''),
                ];
            }
        }

        return view('styleguide', [
            'swatches' => $swatches,
            'icons' => collect(File::files(resource_path('views/components/icons')))
                ->map(fn ($file): string => $file->getBasename('.blade.php'))
                ->sort()
                ->values()
                ->all(),
        ]);
    }
}
