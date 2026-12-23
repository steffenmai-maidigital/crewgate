<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Persönliche Angaben gelöschter Vorgänge aus Protokoll und Mail-Log entfernen
 * können (siehe CaseEraser): Vorgangsnummer, die nach der Löschung bleibt,
 * Zeitpunkt der Kürzung und im Protokoll ein Hash des Inhalts mit Salt.
 * Vorhandene Hashes bleiben, wie sie sind; hier wird noch nichts entfernt.
 * Idempotent; down() entfernt die Spalten wieder.
 *
 * Make it possible to remove personal details of deleted cases from the log and
 * the mail log (see CaseEraser): case number that stays after the deletion, time
 * of the redaction and, in the log, a salted hash of the content. Existing
 * hashes stay as they are; nothing is removed here yet. Idempotent; down()
 * removes the columns again.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'activity_logs' => ['case_number', 'salt', 'content_hash', 'redacted_at'],
        'mail_logs'     => ['case_number', 'redacted_at'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $name => $columns) {
            if (! Schema::hasTable($name) || Schema::hasColumn($name, 'case_number')) {
                continue;
            }
            Schema::table($name, function (Blueprint $table) use ($columns) {
                $table->unsignedBigInteger('case_number')->nullable()->index();
                $table->timestamp('redacted_at')->nullable();
                if (in_array('salt', $columns, true)) {
                    $table->string('salt', 32)->nullable();
                    $table->string('content_hash', 64)->nullable();
                }
            });
            DB::table($name)->whereNotNull('onboarding_id')->update(['case_number' => DB::raw('onboarding_id')]);
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $name => $columns) {
            if (Schema::hasTable($name) && Schema::hasColumn($name, 'case_number')) {
                Schema::table($name, function (Blueprint $table) use ($name, $columns) {
                    $table->dropIndex($name . '_case_number_index');
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
