<?php

namespace App\Services;

use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\FontMetrics;
use Dompdf\Helpers;

/**
 * Schreibt den Audit-Bericht direkt auf die Seiten von dompdf, Zeile für Zeile.
 * Über eine HTML-Seite ging das nur bei kleinen Protokollen: dompdf hält dort
 * jede Tabellenzelle bis zum Schluss im Speicher (etwa 0,3 MB je Eintrag, ab
 * rund 800 Einträgen waren 256 MB voll). So bleibt nur der fertige Seiteninhalt
 * übrig. Maße in Punkt (1/72 Zoll), Seite A4 hoch.
 *
 * Writes the audit report directly onto dompdf's pages, line by line. Via an
 * HTML page this only worked for small logs: there dompdf keeps every table
 * cell in memory until the end (about 0.3 MB per entry, from about 800 entries
 * on 256 MB were full). This way only the finished page content remains.
 * Measurements in points (1/72 inch), page A4 portrait.
 */
class AuditPdf
{
    /** Schriftgrößen: Text, Nebenzeile / Font sizes: text, secondary line */
    public const BODY = 7.5;
    public const SMALL = 6.75;

    public const INK = '#16202c';
    public const MUTED = '#566275';

    private const LEFT = 40;
    private const WIDTH = 515;
    private const TOP = 40;
    private const BOTTOM = 784;
    private const PAD = 4;
    private const LINE = '#c9d0da';

    private Canvas $canvas;
    private FontMetrics $metrics;
    private float $y = self::TOP;

    /** @var array<string, string> */
    private array $fonts = [];

    /** @var array<string, float> Wortbreiten / word widths */
    private array $widths = [];

    /** @var array<array{0: string, 1: float, 2: string}> Spalten der laufenden Tabelle / columns of the current table */
    private array $columns = [];

    public function __construct(private Dompdf $dompdf)
    {
        $dompdf->setPaper('A4', 'portrait');
        $this->canvas = $dompdf->getCanvas();
        $this->metrics = $dompdf->getFontMetrics();
        $this->fonts = [
            'normal' => $this->metrics->getFont('DejaVu Sans'),
            'bold'   => $this->metrics->getFont('DejaVu Sans', 'bold'),
            'mono'   => $this->metrics->getFont('DejaVu Sans Mono'),
        ];
    }

    /**
     * Kopf: Balken in Firmenfarbe, Logo oder Firmenname, großer Titel. Dunkle Schrift
     * auf Weiß, damit der Bericht mit jeder Firmenfarbe lesbar und sparsam zu drucken ist
     *
     * Header: bar in the company colour, logo or company name, large title. Dark text on
     * white so that the report is readable with any company colour and economical to print
     *
     * @param string[] $lines Unterzeilen / sub-lines
     */
    public function head(string $company, string $title, string $titleEn, array $lines, string $color, ?string $logo, bool $testSystem): void
    {
        $this->canvas->filled_rectangle(self::LEFT, $this->y, self::WIDTH, 5, $this->color($color));
        $this->y += 18;
        $x = self::LEFT;
        if ($logo && $size = $this->logoSize($logo)) {
            try {
                $this->canvas->image($logo, $x, $this->y, $size[0], $size[1]);
                $x += $size[0] + 10;
            } catch (\Throwable $e) {
                report($e);   // Bericht auch ohne Logo / report even without the logo
            }
            $this->y += $size[1] - 11;
        }
        $this->draw([[$company, 'bold']], $x, 10, self::INK);
        $this->y += 26;
        $this->draw([[$title, 'bold']], self::LEFT, 21, self::INK);
        $this->y += 9.5;
        $this->draw([[$titleEn, 'normal']], self::LEFT + $this->width($title, 'bold', 21) + 9, 11, self::MUTED);
        $this->y += 20;
        foreach ($lines as $line) {
            $this->paragraph([[$line, 'normal']], self::BODY, self::MUTED);
        }
        $this->y += 9;

        if ($testSystem) {
            $this->canvas->rectangle(self::LEFT, $this->y, self::WIDTH, 18, $this->color('#a12622'), 1.5);
            $width = $this->width('TESTSYSTEM', 'bold', 9);
            $this->y += 4;
            $this->draw([['TESTSYSTEM', 'bold']], self::LEFT + (self::WIDTH - $width) / 2, 9, '#a12622');
            $this->y += 24;
        }
    }

