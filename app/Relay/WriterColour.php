<?php

declare(strict_types=1);

namespace App\Relay;

/**
 * The same colour for a writer every time, like the aibus TUI; the person (user@) always in grey. Returns Tailwind
 * classes, written out in full so Tailwind finds them.
 */
final class WriterColour
{
    /**
     * @var list<array{name: string, bar: string}>
     */
    private const array COLOURS = [
        ['name' => 'text-cyan-700', 'bar' => 'border-cyan-500'],
        ['name' => 'text-emerald-700', 'bar' => 'border-emerald-500'],
        ['name' => 'text-amber-700', 'bar' => 'border-amber-500'],
        ['name' => 'text-fuchsia-700', 'bar' => 'border-fuchsia-500'],
        ['name' => 'text-sky-700', 'bar' => 'border-sky-500'],
        ['name' => 'text-rose-700', 'bar' => 'border-rose-500'],
    ];

    /**
     * @return array{name: string, bar: string}
     */
    public static function of(string $writer): array
    {
        if (str_starts_with($writer, 'user@')) {
            return ['name' => 'text-zinc-900', 'bar' => 'border-zinc-400'];
        }

        return self::COLOURS[crc32($writer) % count(self::COLOURS)];
    }
}
