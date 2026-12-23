<?php

namespace App\Console\Commands;

use App\Models\Onboarding;
use App\Models\Setting;
use App\Services\CaseEraser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeCompletedOnboardings extends Command
{
    protected $signature = 'onboarding:purge';

    protected $description = 'Löscht Vorgänge nach Ablauf der konfigurierten Aufbewahrungsfrist (Einstellungen: Schalter + Monate).';

    public function handle(CaseEraser $eraser): int
    {
        // Schalter aus den Einstellungen (Standard: aktiv)
        // Switch from the settings (default: active)
        if (Setting::get('retention_enabled', '1') !== '1') {
            $this->info('Automatische Löschung ist in den Einstellungen deaktiviert – nichts zu tun.');
            return self::SUCCESS;
        }

        $months = (int) Setting::get('retention_months', '6');
        $months = max(1, min(120, $months));
        $cutoff = now()->subMonths($months);

        $candidates = Onboarding::whereIn('status', ['done', 'cancelled'])
            ->whereNotNull('completed_at')
            ->where('completed_at', '<=', $cutoff)
            ->get();

        foreach ($candidates as $onboarding) {
            $cancelled = $onboarding->status === 'cancelled';
            $eraser->erase($onboarding, $cancelled ? 'Abgebrochener Vorgang nach Aufbewahrungsfrist automatisch gelöscht' : 'Vorgang nach Aufbewahrungsfrist automatisch gelöscht', 'System', [
                $cancelled ? 'Abgebrochen am' : 'Abgeschlossen am' => $onboarding->completed_at->format('d.m.Y H:i'),
                'Aufbewahrung' => $months . ' Monat(e)',
            ]);
        }

        // Vorgänge, die eine ältere Version gelöscht hat: Angaben in Protokoll und Mail-Log nachholen
        // Cases deleted by an older version: catch up on the details in the log and the mail log
        $redacted = $eraser->redactDeletedCases('System');
        if ($redacted > 0) {
            $this->info($redacted . ' Protokolleinträge zu früher gelöschten Vorgängen gekürzt.');
            // Reste in freien Bereichen der Datei entfernen (ältere Versionen überschrieben sie nicht)
            // Remove leftovers in free areas of the file (older versions did not overwrite them)
            try {
                DB::statement('VACUUM');
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $this->info($candidates->count() . ' Vorgang/Vorgänge gelöscht (Frist: ' . $months . ' Monate, Stichtag ' . $cutoff->format('d.m.Y') . ').');

        return self::SUCCESS;
    }
}
