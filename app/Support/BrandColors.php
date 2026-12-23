<?php

namespace App\Support;

/**
 * Macht aus den Firmenfarben der Einstellungen lesbare Oberflächenfarben:
 * Schrift auf Kopfzeile, Knöpfen und Footer hell oder dunkel, je nach Fläche;
 * Verweise so weit abgedunkelt (hell) oder aufgehellt (dunkel), dass sie
 * WCAG AA erfüllen. So bleibt jede eingestellte Farbe bedienbar, auch Gelb.
 *
 * Turns the company colours from the settings into readable interface colours:
 * text on header, buttons and footer light or dark, depending on the surface;
 * links darkened (light mode) or lightened (dark mode) until they meet
 * WCAG AA. This keeps every configured colour usable, even yellow.
 */
class BrandColors
{
    /** Dunkle Schrift auf hellen Flächen / Dark text on light surfaces */
    private const INK = '#16202c';

    /** Fläche der Karten im Dunkelmodus, siehe --panel in app.css / Card surface in dark mode, see --panel in app.css */
    private const DARK_PANEL = '#1a212b';

    /** CSS mit allen Variablen, leer ohne eigene Farben / CSS with all variables, empty without own colours */
    public static function css(?string $header, ?string $accent, ?string $footer, ?string $background = null): string
    {
        $header = self::hex($header);
        $accent = self::hex($accent);
        $footer = self::hex($footer);
        $background = self::hex($background);
        $both = $light = $dark = [];

        if ($header) {
            $both['--header-bg'] = $header;
            $both['--header-ink'] = self::ink($header);
        }
        if ($footer) {
            $both['--footer-bg'] = $footer;
            $both['--footer-ink'] = self::ink($footer);
        }
        if ($accent) {
            $light['--accent'] = $accent;
            $light['--accent-ink'] = self::ink($accent);
            $light['--link'] = self::reach($accent, '#ffffff', 5.6);
            $dark['--accent'] = self::reach($accent, self::DARK_PANEL, 3.2);
            $dark['--accent-ink'] = self::ink($dark['--accent']);
            $dark['--link'] = self::reach($accent, self::DARK_PANEL, 6.5);
        }
        // Nur helle Hintergründe übernehmen: Schrift und Karten sind im hellen Modus dunkel auf hell
        // Only accept light backgrounds: text and cards are dark on light in light mode
        if ($background && self::contrast($background, self::INK) >= 7) {
            $light['--bg'] = $background;
        }

        return self::rule(':root', $light + $both) . self::rule('html[data-theme="dark"]', $dark + $both);
    }

    /** Helle oder dunkle Schrift, je nachdem, was besser lesbar ist / Light or dark text, whichever is more readable */
    public static function ink(string $surface): string
    {
        // Weiß gewinnt, solange es AA erreicht: Kopfzeilen in Firmenfarbe tragen gewohnt weiße Schrift
        // White wins as long as it reaches AA: headers in a company colour usually carry white text
        return self::contrast($surface, '#ffffff') >= 4.5
            || self::contrast($surface, '#ffffff') >= self::contrast($surface, self::INK) ? '#ffffff' : self::INK;
    }

    /** Kontrastverhältnis nach WCAG 2.1 / Contrast ratio according to WCAG 2.1 */
    public static function contrast(string $a, string $b): float
    {
        [$x, $y] = [self::luminance($a), self::luminance($b)];

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /** Farbe schrittweise von der Fläche wegführen, bis der Kontrast reicht / Move the colour away from the surface until the contrast suffices */
    private static function reach(string $color, string $surface, float $ratio): string
    {
        $target = self::luminance($surface) > 0.4 ? '#000000' : '#ffffff';
        for ($i = 0; $i <= 20; $i++) {
            $mixed = self::mix($color, $target, $i / 20);
            if (self::contrast($mixed, $surface) >= $ratio) {
                return $mixed;
            }
        }

        return $target;
    }

    private static function mix(string $a, string $b, float $share): string
    {
        $rgb = array_map(fn ($x, $y) => (int) round($x + ($y - $x) * $share), self::rgb($a), self::rgb($b));

        return sprintf('#%02x%02x%02x', ...$rgb);
    }

    private static function luminance(string $color): float
    {
        [$r, $g, $b] = array_map(function ($c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rgb($color));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private static function rgb(string $color): array
    {
        return array_map('hexdec', str_split(substr($color, 1), 2));
    }

    /** Nur #rrggbb gelangt in das CSS / Only #rrggbb gets into the CSS */
    private static function hex(?string $color): ?string
    {
        return is_string($color) && preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : null;
    }

    private static function rule(string $selector, array $variables): string
    {
        $lines = array_map(fn ($k, $v) => "$k:$v", array_keys($variables), $variables);

        return $lines === [] ? '' : $selector . '{' . implode(';', $lines) . '}';
    }
}