    /**
     * Eckdaten in zwei Spalten: Bezeichnung in beiden Sprachen, darunter der Wert
     *
     * Key data in two columns: label in both languages, the value below
     *
     * @param array<array{0: string, 1: string, 2: string}> $facts [Bezeichnung, englisch, Wert] / [label, English, value]
     */
    public function facts(array $facts): void
    {
        foreach (array_chunk($facts, 2) as $pair) {
            $this->canvas->line(self::LEFT, $this->y, self::LEFT + self::WIDTH, $this->y, $this->color(self::LINE), 0.5);
            $top = $this->y + 6;
            foreach ($pair as $i => [$label, $english, $value]) {
                $x = self::LEFT + $i * self::WIDTH / 2;
                $this->y = $top;
                $this->draw([[$label . ' / ' . $english, 'normal']], $x, self::SMALL, self::MUTED);
                $this->y += 10;
                $this->draw([[$value, 'bold']], $x, 9, self::INK);
            }
            $this->y = $top + 26;
        }
        $this->canvas->line(self::LEFT, $this->y, self::LEFT + self::WIDTH, $this->y, $this->color(self::LINE), 0.5);
        $this->y += 8;
    }

    public function heading(string $text, string $english): void
    {
        $this->columns = [];
        $this->room(80);
        $this->y += 18;
        $this->draw([[$text, 'bold']], self::LEFT, 12, self::INK);
        $this->y += 3.6;
        $this->draw([[$english, 'normal']], self::LEFT + $this->width($text, 'bold', 12) + 7, 8, self::MUTED);
        $this->y += 17;
    }

    /**
     * Zelle mit einer Hauptzeile und ruhigen Nebenzeilen
     *
     * Cell with one main line and calm secondary lines
     */
    public function lines(?string $main, ?string $second = null, ?string $third = null, bool $bold = false): array
    {
        $cell = [[[[(string) $main, $bold ? 'bold' : 'normal']], self::BODY, self::INK]];
        foreach (array_filter([$second, $third], 'filled') as $text) {
            $cell[] = [[[$text, 'normal']], self::SMALL, self::MUTED];
        }

        return $cell;
    }

    /** Ruhiger Hinweis / Calm note */
    public function note(string $text): void
    {
        $this->paragraph([[$text, 'normal']], self::BODY, self::MUTED);
    }

    /**
     * Tabelle beginnen; der Kopf wiederholt sich auf jeder Seite
     *
     * Start a table; the header repeats on every page
     *
     * @param array<array{0: string, 1: string, 2: ?float}> $columns [Titel, englisch, Breite oder null = Rest] / [title, English, width or null = rest]
     */
    public function table(array $columns): void
    {
        $fixed = array_sum(array_map(fn ($c) => $c[2] ?? 0, $columns));
        $free = count(array_filter($columns, fn ($c) => $c[2] === null));
        $this->columns = array_map(fn ($c) => [$c[0], $c[2] ?? (self::WIDTH - $fixed) / max(1, $free), $c[1]], $columns);
        $this->tableHead();
    }

