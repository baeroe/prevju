<?php

namespace Tests\Feature;

use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Colors only through the tokens in resources/css/app.css: fixed colors break dark mode,
 * `dark:` only follows the media query and ignores the theme switch.
 */
class DesignTokensTest extends TestCase
{
    private const RULES = [
        'fixed color class' => '/\b(?:bg|text|border(?:-[trblxyse])?|from|via|to|ring(?:-offset)?|fill|stroke|outline|divide|shadow|decoration|accent|caret|placeholder)-(?:white|black|(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)-\d{2,3})\b/',
        'dark: variant' => '/(?<![\w-])dark:/',
        'hex color' => '/(?<![\w&\/])#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})\b/',
        'color function' => '/\b(?:rgba?|hsla?|oklch|oklab|hwb)\(/',
    ];

    /** [file relative to resources/, text on the line, reason] */
    private const EXCEPTIONS = [
        ['js/components/site-preview.tsx', 'bg-white', 'the draft shows as in a browser, light in both modes'],
        ['js/components/draft-frame.tsx', 'bg-white', 'the draft in the view has the browser default background, like when opened directly'],
        ['views/app.blade.php', 'name="theme-color"', 'meta tags cannot read CSS variables'],
    ];

    /** @return list<string> "file:line rule: text" */
    private static function violations(string $file, string $code): array
    {
        $found = [];
        foreach (explode("\n", $code) as $i => $line) {
            foreach (self::EXCEPTIONS as [$path, $needle]) {
                if ($file === $path && str_contains($line, $needle)) {
                    continue 2;
                }
            }
            foreach (self::RULES as $rule => $pattern) {
                preg_match_all($pattern, $line, $m);
                foreach ($m[0] as $hit) {
                    $found[] = "resources/{$file}:".($i + 1)." {$rule}: {$hit}";
                }
            }
        }

        return $found;
    }

    public function test_components_use_only_color_tokens(): void
    {
        $files = Finder::create()->files()->in(resource_path())->path(['js/', 'views/'])->name(['*.ts', '*.tsx', '*.blade.php']);

        $found = [];
        foreach ($files as $file) {
            array_push($found, ...self::violations(str_replace('\\', '/', $file->getRelativePathname()), $file->getContents()));
        }

        $this->assertSame([], $found, "Use the color tokens from resources/css/app.css (bg-sheet, text-ink-muted …), no fixed colors and no dark: classes:\n".implode("\n", $found));
    }

    public function test_rules_catch_fixed_colors_and_spare_anchors(): void
    {
        foreach (['bg-white', 'text-gray-500', 'hover:border-zinc-200', 'aria-[current]:from-zinc-900', 'bg-black/50', 'dark:bg-black', "color: '#fff'", 'fill="#f4f4f1"', 'rgb(0 0 0)', 'oklch(0.7 0.19 45)'] as $bad) {
            $this->assertNotSame([], self::violations('x.tsx', $bad), $bad);
        }
        foreach (['bg-sheet text-ink-muted border-hairline', 'href="#main"', 'href="/a#fff"', '&#123;', 'text-signal-ink', "color: 'var(--signal)'", 'data-[theme=dark]:x'] as $ok) {
            $this->assertSame([], self::violations('x.tsx', $ok), $ok);
        }
        $this->assertSame([], self::violations('js/components/site-preview.tsx', 'className="bg-white"'));
    }
}
