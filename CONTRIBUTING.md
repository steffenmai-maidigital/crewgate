# Mitmachen / Contributing

Schön, dass du helfen möchtest! *(English below.)*

## Grundsätze

1. **Need-to-know.** Jede Abteilung sieht nur, was sie braucht — in der
   Oberfläche, in E-Mails und in Exporten. Neue Daten laufen immer durch
   dieselbe Sichtbarkeitsprüfung (`MailService::dataTextForRole`,
   Rollen-Freigaben „Sieht Daten von“).
2. **Rechte serverseitig.** Jede Aktion prüft Rolle und Status im Controller
   bzw. in der Middleware; ausgeblendete Knöpfe sind kein Schutz.
3. **Alles ins Protokoll.** Was Daten ändert, verschickt oder löscht, erzeugt
   einen Eintrag im Protokoll mit Hash-Kette.
4. **Daten bleiben im Haus.** Keine externen Dienste, CDNs, Schriften,
   Analyse- oder Fehlerdienste.
5. **Kein Build-Schritt.** Kein Node und kein npm: CSS liegt direkt in
   `public/css/app.css`.
6. **Jeder Text übersetzbar.** In PHP und Blade `__('Deutscher Text')`.
   Danach `lang/en.json` ergänzen.
7. **Updates ohne Datenverlust.** Schemaänderungen nur als neue Migration;
   Datenumbauten als Schritt in `UpgradeService`.

## Fehler, Ideen und Fragen