    /**
     * Tabellenzeile. Jede Zelle ist ein Text oder eine Liste von Absätzen
     * [Läufe, Größe, Farbe]; ein Lauf ist [Text, Schrift].
     *
     * Table row. Each cell is a text or a list of paragraphs
     * [runs, size, colour]; a run is [text, font].
     */
    public function row(array $cells): void
    {
        $cellLines = [];
        $height = 0;
        foreach (array_values($cells) as $i => $cell) {
            $lines = [];
            foreach (is_array($cell) ? $cell : [[[[(string) $cell, 'normal']], self::BODY, self::INK]] as [$runs, $size, $color]) {
                foreach ($this->wrap($runs, $this->columns[$i][1] - 2 * self::PAD, $size) as $line) {
                    $lines[] = [$line, $size, $color];
                }
            }
            $cellLines[] = $lines;
            $height = max($height, array_sum(array_map(fn ($l) => $l[1] * 1.32, $lines)));
        }

        // Passt die Zeile nicht mehr, auf der nächsten Seite beginnen; ist sie
        // höher als eine Seite, läuft sie über mehrere
        // If the row no longer fits, start on the next page; if it is higher
        // than a page, it runs across several
        $this->room(min($height, 600) + 2 * self::PAD);
        $this->y += self::PAD;
        $rest = max(1, max(array_map('count', $cellLines)));
        for ($n = 0; $n < $rest; $n++) {
            $step = 0;
            foreach ($cellLines as $lines) {
                $step = max($step, isset($lines[$n]) ? $lines[$n][1] * 1.32 : 0);
            }
            if ($this->y + $step > self::BOTTOM) {
                $this->nextPage();
                $this->y += self::PAD;
            }
            $x = self::LEFT;
            foreach ($cellLines as $i => $lines) {
                if (isset($lines[$n])) {
                    $this->draw($lines[$n][0], $x + self::PAD, $lines[$n][1], $lines[$n][2]);
                }
                $x += $this->columns[$i][1];
            }
            $this->y += $step;
        }
        $this->y += self::PAD;
        $this->canvas->line(self::LEFT, $this->y, self::LEFT + self::WIDTH, $this->y, $this->color(self::LINE), 0.4);
    }

    /**
     * Schlusstext, laufende Fußzeile mit Seitenzahlen, fertiges PDF
     *
     * Closing text, running footer with page numbers, finished PDF
     *
     * @param string[] $closing
     */
    public function finish(array $closing, string $running): string
    {
        $this->columns = [];
        $this->room(20 + count($closing) * 22);
        $this->y += 14;
        foreach ($closing as $text) {
            $this->note($text);
            $this->y += 2;
        }
        $muted = $this->color(self::MUTED);
        // dompdf merkt sich die letzte Farbe und ließe sie sonst auf Seite 1 weg
        // dompdf remembers the last colour and would otherwise omit it on page 1
        $this->canvas->text(self::LEFT, $this->y, ' ', $this->fonts['normal'], self::SMALL, $this->color(self::INK));
        $this->canvas->page_text(self::LEFT, self::BOTTOM + 16, $running, $this->fonts['normal'], self::SMALL, $muted);
        // Breite der Seitenzahl mit Ziffern schätzen: Die Platzhalter sind breiter als das Ergebnis
        // Estimate the width of the page number with digits: the placeholders are wider than the result
        $sample = 'Seite / Page ' . str_repeat('0', 2 * strlen((string) $this->canvas->get_page_count())) . ' / ';
        $this->canvas->page_text(self::LEFT + self::WIDTH - $this->width($sample, 'normal', self::SMALL), self::BOTTOM + 16,
            'Seite / Page {PAGE_NUM} / {PAGE_COUNT}', $this->fonts['normal'], self::SMALL, $muted);

        return (string) $this->canvas->output();
    }

    // ---- intern / internal ------------------------------------------------

    /** Umbrochener Absatz über die ganze Breite / Wrapped paragraph across the full width */
    private function paragraph(array $runs, float $size, string $color): void
    {
        foreach ($this->wrap($runs, self::WIDTH, $size) as $line) {
            $this->room($size * 1.45);
            $this->draw($line, self::LEFT, $size, $color);
            $this->y += $size * 1.45;
        }
    }

