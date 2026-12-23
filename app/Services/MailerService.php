<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

class MailerService
{
    /**
     * SMTP-/SMTPS-Einstellungen aus der Datenbank auf die
     * Laufzeitkonfiguration anwenden (DB hat Vorrang vor .env).
     *
     * Apply the SMTP/SMTPS settings from the database to the
     * runtime configuration (DB takes precedence over .env).
     */
    public static function applyDatabaseConfig(): void
    {
        // Demo-Modus: keine echten Mails versenden, alles ins Laravel-Log
        // Demo mode: send no real mails, everything goes into the Laravel log
        if (config('demo.enabled')) {
            config(['mail.default' => 'log']);
            return;
        }

        // Antwortet der Mailserver nicht, nach 10 Sekunden aufgeben statt nach 60
        // If the mail server does not answer, give up after 10 seconds instead of 60
        config(['mail.mailers.smtp.timeout' => 10]);

        try {
            $host = Setting::get('smtp_host');
        } catch (\Throwable) {
            return; // z. B. vor der ersten Migration / e.g. before the first migration
        }

        if (! $host) {
            return;
        }

        $scheme = Setting::get('smtp_encryption', 'tls'); // tls | smtps | none

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => (int) Setting::get('smtp_port', '587'),
            'mail.mailers.smtp.username' => Setting::get('smtp_username') ?: null,
            'mail.mailers.smtp.password' => self::password() ?: null,
            // 'smtps' = implizites TLS (Port 465), sonst STARTTLS/Klartext
            // 'smtps' = implicit TLS (port 465), otherwise STARTTLS/plain text
            'mail.mailers.smtp.scheme' => $scheme === 'smtps' ? 'smtps' : 'smtp',
            // STARTTLS gewählt: ohne Verschlüsselung nicht senden (sonst ginge das Passwort
            // im Klartext an einen Server, der kein STARTTLS anbietet); „Keine“: auch nicht versuchen
            // STARTTLS chosen: do not send without encryption (otherwise the password would go in
            // plain text to a server that offers no STARTTLS); "none": do not even try it
            'mail.mailers.smtp.require_tls' => $scheme === 'tls',
            'mail.mailers.smtp.auto_tls' => $scheme !== 'none',
            'mail.from.address' => Setting::get('smtp_from_address', config('mail.from.address')),
            'mail.from.name' => Setting::get('smtp_from_name', config('mail.from.name')),
        ]);
    }

    /**
     * Passwort des Mailservers verschlüsselt speichern (APP_KEY), wie das des Servicekontos
     *
     * Store the mail server password encrypted (APP_KEY), like the one of the service account
     */
    public static function storePassword(#[\SensitiveParameter] ?string $password): void
    {
        Setting::set('smtp_password', filled($password) ? Crypt::encryptString($password) : null);
    }

    /** Gespeichertes Passwort im Klartext / Stored password in plain text */
    public static function password(): string
    {
        $stored = (string) Setting::get('smtp_password', '');
        try {
            return $stored === '' ? '' : Crypt::decryptString($stored);
        } catch (\Throwable) {
            // Noch im Klartext (ältere Version, eingespielte Sicherung): so verwenden.
            // Sieht der Wert verschlüsselt aus, passt der APP_KEY nicht mehr: nicht senden
            // Still in plain text (older version, restored backup): use as is. If the value
            // looks encrypted, the APP_KEY no longer matches: do not send it
            return self::isEncrypted($stored) ? '' : $stored;
        }
    }

    /** Sieht der Wert aus wie von Laravel verschlüsselt? / Does the value look encrypted by Laravel? */
    public static function isEncrypted(string $value): bool
    {
        $package = json_decode((string) base64_decode($value, true), true);

        return is_array($package) && isset($package['iv'], $package['value'], $package['mac']);
    }
}
