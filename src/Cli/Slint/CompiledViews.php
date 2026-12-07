<?php

declare(strict_types=1);

namespace RageKit\Cli\Slint;

use RageKit\Cli\Project\GeneratedFile;
use RageKit\Cli\Templates\AssetRegistry;

/** Output of SlintCompiler. */
final class CompiledViews
{
    /**
     * @param list<ScreenModel>     $screens
     * @param array<string, string> $libraries Slint library name => path, for slint-compiler -L
     * @param list<string>          $imports   kit entry files app.slint imports
     * @param list<string>          $images    image files embedded via @image-url (absolute)
     * @param list<string>          $warnings  hints for the author, e.g. old template syntax
     * @param list<WindowModel>     $windows   the window components; $screens are their pages
     * @param string|null           $rootStore the app's RootStore subclass (null: it has none)
     * @param AssetRegistry|null    $assets    the app's registered images (embedded as RkAssets.list)
     * @param string                $theme     the scheme windows start with: light, dark or system
     * @param string                $themeSlint the library @ragekit-theme (ThemeEmitter), see librariesIn()
     */
    public function __construct(
        public readonly string $slint,
        public readonly array $screens,
        public readonly array $libraries,
        public readonly array $imports = [],
        public readonly array $images = [],
        public readonly array $warnings = [],
        public readonly array $windows = [],
        public readonly ?string $rootStore = null,
        public readonly ?AssetRegistry $assets = null,
        public readonly string $theme = 'system',
        public readonly string $themeSlint = '',
    ) {
    }

    /**
     * Writes the generated library @ragekit-theme (rk-theme.slint) into $dir (unchanged: untouched).
     *
     * @return array<string, string> every Slint library slint-compiler needs (-L name=path), it included
     */
    public function librariesIn(string $dir): array
    {
        GeneratedFile::write("$dir/" . ThemeEmitter::FILE, $this->themeSlint);
        return [...$this->libraries, ThemeEmitter::LIBRARY => "$dir/" . ThemeEmitter::FILE];
    }
}