    private function tableHead(): void
    {
        $lines = array_map(fn ($c) => [
            ...array_map(fn ($l) => [$l, self::INK], $this->wrap([[$c[0], 'bold']], $c[1] - 2 * self::PAD, self::SMALL)),
            ...array_map(fn ($l) => [$l, self::MUTED], $this->wrap([[$c[2], 'normal']], $c[1] - 2 * self::PAD, self::SMALL)),
        ], $this->columns);
        $height = max(array_map('count', $lines)) * 9 + 2 * self::PAD;
        if ($this->y + $height + 30 > self::BOTTOM) {
            $this->canvas->new_page();
            $this->y = self::TOP;
        }
        $this->canvas->filled_rectangle(self::LEFT, $this->y, self::WIDTH, $height, $this->color('#eef1f5'));
        $x = self::LEFT;
        foreach ($lines as $i => $cell) {
            $top = $this->y;
            $this->y += self::PAD;
            foreach ($cell as [$line, $color]) {
                $this->draw($line, $x + self::PAD, self::SMALL, $color);
                $this->y += 9;
            }
            $this->y = $top;
            $x += $this->columns[$i][1];
        }
        $this->y += $height;
    }

    private function nextPage(): void
    {
        $this->canvas->new_page();
        $this->y = self::TOP;
        if ($this->columns) {
            $this->tableHead();
        }
    }

    private function room(float $height): void
    {
        if ($this->y + $height > self::BOTTOM) {
            $this->nextPage();
        }
    }

    /**
     * Text umbrechen; Läufe können die Schrift wechseln, überlange Wörter werden geteilt
     *
     * Wrap text; runs may change the font, overlong words are split
     *
     * @param array<array{0: string, 1: string}> $runs
     * @return array<array<array{0: string, 1: string}>>
     */
    private function wrap(array $runs, float $width, float $size): array
    {
        $lines = [];
        $line = [];
        $used = 0.0;
        $add = function (string $text, string $font, float $w) use (&$line, &$used) {
            $last = count($line) - 1;
            if ($last >= 0 && $line[$last][1] === $font) {
                $line[$last][0] .= $text;
            } else {
                $line[] = [$text, $font];
            }
            $used += $w;
        };
        foreach ($runs as [$text, $font]) {
            foreach (preg_split('/(\s+)|(?<=\p{L}-)/u', mb_scrub($text), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                if (trim($word) === '') {
                    if ($used > 0) {
                        $add(' ', $font, $this->width(' ', $font, $size));
                    }
                    continue;
                }
                $w = $this->width($word, $font, $size);
                if ($used > 0 && $used + $w > $width) {
                    $lines[] = $line;
                    $line = [];
                    $used = 0.0;
                }
                while ($w > $width && mb_strlen($word) > 1) {
                    $fits = max(1, (int) floor(mb_strlen($word) * $width / $w * 0.95));
                    $part = mb_substr($word, 0, $fits);
                    $lines[] = [[$part, $font]];
                    $word = mb_substr($word, $fits);
                    $w = $this->width($word, $font, $size);
                }
                $add($word, $font, $w);
            }
        }
        if ($line !== []) {
            $lines[] = $line;
        }

        return $lines;
    }

    private function draw(array $line, float $x, float $size, string $color): void
    {
        foreach ($line as [$text, $font]) {
            $this->canvas->text($x, $this->y, $text, $this->fonts[$font], $size, $this->color($color));
            $x += $this->width($text, $font, $size);
        }
    }

    private function width(string $text, string $font, float $size): float
    {
        $key = $font . '|' . $size . '|' . $text;
        if (! isset($this->widths[$key])) {
            if (count($this->widths) > 5000) {
                $this->widths = [];
            }
            $this->widths[$key] = (float) $this->canvas->get_text_width($text, $this->fonts[$font], $size);
        }

        return $this->widths[$key];
    }

    /** #rrggbb → Anteile 0–1 / #rrggbb → fractions 0–1 */
    private function color(string $hex): array
    {
        return array_map(fn ($c) => hexdec($c) / 255, str_split(substr($hex, 1), 2));
    }

    /** Breite und Höhe des Logos (22,5 pt hoch) / Width and height of the logo (22.5 pt high) */
    private function logoSize(string $file): ?array
    {
        try {
            [$width, $height] = Helpers::dompdf_getimagesize($file, $this->dompdf->getHttpContext());
        } catch (\Throwable) {
            return null;
        }

        return $width > 0 && $height > 0 ? [min(200, 22.5 * $width / $height), 22.5] : null;
    }
}
