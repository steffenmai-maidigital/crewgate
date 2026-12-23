@extends('layout')
@section('title', __('Einstellungen'))
@section('content')
    <div class="page-head"><h1>{{ __('Einstellungen') }}</h1></div>
    {{-- Haken: nach einem Eingabefehler wie abgeschickt, sonst wie gespeichert
         Checkboxes: as submitted after an input error, otherwise as stored --}}
    @php($on = fn (string $name, bool $stored) => $submitted ? (bool) old($name) : $stored)

    <div class="settings">
    {{-- Sprungliste: zehn Abschnitte, keiner muss gesucht werden / jump list: ten sections, none has to be searched for --}}
    <nav class="toc no-print" aria-label="{{ __('Abschnitte') }}">
        <ol>
            @foreach([
                'company' => __('Firma & Erscheinungsbild'), 'mail' => __('E-Mail-Versand'), 'sign-in' => __('Anmeldung'),
                'rights' => __('Berechtigungen'), 'retention' => __('Aufbewahrung'), 'report' => __('Audit-Bericht'),
                'license' => __('Lizenz'), 'templates' => __('E-Mail-Vorlagen'), 'api' => 'API', 'legal' => __('Impressum und Datenschutz'),
            ] as $anchor => $label)
                <li><a href="#{{ $anchor }}">{{ $label }}</a></li>
            @endforeach
        </ol>
        <a href="#tools">{{ __('Testen und sichern') }}</a>
    </nav>
    <div>
    <form method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf

        {{-- ===== 1. Firma & Erscheinungsbild / Company & appearance ===== --}}
        <div class="panel">
            <h2 id="company">1 · {{ __('Firma & Erscheinungsbild') }}</h2>
            <div class="row">
                <div><label for="s-brand-company-name">{{ __('Firmenname (im Header)') }}</label><input id="s-brand-company-name" type="text" name="brand_company_name" value="{{ $settings['brand_company_name'] }}" placeholder="Musterfirma GmbH"></div>
            </div>
            <label for="logo">{{ __('Firmenlogo (PNG, JPG, SVG oder WebP, max. 2 MB)') }}</label>
            @if($settings['brand_logo_path'])
                <p><img src="{{ asset($settings['brand_logo_path']) }}" alt="{{ __('Aktuelles Logo') }}" class="logo-preview"></p>
                <label class="choice"><input type="checkbox" name="remove_logo" value="1"> {{ __('Logo entfernen') }}</label>
            @endif
            <input type="file" id="logo" name="logo" @error('logo') aria-invalid="true" aria-describedby="logo-error" @enderror accept=".png,.jpg,.jpeg,.svg,.webp">@include('partials.field-error', ['name' => 'logo', 'id' => 'logo'])
            <div class="row">
                <div class="medium"><label for="s-brand-header-color">{{ __('Header-Farbe') }}</label><input id="s-brand-header-color" type="color" name="brand_header_color" value="{{ $settings['brand_header_color'] ?: config('product.colors.brand_header_color') }}"></div>
                <div class="medium"><label for="s-brand-accent-color">{{ __('Akzentfarbe (Buttons, Links)') }}</label><input id="s-brand-accent-color" type="color" name="brand_accent_color" value="{{ $settings['brand_accent_color'] ?: config('product.colors.brand_accent_color') }}"></div>
                <div class="medium"><label for="s-brand-footer-color">{{ __('Footer-Farbe') }}</label><input id="s-brand-footer-color" type="color" name="brand_footer_color" value="{{ $settings['brand_footer_color'] ?: config('product.colors.brand_footer_color') }}"></div>
            </div>
            <label for="s-brand-footer-text">{{ __('Footer-Text') }}</label>
            <input id="s-brand-footer-text" type="text" name="brand_footer_text" value="{{ $settings['brand_footer_text'] }}" placeholder="© Musterfirma GmbH · {{ __('Interner Einstellungsprozess') }}">
            <p class="hint">{{ __('Die Farben gelten im hellen und dunklen Modus. Ob die Schrift darauf hell oder dunkel ist, richtet sich nach der Farbe.') }}</p>
        </div>

        {{-- ===== 2. E-Mail-Versand / E-mail sending ===== --}}
        <div class="panel">
            <h2 id="mail">2 · {{ __('E-Mail-Versand (SMTP / SMTPS)') }}</h2>
            <div class="row">
                <div><label for="s-smtp-host">{{ __('Server') }}</label><input id="s-smtp-host" type="text" name="smtp_host" value="{{ $settings['smtp_host'] }}" placeholder="mail.firma.local"></div>
                <div class="short"><label for="s-smtp-port">{{ __('Port') }}</label><input id="s-smtp-port" type="number" name="smtp_port" @error('smtp_port') aria-invalid="true" aria-describedby="s-smtp-port-error" @enderror value="{{ $settings['smtp_port'] ?? 587 }}">@include('partials.field-error', ['name' => 'smtp_port', 'id' => 's-smtp-port'])</div>
                <div class="medium">
                    <label for="s-smtp-encryption">{{ __('Verschlüsselung') }}</label>
                    <select id="s-smtp-encryption" name="smtp_encryption">
                        <option value="tls" @selected(($settings['smtp_encryption'] ?? 'tls') === 'tls')>STARTTLS (Port 587)</option>
                        <option value="smtps" @selected(($settings['smtp_encryption'] ?? '') === 'smtps')>SMTPS (Port 465)</option>
                        <option value="none" @selected(($settings['smtp_encryption'] ?? '') === 'none')>{{ __('Keine') }}</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div><label for="s-smtp-username">{{ __('Benutzername') }}</label><input id="s-smtp-username" type="text" name="smtp_username" value="{{ $settings['smtp_username'] }}" autocomplete="off"></div>
                <div><label for="s-smtp-password">{{ __('Passwort') }}</label><input id="s-smtp-password" type="password" name="smtp_password" value="" autocomplete="new-password" aria-describedby="s-smtp-password-hint"><p class="hint" id="s-smtp-password-hint">{{ __('leer lassen = unverändert; nach einem Serverwechsel neu eingeben') }}</p></div>
            </div>
            <div class="row">
                <div><label for="s-smtp-from-address">{{ __('Absenderadresse') }}</label><input id="s-smtp-from-address" type="email" name="smtp_from_address" @error('smtp_from_address') aria-invalid="true" aria-describedby="s-smtp-from-address-error" @enderror value="{{ $settings['smtp_from_address'] }}" placeholder="onboarding@firma.local">@include('partials.field-error', ['name' => 'smtp_from_address', 'id' => 's-smtp-from-address'])</div>
                <div><label for="s-smtp-from-name">{{ __('Absendername') }}</label><input id="s-smtp-from-name" type="text" name="smtp_from_name" value="{{ $settings['smtp_from_name'] }}" placeholder="CrewGate"></div>
            </div>
            <label for="s-portal-url">{{ __('Portal-Link für E-Mails') }}</label>
            <input id="s-portal-url" type="text" name="portal_url" @error('portal_url') aria-invalid="true" aria-describedby="s-portal-url-error" @enderror value="{{ $settings['portal_url'] }}" placeholder="https://onboarding.firma.local">@include('partials.field-error', ['name' => 'portal_url', 'id' => 's-portal-url'])
            <p class="hint">{{ __('Dieser pauschale Link wird in allen E-Mails verwendet (Vorgesetzten-Info und Rollen-Benachrichtigungen). Es wird nie direkt auf einen Vorgang verlinkt. Leer = APP_URL aus der Konfiguration.') }}</p>
            {{-- Schalter für die Erinnerungen an die Abteilungen (fehlte; ohne ihn setzte jedes Speichern ihn auf aus)
                 Switch for the reminders to the departments (was missing; without it every save turned it off) --}}
            <label class="choice"><input type="checkbox" name="reminder_roles_enabled" value="1" @checked($on('reminder_roles_enabled', ($settings['reminder_roles_enabled'] ?? '0') === '1'))> {{ __('Erinnerung an die Abteilungen senden, wenn die Abteilungs-Frist erreicht ist und Quittierungen ausstehen') }}</label>
            <p class="hint">{{ __('Die Erinnerung an den Vorgesetzten (Frist Vorgesetzter, mit Zusammenfassung der offenen Aufgaben) ist immer aktiv, sobald eine Frist gesetzt wurde. Die Prüfung läuft täglich um 07:00 Uhr; jede Erinnerung wird nur einmal versendet.') }}</p>
        </div>

        {{-- ===== 3. Anmeldung / Sign-in ===== --}}
        <div class="panel">
            <h2 id="sign-in">3 · {{ __('Anmeldung') }}</h2>
            <p>{{ __('Eigene Konten (Menü „Benutzer“) funktionieren immer. Zusätzlich kann sich jeder Mitarbeiter mit seinem Konto aus dem Verzeichnis anmelden – Active Directory, Samba AD, OpenLDAP oder Univention.') }}</p>
            @if($demo)
                <div class="flash"><x-icon name="info" /><div>{{ __('Demo-Modus: Die Anmeldung läuft über die eingebauten Demo-Konten. Ein Verzeichnis wird nicht angesprochen.') }}</div></div>
            @endif
            <label class="choice"><input type="checkbox" name="ldap_enabled" value="1" @checked($on('ldap_enabled', $directory['enabled']))> <b>{{ __('Anmeldung über das Verzeichnis einschalten') }}</b></label>
            <div class="row">
                <div><label for="s-ldap-host">{{ __('Server (Hostname oder IP, mehrere mit Komma)') }}</label><input id="s-ldap-host" type="text" name="ldap_host" @error('ldap_host') aria-invalid="true" aria-describedby="s-ldap-host-error" @enderror value="{{ old('ldap_host', $directory['host']) }}" placeholder="dc01.firma.local" autocapitalize="none" spellcheck="false">@include('partials.field-error', ['name' => 'ldap_host', 'id' => 's-ldap-host'])</div>
                <div class="short"><label for="s-ldap-port">{{ __('Port') }}</label><input id="s-ldap-port" type="number" name="ldap_port" @error('ldap_port') aria-invalid="true" aria-describedby="s-ldap-port-error" @enderror value="{{ old('ldap_port', $directory['port']) }}" min="1" max="65535">@include('partials.field-error', ['name' => 'ldap_port', 'id' => 's-ldap-port'])</div>
                <div class="medium">
                    <label for="s-ldap-encryption">{{ __('Verschlüsselung') }}</label>
                    <select id="s-ldap-encryption" name="ldap_encryption">
                        @foreach(\App\Support\Directory::ENCRYPTION as $value => $label)
                            <option value="{{ $value }}" @selected(old('ldap_encryption', $directory['encryption']) === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <label class="choice"><input type="checkbox" name="ldap_certificate" value="1" @checked($on('ldap_certificate', $directory['certificate']))> {{ __('Zertifikat des Servers prüfen (empfohlen; aus bei selbst signierten Zertifikaten im Testnetz)') }}</label>
            <label for="ldap_ca_certificate">{{ __('Eigene Zertifizierungsstelle (CA-Zertifikat im PEM-Format, optional)') }}</label>
            <textarea id="ldap_ca_certificate" name="ldap_ca_certificate" @error('ldap_ca_certificate') aria-invalid="true" aria-describedby="ldap_ca_certificate-error" @enderror rows="4" spellcheck="false" autocapitalize="none" placeholder="-----BEGIN CERTIFICATE-----&#10;…&#10;-----END CERTIFICATE-----" class="code-text">{{ old('ldap_ca_certificate', $directory['ca_certificate']) }}</textarea>@include('partials.field-error', ['name' => 'ldap_ca_certificate', 'id' => 'ldap_ca_certificate'])
            <p class="hint">{{ __('Nötig, wenn das Verzeichnis ein Zertifikat der eigenen Firmen- oder Schul-CA verwendet. Dann die Prüfung eingeschaltet lassen, statt sie abzuschalten.') }}</p>
            <label for="s-ldap-base-dn">{{ __('Suchbasis (Base DN)') }}</label>
            <input id="s-ldap-base-dn" type="text" name="ldap_base_dn" value="{{ old('ldap_base_dn', $directory['base_dn']) }}" placeholder="DC=firma,DC=local" autocapitalize="none" spellcheck="false">
            <div class="row">
                <div><label for="s-ldap-bind-dn">{{ __('Servicekonto (DN oder Anmeldename, nur lesend)') }}</label><input id="s-ldap-bind-dn" type="text" name="ldap_bind_dn" value="{{ old('ldap_bind_dn', $directory['bind_dn']) }}" placeholder="CN=svc-crewgate,OU=Service,DC=firma,DC=local" autocomplete="off"></div>
                <div><label for="s-ldap-bind-password">{{ __('Passwort des Servicekontos') }}</label><input id="s-ldap-bind-password" type="password" name="ldap_bind_password" value="" autocomplete="new-password" aria-describedby="s-ldap-bind-password-hint"><p class="hint" id="s-ldap-bind-password-hint">{{ __('leer lassen = unverändert; nach einem Serverwechsel neu eingeben') }}</p></div>
            </div>
            <details class="fold">
                <summary><x-icon name="chevron-right" />{{ __('Weitere Angaben (meist nicht nötig)') }}</summary>
                <div class="row">
                    <div><label for="s-ldap-user-attribute">{{ __('Attribut mit dem Benutzernamen') }}</label><input id="s-ldap-user-attribute" type="text" name="ldap_user_attribute" @error('ldap_user_attribute') aria-invalid="true" aria-describedby="s-ldap-user-attribute-error" @enderror value="{{ old('ldap_user_attribute', $directory['user_attribute']) }}" placeholder="sAMAccountName">@include('partials.field-error', ['name' => 'ldap_user_attribute', 'id' => 's-ldap-user-attribute'])<p class="hint">{{ __('Active Directory: sAMAccountName · OpenLDAP/Univention: uid') }}</p></div>
                    <div><label for="s-ldap-user-filter">{{ __('Benutzerfilter (LDAP-Filter)') }}</label><input id="s-ldap-user-filter" type="text" name="ldap_user_filter" @error('ldap_user_filter') aria-invalid="true" aria-describedby="s-ldap-user-filter-error" @enderror value="{{ old('ldap_user_filter', $directory['user_filter']) }}" placeholder="(&(objectClass=user)(!(userAccountControl:1.2.840.113556.1.4.803:=2)))">@include('partials.field-error', ['name' => 'ldap_user_filter', 'id' => 's-ldap-user-filter'])<p class="hint">{{ __('Schränkt ein, wer sich anmelden darf, z. B. nur aktive Konten einer OU.') }}</p></div>
                </div>
                <div class="row">
                    <div><label for="s-ldap-bind-template">{{ __('Ohne Servicekonto: Anmeldename nach Vorlage') }}</label><input id="s-ldap-bind-template" type="text" name="ldap_bind_template" value="{{ old('ldap_bind_template', $directory['bind_template']) }}" placeholder="%s@firma.local"><p class="hint">{{ __('%s wird durch den eingegebenen Benutzernamen ersetzt, z. B. %s@firma.local oder uid=%s,ou=people,dc=firma,dc=local.') }}</p></div>
                    <div class="short"><label for="s-ldap-timeout">{{ __('Zeitlimit (Sekunden)') }}</label><input id="s-ldap-timeout" type="number" name="ldap_timeout" @error('ldap_timeout') aria-invalid="true" aria-describedby="s-ldap-timeout-error" @enderror value="{{ old('ldap_timeout', $directory['timeout']) }}" min="1" max="60">@include('partials.field-error', ['name' => 'ldap_timeout', 'id' => 's-ldap-timeout'])</div>
                </div>
            </details>
            <label for="s-ldap-group-filter">{{ __('Gruppenfilter für den Rollenabgleich (optional)') }}</label>
            <input id="s-ldap-group-filter" type="text" name="ldap_group_filter" value="{{ $settings['ldap_group_filter'] }}" placeholder="{{ __('z. B. OB- für Gruppen, die mit OB- beginnen') }}">
            <p class="hint">{{ __('Nach dem Speichern unten „Verbindung testen“ anklicken. Ein eigenes Admin-Konto bleibt als Notzugang immer möglich (docker exec crewgate php artisan crewgate:admin-password).') }}</p>
            <h3>{{ __('Zwei-Faktor-Anmeldung') }}</h3>
            <p class="hint">{{ __('Zusätzlicher Code aus einer Authenticator-App – je Gruppe: Pflicht (muss eingerichtet werden), wählbar (jeder kann) oder aus. Gehört jemand zu mehreren Gruppen, gilt die strengste Stufe. Ausnahmen je Benutzer unter „Benutzer“.') }}</p>
            <div class="row">
                @foreach(\App\Support\Mfa::groups() as $mfaKey => [$mfaLabel])
                    <div class="medium">
                        <label for="s-mfa-{{ $mfaKey }}">{{ $mfaLabel }}</label>
                        <select id="s-mfa-{{ $mfaKey }}" name="mfa_{{ $mfaKey }}">
                            @foreach(\App\Support\Mfa::LEVELS as $level => $levelLabel)
                                <option value="{{ $level }}" @selected(old('mfa_' . $mfaKey, \App\Support\Mfa::level($mfaKey)) === $level)>{{ __($levelLabel) }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <label for="s-mfa-required-groups">{{ __('Verzeichnisgruppen mit Pflicht (eine je Zeile, DN oder Name)') }}</label>
            <textarea id="s-mfa-required-groups" name="mfa_required_groups" @error('mfa_required_groups') aria-invalid="true" aria-describedby="s-mfa-required-groups-error" @enderror rows="2" placeholder="Geschaeftsfuehrung&#10;CN=IT-Admins,OU=Gruppen,DC=firma,DC=local">{{ $settings['mfa_required_groups'] }}</textarea>@include('partials.field-error', ['name' => 'mfa_required_groups', 'id' => 's-mfa-required-groups'])
            <p class="hint">{{ __('Mitglieder dieser Gruppen müssen den zweiten Faktor einrichten – unabhängig von ihren Rechten in der Anwendung. Gilt sofort, auch für bereits angemeldete Benutzer.') }}</p>
        </div>

        {{-- ===== 4. Berechtigungen / Permissions ===== --}}
        <div class="panel">
            <h2 id="rights">4 · {{ __('Berechtigungen (Gruppen im Verzeichnis)') }}</h2>
            <p class="hint">{{ __('Gilt für Konten aus dem Verzeichnis: Gruppen als vollständiger DN oder nur als Gruppenname. Bei eigenen Konten vergeben Sie die Rechte unter „Benutzer“.') }}
                {{ __('Ist das Verzeichnis eingeschaltet, wird ein Gruppenname beim Speichern zum DN aufgelöst; gibt es ihn mehrfach, bitte den DN eintragen.') }}</p>
            <label for="s-ad-group-hr">{{ __('HR-Gruppe') }}</label>
            <input id="s-ad-group-hr" type="text" name="ad_group_hr" @error('ad_group_hr') aria-invalid="true" aria-describedby="s-ad-group-hr-error" @enderror value="{{ $settings['ad_group_hr'] }}" placeholder="CN=HR,OU=Gruppen,DC=firma,DC=local">@include('partials.field-error', ['name' => 'ad_group_hr', 'id' => 's-ad-group-hr'])
            <p class="hint">{{ __('Mitglieder gelten als HR: sehen alle Vorgänge und das Protokoll, dürfen Vorgänge anlegen und pflegen die Anlage-Felder. Leer = Wert aus der Umgebung (AD_GROUP_HR).') }}</p>

            <label for="s-ad-group-create">{{ __('Gruppe „Vorgänge anlegen“ (optional)') }}</label>
            <input id="s-ad-group-create" type="text" name="ad_group_create" @error('ad_group_create') aria-invalid="true" aria-describedby="s-ad-group-create-error" @enderror value="{{ $settings['ad_group_create'] }}" placeholder="CN=Onboarding-Ersteller,OU=Gruppen,DC=firma,DC=local">@include('partials.field-error', ['name' => 'ad_group_create', 'id' => 's-ad-group-create'])
            <p class="hint">{{ __('Zusätzlich zu HR dürfen Mitglieder dieser Gruppe neue Vorgänge anlegen. Leer = nur HR.') }}</p>

            <label for="s-ad-group-admin">{{ __('Administratoren-Gruppe') }}</label>
            <input id="s-ad-group-admin" type="text" name="ad_group_admin" @error('ad_group_admin') aria-invalid="true" aria-describedby="s-ad-group-admin-error" @enderror value="{{ $settings['ad_group_admin'] }}" placeholder="CN=Onboarding-Admins,OU=Gruppen,DC=firma,DC=local">@include('partials.field-error', ['name' => 'ad_group_admin', 'id' => 's-ad-group-admin'])
            <p class="hint">{{ __('Mitglieder verwalten Benutzer, Rollen, Einstellungen, Kategorien sowie alle Felder und Produkte und sehen das Protokoll. Leer = Wert aus der Umgebung (AD_GROUP_ADMIN).') }}</p>

            <label for="s-ad-group-auditor">{{ __('Auditoren-Gruppe (optional)') }}</label>
            <input id="s-ad-group-auditor" type="text" name="ad_group_auditor" @error('ad_group_auditor') aria-invalid="true" aria-describedby="s-ad-group-auditor-error" @enderror value="{{ $settings['ad_group_auditor'] }}" placeholder="CN=Auditoren,OU=Gruppen,DC=firma,DC=local">@include('partials.field-error', ['name' => 'ad_group_auditor', 'id' => 's-ad-group-auditor'])
            <p class="hint">{{ __('Mitglieder sehen das vollständige Protokoll inkl. Löschungen und können es exportieren (lesender Zugriff).') }}</p>

            <p class="hint">{{ __('Änderungen an den Gruppen wirken ab der nächsten Anmeldung der Benutzer. Verschachtelte Gruppen werden bei Active Directory aufgelöst.') }}</p>
        </div>

        {{-- ===== 5. Aufbewahrung & Löschung / Retention & deletion ===== --}}
        <div class="panel">
            <h2 id="retention">5 · {{ __('Aufbewahrung & automatische Löschung') }}</h2>
            <label class="choice">
                <input type="checkbox" name="retention_enabled" value="1" @checked($on('retention_enabled', ($settings['retention_enabled'] ?? '1') !== '0'))>
                {{ __('Abgeschlossene und abgebrochene Vorgänge automatisch löschen') }}
            </label>
            <div class="row">
                <div class="medium">
                    <label for="s-retention-months">{{ __('Löschen nach (Monate ab Abschluss oder Abbruch)') }}</label>
                    <input id="s-retention-months" type="number" name="retention_months" @error('retention_months') aria-invalid="true" aria-describedby="s-retention-months-error" @enderror value="{{ $settings['retention_months'] ?? 6 }}" min="1" max="120" required>@include('partials.field-error', ['name' => 'retention_months', 'id' => 's-retention-months'])
                </div>
            </div>
            <p class="hint">{{ __('Die Prüfung läuft täglich um 02:00 Uhr. Mit dem Vorgang verschwinden auch seine persönlichen Angaben aus Protokoll und Mail-Log. Dort bleiben Zeitpunkt, Benutzer, Aktion und Vorgangsnummer; jede Löschung steht als eigener Eintrag im Protokoll (Typ „Löschungen“). Sicherungen enthalten die Angaben, bis sie gelöscht werden.') }}</p>
        </div>

        {{-- ===== 6. Berichte / Reports ===== --}}
        <div class="panel">
            <h2 id="report">6 · {{ __('Monatlicher Audit-Bericht') }}</h2>
            <label class="choice">
                <input type="checkbox" name="audit_report_enabled" value="1" @checked($on('audit_report_enabled', ($settings['audit_report_enabled'] ?? '0') === '1'))>
                {{ __('Am 1. des Monats (06:00 Uhr) automatisch den PDF-Audit-Bericht per E-Mail an die Auditoren senden') }}
            </label>
            <label for="s-audit-report-email">{{ __('Feste Berichtsadresse (optional)') }}</label>
            <input id="s-audit-report-email" type="email" name="audit_report_email" @error('audit_report_email') aria-invalid="true" aria-describedby="s-audit-report-email-error" @enderror value="{{ $settings['audit_report_email'] }}" placeholder="revision@firma.local">@include('partials.field-error', ['name' => 'audit_report_email', 'id' => 's-audit-report-email'])
            <p class="hint">{{ __('Leer = der Bericht geht an alle Auditoren (eigene Konten mit Auditor-Recht und Mitglieder der Auditoren-Gruppe). Der Bericht enthält Firmendaten, Export-Zeitstempel, alle Protokolleinträge, Löschungen und die Vorgänge der zuletzt eingestellten Mitarbeiter.') }}</p>
        </div>

        {{-- ===== 7. Lizenz / Licence ===== --}}
        <div class="panel">
            <h2 id="license">7 · {{ __('Lizenz') }}</h2>
            <div class="row">
                <div><label for="s-license-company">{{ __('Firma (Lizenznehmer)') }}</label><input id="s-license-company" type="text" name="license_company" value="{{ $settings['license_company'] }}" placeholder="Musterfirma GmbH"></div>
                <div><label for="s-license-key">{{ __('Lizenzschlüssel (20 Zeichen)') }}</label><input id="s-license-key" type="text" name="license_key" @error('license_key') aria-invalid="true" aria-describedby="s-license-key-error" @enderror value="{{ $settings['license_key'] }}" maxlength="20" placeholder="2ABCD123426020299999" class="code-text">@include('partials.field-error', ['name' => 'license_key', 'id' => 's-license-key'])</div>
            </div>
            <p class="hint">{{ __('Schema: Stelle 1 = 1 Standard- / 2 Enterprise-Lizenz · Stellen 2–9 = Kundennummer (Buchstaben/Zahlen) · Stellen 10–15 = Support-Ende als JJMMTT (z. B. 260202) · Stellen 16–20 = Lizenzanzahl (99999 = unlimitiert). Nur schema-konforme Schlüssel werden gespeichert. Die Anzeige erfolgt im Footer unter „Hilfe“ – ein abgelaufener Support wird dort rot angezeigt, hat aber keine funktionalen Auswirkungen.') }}</p>
        </div>

        {{-- ===== 8. E-Mail-Vorlagen / E-mail templates ===== --}}
        <div class="panel">
            <h2 id="templates">8 · {{ __('E-Mail-Vorlagen') }}</h2>
            <p class="hint">{{ __('Leer lassen = eingebauter Standardtext. Verfügbare Platzhalter:') }}
                <code>{name}</code> <code>{department}</code> <code>{date}</code> <code>{role}</code> <code>{data}</code> <code>{link}</code> <code>{supervisor}</code> <code>{process}</code> <code>{first_name}</code> <code>{last_name}</code>.
                {{ __('Die E-Mails werden immer zweisprachig versendet: erst der deutsche, dann der englische Text.') }}</p>

            <div class="row">
                <div><label for="s-mail-tpl-supervisor-de">{{ __('Vorgesetzten-Mail (Deutsch)') }}</label><textarea id="s-mail-tpl-supervisor-de" name="mail_tpl_supervisor_de" rows="7" placeholder="{{ \App\Services\MailService::SUPERVISOR_TEMPLATE_DE }}">{{ $settings['mail_tpl_supervisor_de'] }}</textarea></div>
                <div><label for="s-mail-tpl-supervisor-en">{{ __('Vorgesetzten-Mail (Englisch)') }}</label><textarea id="s-mail-tpl-supervisor-en" name="mail_tpl_supervisor_en" rows="7" placeholder="{{ \App\Services\MailService::SUPERVISOR_TEMPLATE_EN }}">{{ $settings['mail_tpl_supervisor_en'] }}</textarea></div>
            </div>
            <div class="row">
                <div><label for="s-mail-tpl-role-de">{{ __('Rollen-Benachrichtigung (Deutsch)') }}</label><textarea id="s-mail-tpl-role-de" name="mail_tpl_role_de" rows="7" placeholder="{{ \App\Services\MailService::ROLE_TEMPLATE_DE }}">{{ $settings['mail_tpl_role_de'] }}</textarea></div>
                <div><label for="s-mail-tpl-role-en">{{ __('Rollen-Benachrichtigung (Englisch)') }}</label><textarea id="s-mail-tpl-role-en" name="mail_tpl_role_en" rows="7" placeholder="{{ \App\Services\MailService::ROLE_TEMPLATE_EN }}">{{ $settings['mail_tpl_role_en'] }}</textarea></div>
            </div>
            <p class="hint">{{ __('Der Standardtext (als Platzhalter sichtbar) enthält bereits den Hinweis, sich im Portal einzuloggen und Erhalt und Umsetzung zu quittieren – inklusive des Portal-Links aus Bereich 2.') }}</p>
            <h3 id="tpl-cancel">{{ __('Abbruch-Mail an den Vorgesetzten') }}</h3>
            <p class="hint">{{ __('Platzhalter: {supervisor}, {name}, {first_name}, {last_name}, {process}, {department}, {date}, {link}') }}</p>
            <div class="row">
                <div><label for="s-mail-tpl-cancel-de" id="s-mail-tpl-cancel-de-label">{{ __('Deutsch') }}</label><textarea id="s-mail-tpl-cancel-de" aria-labelledby="tpl-cancel s-mail-tpl-cancel-de-label" name="mail_tpl_cancel_de" rows="6" placeholder="{{ \App\Services\MailService::CANCEL_TEMPLATE_DE }}">{{ $settings['mail_tpl_cancel_de'] }}</textarea></div>
                <div><label for="s-mail-tpl-cancel-en" id="s-mail-tpl-cancel-en-label">{{ __('Englisch') }}</label><textarea id="s-mail-tpl-cancel-en" aria-labelledby="tpl-cancel s-mail-tpl-cancel-en-label" name="mail_tpl_cancel_en" rows="6" placeholder="{{ \App\Services\MailService::CANCEL_TEMPLATE_EN }}">{{ $settings['mail_tpl_cancel_en'] }}</textarea></div>
            </div>

            <h3 id="tpl-reminder-supervisor">{{ __('Erinnerung an den Vorgesetzten (Frist erreicht)') }}</h3>
            <p class="hint">{{ __('Platzhalter: {supervisor}, {name}, {process}, {due_date}, {tasks} (Zusammenfassung der offenen Aufgaben), {link}') }}</p>
            <div class="row">
                <div><label for="s-mail-tpl-reminder-supervisor-de" id="s-mail-tpl-reminder-supervisor-de-label">{{ __('Deutsch') }}</label><textarea id="s-mail-tpl-reminder-supervisor-de" aria-labelledby="tpl-reminder-supervisor s-mail-tpl-reminder-supervisor-de-label" name="mail_tpl_reminder_supervisor_de" rows="6" placeholder="{{ \App\Services\MailService::REMINDER_SUPERVISOR_TEMPLATE_DE }}">{{ $settings['mail_tpl_reminder_supervisor_de'] }}</textarea></div>
                <div><label for="s-mail-tpl-reminder-supervisor-en" id="s-mail-tpl-reminder-supervisor-en-label">{{ __('Englisch') }}</label><textarea id="s-mail-tpl-reminder-supervisor-en" aria-labelledby="tpl-reminder-supervisor s-mail-tpl-reminder-supervisor-en-label" name="mail_tpl_reminder_supervisor_en" rows="6" placeholder="{{ \App\Services\MailService::REMINDER_SUPERVISOR_TEMPLATE_EN }}">{{ $settings['mail_tpl_reminder_supervisor_en'] }}</textarea></div>
            </div>

            <h3 id="tpl-reminder-role">{{ __('Erinnerung an die Abteilungen (Frist erreicht)') }}</h3>
            <p class="hint">{{ __('Platzhalter: {role}, {name}, {process}, {due_date}, {data} (sichtbare Angaben der Rolle), {link}') }}</p>
            <div class="row">
                <div><label for="s-mail-tpl-reminder-role-de" id="s-mail-tpl-reminder-role-de-label">{{ __('Deutsch') }}</label><textarea id="s-mail-tpl-reminder-role-de" aria-labelledby="tpl-reminder-role s-mail-tpl-reminder-role-de-label" name="mail_tpl_reminder_role_de" rows="6" placeholder="{{ \App\Services\MailService::REMINDER_ROLE_TEMPLATE_DE }}">{{ $settings['mail_tpl_reminder_role_de'] }}</textarea></div>
                <div><label for="s-mail-tpl-reminder-role-en" id="s-mail-tpl-reminder-role-en-label">{{ __('Englisch') }}</label><textarea id="s-mail-tpl-reminder-role-en" aria-labelledby="tpl-reminder-role s-mail-tpl-reminder-role-en-label" name="mail_tpl_reminder_role_en" rows="6" placeholder="{{ \App\Services\MailService::REMINDER_ROLE_TEMPLATE_EN }}">{{ $settings['mail_tpl_reminder_role_en'] }}</textarea></div>
            </div>
        </div>

        {{-- ===== 9. API ===== --}}
        <div class="panel">
            <h2 id="api">9 · {{ __('API (v2)') }}</h2>
            <label for="s-api-token">{{ __('API-Token') }}</label>
            <input id="s-api-token" type="text" name="api_token" @error('api_token') aria-invalid="true" aria-describedby="s-api-token-error" @enderror value="{{ $settings['api_token'] }}" autocomplete="off" class="code-text" placeholder="{{ __('leer = API deaktiviert') }}">@include('partials.field-error', ['name' => 'api_token', 'id' => 's-api-token'])
            <p class="hint">{{ __('Authentifizierung per Header „Authorization: Bearer <Token>“ oder „X-Api-Token“. Endpunkte: POST /api/v2/cases (anlegen), GET /api/v2/cases (Status, Filter status/process), GET /api/v2/cases/{id} (Status, Quittierungen und gepflegte Werte); die alte Adresse /api/v2/vorgaenge gilt weiter. Leeres Feld deaktiviert die API. Details in der API-Dokumentation.') }}</p>
        </div>

        @include('partials.legal-settings', ['number' => '10'])

        <div class="save-bar">
            <button class="primary"><x-icon name="save" />{{ __('Einstellungen speichern') }}</button>
            <span class="hint">{{ __('Speichert alle Abschnitte auf einmal.') }}</span>
        </div>
    </form>

    <section class="panel tools" id="tools">
        <h2>{{ __('Testen und sichern') }}</h2>
        <div class="tool">
            <div>
                <h3>{{ __('Verbindung zum Verzeichnis testen') }}</h3>
                <p class="hint">{{ __('Prüft mit den gespeicherten Angaben aus Abschnitt 3: Server erreichbar, Verschlüsselung, Servicekonto, Suchbasis lesbar.') }}</p>
            </div>
            <form method="post" action="{{ route('admin.settings.testldap') }}">
                @csrf
                <button class="secondary">{{ __('Verbindung testen') }}</button>
            </form>
        </div>
        <div class="tool">
            <div>
                <h3>{{ __('SMTP testen') }}</h3>
                <p class="hint">{{ __('Schickt mit den gespeicherten Angaben aus Abschnitt 2 eine kurze Nachricht.') }}</p>
            </div>
            <form method="post" action="{{ route('admin.settings.testmail') }}">
                @csrf
                <label for="s-to">{{ __('Empfänger') }}</label>
                <div class="joined"><input id="s-to" type="email" name="to" required placeholder="vorname.nachname@firma.local"><button class="secondary">{{ __('Testmail senden') }}</button></div>
            </form>
        </div>
        <div class="tool">
            <div>
                <h3>{{ __('API-Token neu generieren') }}</h3>
                <p class="hint">{{ __('Erzeugt ein zufälliges 48-Zeichen-Token und speichert es sofort. Alternativ kann das Token oben manuell geändert werden.') }}</p>
            </div>
            <form method="post" action="{{ route('admin.settings.apitoken') }}" onsubmit="return confirm(@js(__('Neues Token generieren? Das bisherige Token wird sofort ungültig.')))">
                @csrf
                <button class="secondary">{{ __('Neues Token generieren') }}</button>
            </form>
        </div>
        <div class="tool">
            <div>
                <h3>{{ __('Sicherung') }}</h3>
                <p class="hint">{{ __('Jede Nacht um 02:30 Uhr wird eine Sicherung von Datenbank und hochgeladenen Bildern im Sicherungsordner abgelegt und :tage Tage aufbewahrt. „Jetzt sichern“ legt zusätzlich eine Sicherung im Unterordner manual ab; diese wird nie automatisch gelöscht.', ['tage' => config('backup.days')]) }}</p>
                <p class="hint">{{ __('Jede Sicherung enthält auch den Schlüssel .app_key, mit dem gespeicherte Passwörter und Zwei-Faktor-Geheimnisse verschlüsselt sind. Die Sicherungen bleiben auf dem Server; den Ordner backups nur Administratoren zugänglich machen.') }}</p>
            </div>
            <form method="post" action="{{ route('admin.backup.now') }}">
                @csrf
                <button class="secondary"><x-icon name="database" />{{ __('Jetzt sichern') }}</button>
            </form>
        </div>
    </section>
    </div>
    </div>
@endsection
