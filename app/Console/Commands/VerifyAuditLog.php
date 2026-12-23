<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use Illuminate\Console\Command;

/**
 * Hash-Kette des Protokolls prüfen, z. B. für eine Überwachung
 * (Rückgabewert 1 = Integrität verletzt).
 *   docker exec crewgate php artisan audit:verify
 *
 * Check the hash chain of the log, e.g. for monitoring
 * (exit code 1 = integrity violated).
 *   docker exec crewgate php artisan audit:verify
 */
class VerifyAuditLog extends Command
{
    protected $signature = 'audit:verify';

    protected $description = 'Prüft die Hash-Kette des Protokolls (Rückgabewert 1 = Integrität verletzt).';

    public function handle(): int
    {
        $result = ActivityLog::verifyChain();
        $this->line("{$result['entries']} Einträge geprüft, davon {$result['parallel']} gleichzeitig entstanden (ältere Version).");

        if ($result['broken'] !== [] || $result['missing'] > 0) {
            $this->error('Integrität verletzt: ' . count($result['broken']) . ' Einträge passen nicht zur Kette'
                . ($result['broken'] ? ' (Nr. ' . implode(', ', array_slice($result['broken'], 0, 20)) . ')' : '')
                . ', am Ende fehlen ' . $result['missing'] . '.');

            return self::FAILURE;
        }
        $this->info('Hash-Kette in Ordnung.');

        return self::SUCCESS;
    }
}