Fehler, Ideen und Fragen sind jederzeit willkommen, am besten als
[Issue](https://github.com/steffenmai-maidigital/crewgate/issues/new/choose). Dafür braucht es
weder eine Einladung noch Programmierkenntnisse. Deutsch oder Englisch, beides ist
recht.

- Bitte keine echten Personal- oder Verzeichnisdaten in Issues, Bildschirmfotos oder Testdaten.
- Sicherheitslücken nie als Issue, sondern vertraulich melden, siehe
  [SECURITY.md](SECURITY.md).

## Code beitragen

**Code kommt derzeit nur von eingeladenen Mitwirkenden.** Pull Requests von anderen Konten
nimmt GitHub in diesem Repository nicht an. Wer etwas ändern möchte, beschreibt es zuerst
in einem Issue, gern mit einem Ausschnitt aus dem Code oder einem Link auf den eigenen
Fork. Die Betreuer melden sich dort. Für den eigenen Bedarf erlaubt die AGPL jederzeit
eine eigene Fassung, siehe
[Selbst bauen](installation/docker.md#selbst-bauen).

### Ablauf für eingeladene Mitwirkende

1. Issue anlegen oder kommentieren, was du vorhast.
2. Branch, Änderung.
3. Lokal testen:
   ```bash
   docker build --pull -t crewgate:dev .
   .github/smoke-test.sh crewgate:dev
   python3 .github/check-translations.py
   docker run --rm -p 127.0.0.1:7101:80 -e DEMO_MODE=true -e APP_DEBUG=true crewgate:dev
   ```
   Im Demo-Modus mit den Konten aus der README den Ablauf einmal komplett
   durchspielen (Anlage → Vorbereitung → Quittieren → Abschluss).
4. Pull Request mit kurzer Beschreibung und, bei Oberflächenänderungen, einem
   Bildschirmfoto (hell und dunkel).
5. Warten, bis die Prüfungen grün sind. Danach sehen sich die Betreuer die Änderung an.

### Prüfungen auf GitHub

| Prüfung | Wann | Was sie macht |
|---|---|---|
| **Prüfungen** (`checks.yml`) | bei jedem Pull Request und jedem Stand auf `main` | Übersetzungen vollständig, Image baut, PHP-Syntax und Vorlagen stimmen, die Demo startet ohne Fehler, keine bekannten Schwachstellen in den PHP-Paketen |
| **Docker-Image** (`docker.yml`) | bei jeder Version und jeden Montag | baut das Image frisch, startet die Demo und legt es mit Stückliste und Herkunftsnachweis auf ghcr.io ab |

Schlägt eine Prüfung fehl, steht die Ursache im Protokoll des Laufs (Pull Request →
**Checks** → **Details**).

### Veröffentlichen

Versionen veröffentlichen die Betreuer. Trag deine Änderung bitte im
`CHANGELOG.md` unter „## [Unveröffentlicht]“ ein; Nummer, Git-Tag und
Docker-Image kommen beim Veröffentlichen dazu. Vorher prüfen die Betreuer
Übersetzungen, Doku und Sicherheit mit eigenen Werkzeugen.

Es gilt der [Verhaltenskodex](CODE_OF_CONDUCT.md).

Mit einem Beitrag stimmst du zu, dass er unter der AGPL-3.0-or-later
veröffentlicht wird.

## Englische Namen, Kommentare zweisprachig / English names, bilingual comments

**Deutsch.** Alle Bezeichner im Code sind englisch: Klassen,
Methoden, Variablen, Routen und Routennamen, Ansichten, CSS-Klassen,
JS-Namen, Datenbankspalten, gespeicherte Werte, Einstellungsschlüssel,
Artisan-Befehle, Dateien und Ordner. Deutsch bleiben die Oberflächentexte
(deutsche Übersetzungsschlüssel in `__('…')`, Englisch in `lang/en.json`),
die Handbücher unter `docs/` und die deutsche Hälfte der Kommentare.

- **Jeder Kommentar steht auf Deutsch und Englisch**: erst Deutsch, dann
  Englisch; in Docblocks durch eine Leerzeile getrennt, bei Zeilenkommentaren
  als zweite Zeile, am Zeilenende als `// Deutsch / English`.
- Begriffe einheitlich: Vorgang = case, Prozess(art) = process, Einstellung
  (Prozessart) = onboarding, Stellenwechsel = job change, Austritt = exit,
  Stammdatenänderung = master data change, Anlage = intake, Vorgesetzter =
  supervisor, Abteilung = department, quittieren = acknowledge, Protokoll =
  audit log, Sicherung = backup, Verzeichnis = directory.
- Die Einträge im Protokoll (`activity_logs`) bilden eine Hash-Kette und
  behalten ihre gespeicherten (deutschen) Typen; die Konstanten heißen
  englisch (`ActivityLog::TYPE_CASE = 'vorgang'` …).
- Wer einen alten Fork oder eine alte Sicherung hat: Die Tabelle aller
  Umbenennungen (alt → neu) steht in [docs/RENAMING.md](docs/RENAMING.md).
  Die Migration `rename_to_english` stellt bestehende Datenbanken beim Start
  automatisch um; alte Adressen leiten dauerhaft um (`routes/legacy.php`).

**English.** All identifiers in the code are English: classes,
methods, variables, routes and route names, views, CSS classes, JS names,
database columns, stored values, settings keys, artisan commands, files and
folders. German remains for UI strings (German translation keys in
`__('…')`, English in `lang/en.json`), the manuals under `docs/` and the
German half of the comments.

- **Every comment is written in German and English**: German first, then
  English; in docblocks separated by a blank line, for line comments as a
  second line, at the end of a code line as `// Deutsch / English`.
- Consistent terms: Vorgang = case, Prozess(art) = process, Einstellung
  (process type) = onboarding, Stellenwechsel = job change, Austritt = exit,
  Stammdatenänderung = master data change, Anlage = intake, Vorgesetzter =
  supervisor, Abteilung = department, quittieren = acknowledge, Protokoll =
  audit log, Sicherung = backup, Verzeichnis = directory.
- Audit log entries (`activity_logs`) form a hash chain and keep their stored
  (German) types; the constants have English names
  (`ActivityLog::TYPE_CASE = 'vorgang'` …).
- If you have an old fork or an old backup: the table of all renames
  (old → new) is in [docs/RENAMING.md](docs/RENAMING.md). The migration
  `rename_to_english` converts existing databases automatically at start-up;
  old addresses redirect permanently (`routes/legacy.php`).

## English

### Bugs, ideas and questions

Bugs, ideas and questions are welcome at any time, ideally as an
[issue](https://github.com/steffenmai-maidigital/crewgate/issues/new/choose). You need neither an
invitation nor programming skills, and you can write in English or German. Please do not
include real data. Never report security vulnerabilities as an issue, but confidentially,
see [SECURITY.md](SECURITY.md).

### Contributing code

**At present, code only comes from invited contributors.** GitHub does not accept pull
requests from other accounts in this repository. If you would like to change something,
please describe it in an issue first; a code snippet or a link to your own fork is
welcome. The maintainers will reply there. The AGPL allows you to run your own version at
any time, see [Building it yourself](installation/en/docker.md#building-it-yourself).

If you have been invited: open or comment on an issue, create a branch, test locally with
the commands [above](#ablauf-für-eingeladene-mitwirkende) and open a pull request.

GitHub checks every pull request automatically (`checks.yml`): translations are complete,
the image builds, PHP syntax and templates are valid, the demo starts without errors, and
no vulnerabilities are known for the PHP packages. The maintainers look at the change once
the checks are green. `docker.yml` rebuilds the image for every version and every Monday.

### Principles

- Need-to-know: every department only sees what it needs — in the UI, in
  e-mails and in exports.
- Enforce permissions on the server; hidden buttons are not protection.
- Everything that changes, sends or deletes data is written to the
  hash-chained audit log.
- No third-party services, CDNs or web fonts.
- No build step (no Node/npm).
- All UI strings must be translatable with `__('German text')`. German
  strings are the keys. Update `lang/en.json`.
- Schema changes only as new migrations; data conversions as a step in
  `UpgradeService`.
- Never put real personnel or directory data in issues, screenshots or test
  data.

The [Code of Conduct](CODE_OF_CONDUCT.md) applies.

By contributing you agree that your contribution is licensed under the
AGPL-3.0-or-later.
