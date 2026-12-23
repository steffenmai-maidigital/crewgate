<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\HtmlString;

/**
 * Macht aus dem Text einer E-Mail die gestaltete Fassung. Grundlage bleibt
 * allein der Text, auch der aus eigenen Vorlagen: Absätze, Listen
 * („  - Feld: Wert“) und der Portal-Link als Knopf. Der Text geht zusätzlich
 * als reine Textfassung mit und steht unverändert im Mail-Log.
 *
 * Turns the text of an e-mail into the designed version. The text alone stays
 * the basis, including the one from custom templates: paragraphs, lists
 * ("  - field: value") and the portal link as a button. The text is also sent
 * along as the plain version and is in the mail log unchanged.
 */
class MailHtml
{
    /** Trenner zwischen deutschem und englischem Teil / Separator between the German and English part */
    private const SEPARATOR = '/\R\R-{10,}\R\R/';

    /**
     * @param string $headline Überschrift / heading
     * @param ?string $subline Zeile darunter / line below it
     * @param ?string $link Portal-Link, der als Knopf erscheint / portal link that appears as a button
     */
    public static function render(string $text, string $headline, ?string $subline = null, ?string $link = null): HtmlString
    {
        $seen = [];
        $parts = [];
        foreach (preg_split(self::SEPARATOR, $text) ?: [$text] as $n => $part) {
            $parts[$n] = [];
            foreach (preg_split('/\R[ \t]*\R/', $part) ?: [] as $block) {
                if (trim($block) !== '') {
                    array_push($parts[$n], ...self::block(trim($block, "\r\n"), $link, $seen));
                }
            }
        }

        $color = Setting::get('brand_header_color');
        $color = preg_match('/^#[0-9a-f]{6}$/i', (string) $color) ? $color : config('product.colors.brand_header_color');

        return new HtmlString(view('mail.message', [
            'company' => Setting::get('brand_company_name') ?: 'CrewGate',
            'headline' => $headline,
            'subline' => $subline,
            'parts' => $parts,
            'link' => $link,
            'color' => $color,
            'ink' => BrandColors::ink($color),
        ])->render());
    }

    /**
     * Ein Absatz des Textes → [Art, Inhalt], Art: text, quiet, table, list, button
     *
     * One paragraph of the text → [kind, content], kind: text, quiet, table, list, button
     *
     * @return array<array{0: string, 1: mixed}>
     */
    private static function block(string $block, ?string $link, array &$seen): array
    {
        $out = [];
        $text = [];
        $items = [];
        $flushText = function () use (&$out, &$text) {
            if ($text !== []) {
                $all = implode("\n", $text);
                $quiet = preg_match('/^(Diese Nachricht wurde automatisch|This message was sent automatically)/', $all);
                $out[] = [$quiet ? 'quiet' : 'text', self::links($all)];
                $text = [];
            }
        };
        $flushItems = function () use (&$out, &$items, &$seen) {
            if ($items === []) {
                return;
            }
            // Dieselbe Aufstellung steht zweisprachig schon im deutschen Teil: nicht wiederholen
            // The same list is already in the German part in both languages: do not repeat it
            $key = md5(json_encode([end($out), $items]));
            if (isset($seen[$key])) {
                array_pop($out);
                if (! isset($seen['note'])) {
                    $seen['note'] = true;
                    $out[] = ['quiet', 'See the list above.'];
                }
            } else {
                $seen[$key] = true;
                $pairs = array_map(fn ($i) => explode(': ', $i, 2), $items);
                $table = array_filter($pairs, fn ($p) => count($p) === 2 && mb_strlen($p[0]) <= 90);
                $out[] = count($table) === count($items) ? ['table', $pairs] : ['list', array_map(self::links(...), $items)];
            }
            $items = [];
        };

        foreach (preg_split('/\R/', $block) ?: [] as $line) {
            if ($link && trim($line) === $link) {
                // „CrewGate-Portal:“ direkt darüber sagt schon der Knopf / the button already says "CrewGate portal:" right above it
                if (count($text) === 1 && preg_match('/^CrewGate[ -]Portal:$/i', trim($text[0]))) {
                    $text = [];
                }
                $flushText();
                $flushItems();
                $out[] = ['button', $link];
            } elseif (preg_match('/^\s*[-•*]\s+(.+)$/u', $line, $m)) {
                if (count($text) === 1 && str_ends_with(rtrim($text[0]), ':')) {
                    $out[] = ['label', rtrim(rtrim($text[0]), ':')];
                    $text = [];
                }
                $flushText();
                $items[] = $m[1];
            } else {
                $flushItems();
                $text[] = $line;
            }
        }
        $flushItems();
        $flushText();

        return $out;
    }

    /** Text maskieren, Internetadressen als Verweis / Escape text, web addresses as links */
    private static function links(string $text): HtmlString
    {
        return new HtmlString(nl2br(preg_replace('~https?://[^\s<>"]+[^\s<>".,;:)]~u', '<a href="$0" class="link">$0</a>', e($text)) ?? e($text)));
    }
}
