<?php

namespace App\Support;

use Closure;
use Illuminate\Http\UploadedFile;

/**
 * SVG-Logo nur als einfache Grafik (Standard 06): keine Skripte, Ereignisse, Verweise nach außen
 * oder eingebetteten Inhalte. Zusätzlich liefert der Server Logos mit Sandbox-CSP aus.
 *
 * SVG logo only as a plain graphic (Standard 06): no scripts, event handlers, external references
 * or embedded content. In addition, the server delivers logos with a sandbox CSP.
 */
class SvgLogo
{
    /** Prüfregel für das Formularfeld / Validation rule for the form field */
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $file, Closure $fail): void {
            if ($file instanceof UploadedFile && $file->guessExtension() === 'svg'
                && ! self::isPlain((string) file_get_contents($file->getRealPath()))) {
                $fail(__('Das SVG-Logo enthält Skripte, Verweise oder eingebettete Inhalte. Bitte ein einfaches SVG oder ein PNG verwenden.'));
            }
        };
    }

    public static function isPlain(string $svg): bool
    {
        // Nullbytes: andere Zeichenkodierung (UTF-16), in der das Muster nichts fände
        // Null bytes: another character encoding (UTF-16) in which the pattern would find nothing
        return ! str_contains($svg, "\0") && ! preg_match(
            '/<\s*script|<\s*foreignObject|<!ENTITY|\son[a-z]+\s*=|javascript:'
            . '|href\s*=\s*["\']\s*(?!#|data:image\/(?:png|jpe?g|gif|webp)[;,])|<\s*(?:iframe|embed|object)\b/i', $svg);
    }
}
