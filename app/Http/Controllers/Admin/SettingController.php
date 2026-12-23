<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MailLog;
use App\Models\Setting;
use App\Services\MailerService;
use App\Services\MailService;
use App\Support\Directory;
use App\Support\SvgLogo;
use App\Support\LegalPages;
use App\Support\Mfa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    private const KEYS = [
        'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username',
        'smtp_password', 'smtp_from_address', 'smtp_from_name',
        'ldap_group_filter',
        'ad_group_hr', 'ad_group_admin', 'ad_group_create', 'ad_group_auditor',
        'retention_enabled', 'retention_months',
        'audit_report_enabled', 'audit_report_email',
        'brand_company_name', 'brand_header_color', 'brand_accent_color',
        'brand_footer_color', 'brand_footer_text',
        'license_company', 'license_key',
        'portal_url',
        'mail_tpl_supervisor_de', 'mail_tpl_supervisor_en',
        'mail_tpl_role_de', 'mail_tpl_role_en',
        'mail_tpl_cancel_de', 'mail_tpl_cancel_en',
        'mail_tpl_reminder_supervisor_de', 'mail_tpl_reminder_supervisor_en',
        'mail_tpl_reminder_role_de', 'mail_tpl_reminder_role_en',
        'reminder_roles_enabled',
        'api_token',
        'mfa_admin', 'mfa_hr', 'mfa_auditor', 'mfa_create', 'mfa_department', 'mfa_other', 'mfa_required_groups',
    ];

    /**
     * Gruppen im Verzeichnis (DN oder Name, mfa_required_groups eine je Zeile):
     * vor dem Speichern eindeutig zum DN aufgelöst (resolveGroups)
     *
     * Directory groups (DN or name, mfa_required_groups one per line):
     * resolved unambiguously to their DN before saving (resolveGroups)
     */
    private const GROUP_KEYS = ['ad_group_hr', 'ad_group_create', 'ad_group_admin', 'ad_group_auditor', 'mfa_required_groups'];

    public function index(Request $request)
    {
        $settings = [];
        // Nach einem Fehler in diesem Formular die Eingaben, sonst die gespeicherten Werte
        // (nicht nach einem Fehler der Testmail); nie das Mail-Passwort
        // After an error in this form the entries, otherwise the stored values
        // (not after an error of the test mail); never the mail password
        $submitted = $request->session()->hasOldInput('smtp_encryption');
        foreach ([...self::KEYS, 'brand_logo_path'] as $key) {
            $settings[$key] = $submitted && $key !== 'brand_logo_path' ? $request->old($key, $key === 'api_token' ? Setting::get($key) : null) : Setting::get($key);
        }
        unset($settings['smtp_password']);

        return view('admin.settings', [
            'settings'    => $settings,
            'directory'   => Directory::settings(),
            'submitted'   => $submitted,
            'demo'        => (bool) config('demo.enabled'),
        ]);
    }

    public function update(Request $request)
    {
        $hex = 'regex:/^#[0-9a-fA-F]{6}$/';
        $levels = 'in:' . implode(',', array_keys(Mfa::LEVELS));

        $data = $request->validate([
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'between:1,65535'],
            'smtp_encryption' => ['required', 'in:none,tls,smtps'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_from_address' => ['nullable', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],
            'ldap_group_filter' => ['nullable', 'string', 'max:255'],
            'ad_group_hr' => ['nullable', 'string', 'max:500'],
            'ad_group_admin' => ['nullable', 'string', 'max:500'],
            'ad_group_create' => ['nullable', 'string', 'max:500'],
            'ad_group_auditor' => ['nullable', 'string', 'max:500'],
            'retention_months' => ['required', 'integer', 'between:1,120'],
            'audit_report_email' => ['nullable', 'email', 'max:255'],
            'brand_company_name' => ['nullable', 'string', 'max:100'],
            'brand_header_color' => ['nullable', $hex],
            'brand_accent_color' => ['nullable', $hex],
            'brand_footer_color' => ['nullable', $hex],
            'brand_footer_text' => ['nullable', 'string', 'max:255'],
            // SVG ausdrücklich erlauben (Laravel lässt es sonst nicht als Bild gelten)
            // allow SVG explicitly (otherwise Laravel does not accept it as an image)
            'logo' => ['nullable', 'image:allow_svg', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048', SvgLogo::rule()],
            'license_company' => ['nullable', 'string', 'max:150'],
            'license_key' => ['nullable', 'string', 'max:20'],
            'portal_url' => ['nullable', 'url', 'max:255'],
            'mail_tpl_supervisor_de' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_supervisor_en' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_role_de' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_role_en' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_cancel_de' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_cancel_en' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_reminder_supervisor_de' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_reminder_supervisor_en' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_reminder_role_de' => ['nullable', 'string', 'max:8000'],
            'mail_tpl_reminder_role_en' => ['nullable', 'string', 'max:8000'],
            'api_token' => ['nullable', 'string', 'max:100'],
            'mfa_admin' => ['required', $levels],
            'mfa_hr' => ['required', $levels],
            'mfa_auditor' => ['required', $levels],
            'mfa_create' => ['required', $levels],
            'mfa_department' => ['required', $levels],
            'mfa_other' => ['required', $levels],
            'mfa_required_groups' => ['nullable', 'string', 'max:4000'],
        ] + Directory::rules(), [
            'ldap_user_filter.regex' => __('Der Benutzerfilter muss ein vollständiger LDAP-Filter in Klammern sein, z. B. (objectClass=person).'),
        ], [
            'logo' => __('Firmenlogo'),
        ]);

        // Lizenzschlüssel nur nach Schema akzeptieren (1|2 + 8x Kundennr. +
        // JJMMTT Supportende + 5-stellige Anzahl)
        // Only accept licence keys matching the schema (1|2 + 8x customer no. +
        // YYMMDD end of support + 5-digit count)
        if (filled($data['license_key'] ?? null) && ! \App\Services\LicenseService::parse($data['license_key'])) {
            throw ValidationException::withMessages([
                'license_key' => __('Der Lizenzschlüssel entspricht nicht dem Schema: Stelle 1 = 1 (Standard) oder 2 (Enterprise), Stellen 2–9 Kundennummer (Buchstaben/Zahlen), Stellen 10–15 Support-Ende als JJMMTT, Stellen 16–20 Lizenzanzahl.'),
            ]);
        }

        // Verzeichnis einschalten geht nur mit Server und Suchbasis
        // Switching the directory on only works with server and search base
        if ($request->boolean('ldap_enabled') && (blank($data['ldap_host'] ?? null) || blank($data['ldap_base_dn'] ?? null))) {
            throw ValidationException::withMessages([
                'ldap_host' => __('Zum Einschalten der Verzeichnis-Anmeldung bitte Server und Suchbasis eintragen.'),
            ]);
        }

        $data['retention_enabled'] = $request->boolean('retention_enabled') ? '1' : '0';
        $data['reminder_roles_enabled'] = $request->boolean('reminder_roles_enabled') ? '1' : '0';
        $data['audit_report_enabled'] = $request->boolean('audit_report_enabled') ? '1' : '0';

        // Ein Farbfeld schickt immer einen Wert mit. Die Produktfarbe zählt als „nichts gewählt“,
        // sonst fröre schon das erste Speichern sie ein, und der Dunkelmodus verlöre seine eigene Abstufung
        // A colour field always sends a value. The product colour counts as "nothing chosen", otherwise
        // the first save would freeze it, and dark mode would lose its own shade
        foreach (config('product.colors') as $key => $default) {
            if (strcasecmp((string) ($data[$key] ?? ''), $default) === 0) {
                $data[$key] = null;
            }
        }

        // Gruppennamen mit den neuen Verbindungsdaten zum DN auflösen; ein Name, den es
        // mehrfach gibt, ist ein Fehler am Feld. Das fragt das Verzeichnis und läuft
        // deshalb vor der Transaktion: Ein Server, der nicht antwortet, hielte sonst die
        // Datenbank für alle anderen gesperrt.
        // Resolve group names to their DN with the new connection settings; a name that
        // exists more than once is an error on the field. This asks the directory and
        // therefore runs before the transaction: a server that does not answer would
        // otherwise lock the database for everyone else.
        $directory = $request->only(Directory::KEYS) + ['ldap_enabled' => $request->boolean('ldap_enabled'), 'ldap_certificate' => $request->boolean('ldap_certificate')];
        $data = array_merge($data, $this->resolveGroups($data, $directory));

        // Alles oder nichts: Scheitert eine Prüfung, bleibt keine Änderung gespeichert
        // All or nothing: if a check fails, no change stays saved
        DB::transaction(function () use ($request, $data, $directory) {
            // Impressum und Datenschutz (Standard 03)
            // Imprint and privacy policy (Standard 03)
            LegalPages::save($request);
            $this->saveMailServer($data);

            foreach (self::KEYS as $key) {
                if ($key !== 'smtp_password') {
                    Setting::set($key, filled($data[$key] ?? null) ? (string) $data[$key] : null);
                }
            }

            // Anmeldung über das Verzeichnis (Standard 09)
            // Sign-in via the directory (Standard 09)
            Directory::save($directory);
        });

        // Firmenlogo hochladen bzw. entfernen
        // Upload or remove the company logo
        if ($request->boolean('remove_logo')) {
            $this->deleteLogo();
            Setting::set('brand_logo_path', null);
        } elseif ($request->hasFile('logo')) {
            $this->deleteLogo();
            $file = $request->file('logo');
            // Endung aus dem Inhalt, nie aus dem Dateinamen des Absenders (sonst z. B. „.html“)
            // extension from the content, never from the sender's file name (otherwise e.g. ".html")
            $name = 'uploads/logo-' . time() . '.' . self::imageExtension($file);
            $file->move(public_path('uploads'), basename($name));
            Setting::set('brand_logo_path', $name);
        }

        ActivityLog::write(
            ActivityLog::TYPE_SETTINGS,
            'Einstellungen geändert',
            $this->user()['username'] ?? null,
        );

        return back()->with('ok', __('Einstellungen gespeichert.'));
    }

    /**
     * Gruppennamen zum DN auflösen, mit den Verbindungsdaten aus dem Formular,
     * aber ohne sie schon zu speichern: Directory::save() läuft kurz in einer
     * Transaktion, die zurückgenommen wird; die Werte daraus gelten nur für die
     * Abfrage. Wirft ValidationException, wenn ein Name mehrdeutig ist.
     *
     * Resolve group names to their DN with the connection settings from the form,
     * but without saving them yet: Directory::save() runs briefly in a transaction
     * that is rolled back; its values only apply to the query. Throws a
     * ValidationException if a name is ambiguous.
     */
    private function resolveGroups(array $data, array $directory): array
    {
        $groups = array_filter(array_intersect_key($data, array_flip(self::GROUP_KEYS)), fn ($value) => filled($value));
        if (! $groups) {
            return [];
        }

        DB::beginTransaction();
        try {
            Directory::save($directory);
            $values = Setting::whereIn('key', Directory::KEYS)->pluck('value', 'key')->all();
        } finally {
            DB::rollBack();
        }
        $resolved = Setting::withValues($values, fn () => array_map([Directory::class, 'resolveGroups'], $groups));
        if ($errors = array_filter(array_map(fn ($group) => $group['error'], $resolved))) {
            throw ValidationException::withMessages($errors);
        }

        return array_map(fn ($group) => $group['value'], $resolved);
    }

    /**
     * Passwort des Mailservers: leeres Feld = altes behalten, außer Server, Port,
     * Verschlüsselung oder Benutzer ändern sich. Sonst ginge es mit der Testmail an
     * einen womöglich fremden Server (wie Directory::save).
     *
     * Mail server password: empty field = keep the old one, unless host, port,
     * encryption or user change. Otherwise the test mail would send it to a possibly
     * foreign server (like Directory::save).
     */
    private function saveMailServer(array $data): void
    {
        $moved = collect(['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username'])
            ->contains(fn ($key) => trim((string) ($data[$key] ?? '')) !== trim((string) Setting::get($key, '')));

        if (filled($data['smtp_password'] ?? null)) {
            MailerService::storePassword($data['smtp_password']);
        } elseif ($moved) {
            MailerService::storePassword(null);
        }
    }

    /**
     * Verbindung zum Verzeichnis mit den gespeicherten Einstellungen prüfen
     *
     * Test the connection to the directory with the saved settings
     */
    public function testLdap()
    {
        $k = Directory::settings();
        if ($k['host'] === '' || $k['base_dn'] === '') {
            return back()->withErrors(['ldap_host' => __('Bitte zuerst Server und Suchbasis speichern.')]);
        }
        try {
            $result = (new Directory($k))->test();
        } catch (\Throwable $e) {
            return back()->withErrors(['ldap_host' => __('Verbindung fehlgeschlagen: :fehler', ['fehler' => $e->getMessage()])]);
        }

        return back()->with('ok', $result['mode'] === 'template'
            ? __('Verbindung zum Verzeichnis in Ordnung: Server erreichbar, Verschlüsselung und Zertifikat passen (:ms ms). Ohne Servicekonto lässt sich die Suchbasis erst bei einer Anmeldung prüfen – bitte einmal mit einem Verzeichniskonto anmelden.', ['ms' => $result['milliseconds']])
            : __('Verbindung zum Verzeichnis in Ordnung: Servicekonto angemeldet, Suchbasis lesbar (:n Einträge geprüft, :ms ms).', [
            'n' => $result['entries'], 'ms' => $result['milliseconds'],
        ]));
    }

    public function testMail(Request $request)
    {
        $request->validate(['to' => ['required', 'email']]);

        MailerService::applyDatabaseConfig();

        try {
            MailService::sendTest((string) $request->string('to'));
        } catch (\Throwable $e) {
            return back()->withErrors(['to' => __('Versand fehlgeschlagen: :fehler', ['fehler' => $e->getMessage()])]);
        }

        MailLog::create([
            'recipient' => (string) $request->string('to'),
            'subject'   => 'SMTP-Test',
            'body'      => MailService::TEST_TEXT,
            'status'    => MailLog::STATUS_SENT,
        ]);

        ActivityLog::write(ActivityLog::TYPE_MAIL, 'Testmail versendet an ' . $request->string('to'), $this->user()['username'] ?? null, null, [
            'Empfänger' => (string) $request->string('to'),
            'Betreff'   => 'SMTP-Test',
        ]);

        return back()->with('ok', __('Testmail versendet.'));
    }

    /**
     * Neues API-Token erzeugen (48 Zeichen) — das bisherige wird sofort ungültig
     *
     * Generate a new API token (48 characters) — the previous one becomes invalid immediately
     */
    public function regenerateApiToken()
    {
        $token = \Illuminate\Support\Str::random(48);
        Setting::set('api_token', $token);
        ActivityLog::write(ActivityLog::TYPE_SETTINGS, 'API-Token neu erzeugt', $this->user()['username'] ?? null);

        return back()->with('ok', __('Neues API-Token erzeugt und gespeichert.'));
    }

    /**
     * Dateiendung eines geprüften Bildes aus seinem Inhalt (png, jpg, svg, webp)
     *
     * File extension of a validated image from its content (png, jpg, svg, webp)
     */
    public static function imageExtension(\Illuminate\Http\UploadedFile $file): string
    {
        $ext = strtolower((string) $file->guessExtension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        abort_unless(in_array($ext, ['png', 'jpg', 'svg', 'webp'], true), 422);

        return $ext;
    }

    private function deleteLogo(): void
    {
        $old = Setting::get('brand_logo_path');
        if ($old && file_exists(public_path($old))) {
            @unlink(public_path($old));
        }
    }
}
