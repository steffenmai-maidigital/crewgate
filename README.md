<img src="public/img/crewgate.svg" alt="" width="72" height="72">

# CrewGate – Community Edition

**Deutsch** · [English](README.en.md)

[![Aktuelle Version](https://img.shields.io/github/v/release/steffenmai-maidigital/crewgate?label=Version&color=2b6cb0)](https://github.com/steffenmai-maidigital/crewgate/releases/latest)
[![Lizenz: AGPL-3.0-or-later](https://img.shields.io/badge/Lizenz-AGPL--3.0--or--later-2b6cb0)](LICENSE)
[![Docker: amd64, arm64](https://img.shields.io/badge/Docker-amd64%20%C2%B7%20arm64-2b6cb0)](https://github.com/steffenmai-maidigital/crewgate/pkgs/container/crewgate)

**Einstellung, Stellenwechsel und Austritt als nachvollziehbarer Ablauf: HR legt an, die Abteilungen quittieren, HR
schließt ab.**

- **Klarer Ablauf:** Der Vorgesetzte bereitet vor, danach bekommen IT, Einkauf und alle weiteren beteiligten Abteilungen
  gleichzeitig ihre Aufgabe. An Fristen erinnert CrewGate per E-Mail.
- **Need-to-know:** Jede Abteilung sieht nur ihre Felder und was ihr freigegeben ist, auch in den E-Mails.
- **Nachweis:** Jeder Schritt steht im Protokoll mit SHA-256-Hash-Kette, Export als CSV und PDF. Abgeschlossene Vorgänge
  löscht CrewGate auf Wunsch nach einer einstellbaren Frist.

Ein Docker-Image mit SQLite auf dem eigenen Server. Anmeldung mit eigenen Konten, auf Wunsch zusätzlich über Active
Directory oder LDAP.

![Die Übersicht für HR in CrewGate: Aufgaben, offene Vorgänge und überfällige Fristen](docs/images/crewgate-uebersicht-de.webp)

Weitere Bilder: [www.mai-digital.de/crewgate.html](https://www.mai-digital.de/crewgate.html)

## In zwei Minuten ausprobieren

Voraussetzung ist Docker. Der Befehl lädt das fertige Image (gut 250 MB) und startet es mit Beispielvorgängen:

```bash
docker run --rm --name crewgate-demo -p 127.0.0.1:7101:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/crewgate:latest
```

Dann <http://localhost:7101> öffnen und als `anna.hr` (HR), `petra.chef` (Vorgesetzte), `tim.it` (IT) oder `max.admin`
(Administrator) anmelden, Passwort jeweils `demo`. E-Mails verschickt die Demo nicht. `Strg + C` beendet sie und löscht
ihre Daten.

Dauerhaft betreiben: siehe [Schnellstart](#schnellstart). Alle Anleitungen: [Anleitungen](#anleitungen).

## Gut zu wissen

- CrewGate führt durch den Ablauf und hält ihn fest. Konten im Verzeichnis legt es nicht selbst an und sperrt sie auch
  nicht; das erledigt die IT und quittiert es.
- CrewGate ist keine Personalakte und keine Zeiterfassung.
- Es gibt kein Hosting-Angebot; CrewGate läuft im eigenen Netz, am besten hinter einem Reverse Proxy mit HTTPS.
- Korrekturen gibt es für die neueste Version. Neue Versionen meldet GitHub per E-Mail: **Watch → Custom → Releases**.

## Warum?

Bei jedem Ein- und Austritt müssen viele Stellen etwas tun: Konto anlegen,
Notebook bestellen, Schreibtisch aufbauen, Zugänge sperren. Ohne festen Ablauf
gehen Dinge per E-Mail verloren, und niemand weiß, wer was schon erledigt hat.
CrewGate macht daraus einen nachvollziehbaren Workflow:

- **Anmeldung mit und ohne Active Directory**: eigene Konten pflegt der
  Administrator in der Oberfläche; zusätzlich kann sich jeder Mitarbeiter
  mit seinem Windows-Konto anmelden (LDAP-Bind, CrewGate speichert keine
  Passwörter). Beides geht gleichzeitig.
- **Rechte kommen aus Gruppen oder aus der Benutzerverwaltung**: Rollen sind
  Abteilungen — bei Verzeichniskonten gemappt auf AD-Gruppen, bei eigenen
  Konten per Haken vergeben.
- **Need-to-know**: Jede Abteilung sieht nur ihre eigenen Felder und das, was
  ihr ausdrücklich freigegeben wurde — in der Oberfläche und in den E-Mails.
- **Revisionssicheres Protokoll** mit SHA-256-Hash-Kette,
  CSV- und PDF-Export, optional monatlicher Audit-Bericht an die Auditoren.
- **Automatische Löschung** abgeschlossener Vorgänge nach einer frei
  wählbaren Frist. Name und Feldwerte verschwinden dann auch aus Protokoll und
  Mail-Log, die Hash-Kette bleibt prüfbar.

## Funktionen

| Bereich | Was geht |
|---|---|
| Prozessarten | Einstellung, Stellenwechsel, Austritt und Stammdatenänderung eingebaut; eigene Arten (z. B. „Azubi-Übernahme“) mit verkürztem Workflow — nicht beteiligte Abteilungen werden weder benachrichtigt noch müssen sie quittieren |
| Workflow | Rollen mit Sortiernummer; Vorbereitung durch den Vorgesetzten mit Zwischenspeichern, danach Benachrichtigung der Abteilungen; Quittieren direkt aus der Aufgabenliste; HR-Abschluss; Laufzettel auf der Vorgangsseite: wer wann quittiert hat und wo der Vorgang liegt |
| Vorgesetzte | HR trägt den Vorgesetzten ein, seine Abteilung kommt aus dem AD (`department`) oder seinem CrewGate-Konto; er sieht seine Vorgänge vollständig und füllt in der Vorbereitung die Schritte aller Abteilungen aus. Kollegen derselben Abteilung sehen nur die Kopfdaten |
| Felder | je Rolle und Prozess: Auswahl, Mehrfachauswahl, Checkbox, Datum, Produktauswahl und Freitext mit Regex; Felder der HR-Anlage; „für alle Abteilungen sichtbar“ |
| Produktkatalog | Produkte mit Bild, Preis, Artikel- und Herstellernummer; Kategorien mit Farbe und Reihenfolge; Pflege durch die zuständige Rolle selbst |
| Sichtbarkeit | je Rolle „Sieht Daten von“; HR, Admins, Auditoren und Vorgesetzte sehen den ganzen Vorgang; Konten ohne Bezug zum Vorgang bekommen keinen Zugriff |
| E-Mails | E-Mail (gestaltet und als reiner Text) an die zentrale Adresse der nächsten Rolle mit den für sie sichtbaren Daten; nie Direktlinks, nur ein pauschaler Portal-Link; Vorlagen DE/EN anpassbar; Mail-Log mit Volltext und Status |
| Fristen | Erledigungsdatum für Vorgesetzte und Abteilungen, automatische Erinnerungen |
| Massenimport | CSV-Import für viele Vorgänge auf einmal (z. B. Ausbildungsjahrgang) |
| API v2 | Vorgänge anlegen (geprüft wie das Formular), Status und Werte abrufen — für HR- und ITSM-Systeme ([docs/API.md](docs/API.md)) |
| Protokoll | wer wann was ausgefüllt, quittiert, verschickt oder geändert hat; Hash-Kette; CSV- und PDF-Export; Rolle „Auditor“ mit reinem Lesezugriff |
| Löschung | per Schalter, Frist 1–120 Monate nach Abschluss, täglich um 02:00 Uhr; jede Löschung wird protokolliert |
| Sprachen | Deutsch und Englisch; englische Bezeichnungen für Felder, Produkte, Kategorien, Prozesse und Rollen; Mails und Exporte zweisprachig |
| Gestaltung | Firmenname, Logo, Header-, Akzent- und Footer-Farbe, Footer-Text; hell und dunkel |
| Impressum und Datenschutz | einzeln einschaltbar, als eigener Text oder Link auf die Firmen-Homepage; ohne Anmeldung erreichbar, mit Vorlage für die Datenschutzhinweise |
| Hilfe | Version, Lizenz, Handbücher und Änderungshistorie direkt in der Anwendung (Footer → **Hilfe**) |
| Anmeldung | eigene Konten (Menü **Benutzer**) immer; Verzeichnis optional (Active Directory, Samba AD, OpenLDAP, Univention) mit „Verbindung testen“; Gruppen als DN oder Name (Name wird beim Speichern eindeutig zum DN), verschachtelte AD-Gruppen; Startpasswörter müssen geändert werden; Notzugang per `php artisan crewgate:admin-password` (auch `--disable-2fa`) |
| Zwei-Faktor | TOTP mit Authenticator-App; je Gruppe Pflicht, wählbar oder aus, Verzeichnisgruppen mit Pflicht, Ausnahme je Benutzer; Wiederherstellungscodes; Zurücksetzen durch Administratoren |
| Betrieb | Docker, SQLite, nächtliche Sicherung mit Prüfsumme und Schlüssel, sicheres Update mit Downgrade-Schutz, Testsystem-Kennzeichnung (`TEST_MODE`), Demo-Modus ohne Verzeichnis |
| Sicherheit | Sicherheits-Header (CSP, HSTS), Bremse gegen Passwort-Raten, Proxy-Angaben nur aus internen Netzen; Sperren beendet laufende Sitzungen sofort, ein neues Passwort die übrigen; Uploads nur als Bild ausgeliefert; CSV-Export mit Formelschutz |

## Rollen

| Rolle | Darf |
|---|---|
| **HR** | Vorgänge anlegen (einzeln oder per CSV), abschließen, abbrechen, löschen; Prozessarten und Felder der HR-Anlage pflegen; Protokoll lesen |
| **Ersteller-Gruppe** | zusätzlich zu HR Vorgänge anlegen |
| **Vorgesetzter** | Vorgänge sehen, vorbereiten und absenden, in denen er als Vorgesetzter eingetragen ist |
| **Abteilung** (Rolle) | eigene Schritte bearbeiten und quittieren; eigene Felder und Produkte pflegen |
| **Admin** | Rollen, Felder, Kategorien, Einstellungen, Mail-Log, API-Token, Lizenz |
| **Auditor** | Protokoll lesen und exportieren, sonst nichts |

Eigene Konten bekommen ihre Rollen im Menü **Benutzer**, Verzeichniskonten aus
ihren Gruppen (unter **Einstellungen → Berechtigungen**, Startwerte aus `AD_GROUP_HR`
und `AD_GROUP_ADMIN`). Die vollständige Rechte-Matrix steht in
[docs/SECURITY.md](docs/SECURITY.md#3-autorisierung-rollenbasiert-über-ad-gruppen).

## Anleitungen

- [Installation mit Docker](installation/docker.md) — Linux-Server, Mini-PC, Docker Desktop
- [Installation auf Synology (Container Manager) und QNAP (Container Station)](installation/synology.md)
- [Betrieb hinter einem Reverse Proxy](installation/reverse-proxy.md) — HTTPS, `APP_URL`, nginx
- [Betrieb](installation/betrieb.md) — Updates, Sicherung, Wiederherstellung, Testsystem
- Handbücher: [Benutzer](docs/USER-GUIDE.md) · [Administrator](docs/ADMIN-GUIDE.md) · [Architektur](docs/ARCHITECTURE.md) · [Sicherheit](docs/SECURITY.md) · [Überblick](docs/DOCUMENTATION.md)

## Schnellstart

Voraussetzung ist Docker mit Compose. Eine Datei genügt, das Programm steckt im
fertigen Image:

```bash
mkdir -p crewgate/backups && cd crewgate
curl -fLO https://raw.githubusercontent.com/steffenmai-maidigital/crewgate/main/docker-compose.yml
docker compose up -d --wait
docker compose logs app | grep -A1 "Erstes Admin"
```

Danach ist CrewGate unter <http://localhost:7101> erreichbar. Die letzte Zeile zeigt
das zufällig erzeugte Startpasswort für `admin`; es muss bei der ersten Anmeldung
geändert werden. Wer lieber ein eigenes festlegt, trägt es vor dem ersten Start als
`ADMIN_PASSWORD` in die `docker-compose.yml` ein. Dort stehen auch Port und Adresse.

**Update:** `docker compose pull && docker compose up -d`. GitHub baut das Image jeden
Montag mit aktuellen Patches neu, deshalb lohnt es sich auch ohne neue Versionsnummer.
Mehr in der Anleitung [Betrieb](installation/betrieb.md).

**Bisher selbst gebaut?** Bis Version 26112001 war das der übliche Weg. Die Daten bleiben beim
[Umstieg auf das fertige Image](installation/betrieb.md#umstieg-von-einer-selbst-gebauten-installation)
erhalten.

**Nur ausprobieren:** Dieser Befehl startet eine Demo auf dem eigenen Rechner. Beim
Beenden mit **Strg+C** gehen ihre Daten verloren.

```bash
docker run --rm -p 127.0.0.1:7101:80 -e DEMO_MODE=true ghcr.io/steffenmai-maidigital/crewgate:latest
```

Dann gibt es acht Demo-Konten mit Beispielvorgängen, kein Verzeichnis ist nötig,
E-Mails landen im Protokoll statt beim Mailserver.

| Konto | Passwort | Rolle |
|---|---|---|
| `anna.hr` | `demo` | HR — legt Vorgänge an |
| `max.admin` | `demo` | Admin |
| `petra.chef` | `demo` | Vorgesetzte (Vertrieb) |
| `karl.chef` | `demo` | Vorgesetzter (Produktion) |
| `rita.audit` | `demo` | Auditor (liest Vorgänge und Protokoll) |
| `tim.it` | `demo` | Abteilung IT |
| `eva.einkauf` | `demo` | Abteilung Einkauf |
| `frank.facility` | `demo` | Abteilung Facility |

Mit Compose geht es genauso: `DEMO_MODE: "true"` in der `docker-compose.yml`. Demodaten
neu aufbauen: `docker exec crewgate php artisan demo:seed --fresh`.

### Normalbetrieb

1. `DEMO_MODE` bleibt auf `"false"` (Auslieferungszustand). Eine `.env` ist
   nicht nötig. Beim ersten Start legt CrewGate den Administrator `admin` als
   eigenes Konto an; das Startpasswort steht im Container-Protokoll
   (`docker compose logs app`) oder wird vorher als `ADMIN_PASSWORD` gesetzt.
   Lief vorher der Demo-Modus auf denselben Volumes, bekommen die Demo-Konten
   beim ersten Start im Normalbetrieb neue Startpasswörter (ebenfalls im
   Container-Protokoll, z. B. für `max.admin`); Demo-Konten ohne Admin-Recht
   werden gesperrt. Sauberer ist ein Start mit leerer Datenbank
   ([installation/docker.md](installation/docker.md), `FRESH_DB`).
2. Als `admin` anmelden: Ein Startpasswort aus dem Protokoll muss zuerst
   unter **Mein Konto** durch ein eigenes ersetzt werden. Dann unter
   **Benutzer** weitere Konten anlegen (HR, Abteilungen, Vorgesetzte; auch sie
   ändern ihr Startpasswort bei der ersten Anmeldung) — oder unter
   **Einstellungen → 3 · Anmeldung** das Verzeichnis (Active Directory,
   Samba AD, OpenLDAP, Univention) eintragen, speichern und „Verbindung
   testen“. Danach meldet sich jeder Mitarbeiter mit seinem Firmenkonto an;
   Rechte kommen aus den Gruppen unter **Einstellungen → 4**.
3. **Einstellungen**: Firma, E-Mail-Versand mit Portal-Link, Testmail senden.
4. **Rollen**: von Hand anlegen oder „Gruppen aus dem Verzeichnis einlesen“,
   Rollen in den Workflow aufnehmen, Reihenfolge und zentrale E-Mail-Adresse
   pflegen. Eigene Konten ordnet der Administrator unter **Benutzer** ihren
   Abteilungen zu.
5. **Felder** und **Produkte** je Rolle anlegen.
6. Als HR den ersten Vorgang anlegen.

Niemand ausgesperrt: `docker exec crewgate php artisan crewgate:admin-password`
legt jederzeit ein eigenes Admin-Konto an oder setzt dessen Passwort neu (ein
Startpasswort); `--disable-2fa` setzt zusätzlich die Zwei-Faktor-Anmeldung
dieses Kontos zurück.

Den Schlüssel `APP_KEY` erzeugt CrewGate beim ersten Start selbst und legt ihn
unter `/data/.app_key` ab. Schritt für Schritt: [installation/docker.md](installation/docker.md).

Hinter einem Reverse Proxy zusätzlich `APP_URL` auf die öffentliche Adresse
setzen, siehe [installation/reverse-proxy.md](installation/reverse-proxy.md).

### Einstellungen (Umgebungsvariablen)

| Variable | Standard | Bedeutung |
|---|---|---|
| `DEMO_MODE` | false | `true` = Demo-Konten und Beispieldaten, kein Verzeichnis; nur zum Ausprobieren |
| `ADMIN_USERNAME` / `ADMIN_PASSWORD` | admin / *(leer = zufällig, steht im Protokoll)* | erster Administrator als eigenes Konto, nur beim allerersten Start |
| `TEST_MODE` | false | zeigt „TESTSYSTEM“ als Banner, unter Support und auf allen Exporten |
| `APP_URL` | http://localhost:7101 | öffentliche Adresse; beginnt sie mit `https://`, entstehen alle Links mit https |
| `APP_KEY` | *(leer = beim ersten Start erzeugt, liegt in `/data/.app_key`)* | nur setzen, wenn ein bestimmter Schlüssel gelten soll |
| `TRUSTED_PROXIES` | interne Netze | Reverse Proxys, deren `X-Forwarded-*`-Angaben geglaubt werden; `*` = allen (nicht empfohlen) |
| `APP_TIMEZONE` | Europe/Berlin | Zeitzone für Uhrzeiten und nächtliche Aufgaben; bei beiden Diensten gleich |
| `BACKUP_PATH` | /backups | Ordner der nächtlichen Sicherung (im Compose `./backups`) |
| `BACKUP_KEEP_DAYS` | 14 | so lange bleiben die nächtlichen Sicherungen liegen (mindestens 4) |
| `SOURCE_URL` | *(leer)* | Link zum Quellcode in der Fußzeile; bei eigenen Änderungen auf das eigene Repo setzen (AGPL) |
| `GITHUB_URL`, `PROJECT_URL` | GitHub-Projekt, www.mai-digital.de | Links unter **Hilfe** und in der Fußzeile |
| `DB_DATABASE` | /data/database.sqlite | Datenbankdatei im Volume `app-data` |
| `LDAP_HOST`, `LDAP_PORT`, `LDAP_SSL`, `LDAP_TLS` | — | optionale Startwerte für das Verzeichnis (sonst alles unter **Einstellungen → Anmeldung**); ein gesetzter Host schaltet die Verzeichnis-Anmeldung ein |
| `LDAP_BASE_DN`, `LDAP_USERNAME`, `LDAP_PASSWORD` | — | Suchbasis und Servicekonto (Startwerte) |
| `LDAP_ENABLED`, `LDAP_USER_ATTRIBUTE`, `LDAP_USER_FILTER`, `LDAP_BIND_TEMPLATE`, `LDAP_VERIFY_CERT`, `LDAP_TIMEOUT` | — | weitere Startwerte, siehe `.env.example` |
| `AD_GROUP_HR`, `AD_GROUP_ADMIN` | — | Startwerte für die Gruppen HR und Admin (danach in den Einstellungen) |
| `FRESH_DB` | 0 | `1` löscht beim Start die Datenbank. Danach sofort wieder auf `0` stellen |

SMTP, Verzeichnis, Gruppen, Aufbewahrung und Branding werden nach dem ersten
Start in der Oberfläche gepflegt; die Werte dort haben Vorrang.

### Daten und Sicherung

- `./backups` (Ordner, vor dem ersten Start anlegen, nur für Administratoren):
  jede Nacht um 02:30 Uhr ein ZIP mit Datenbank, Schlüssel `.app_key` und
  Uploads samt SHA-256-Prüfsumme; Sicherungen von Hand („Jetzt sichern“ unter
  **Einstellungen**) unter `./backups/manual`. Mit dem Schlüssel sind
  Servicekonto-Passwort und Zwei-Faktor-Geheimnisse nach einem Umzug lesbar.
- `app-data` (Volume): Datenbank `database.sqlite`, Schlüssel `.app_key` und
  die Sicherungen vor jedem Update unter `/data/backups/` (die 10 neuesten bleiben)
- `app-storage` (Volume): Sitzungen, Protokolle, Zwischenspeicher
- `app-uploads` (Volume): Firmenlogo und Produktbilder

Regelmäßige Sicherung, Wiederherstellung und Umzug: siehe
[installation/betrieb.md](installation/betrieb.md).

### Zeitgesteuerte Aufgaben

Der zweite Container `crewgate-scheduler` führt aus:

| Zeit | Befehl | Aufgabe |
|---|---|---|
| täglich 02:00 | `onboarding:purge` | Löschung nach Aufbewahrungsfrist |
| täglich 02:30 | – | Sicherung nach `./backups` |
| täglich 03:00 | `ad:sync-groups` | Rollen aus AD-Gruppen abgleichen |
| täglich 07:00 | `reminders:send` | Erinnerungen bei Fristen |
| monatlich am 1., 06:00 | `audit:report` | Audit-Bericht per Mail (falls eingeschaltet) |

Von Hand: `docker exec crewgate php artisan <befehl>`.

### Editionen und Lizenz

| Edition | Was |
|---|---|
| **Community Edition** | die Open-Source-Fassung. Vollständig, ohne Einschränkungen und ohne Ablaufdatum. |
| **Supported Edition** | dieselbe Software mit einer gepflegten Support-Lizenz (Standard oder Enterprise). |

Die Lizenz ist **rein informativ und hat keine funktionalen Auswirkungen**.
Admins tragen sie unter **Einstellungen → Lizenz** ein: Lizenznehmer und einen
20-stelligen Schlüssel. Angezeigt wird sie unter **Hilfe** im Footer;
ein abgelaufener Support erscheint dort rot, die Anwendung läuft trotzdem
uneingeschränkt weiter.

| Stellen | Bedeutung | Beispiel |
|---|---|---|
| 1 | `1` = Standard-Lizenz, `2` = Enterprise-Lizenz | `1` |
| 2–9 | Kundennummer (8 Zeichen, Buchstaben und Zahlen) | `MUSTER01` |
| 10–15 | Support-Ende als `JJMMTT` | `270731` |
| 16–20 | Lizenzanzahl (5 Ziffern, `99999` = unlimitiert) | `00500` |

## Sicheres Update

Beim Start des App-Containers läuft automatisch `php artisan app:upgrade`:

1. **Versionsabgleich** — ein Downgrade wird abgelehnt, der Container startet
   nicht, die Daten bleiben unangetastet.
2. **Sicherung** der Datenbank nach `/data/backups/`.
3. **Migrationen** und versionsspezifische **Konvertierungen**, jeweils genau einmal.
4. Version, Build und Zeitpunkt werden vermerkt und protokolliert.

Ablauf und Rückweg: [installation/betrieb.md](installation/betrieb.md).

## Versionen und Docker-Images

Versionsnummern folgen dem Schema **JJMMTTNN**: Datum plus laufende Nummer
des Tages. `26101701` ist die erste Version am 17.10.2026. Ältere Stände
trugen die Nummer 1.0 mit Build-Zeitstempel (siehe [CHANGELOG](CHANGELOG.md)).

Das Image gibt es für Intel/AMD und ARM:

| Name | Inhalt |
|---|---|
| `ghcr.io/steffenmai-maidigital/crewgate:latest` | die neueste Version |
| `ghcr.io/steffenmai-maidigital/crewgate:<version>` | eine bestimmte Version, z. B. `:26112001` |

GitHub baut die neueste Version jeden Montag neu, damit aktuelle Patches für PHP,
Debian und die PHP-Pakete hineinkommen. Am Programm ändert der Neubau nichts. Wie
man eine Version festhält oder zurückgeht, steht unter
[Betrieb](installation/betrieb.md#versionen), wie man ein Image prüft, in der
[SECURITY.md](SECURITY.md#image-prüfen). Was sich in jeder Version ändert, steht im
[CHANGELOG](CHANGELOG.md).

## Entwicklung

```bash
docker build --pull -t crewgate:dev .
docker run --rm -p 7101:80 -e DEMO_MODE=true -e APP_DEBUG=true crewgate:dev
```

Aufbau:

```
app/Models            Onboarding (Vorgang), OnboardingStep, OnboardingValue, Role,
                      CustomField, Process, Product, ProductCategory, ActivityLog, MailLog, Setting
app/Services          WorkflowService (Statusmaschine), LdapService (Benutzersuche, Gruppen),
                      DemoDirectory, MailService, ReportService (PDF), UpgradeService, LicenseService
app/Support           Directory (LDAP-Anbindung, gemeinsame Komponente), ProductInfo, LegalPages, ErrorPage, Mfa
app/Http/Controllers  Vorgänge, Rollen, Felder, Produkte, Einstellungen, Protokoll, API v2
app/Console/Commands  purge, ad:sync-groups, reminders:send, audit:report, demo:seed, app:upgrade
resources/views       Blade-Oberfläche, eine Stylesheet-Datei unter public/css/app.css
lang/en.json          englische Übersetzung (deutsche Texte sind die Schlüssel)
docs/                 Handbücher (auch in der Anwendung unter „Hilfe“)
installation/         Anleitungen: Docker, Synology, Reverse Proxy, Betrieb (en/ = englisch)
```

Ohne Build-Schritt: kein Node und kein npm.

### Übersetzen

Alle Oberflächentexte sind auf Deutsch geschrieben und dienen als Schlüssel.
Die englischen Texte stehen in `lang/en.json`. Neue Texte bitte gleich in
`lang/en.json` ergänzen und Platzhalter wie `:name` übernehmen; vor jeder
Version prüfen die Betreuer, ob alles übersetzt ist. Fehlende Texte erscheinen auf Deutsch.

## Mitmachen

Siehe [CONTRIBUTING.md](CONTRIBUTING.md). Sicherheitslücken bitte nicht
öffentlich melden, siehe [SECURITY.md](SECURITY.md).

## Lizenz

[GNU Affero General Public License v3.0](LICENSE) (AGPL-3.0-or-later).

Ihr dürft CrewGate frei nutzen, verändern und weitergeben. Wer eine
**veränderte** Fassung als Webdienst für andere betreibt, muss deren Nutzern den
Quellcode dieser Fassung anbieten.

**Fremde Bestandteile** stehen mit ihren Lizenzen in
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md), darunter die Schrift der Oberfläche:
[Inter](https://github.com/rsms/inter) © The Inter Project Authors,
[SIL OFL 1.1](https://openfontlicense.org).

© 2026 Steffen Mai
