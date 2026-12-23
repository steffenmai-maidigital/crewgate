<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogController extends Controller
{
    public function index(Request $request)
    {
        // „typ“ = alter Parametername (Lesezeichen) / "typ" = old parameter name (bookmarks)
        $type = $request->query('type', $request->query('typ'));
        $type = is_string($type) ? $type : null;

        $logs = ActivityLog::query()->with('onboarding')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByDesc('id')   // nicht nach Zeit: mehrere Einträge je Sekunde / not by time: several entries per second
            ->paginate(50)
            ->withQueryString();

        return view('logs', [
            'logs' => $logs,
            'type' => $type,
            // alle Typen filterbar, auch Benutzer, Anmeldungen und Exporte
            // every type can be filtered, including users, sign-ins and exports
            'types' => ['' => 'Alle Einträge'] + ActivityLog::LABELS,
        ]);
    }

    /**
     * Hash-Kette prüfen (Standard 06); das Ergebnis steht auch im Protokoll
     *
     * Check the hash chain (standard 06); the result is also in the log
     */
    public function verify()
    {
        $result = ActivityLog::verifyChain();
        $first = $result['broken'][0] ?? null;

        ActivityLog::write(ActivityLog::TYPE_SETTINGS, 'Hash-Kette des Protokolls geprüft', $this->user()['username'] ?? null, null, [
            'Einträge' => $result['entries'],
            'Davon gekürzt' => $result['redacted'],
            'Auffällig' => count($result['broken']) . ($first ? ' (ab Nr. ' . $first . ')' : ''),
            'Fehlend am Ende' => $result['missing'],
        ]);

        if ($first !== null) {
            return back()->withErrors(['chain' => __('Integrität des Protokolls verletzt: :n Einträge passen nicht zur Hash-Kette, zuerst Nr. :id. Dort wurde nachträglich geändert oder gelöscht.', ['n' => count($result['broken']), 'id' => $first])]);
        }
        if ($result['missing'] > 0) {
            return back()->withErrors(['chain' => __('Integrität des Protokolls verletzt: Am Ende fehlen :n Einträge.', ['n' => $result['missing']])]);
        }

        return back()->with('ok', implode(' ', array_filter([
            __('Hash-Kette in Ordnung: :n Einträge geprüft, keine nachträgliche Änderung.', ['n' => $result['entries']]),
            $result['redacted'] ? __(':n Einträge sind nach der Löschung ihres Vorgangs gekürzt (zuletzt am :datum).', ['n' => $result['redacted'], 'datum' => \Illuminate\Support\Carbon::parse($result['redacted_at'])->format('d.m.Y H:i')]) : null,
            $result['parallel'] ? __(':n Einträge aus einer älteren Version entstanden gleichzeitig mit einem anderen; ihr Inhalt ist unverändert.', ['n' => $result['parallel']]) : null,
        ])));
    }

    /**
     * PDF-Audit-Bericht herunterladen (Firmendaten, Zeitstempel, Löschungen, Vorgänge)
     *
     * Download the PDF audit report (company data, timestamp, deletions, cases)
     */
    public function exportPdf(\App\Services\ReportService $reports)
    {
        $user = $this->user();

        // Häufigste Ursache für Fehler: Image wurde nach dem Update nicht neu
        // gebaut, dann fehlt die dompdf-Bibliothek.
        // Most common cause of errors: the image was not rebuilt after the
        // update, so the dompdf library is missing.
        if (! class_exists(\Dompdf\Dompdf::class)) {
            return back()->withErrors([
                'export' => __('PDF-Export nicht möglich: Die Bibliothek „dompdf“ ist im Container nicht installiert. Bitte das Docker-Image ohne Cache neu bauen (docker compose build --no-cache && docker compose up -d).'),
            ]);
        }

        try {
            [$pdf, $filename] = $reports->buildAuditPdf($user['name'] ?? $user['username'] ?? 'unbekannt');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('PDF-Audit-Bericht fehlgeschlagen: ' . $e->getMessage(), ['exception' => $e]);

            return back()->withErrors([
                'export' => __('PDF-Export fehlgeschlagen: :fehler', ['fehler' => $e->getMessage()]),
            ]);
        }

        ActivityLog::write(ActivityLog::TYPE_EXPORT, 'Audit-Bericht als PDF exportiert', $user['username'] ?? null);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Vollständiger CSV-Export des Protokolls (append-only, inkl. Hash-Kette
     * zur Integritätsprüfung). Der Export selbst wird protokolliert.
     *
     * Full CSV export of the log (append-only, incl. hash chain
     * for integrity checks). The export itself is logged.
     */
    public function export(Request $request): StreamedResponse
    {
        $user = $this->user();

        ActivityLog::write(ActivityLog::TYPE_EXPORT, 'Protokoll als CSV exportiert', $user['username'] ?? null);

        $filename = 'audit-log-' . now()->format('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8-BOM für Excel / UTF-8 BOM for Excel

            // Ohne Escape-Zeichen (escape: ''): Sonst bliebe ein Anführungszeichen nach einem
            // Backslash unverdoppelt, und die Spalten verrutschten
            // Without an escape character (escape: ''): otherwise a quote after a backslash
            // would stay undoubled and the columns would shift
            if (config('test.enabled')) {
                fputcsv($out, ['TESTSYSTEM – Export aus einem Testsystem / Export from a TEST system'], ';', escape: '');
            }
            fputcsv($out, ['ID', 'Zeitpunkt / Timestamp', 'Typ / Type', 'Benutzer / User', 'Vorgang-ID / Case ID', 'Vorgang / Case', 'Prozess / Process', 'Ereignis / Event', 'Details', 'Hash (SHA-256-Kette / chain)',
                'Salt', 'Inhalts-Hash / Content hash', 'Gekürzt am / Redacted at'], ';', escape: '');

            ActivityLog::with('onboarding')->chunkById(500, function ($rows) use ($out) {
                foreach ($rows as $log) {
                    fputcsv($out, array_map([self::class, 'csvCell'], [
                        $log->id,
                        $log->created_at->format('Y-m-d H:i:s'),
                        $log->type,
                        $log->user ?? 'System',
                        $log->case_number ?? $log->onboarding_id,
                        $log->onboarding_name,
                        $log->onboarding?->processLabel(),
                        $log->message,
                        $log->details ? json_encode($log->details, JSON_UNESCAPED_UNICODE) : '',
                        $log->hash,
                        $log->salt,
                        $log->content_hash,
                        $log->redacted_at?->format('Y-m-d H:i:s'),
                    ]), ';', escape: '');
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Schutz vor Formeln in Tabellenprogrammen: Beginnt ein Wert mit = + - @,
     * Tabulator, Wagenrücklauf oder Apostroph, bekommt er ein Apostroph davor.
     * Für die Hash-Prüfung genau ein führendes Apostroph wieder entfernen.
     *
     * Protection against formulas in spreadsheet programs: a value starting
     * with = + - @, tab, carriage return or apostrophe gets an apostrophe in
     * front. For the hash check remove exactly one leading apostrophe again.
     */
    public static function csvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && str_contains("=+-@\t\r'", $value[0])) {
            return "'" . $value;
        }

        return $value;
    }
}
