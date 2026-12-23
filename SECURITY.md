# Sicherheit / Security

*Erst Deutsch, dann Englisch — German first, English below.*

## Deutsch

### Sicherheitslücke melden

Bitte melden Sie Sicherheitslücken **nicht** öffentlich als Issue, sondern
vertraulich an die Betreuer des Projekts, über die private
Sicherheitsmeldung von GitHub (*Security → Report a vulnerability*). Wir
melden uns so schnell wie möglich und sagen Bescheid, sobald eine
Korrektur veröffentlicht ist.

Hilfreich sind: betroffene Version (Anmeldeseite oder **Hilfe**), eine kurze
Beschreibung, Schritte zum Nachstellen und, falls bekannt, mögliche
Auswirkungen. Bitte keine echten Personaldaten mitschicken.

### Unterstützte Versionen

Korrekturen gibt es nur für die **neueste Version** (Schema JJMMTTNN, siehe
[README](README.md#versionen-und-docker-images)). Ältere Versionen bleiben auf ghcr.io
abrufbar, bekommen aber keine Patches mehr. Vor einer Meldung bitte prüfen, ob das
Problem in der neuesten Version noch besteht.

GitHub baut das Image der neuesten Version **jeden Montag** neu, mit aktuellen Patches für
PHP, Debian und die PHP-Pakete. Diese Patches kommen mit
`docker compose pull && docker compose up -d` auf den Server, auch wenn die Versionsnummer
gleich bleibt. Wer das Image selbst baut, holt sie mit einem
[Bau ohne Zwischenspeicher](installation/docker.md#selbst-bauen).

### Image prüfen

An jedem Image, das nach Version 26112001 gebaut wurde, hängen eine Stückliste (SBOM) und
ein Herkunftsnachweis (Provenance). Die Stückliste nennt alle enthaltenen Pakete, der
Nachweis den Quellstand und den Lauf auf GitHub:

```bash
docker buildx imagetools inspect ghcr.io/steffenmai-maidigital/crewgate:latest --format '{{ json .SBOM }}'
docker buildx imagetools inspect ghcr.io/steffenmai-maidigital/crewgate:latest --format '{{ json .Provenance }}'
```

Ob für die PHP-Pakete im Image Schwachstellen bekannt sind, zeigt Composer (braucht
Internet):

```bash
docker run --rm --entrypoint composer ghcr.io/steffenmai-maidigital/crewgate:latest audit --no-dev
```

Dieselbe Prüfung läuft auf GitHub bei jedem Neubau. Eine Meldung bedeutet nicht
zwingend, dass CrewGate betroffen ist; meist hilft ein Update.

### Eingebaute Schutzmaßnahmen

- **Anmeldung** mit eigenen Konten (Passwort als bcrypt-Hash) und optional
  über ein Verzeichnis (LDAP-Bind, Verzeichnispasswörter werden nicht
  gespeichert); Zwei-Faktor-Anmeldung (TOTP) je Gruppe; Bremse gegen
  Passwort-Raten je Adresse und je Konto, egal in welcher Schreibweise.
  Startpasswörter (erster Admin, Passwort vom Admin, Zurücksetzen, Notzugang)
  müssen bei der nächsten Anmeldung geändert werden.
  Ein neues Passwort beendet die anderen Sitzungen des Kontos. Eine Anmeldung
  mit Verzeichniskonto gilt höchstens 10 Stunden. Der Demo-Modus
  ist auf der Anmeldeseite deutlich gekennzeichnet.
- **Rechte aus der Benutzerverwaltung oder aus Verzeichnisgruppen**,
  serverseitig in Middleware und Controllern geprüft; das Konto wird bei jeder
  Anfrage geprüft (Sperren beendet laufende Sitzungen sofort). Gruppennamen
  werden beim Speichern zum vollständigen DN aufgelöst; ein Name in mehreren
  OUs wird abgelehnt.
  Statusübergänge sind strikt (Absenden nur aus der Vorbereitung, Quittieren
  nur durch die eigene Abteilung, Abschluss nur durch HR).
- **Need-to-know bis auf Feldebene**, auch in E-Mails. E-Mails enthalten nie
  Direktlinks auf Vorgänge, nur einen pauschalen Portal-Link.
- **Revisionssicheres Protokoll**: SHA-256-Hash-Kette mit Prüfung (Knopf im
  Protokoll, `php artisan audit:verify`), Lösch-Nachweise; jeder Export wird selbst protokolliert. Wird ein Vorgang gelöscht, verschwinden Name und
  Feldwerte auch aus dem Protokoll; die Kette bleibt prüfbar.
- **Gegen eingeschleusten Code**: Blade-Escaping durchgängig, CSRF-Schutz
  aller Formulare, Eloquent mit Bindings, serverseitige Validierung aus der
  Feldkonfiguration.
- **Uploads**: nur Bildtypen, Größenlimit, eigener Dateiname mit Endung aus
  dem Inhalt; SVG nur ohne Skripte; Auslieferung nur als Bild mit eigener
  Content-Security-Policy (`sandbox`).
- **API v2**: nur mit Token (timing-sicherer Vergleich), leeres Token =
  API aus; Rotation per Knopfdruck. Anlage-Felder werden wie im Formular
  geprüft; reguläre Ausdrücke laufen mit Rückschritt-Grenze (ReDoS).
- **Sicheres Update**: Downgrade-Schutz und Datenbanksicherung vor jeder
  Änderung.

Die vollständige Sicherheitsarchitektur steht in
[docs/SECURITY.md](docs/SECURITY.md).

### Hinweise für den Betrieb

- Nur über HTTPS betreiben (Reverse Proxy mit Zertifikat), Port `7101`
  nicht direkt freigeben; am besten nur intern oder per VPN erreichbar.
- **`TRUSTED_PROXIES`** steht ab Werk auf allen internen Netzen (`10.0.0.0/8`,
  `172.16.0.0/12`, `192.168.0.0/16`), damit ein Reverse Proxy ohne weitere
  Einstellung funktioniert. Bekannte Folge: Jedes Gerät in diesen Netzen kann
  mit einer gefälschten Kopfzeile `X-Forwarded-For` eine andere Adresse
  vortäuschen; die Anmeldebremse je Adresse greift dann nicht, die Sperre je
  Konto schon. Wer das vermeiden will, trägt nur die IP des Reverse
  Proxys ein.
- LDAPS zum Domain Controller verwenden; das Servicekonto braucht nur
  Leserechte.
- Die Anmeldung ist gebremst: 10 Versuche je Minute und Adresse, dazu je Konto
  10 Fehlversuche, dann 30 Minuten Sperre. Alle Schreibweisen eines Kontos
  (`name`, `FIRMA\name`, `name@firma.de`) zählen zusammen. Zusätzlich die
  Kontosperrung im AD nutzen.
- `APP_DEBUG` im Betrieb immer auf `false` lassen.
- `docker-compose.yml` kann `APP_KEY`, `ADMIN_PASSWORD` und den AD-Zugang
  enthalten: Dateirechte restriktiv halten.
- Datenbank und Sicherungen enthalten Personaldaten; bei erhöhtem
  Schutzbedarf auf einem verschlüsselten Volume ablegen. Jede Sicherung
  enthält auch den Schlüssel `.app_key` (für Servicekonto-Passwort und
  Zwei-Faktor-Geheimnisse): Den Ordner `backups` nur Administratoren
  zugänglich machen.
- **Protokolle aus der Zeit vor 26112001 löschen.** War das Verzeichnis bei einer
  Anmeldung nicht erreichbar, konnte bis Version 26101802 der Anfang des eingegebenen
  Passworts im Fehlerprotokoll stehen (`storage/logs`). Nach dem Update einmal ausführen:

  ```bash
  docker exec crewgate sh -c 'rm -f storage/logs/laravel*.log'
  ```

  Kopien des Volumes `crewgate_app-storage` ebenfalls löschen. Gab es in dieser Zeit
  Störungen des Verzeichnisses, die Passwörter der Betroffenen ändern.
- Mindestens einmal im Monat aktualisieren, auch ohne neue Versionsnummer.

## English

### Reporting a vulnerability

Please do **not** report security vulnerabilities as a public issue. Report
them privately to the project maintainers via GitHub's private vulnerability
reporting (*Security → Report a vulnerability*). We will get back to you as
soon as possible and let you know once a fix has been released.

Helpful details: the affected version (sign-in page or **Help**), a short
description, steps to reproduce and, if known, the possible impact. Please
do not send real personnel data.

### Supported versions

Fixes are only provided for the **latest version** (scheme YYMMDDNN, see the
[README](README.en.md#versions-and-docker-images)). Older versions remain available on
ghcr.io but no longer get patches. Before reporting, please check whether the problem
still exists in the latest version.

GitHub rebuilds the image of the latest version **every Monday** with current patches for
PHP, Debian and the PHP packages. `docker compose pull && docker compose up -d` brings
these patches to your server, even if the version number stays the same. If you build the
image yourself, you get them with a
[build without the cache](installation/en/docker.md#building-it-yourself).

### Checking the image

Every image built after version 26112001 carries a bill of materials (SBOM) and a
provenance record. The bill of materials lists all packages it contains, the provenance
names the source state and the run on GitHub:

```bash
docker buildx imagetools inspect ghcr.io/steffenmai-maidigital/crewgate:latest --format '{{ json .SBOM }}'
docker buildx imagetools inspect ghcr.io/steffenmai-maidigital/crewgate:latest --format '{{ json .Provenance }}'
```

Composer shows whether vulnerabilities are known for the PHP packages in the image (needs
internet access):

```bash
docker run --rm --entrypoint composer ghcr.io/steffenmai-maidigital/crewgate:latest audit --no-dev
```

GitHub runs the same check on every rebuild. An advisory does not necessarily mean that
CrewGate is affected; usually an update helps.

### Built-in protections

- **Sign-in** with own accounts (password as a bcrypt hash) and optionally
  via a directory (LDAP bind, directory passwords are not stored); two-factor
  sign-in (TOTP) per group; password-guessing brake per address and per account,
  whatever the spelling. Initial passwords (first
  admin, password set by an admin, reset, emergency access) must be changed at
  the next sign-in. A new password ends the account's other sessions. A sign-in
  with a directory account is valid for 10 hours at most. Demo mode
  is clearly marked on the login page.
- **Permissions from user management or directory groups**, enforced on the
  server in middleware and controllers; the account is checked on every
  request (locking ends running sessions at once). Group names are resolved to
  their full DN when saving; a name found in several OUs is refused. Strict
  status transitions.
- **Need-to-know down to field level**, including e-mails. E-mails never
  contain direct links to cases, only a generic portal link.
- **Tamper-evident audit log**: SHA-256 hash chain with a check (button in the log,
  `php artisan audit:verify`), deletion records; every
  export is logged itself. When a case is deleted, the name and field values also
  disappear from the log; the chain stays verifiable.
- **Against injected code**: consistent Blade escaping, CSRF protection on
  all forms, Eloquent with bindings, server-side validation.
- **Uploads**: image types only, size limit, generated file name with the
  extension taken from the content; SVG only without scripts; delivered as
  images only with their own content security policy (`sandbox`).
- **API v2**: token only (timing-safe comparison), empty token = API off,
  one-click rotation. Intake fields are validated like the form; regular
  expressions run with a backtrack limit (ReDoS).
- **Safe updates**: downgrade protection and database backup before any
  change.

See [docs/SECURITY.md](docs/SECURITY.md) (German) for the full security
architecture.

### Operating securely

- Only run it over HTTPS behind a reverse proxy; do not expose port `7101`
  directly, ideally only internally or via VPN.
- **`TRUSTED_PROXIES`** covers all internal networks by default (`10.0.0.0/8`,
  `172.16.0.0/12`, `192.168.0.0/16`) so that a reverse proxy works without
  further settings. Known consequence: any device in these networks can fake
  another address with a forged `X-Forwarded-For` header; the sign-in throttle
  per address then does not apply, the lock per account still does. To
  avoid this, enter only the reverse proxy's IP.
- Use LDAPS; the service account only needs read access.
- Sign-in is throttled: 10 attempts per minute and address, plus 10 failed
  attempts per account, then a 30-minute lock. All spellings of an account
  (`name`, `COMPANY\name`, `name@company.com`) count together. Also use AD account lockout.
- Always keep `APP_DEBUG` set to `false` in production.
- `docker-compose.yml` may contain `APP_KEY`, `ADMIN_PASSWORD` and AD
  credentials: keep file permissions tight.
- The database and backups contain personnel data; store them on an
  encrypted volume if required. Every backup also contains the key `.app_key`
  (for the service account password and two-factor secrets): make the
  `backups` folder accessible to administrators only.
- **Delete logs from before 26112001.** Up to version 26101802, the beginning of the
  password entered could end up in the error log (`storage/logs`) if the directory was not
  reachable during a sign-in. Run this once after the update:

  ```bash
  docker exec crewgate sh -c 'rm -f storage/logs/laravel*.log'
  ```

  Delete copies of the volume `crewgate_app-storage` as well. If the directory had outages in
  that time, change the passwords of the people affected.
- Update at least once a month, even without a new version number.
