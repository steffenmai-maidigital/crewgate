<?php

use App\Services\MailerService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Abgebrochene Vorgänge bekommen das Datum des Abbruchs (completed_at).
 *    Bisher blieb es leer, und die Löschfrist griff bei ihnen nie. Der Zeitpunkt
 *    kommt aus dem Protokoll, sonst aus der letzten Änderung des Vorgangs.
 * 2. Das Passwort des Mailservers wird mit dem APP_KEY verschlüsselt, wie das
 *    des Servicekontos.
 * Idempotent; down() ändert nichts (der Weg zurück führt über die Sicherung,
 * die das Update vorher anlegt).
 *
 * 1. Cancelled cases get the date of the cancellation (completed_at). It used to
 *    stay empty, and the retention period never applied to them. The time comes
 *    from the log, otherwise from the last change of the case.
 * 2. The mail server password is encrypted with the APP_KEY, like the one of the
 *    service account.
 * Idempotent; down() changes nothing (the way back is the backup the update
 * creates beforehand).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('onboardings') && Schema::hasTable('activity_logs')) {
            foreach (DB::table('onboardings')->where('status', 'cancelled')->whereNull('completed_at')->get(['id', 'updated_at']) as $case) {
                $logged = DB::table('activity_logs')->where('onboarding_id', $case->id)
                    ->where('message', 'Vorgang durch HR abgebrochen')->max('created_at');
                DB::table('onboardings')->where('id', $case->id)
                    ->update(['completed_at' => $logged ?? $case->updated_at ?? now()]);
            }
        }

        if (Schema::hasTable('settings')) {
            $password = (string) DB::table('settings')->where('key', 'smtp_password')->value('value');
            if ($password !== '' && ! MailerService::isEncrypted($password)) {
                MailerService::storePassword($password);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
