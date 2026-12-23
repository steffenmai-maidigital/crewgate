<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Onboarding;
use App\Models\Process;
use App\Models\Setting;
use Dompdf\Dompdf;
use Dompdf\Options;

class ReportService
{
    /** Zweisprachige Bezeichnungen aller Status / Bilingual labels of all statuses */
    private const STATUS = [
        'draft' => ['in Vorbereitung', 'in preparation'],
        'open' => ['in Bearbeitung', 'in progress'],
        'review' => ['wartet auf HR-Abschluss', 'awaiting HR closure'],
        'done' => ['abgeschlossen', 'completed'],
        'cancelled' => ['abgebrochen', 'cancelled'],
    ];

    /**
     * Audit-Bericht als PDF erzeugen: Firmendaten aus den Einstellungen,
     * Export-Zeitstempel, Löschungen, die zuletzt angelegten Vorgänge und alle
     * Protokolleinträge (inkl. Hash-Kette). Die Einträge werden blockweise
     * gelesen und sofort geschrieben (siehe AuditPdf).
     *
     * Generate the audit report as PDF: company data from the settings, export
     * timestamp, deletions, the most recently created cases and all log entries
     * (incl. hash chain). The entries are read in blocks and written at once
     * (see AuditPdf).
     *
     * @return array{0: string, 1: string}  [PDF-Binärdaten, Dateiname] / [PDF binary data, file name]
     */
    public function buildAuditPdf(?string $exportedBy = null): array
    {
        // Große Protokolle dauern länger als die üblichen 30 Sekunden
        // Large logs take longer than the usual 30 seconds
        @set_time_limit(600);

        $generatedAt = now();
        $company = Setting::get('brand_company_name') ?: 'CrewGate';
        $logo = Setting::get('brand_logo_path');
        $logo = $logo && is_file(public_path($logo)) ? public_path($logo) : null;
        $months = (int) Setting::get('retention_months', '6');
        $retention = Setting::get('retention_enabled', '1') === '1'
            ? "nach $months Monat(en) / after $months month(s)" : 'aus / off';
        // Stand jetzt: Einträge, die währenddessen dazukommen, gehören in den nächsten Bericht
        // State now: entries added in the meantime belong in the next report
        $lastId = (int) ActivityLog::max('id');
        $total = ActivityLog::where('id', '<=', $lastId)->count();
        $deletions = ActivityLog::where('type', ActivityLog::TYPE_DELETION)->where('id', '<=', $lastId);
        $recent = Onboarding::with('steps.role')->orderByDesc('created_at')->orderByDesc('id')->limit(25)->get();

        $pdf = new AuditPdf($this->dompdf());
        $pdf->head($company, 'Audit-Bericht', 'Audit report', [
            'Protokoll des HR-Prozessportals CrewGate: revisionssicher, append-only, SHA-256-Hash-Kette',
            'Audit log of the HR process portal CrewGate: tamper-evident, append-only, SHA-256 hash chain',
        ], Setting::get('brand_header_color') ?: config('product.colors.brand_header_color'), $logo, (bool) config('test.enabled'));
        $pdf->facts([
            ['Erzeugt am', 'Exported at', $generatedAt->format('d.m.Y H:i:s') . ' Uhr (' . config('app.timezone') . ')'],
            ['Erzeugt durch', 'Exported by', $exportedBy ?? 'System'],
            ['Protokolleinträge', 'Log entries', number_format($total, 0, ',', '.')],
            ['Automatische Löschung', 'Automatic deletion', $retention],
        ]);

        $count = (clone $deletions)->count();
        $pdf->heading("1. Löschungen ({$count})", 'Deletions');
        if ($count === 0) {
            $pdf->note('Es wurden bisher keine Vorgänge gelöscht. / No cases have been deleted so far.');
        } else {
            $pdf->table([['Gelöscht am', 'Deleted at', 82], ['Vorgang', 'Case', 108], ['Einzelheiten', 'Details', null]]);
            foreach ($deletions->lazyByIdDesc(500) as $log) {
                $pdf->row([$log->created_at->format('d.m.Y H:i'), $log->onboarding_name ?? ($log->case_number ? 'Nr. / No. ' . $log->case_number : '–'),
                    $pdf->lines($log->message, $log->details || $log->redacted_at ? $this->details($log) : null)]);
                $this->guardMemory($total);
            }
        }

        $pdf->heading("2. Zuletzt angelegte Vorgänge ({$recent->count()})", 'Recently created cases');
        if ($recent->isEmpty()) {
            $pdf->note('Keine Vorgänge vorhanden. / No cases available.');
        } else {
            $processes = Process::all()->keyBy('key');
            $pdf->table([['Mitarbeiter, Abteilung', 'Employee, department', 112], ['Prozess, Stichtag', 'Process, date', 112],
                ['Stand, angelegt am', 'Status, created on', 118], ['Quittiert von', 'Acknowledged by', null]]);
            foreach ($recent as $o) {
                $process = $processes[$o->process ?? Process::ONBOARDING] ?? null;
                [$status, $statusEn] = self::STATUS[$o->status] ?? [$o->status, null];
                $steps = [];
                foreach ($o->steps->sortBy('completed_at') as $s) {
                    $steps[] = [[[$s->role?->bilingualName() ?? '–', 'bold']], AuditPdf::SMALL, AuditPdf::INK];
                    $steps[] = [[[$s->completed_by . ', ' . $s->completed_at?->format('d.m.Y H:i'), 'normal']], AuditPdf::SMALL, AuditPdf::INK];
                }
                $pdf->row([
                    $pdf->lines($o->fullName(), $o->department ?? '–', bold: true),
                    $pdf->lines($process?->name ?? $o->process, $process?->name_en, $o->start_date?->format('d.m.Y') ?? '–'),
                    $pdf->lines($status, $statusEn, $o->created_at->format('d.m.Y')),
                    $steps ?: $pdf->lines('noch keine Quittierungen', 'no acknowledgements yet'),
                ]);
            }
        }

        $pdf->heading('3. Vollständiges Protokoll (' . number_format($total, 0, ',', '.') . ' Einträge)', 'Full audit log');
        $pdf->table([['Nr.', 'No.', 34], ['Zeitpunkt', 'Time', 62], ['Ereignis, Einzelheiten, Prüfsumme (SHA-256)', 'Event, details, checksum (SHA-256)', null],
            ['Benutzer', 'User', 82], ['Typ', 'Type', 68]]);
        foreach (ActivityLog::where('id', '<=', $lastId)->lazyById(500) as $n => $log) {
            $case = $log->onboarding_name ?? ($log->case_number ? 'Nr. / No. ' . $log->case_number : null);
            $text = $case ? [[$case . ': ', 'bold']] : [];
            $cell = [[[...$text, [$log->message, 'normal']], AuditPdf::BODY, AuditPdf::INK]];
            if ($log->details || $log->redacted_at) {
                $cell[] = [[[$this->details($log), 'normal']], AuditPdf::SMALL, AuditPdf::MUTED];
            }
            $cell[] = [[[(string) $log->hash, 'mono']], 5.4, AuditPdf::MUTED];
            $pdf->row([$log->id, $pdf->lines($log->created_at->format('d.m.Y'), $log->created_at->format('H:i:s')), $cell, $log->user ?? 'System',
                ActivityLog::LABELS[$log->type] ?? $log->type]);
            if ($n % 100 === 0) {
                $this->guardMemory($total);
            }
        }

        $binary = $pdf->finish([
            'Jeder Eintrag enthält die Prüfsumme des vorherigen. Diese Hash-Kette (SHA-256) weist Manipulationen nach, siehe ISO/IEC 27001, A.8.15.',
            'Each entry contains the checksum of the previous one. This hash chain (SHA-256) provides tamper evidence, see ISO/IEC 27001, A.8.15.',
            ...array_filter([Setting::get('brand_footer_text')]),
        ], $company . ' · Audit-Bericht vom ' . $generatedAt->format('d.m.Y H:i:s'));

        return [$binary, 'audit-report-' . $generatedAt->format('Y-m-d_His') . '.pdf'];
    }

