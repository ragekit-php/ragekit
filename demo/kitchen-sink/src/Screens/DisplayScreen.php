<?php

namespace Demo\Screens;

/** Text styles, labels and images, and feedback elements, in three tabs. */
final class DisplayScreen extends Page
{
    /** A card in the app's brand colour (project.yml theme:) and the kit's colours, by name. */
    public const STYLES = [
        'brand' => ['backgroundColor' => 'theme.card', 'borderColor' => 'theme.brand', 'borderWidth' => 1,
            'borderRadius' => 8, 'padding' => 12, 'gap' => 4],
        'brandTitle' => ['color' => 'theme.brand', 'fontWeight' => 'bold'],
        'brandText' => ['color' => 'theme.muted-foreground'],
    ];

    public int $tab = 0;

    public static function template(): string
    {
        return 'templates/Screens/Display.rk';
    }

    /** Shown with literal arguments in the template: {{ files(1) }}, {{ files(3) }}. */
    public function files(int $count): string
    {
        return $count === 1 ? '1 file' : "$count files";
    }

    /** A literal string argument: {{ plural('file', 3) }}. */
    public function plural(string $word, int $count): string
    {
        return $count === 1 ? "1 $word" : "$count {$word}s";
    }
}