    private function details(ActivityLog $log): string
    {
        if ($log->redacted_at) {
            return 'nach der Löschung des Vorgangs gekürzt am / redacted after the case was deleted on ' . $log->redacted_at->format('d.m.Y H:i');
        }

        return collect($log->details ?? [])
            ->map(fn ($v, $k) => $k . ': ' . (is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE)))->implode(' · ');
    }

    /**
     * Rechtzeitig mit einer verständlichen Meldung aufhören, statt mit
     * „Speicher erschöpft“ abzubrechen (ein Viertel bleibt für das Schreiben des PDFs)
     *
     * Stop in time with an understandable message instead of failing with
     * "memory exhausted" (a quarter remains for writing the PDF)
     */
    private function guardMemory(int $total): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit > 0 && memory_get_usage(true) > $limit * 0.75) {
            throw new \RuntimeException(__('Das Protokoll ist mit :n Einträgen zu groß für den PDF-Bericht. Der CSV-Export enthält alle Einträge samt Hash-Kette.', ['n' => $total]));
        }
    }

    private function dompdf(): Dompdf
    {
        // dompdf braucht beschreibbare Verzeichnisse (Font-Cache, Temp) –
        // vendor/ gehört im Container root, daher nach storage/ umleiten
        // dompdf needs writable directories (font cache, temp) –
        // vendor/ belongs to root in the container, so redirect to storage/
        $workDir = storage_path('app/dompdf');
        if (! is_dir($workDir)) {
            @mkdir($workDir, 0775, true);
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans'); // Umlaute / umlauts
        $options->set('fontDir', $workDir);
        $options->set('fontCache', $workDir);
        $options->set('tempDir', $workDir);
        $options->set('chroot', base_path());

        return new Dompdf($options);
    }
}
