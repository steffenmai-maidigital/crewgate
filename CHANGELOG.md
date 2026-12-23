# CrewGate – Changelog

Format angelehnt an „Keep a Changelog“. Versionsnummern im Schema
**JJMMTTNN**: Datum plus laufende Nummer des Tages (26101701 = erste
Version am 17.10.2026). Neue Einträge kommen unter „Unveröffentlicht“;
bei der Veröffentlichung wird daraus die nächste Version. Ältere Stände
tragen die Version 1.0 mit Build-Zeitstempel (JJMMTTHHMM).

## [Unveröffentlicht]

## [26122301] — 2026-12-23

**Vor dem Update lesen:**

- **CrewGate kommt jetzt als fertiges Image.** Bisher hat jede Installation das Image selbst gebaut. Wer schon eine hat, steigt **einmal** um: eigene `docker-compose.yml` sichern, die neue Datei holen, eigene Werte übertragen, `docker compose pull && docker compose up -d`. Daten, Konten und Einstellungen bleiben, solange der Projektordner seinen Namen behält. Ein `APP_KEY` aus der alten Datei muss mit. Schritt für Schritt: `installation/betrieb.md`, „Umstieg von einer selbst gebauten Installation“. **`git pull` bricht ohne diese Schritte ab**, wenn die `docker-compose.yml` angepasst ist.
- Wird ein Vorgang gelöscht, verschwinden seine persönlichen Angaben jetzt auch aus **Protokoll und Mail-Log**. Der erste nächtliche Lauf nach dem Update (02:00 Uhr) kürzt auch die Einträge zu Vorgängen, die eine ältere Version schon gelöscht hat. Das lässt sich **nicht rückgängig machen**. Wer diese Angaben noch braucht, exportiert das Protokoll vorher. Ist die automatische Löschung ausgeschaltet, bleibt alles, wie es ist.
- **Abgebrochene Vorgänge**, deren Aufbewahrungsfrist schon abgelaufen ist, löscht derselbe Lauf. Bisher blieben sie entgegen der Dokumentation für immer stehen.
- **Uhrzeiten** gelten ab dem Update in der Zeitzone `Europe/Berlin` (einstellbar mit `APP_TIMEZONE`), bisher waren sie in UTC. Alte Einträge bleiben, wie sie sind; das Protokoll hält den Wechsel fest.
- **STARTTLS ist verbindlich:** Bietet der Mailserver keine Verschlüsselung an, versendet CrewGate nichts mehr. Dann in den Einstellungen „Keine“ wählen oder den Mailserver umstellen. Nach dem Update eine Testmail senden.

### Neu

- **Fertiges Image als Normalfall:** Für eine Installation genügt die Datei `docker-compose.yml`. Der erste Start lädt das Image (rund 260 MB) von `ghcr.io`, statt es minutenlang zu bauen. Updates kommen mit `docker compose pull && docker compose up -d`; die eigene Compose-Datei bleibt dabei unverändert.
- **Jeden Montag aktuelle Patches:** GitHub baut das Image der neuesten Version wöchentlich neu, mit den Patches für PHP, Debian und die PHP-Pakete. Ein Update lohnt sich deshalb auch ohne neue Versionsnummer.
- **Image prüfbar:** Am Image hängen Stückliste (SBOM) und Herkunftsnachweis. Wie man sie ansieht, steht in `SECURITY.md`.
- **Selbst bauen** geht weiter, mit `docker-compose.build.yml`. Anleitung: `installation/docker.md`, „Selbst bauen“.
- **Zustand auf einen Blick:** `docker ps` und die Oberfläche von DSM zeigen, ob die Anwendung antwortet (Zustandsprüfung in `docker-compose.yml`).
- **Hash-Kette prüfen:** Knopf im Protokoll und Befehl `php artisan audit:verify` (Rückgabewert 1 bei einem Fehler). Die Prüfung unterscheidet unverändert, nach der Löschung gekürzt und verändert. Einträge, die in älteren Versionen gleichzeitig entstanden sind, zählt sie getrennt und nicht als verändert.
- **Eigene Vorgänge in der Übersicht:** Vorgesetzte finden jeden Vorgang, für den sie eingetragen sind, auch aus anderen Abteilungen; wer Vorgänge anlegen darf, seine eigenen. Bisher zeigte die Übersicht nur Vorgänge der eigenen Abteilung, und eigene Vorgänge waren nach dem Anlegen nicht mehr zu finden.
- **Hinweis, wenn keine E-Mail ankommt:** Nach dem Anlegen und Absenden nennt ein gelber Hinweis, wer keine E-Mail bekommen hat und warum (kein Konto, keine Adresse, Versand fehlgeschlagen). Bisher stand dort immer „wurde per E-Mail informiert“.
- **Protokoll nennt Änderungen** an Rollen, Feldern, Produkten, Kategorien, Prozessen und Konten mit altem und neuem Wert. Änderungen an Rollen und Feldern fehlten bisher ganz.

### Geändert

- **Neue Oberfläche.** Eine gemeinsame Gestaltung für alle Seiten, hell und dunkel: Tintenblau statt Verläufe und Glasflächen, die Schrift Inter (liegt der App bei, kein Abruf aus dem Netz), gezeichnete Symbole statt Emojis, ein eigenes Zeichen für CrewGate. Eigene Farben und Logo gelten weiter; ob die Schrift darauf hell oder dunkel ist, richtet sich nach der Farbe.
- **Farben in den Einstellungen:** Wer die Farbe von CrewGate stehen lässt, legt sie nicht mehr fest; spätere Änderungen kommen dann an. Haben Sie die Einstellungen schon einmal gespeichert, bleibt es bei der bisherigen Farbe `#14557b`. Für das neue Blau wählen Sie bei Header- und Akzentfarbe `#23438c`, beim Footer `#1c2530`.
- **Übersicht beginnt mit der Arbeit:** Oben steht **Zu erledigen**, Überfälliges zuerst, mit dem Knopf für den nächsten Schritt. Darunter die offenen Vorgänge mit der Spalte **Liegt bei**: Wer ist gerade an der Reihe, und wie weit ist der Vorgang? Fristen stehen in der Zeile („heute fällig“, „2 Tage überfällig“). Abgeschlossene Vorgänge und die Erklärung des Ablaufs sind zugeklappt.
- **Laufzettel am Vorgang:** alle Stationen mit Haken, Person und Zeitpunkt, die aktuelle hervorgehoben. Er ersetzt die Kreis-Grafik und die Tabelle „Quittierungen“. Die Aufgabe steht zuerst, erfasste Daten sind nach Abteilung geordnet, Abbrechen und Löschen stehen am Ende der Seite.
- **E-Mails sind gestaltet:** Angaben als Tabelle, ein Knopf zum Portal, lesbar am Telefon. Der reine Text geht weiter mit und steht unverändert im Mail-Log. Eigene Vorlagen gelten weiter.
- **Audit-Bericht als PDF** neu gesetzt: größere Schrift, eine Zeile je Quittierung, Firmenname, Erstellungszeit und Seitenzahl auf jeder Seite. Der Inhalt ist derselbe.
- **Protokoll:** Der Audit-Bericht ist der Hauptknopf, Hash-Kette und CSV stehen daneben. Zeitpunkt und Ereignis kommen zuerst.
- **Einstellungen** mit Sprungliste und einem Knopf **Speichern**, der beim Blättern sichtbar bleibt. Testmail, Verzeichnis-Test und Sicherung stehen gesammelt unter „Testen und sichern“.
- `docker-compose.yml` lädt `ghcr.io/steffenmai-maidigital/crewgate:latest`; `build: .` ist entfallen. Wer Updates selbst bestimmen will, trägt bei beiden Diensten eine Versionsnummer ein.
- **Zurück zu einer älteren Version:** Statt eines selbst gebauten Images trägt man die alte Nummer ein, Docker lädt sie von `ghcr.io`. Die Datenbank von vor dem Update gehört weiter dazu.
- **Alles oder nichts:** Ist in den Einstellungen oder bei einer Rolle eine Gruppe mehrdeutig, wird nichts gespeichert; die Eingaben bleiben im Formular, die Meldung steht am Feld.
- **Tabellen am Telefon** kompakter: Beschriftung links, Wert rechts, Knöpfe über die volle Breite. Die Kopfzeile braucht nur noch eine Zeile; die Menüpunkte stehen unter **Menü**.
- Rückfragen beim Löschen von Rollen und Feldern nennen, wie viele Angaben und Quittierungen mit verschwinden.
- `/login` führt Angemeldete zur Übersicht; nach der Anmeldung geht es zur aufgerufenen Seite weiter.
- „Abteilung (aus AD)“ heißt „Abteilung“. Die Anmeldeseite im Demo-Modus nennt auch `karl.chef`.

### Behoben

- **Audit-Mail am Telefon** war 980 Bildpunkte breit und nur mit seitlichem Schieben lesbar.
- Im PDF brachen lange Prozessnamen mitten im Wort um („Stammdatenände-rung“ ohne Trennstrich).
- Der Zeitplan-Container stoppt sauber. Bisher wartete Docker 10 Sekunden und beendete ihn dann hart, auch mitten in einer Sicherung.
- **Zwischenspeichern** ging im Browser nur, wenn alle Pflichtfelder ausgefüllt waren. Außerdem blieben geleerte Felder und entfernte Haken gespeichert.
- **Vorgesetzter mit Namen statt Benutzername** („Petra Beispiel“) bekam die E-Mail, durfte den Vorgang aber nicht pflegen. Der Name wird jetzt zum Benutzernamen aufgelöst. Ein bloßer Namensteil zählt nicht mehr: Bisher ging die E-Mail an den ersten Treffer.
- **Audit-Bericht als PDF** brach ab etwa 800 Protokolleinträgen mit „Speicher erschöpft“ ab, auch der monatliche Versand. Er entsteht jetzt Zeile für Zeile; 50.000 Einträge brauchen unter 100 MB. Dazu Seitenzahlen.
- **Hängende Vorgänge:** Fiel die letzte offene Quittierung weg, weil ihre Rolle gelöscht oder aus dem Workflow genommen wurde, blieb der Vorgang für immer „in Bearbeitung“. Er geht jetzt weiter zum HR-Abschluss, auch schon hängende beim Update.
- **Hash-Kette:** Gleichzeitige Zugriffe (etwa zwei Anmeldungen in derselben Sekunde) gaben zwei Einträgen denselben Vorgänger. Lesen und Schreiben gehören jetzt zu einer Transaktion.
- **CSV-Import:** Umlaute aus Excel (Windows-1252), zweistellige Jahreszahlen, Tage wie der 31.02. und mehrzeilige Notizen wurden falsch gelesen. Ein Doppelklick legte zwei Vorgänge an. Schritt 3 fragt jetzt auch die Angaben zur Stelle ab, die das Formular verlangt; bisher fehlten sie in importierten Vorgängen und ließen sich nicht nachtragen.
- **CSV-Export des Protokolls:** Ein Anführungszeichen nach einem Backslash verschob die Spalten.
- Der Eintrag „Vorgang abgesendet“ nannte den Ersteller statt der Person, die abgesendet hat.
- **Erinnerungen:** War der Mailserver um 07:00 Uhr nicht erreichbar, galt die Erinnerung trotzdem als versendet. Jetzt folgt am nächsten Tag ein neuer Versuch.
- Verschlüsselung „Keine“ versuchte trotzdem STARTTLS; ein Mailserver, der nicht antwortet, hielt jede Seite bis zu einer Minute je E-Mail auf (jetzt 10 Sekunden).
- **E-Mails:** Der englische Teil nannte den Prozess auf Deutsch. Die Vorlage für Vorgesetzte spricht nicht mehr vom Windows-Konto.
- **Rollennamen:** Der nächtliche Abgleich setzte eigene Rollennamen auf den Namen der Gruppe zurück.
- **Prozesse:** Einmal gespeichert, galt „alle Abteilungen“ als feste Liste; später angelegte Abteilungen waren nicht dabei.
- Verzeichniskonten mit Umlaut oder Leerzeichen im Namen ließen sich nicht sperren. Wird ein Benutzername geändert, behält die Person ihre Vorgänge.
- Ein gewähltes, inzwischen deaktiviertes Produkt ging beim nächsten Speichern verloren; gelöschte Produkte standen als „[5]“ im Vorgang.
- API: Listen statt Text ergaben Fehler 500 statt 422; `"no"` bei einer Checkbox galt als ja.
- Formulare in Einstellungen, Rollen, Feldern, Prozessen, Produkten und Benutzern behalten nach einem Eingabefehler die Eingaben, auch entfernte Haken. Doppelklick schickt ein Formular nur einmal ab.
- Die Sprache richtet sich nach der Rangfolge im Browser, nicht nach dem ersten „de“.
- Übersicht und Vorgang: Über dem Stichtag steht „Datum“ statt „Eintritt“, auch Austritte und Stellenwechsel haben einen.
- Darstellung: Lange Namen schieben keine Spalten mehr aus dem Bild. Auf dem Tablet bleiben die Knöpfe breiter Tabellen sichtbar. Mit auf 200 % vergrößerter Schrift ist am Telefon jede Seite ohne seitliches Schieben lesbar.

### Sicherheit

- **Aktuelle PHP-Pakete:** Für Laravel und weitere PHP-Pakete im Image vom 20.11.2026 sind inzwischen Schwachstellen bekannt. Diese Version enthält die aktuellen Fassungen (Laravel ab 13.49). Auch beim Selbstbauen kommen die Pakete jetzt mit jeder neuen Version frisch; bisher konnten sie bei einem Update aus dem Zwischenspeicher von Docker stammen.
- **Keine persönlichen Angaben im Fehlerprotokoll:** Bei Datenbankfehlern standen die Werte der Abfrage im Protokoll und unter **Hilfe → Letzte Fehler**, zum Beispiel Namen und Passwort-Hashes. Beides ist behoben; auch ältere Einträge erscheinen dort ohne diese Werte. Wer Protokolle weitergibt, die vor dem Update entstanden sind, prüft sie vorher.
- **Rechte aus Verzeichnisgruppen:** Ist eine Gruppe mit vollständigem DN eingetragen, zählt nur noch genau dieser DN, nicht mehr eine andere Gruppe mit passendem Namen.
- **Container mit weniger Rechten:** Die Container behalten nur die Rechte, die der Start braucht (`cap_drop`, `no-new-privileges` in `docker-compose.yml`). Datenbank, Schlüssel und auch ältere Sicherungen sind auf dem Host nicht mehr für alle lesbar.
- **Löschen umfasst Protokoll und Mail-Log:** Name, Feldwerte, Empfänger, Betreff und Text verschwinden mit dem Vorgang. Es bleiben Zeitpunkt, handelnder Benutzer, Aktion und Vorgangsnummer sowie ein eigener Eintrag über die Kürzung. Die Hash-Kette bleibt prüfbar: Neue Einträge binden Name und Einzelheiten nur über einen Hash mit zufälligem Salt ein, vorhandene Hashes ändern sich nicht. Sicherungen enthalten die Angaben weiter, bis sie gelöscht werden. Migration `redactable_logs`.
- **Anmeldung mit Verzeichniskonto gilt höchstens 10 Stunden.** Bisher lief eine offene Sitzung weiter, auch wenn das Konto im Verzeichnis längst gesperrt war. Absenden und Speichern gehen eine Stunde länger, damit nichts verloren geht. Eigene Konten der Anwendung sind nicht betroffen.
- **Anmeldebremse gilt je Konto:** Verschiedene Schreibweisen eines Verzeichniskontos (`FIRMA\name`, `name@firma.de`) zählen jetzt auf dieselbe Sperre.
- Die Anmeldung braucht für unbekannte Namen dieselbe Zeit wie für vorhandene.
- **Passwort des Mailservers** liegt verschlüsselt in der Datenbank, wie das des Servicekontos (Migration `cancelled_date_and_smtp_password`). Nach einem Eingabefehler landen Zugangsdaten nicht mehr in der Sitzungsdatei.
- Ein eingerichteter zweiter Faktor lässt sich nicht mehr über eine zweite, vorher geöffnete Sitzung ersetzen.
- Das bisherige Passwort auf **Mein Konto** ist gebremst: nach 5 Fehlversuchen 5 Minuten Pause.
- Unter `/uploads/` führt der Webserver auch dann nichts aus, wenn an die Adresse ein weiterer Pfad angehängt ist.

### Dokumentation

- **Installation, Update, Rückweg und Umstieg neu beschrieben** (`installation/`, deutsch und englisch), für Docker, Synology und QNAP. Berichtigt: Ein Neubau holte entgegen der Anleitung nicht immer aktuelle PHP-Pakete.
- README berichtigt: Die Abteilungen bekommen ihre Aufgaben **gleichzeitig**, nicht der Reihe nach. `DEMO_MODE` ist ab Werk `false`. Vorgesetzte sehen die Vorgänge, in denen sie eingetragen sind, und eigene Konten bekommen ihre Rollen im Menü **Benutzer**.
- Anleitungen: Der Schalter `LDAP_LOGGING` hatte keine Wirkung und ist aus den Texten entfernt. Bei Problemen mit dem Verzeichnis helfen „Verbindung testen“ und **Hilfe → Letzte Fehler**. Der Befehl für das Laravel-Protokoll nannte eine Datei, die es nicht gibt.
- README: neuer Anfang mit Bild und einem Befehl zum Ausprobieren, dazu, wofür CrewGate nicht gedacht ist. Fremde Bestandteile stehen in `THIRD-PARTY-NOTICES.md`.
- `SECURITY.md`: unterstützte Version, wöchentlicher Neubau, Prüfung des Images. **Rat: Protokolle aus der Zeit vor 26112001 einmal löschen**, sie können Teile von Verzeichnis-Passwörtern enthalten: `docker exec crewgate sh -c 'rm -f storage/logs/laravel*.log'`.
- `CONTRIBUTING.md`: Fehler, Ideen und Fragen jederzeit als Issue (neue Vorlage für Fragen), Code von eingeladenen Mitwirkenden, dazu die Prüfungen auf GitHub.
- Administratorhandbuch und Sicherheitsarchitektur: was beim Löschen bleibt und was verschwindet, Sicherungen, Zeitzone, Prüfung der Hash-Kette samt Rechenweg, STARTTLS. Berichtigt: Der Demo-Modus ist im Auslieferungszustand aus.
- Architektur: Verzeichnis ohne LdapRecord, Aufbau des Berichts, Löschen und Kürzen.

## [26112001] — 2026-11-20

### Neu

- **Rollen mit englischem Namen:** Unter **Rollen** hat jede Rolle das Feld „Name (EN, optional)“, wie Felder, Produkte und Prozesse. Die englische Oberfläche zeigt ihn überall, wo Abteilungen genannt sind (Workflow, Übersicht, Vorgang, Quittierungen, Felder, Produkte, Prozesse, Benutzer); ohne englischen Namen erscheint der deutsche. In den zweisprachigen E-Mails steht im englischen Teil der englische Name, Betreff und Datenliste nennen beide; der Audit-Bericht nennt beide („Einkauf / Purchasing“). Die API liefert zusätzlich `role_en`. Die feste Rolle „HR (Anlage des Vorgangs)“ heißt englisch „HR (case creation)“, die Demo-Rollen „IT“, „Purchasing“ und „Facility management“. Migration `role_english_names` (Spalte `roles.name_en`).
- **Startpasswort muss geändert werden:** Der erste Admin mit Zufallspasswort, Konten mit einem Passwort vom Admin (beim Anlegen oder unter **Bearbeiten → Neues Passwort**), Konten nach **Passwort zurücksetzen** und nach dem Notzugang müssen bei der nächsten Anmeldung ein eigenes Passwort vergeben. Bis dahin öffnen sich nur **Mein Konto** und **Abmelden**, auch keine Hilfe. Die Benutzerliste zeigt solche Konten mit „Startpasswort“. Nicht für Verzeichniskonten und nicht im Demo-Modus. Migration `must_change_password` (Spalte `users.must_change_password`, bestehende Konten sind nicht betroffen).
- **Notzugang ohne Zwei-Faktor:** `php artisan crewgate:admin-password [name] --disable-2fa` setzt zusätzlich die Zwei-Faktor-Anmeldung dieses Admins zurück (Handy verloren). Wie bisher legt der Befehl ein fehlendes eigenes Admin-Konto an; das neue Passwort ist ein Startpasswort, und der Befehl steht im Protokoll.

### Sicherheit

- **Sicherungsdateien nicht für alle lesbar:** Die ZIP-Dateien in `backups` entstehen mit den Rechten `0640` (wie LinkHub). Zum Prüfen oder Kopieren auf dem Host `sudo` verwenden.
- **Neues Passwort beendet die anderen Sitzungen:** Nach dem eigenen Passwortwechsel enden alle anderen Anmeldungen dieses Kontos, die laufende bleibt. Setzt ein Admin das Passwort zurück oder vergibt ein neues (auch per Notzugang), enden alle Anmeldungen der Person. Dazu trägt jede Sitzung einen Fingerabdruck des Passwort-Hashes, den jede Anfrage prüft. Wer zwischen Passwort und Code der Zwei-Faktor-Anmeldung steht, muss sich danach ebenfalls neu anmelden. **Nach dem Update einmal neu anmelden.**
- **Sicherungen mit Schlüssel:** Die nächtliche Sicherung und „Jetzt sichern“ enthalten jetzt `.app_key` (aus `/data`, neben der Datenbank). Damit sind das Servicekonto-Passwort und die Zwei-Faktor-Geheimnisse nach einer Wiederherstellung auf neuer Hardware lesbar. Die Sicherungen bleiben auf dem Server, einen Download im Browser gibt es nicht. Den Ordner `backups` nur Administratoren zugänglich machen.
- **Gruppen eindeutig:** Admin-, HR-, „Vorgänge anlegen“- und Auditoren-Gruppe, die Verzeichnisgruppen mit Pflicht und die Gruppe je Rolle werden beim Speichern zum vollständigen DN aufgelöst, sobald das Verzeichnis eingeschaltet ist. Gibt es einen Gruppennamen in mehreren OUs, kommt eine Fehlermeldung am Feld, und der alte Wert bleibt. Bisher zählte jede gleichnamige Gruppe, auch eine fremde in einer anderen OU.
- **API v2 prüft wie das Formular:** `POST /api/v2/cases` nimmt nur aktive Prozesse an und prüft die Anlage-Felder (Pflicht, Format, Auswahl-Optionen). Sonst kommt 422 mit Fehlern je Feld (`fields.<id>`), auch ohne `Accept: application/json`. Bisher legte die API Vorgänge ohne Pflichtangaben und mit beliebigen Werten an.
- **Freitext mit Format:** höchstens 2000 Zeichen. Der reguläre Ausdruck eines Feldes läuft mit kleiner Rückschritt-Grenze; ein Ausdruck, der zu aufwendig wird (z. B. `^(a+)+$` bei langer Eingabe), ergibt eine Meldung am Feld statt langer Rechenzeit.
- Das eigene Passwort lässt sich unter **Benutzer** nicht mehr „zurücksetzen“ (die Sitzung endete sofort, das Startpasswort stand nirgends). Dafür gibt es **Mein Konto**.

### Entfernt

- **Fuchs-Helfer Rua** samt Einstellung (Einstellungen → 10 · Fuchs-Helfer) und Konto-Schalter (Mein Konto → Fuchs-Helfer). Die Oberfläche siezt jetzt ohne Ausnahme. Die neue Migration `remove_fox_helper` löscht beim ersten Start die Spalte `users.fox` und die Einstellung `fox_enabled`; alte Fuchs-Einträge im Browser (`cg-fox-*`, `cg-fuchs-*`) räumt die Seite einmal weg. Die Adresse `/account/fox` gibt es nicht mehr.

### Sicherheit

- **Passwort des Servicekontos geht nicht mehr an fremde Server:** Ändert man unter Einstellungen → Anmeldung Server, Port, Verschlüsselung oder Servicekonto, ohne das Passwort neu einzugeben, gilt das alte nicht mehr. Bisher schickte „Verbindung testen“ es an den neuen, womöglich fremden Server (auch das Passwort aus `docker-compose.yml`). Nach einem Serverwechsel das Passwort also neu eintragen.
- **Keine Passwörter mehr im Fehlerprotokoll:** War das Verzeichnis nicht erreichbar, stand der Anfang des eingegebenen Passworts im Stacktrace von `laravel.log`. Passwort-Parameter sind jetzt als sensibel markiert, und `docker/php.ini` setzt `zend.exception_ignore_args = On`, `expose_php = Off` und `display_errors = Off`.
- **Verzeichnis mit Zeitlimit je Abfrage:** Ein Server, der die Verbindung annimmt und nicht antwortet, blockiert die Anmeldung nicht mehr unbegrenzt.
- **Bestätigung im Konto gebremst:** Passwort bzw. App-Code zum Ausschalten der Zwei-Faktor-Anmeldung und für neue Wiederherstellungscodes: nach 5 Fehlversuchen 5 Minuten Pause; ein App-Code gilt nur einmal.
- **Demo-Modus aus:** `docker-compose.yml` wird mit `DEMO_MODE: "false"` ausgeliefert; den Demo-Modus schaltet man zum Ausprobieren selbst ein.
- **Mailserver-Passwort:** Ändern sich Server, Port, Verschlüsselung oder Benutzer des Mailservers ohne neues Passwort, gilt das alte nicht mehr (sonst ging es mit der Testmail an den neuen Server).
- **Demo-Konten nach dem Demo-Modus:** Wer erst mit `DEMO_MODE=true` startet und dann auf Normalbetrieb umstellt, behielt Konten wie `max.admin` (Admin und HR) mit dem Passwort „demo“. Jetzt bekommt beim Start im Normalbetrieb jedes Demo-Konto, das noch „demo“ als Passwort hat, ein neues Startpasswort (einmal im Container-Protokoll); Demo-Konten ohne Admin-Recht werden zusätzlich gesperrt.
- **Vorgesetzter ist, wer als Vorgesetzter eingetragen ist** (Benutzername), nicht mehr jeder aus derselben Abteilung. Kollegen derselben Abteilung sahen bisher alle Angaben, auch zu Austritten, und konnten die Vorbereitung pflegen; jetzt sehen sie nur die Kopfdaten (Name, Prozess, Datum, Stand).
- Eine strengere Zwei-Faktor-Stufe gilt ab der nächsten Seite, nicht erst bei der nächsten Anmeldung. Wer dann noch keinen zweiten Faktor hat, kommt nur noch auf **Mein Konto**.
- Zwei-Faktor lässt sich bei der Stufe „aus“ auch über die Bestätigungsadresse nicht einrichten.
- „Protokoll leeren“ (Hilfe → Letzte Fehler) ist zusätzlich über die Admin-Middleware geschützt.
- Vorgänge öffnen nur noch Berechtigte: HR, Administratoren, Auditoren, Abteilungen im Workflow, der eingetragene Vorgesetzte und jeder für selbst angelegte Vorgänge; Kollegen derselben Abteilung sehen die Kopfdaten. Bisher zeigte jede erratene Vorgangsnummer jedem angemeldeten Konto Name, Notizen und Stand des Vorgangs.
- Gesperrte und gelöschte Konten werden sofort abgemeldet, nicht erst beim Ablauf der Sitzung. Rechte eigener Konten (Menü **Benutzer**) gelten ab der nächsten Seite.
- Hochgeladene Bilder (Logo, Produktbilder) bekommen ihre Endung aus dem Inhalt, nicht aus dem Dateinamen. Bisher ließ sich ein Bild als `.html` ablegen und als Seite aufrufen. Unter `/uploads/` liefert der Webserver nur noch Bilddateien aus, mit eigener Content-Security-Policy (`sandbox`) und `nosniff`.
- Namen von Produkten und Kategorien in Löschen-Dialogen werden sicher maskiert; ein Name mit Apostroph konnte dort Skript ausführen.
- Felder lassen sich nicht mehr in die Rolle einer anderen Abteilung verschieben.
- CSV-Export des Protokolls mit Formelschutz: Zellen, die mit `=`, `+`, `-`, `@`, Tabulator oder Apostroph beginnen, bekommen ein Apostroph davor. Für die Hash-Prüfung dieses Apostroph entfernen.
- Die Vorgesetzten-Suche zeigt bei Verzeichnisfehlern keine technischen Einzelheiten mehr; sie stehen im Protokoll.
- Die Sprachwahl leitet nur noch auf Seiten der eigenen Anwendung zurück, nie auf eine fremde Adresse aus dem `Referer`.

### Behoben

- Der monatliche Audit-Bericht brach bei großem Protokoll mit „Speicher erschöpft“ ab (PHP-Grenze 128 MB). `docker/php.ini` setzt jetzt 256 MB.
- Der Schalter **Erinnerung an die Abteilungen** fehlte in den Einstellungen (Bereich 2); jedes Speichern schaltete die Erinnerungen an die Abteilungen aus. Er ist wieder da.
- SVG-Logos wurden abgelehnt („muss ein Bild sein“), obwohl die Einstellungen sie anbieten. Einfache SVG-Logos gehen wieder; SVGs mit Skripten, Ereignissen oder Verweisen nach außen werden mit einer Meldung abgelehnt.
- Ein abgebrochener Vorgang lässt sich nicht ein zweites Mal abbrechen (bisher zweiter Protokolleintrag und zweite Mail an den Vorgesetzten).
- Du-Anrede in der Übersicht ersetzt: „Ihre Daten“, „Vorgänge in Ihrer Abteilung“, „Vorgänge (Beteiligung Ihrer Abteilung)“.
- „Der/die Vorgesetzte“ in zwei Meldungen durch „Der Vorgesetzte“ ersetzt (Standard: generisches Maskulinum).
- Englische Oberfläche: Texte auf den Seiten Produkte, Felder, Protokoll, Mail-Log, Neuer Vorgang und Import-Assistent sowie in den Bestätigungsdialogen waren nur deutsch. Die Gründe auf Fehlerseiten (z. B. „Nur HR darf Vorgänge löschen.“) erscheinen jetzt auch auf Englisch.
- Protokoll: Typen erscheinen übersetzt („Vorgänge“, „Löschungen“ …) statt als gespeicherter Schlüssel; der Filter bietet alle Typen an, auch Benutzer, Anmeldungen und Exporte.
- Die Kennzahlen der Übersicht zählen für Auditoren alle Vorgänge (bisher 0).

### Geändert

- Die Vorbereitung pflegt nur noch der eingetragene Vorgesetzte (neben HR und dem Ersteller), nicht mehr jedes Konto derselben Abteilung. Stimmt der eingetragene Benutzername nicht, pflegt HR die Angaben oder legt den Vorgang mit dem richtigen Vorgesetzten neu an.
- Vorgesetzten-Suche ohne „AD“ im Namen: Feld „Vorgesetzter (Benutzername oder Name)“, Knopf „Suchen“. Gesucht wird wie bisher im Verzeichnis und in den eigenen Konten.
- Übersicht ohne Aufgaben zeigt einen Satz statt einer leeren Seite.
- Übersicht und Benutzer: Der Name öffnet den Vorgang bzw. das Konto (am Telefon lagen „Öffnen“ und „Bearbeiten“ außerhalb des Bildes). Am Telefon bricht die Kopfzeile um, statt „Abmelden“ abzuschneiden.
- Barrierefreiheit: sichtbarer Fokusrahmen, dunklere Hinweisschrift (Kontrast nach WCAG AA), Beschriftungen für alle Eingabefelder in Tabellen, Stand der Workflow-Schritte auch für Bildschirmleser, keine Animationen bei „Bewegung reduzieren“, Bedienflächen auf Touch-Geräten mindestens 44 px hoch.
- **Tabellen am Telefon als Karten:** Unter 640 px Breite stehen die Zeilen von Übersicht, Vorgang, Benutzer, Rollen, Felder, Produkte, Prozesse, Protokoll und Mail-Log als Karten untereinander, jeder Wert mit seiner Spaltenbezeichnung. Seitliches Scrollen entfällt; die Tabellen der Hilfe stehen ebenfalls untereinander.
- **Beschriftungen fest verknüpft:** Jedes Eingabefeld hat in der Vorlage eine eigene Beschriftung (`for`/`id`, `aria-label` bzw. Gruppenname bei Mehrfachauswahl). Das Skript, das Beschriftungen nachträglich mit Feldern verband, entfällt.
- Einstellungen: Scheitert eine Gruppe an einem mehrdeutigen Namen, sind die übrigen Einstellungen gespeichert; das Formular zeigt die Eingabe mit der Meldung.

### Dokumentation

- Betrieb (de/en): Sicherung enthält `.app_key`, Wiederherstellung spielt ihn mit zurück; Notzugang mit `--disable-2fa`. Administratorhandbuch: eigene Konten und Startpasswort, Sitzungen nach Passwortwechsel, englische Rollennamen, Gruppen als DN. API-Dokumentation: Prüfung der Anlage-Felder, 422-Antwort, `role_en`.
- `SECURITY.md` beschreibt die bekannte Folge des Standardwerts von `TRUSTED_PROXIES`: Geräte im internen Netz können ihre Adresse vortäuschen und die Anmeldebremse je Adresse umgehen; wer das vermeiden will, trägt nur die IP des Reverse Proxys ein.
- `SECURITY.md` sagte, die Anmeldung habe keine eigene Bremse. Sie hat eine (10 Versuche je Minute und Adresse, je Benutzername 10 Fehlversuche → 30 Minuten); korrigiert.
- Administratorhandbuch: Kapitelnummern bereinigt (zwei Kapitel 7, 9 und 10), Einstellungen in der Reihenfolge der Oberfläche (1–10, neu: 4.9 API), Wirkung von Sperren und Rechten, Formelschutz im CSV-Export.
- Sicherheitsarchitektur und `SECURITY.md`: Zugriff auf Vorgänge, Kontoprüfung je Anfrage, Uploads, CSV-Export; `SECURITY.md` beschrieb noch „Anmeldung nur über Active Directory“.
- Benutzerhandbuch: Überschriften wie in der Oberfläche, neue Frage zu Fehler 403.

## [26101802] — 2026-10-18

### Dokumentation

- Beiträge: Fehler, Ideen und Fragen als Issue melden; Pull Requests sind derzeit nur für eingeladene Mitwirkende möglich (`CONTRIBUTING.md`).

## [26101801] — 2026-10-18

### Neu

- Rua lässt sich verschieben: mit Maus oder Finger an jede Stelle ziehen, der Browser merkt sich die Lage (auch über Seitenwechsel und Größenänderungen). Ein kurzer Tipp befragt ihn weiter; die Sprechblase klappt zur freien Seite.
- Rua lobt passend zum Anlass: nach Löschen, Passwort, Zwei-Faktor, Token, Sicherung, Abbrechen oder Abmelden nur schlicht „Erledigt.“, sonst wie bisher mit Bild. Erkannt wird der Anlass von einer neuen Middleware (`FoxOccasion`) an Methode und Route der abgeschickten Aktion.
- Rua hilft bei Fehlern und beim Warten: Kommt eine Seite mit einer Fehlermeldung zurück, sagt er „Gegenwind. Versuch es nochmal, ich bleib an Deck.“ oder „Da fehlt noch etwas. Schau dir das markierte Feld an.“ (auf Anmelde-, Konto-, Passwort- und Zwei-Faktor-Seiten ohne Bild); dauert das Absenden eines Formulars länger als 0,7 s, sagt er „Die Ruder sind im Wasser …“. Formulare mit `data-no-fox` lässt er in Ruhe.

### Geändert

- Repository nach den Gepflogenheiten offener Projekte: Verhaltenskodex (`CODE_OF_CONDUCT.md`), Vorlagen für Fehlermeldungen, Vorschläge und Pull Requests; Sicherheitslücken lassen sich direkt vertraulich melden. Die Werkzeuge der Betreuer (Release, Tests, Prüfungen) liegen nicht mehr im öffentlichen Repo.
- Architektur, Sicherheit, Admin-Handbuch (Installation „Docker mit Compose“ / „Container-Oberfläche“) plattformneutral: Docker mit Compose als Grundlage, Container-Oberflächen (z. B. auf NAS-Systemen) nur noch als Beispiel; Versionsangaben auf PHP 8.4 / Laravel 13 korrigiert, veralteter Vermerk „Version 1.0“ entfernt.
- **Englische Namen im Code (Standard 10):** Klassen, Methoden, Variablen, Routen, Ansichten, CSS-/JS-Namen, Datenbankspalten, gespeicherte Werte, Einstellungsschlüssel, Befehle und Dateien heißen jetzt englisch; die Oberfläche bleibt unverändert deutsch und englisch. Die vollständige Liste alt → neu steht in `docs/RENAMING.md`.
  - **Automatische Umstellung:** Die neue Migration `rename_to_english` stellt beim ersten Start die Datenbank um (Spalte `users.fuchs` → `users.fox`, Einstellungsschlüssel wie `ldap_aktiv` → `ldap_enabled`, Zwei-Faktor-Stufen `pflicht`/`aus` → `required`/`off`, Prozessarten `wechsel`/`austritt`/`stammdaten` → `job_change`/`exit`/`master_data_change`, Feldstufen `anlage`/`vorbereitung` → `intake`/`preparation`, Checkbox-Werte `ja`/`nein` → `yes`/`no`, Mail-Status, Platzhalter in eigenen Mail-Vorlagen wie `{vorgesetzter}` → `{supervisor}`). Sie ist idempotent: auch eine alte Sicherung wird beim nächsten Start nachgezogen. `app:upgrade` legt vorher wie immer eine Sicherung an. Das Protokoll mit seiner Hash-Kette bleibt unverändert.
  - **Neue Adressen, alte leiten um:** z. B. `/hilfe` → `/help`, `/konto` → `/account`, `/admin/einstellungen` → `/admin/settings`, `/protokoll` → `/audit-log`, `/verwaltung/felder` → `/manage/fields`, `/impressum` → `/imprint`, `/datenschutz` → `/privacy`, Handbücher `/hilfe/handbuch/benutzer` → `/help/manual/user`. Alle alten Seitenadressen leiten dauerhaft (301) um, die Abfrage bleibt erhalten — Lesezeichen und Links in Mails gelten weiter.
  - **API v2:** neue Adresse `/api/v2/cases`; die alte Adresse `/api/v2/vorgaenge` bleibt gleichwertig erhalten (auch `POST`). Prozess-Schlüssel sind englisch (`job_change`, `exit`, `master_data_change`), alte Schlüssel werden weiter angenommen; die Antwort enthält in dieser Version zusätzlich `process_legacy` mit dem alten Schlüssel.
  - **Einmal neu anmelden:** Die Daten der Sitzung haben neue Namen; nach dem Update meldet sich jeder einmal neu an.
  - **Befehle:** `crewgate:admin-passwort` heißt jetzt `crewgate:admin-password` (der alte Name gilt weiter). Sicherungsdateien heißen `crewgate_backup_…zip` statt `crewgate_sicherung_…zip`, der CSV-Export `audit-log-…csv`, der PDF-Bericht `audit-report-…pdf`.
  - Der Fuchs merkt sich „schlafen“ und seine Lage jetzt unter `cg-fox-sleep` und `cg-fox-position` (alte Werte im Browser werden übernommen).
- Anleitungen: Abschnitt zu einem Tunnel-Dienst entfernt; die Hilfe bei „Zu viele Weiterleitungen“ ist jetzt allgemein für vorgeschaltete Proxys formuliert.
- **Der Fuchs-Helfer heißt jetzt Rua**, der Wikinger-Fuchs aus einem norwegischen Fjorddorf (den Namen gaben ihm die Iren: „der Rote“). Alle seine Texte sind neu geschrieben und duzen jetzt (bisher „Sie“; die übrige Oberfläche bleibt beim „Sie“), deutsch und englisch. Neue Zeichnung mit Umhang, Fibel, Runen-Amulett und schiefem Ohr.

### Behoben

- Rua hat keinen grauen Kasten mehr hinter sich: allgemeine Knopf-Regeln (z. B. im Dunkelmodus) gaben der Figur eine Fläche; jetzt hat sie ausdrücklich keine.
- **Fuchs reagiert wieder auf Klicks und Fingertipps:** `.fuchs-figur { all: unset }` setzte auch `pointer-events` zurück, die Figur erbte `none` vom Rahmen – echte Klicks gingen durch den Fuchs hindurch (Skript-Klicks per `.click()` zeigten den Fehler nicht). `pointer-events: auto` steht jetzt direkt dahinter.

## [26101702] — 2026-10-17

### Neu
- **Zwei-Faktor-Anmeldung (TOTP)** mit Authenticator-App — je Gruppe als Pflicht, wählbar oder aus (Einstellungen → 3 · Anmeldung): Administratoren, HR, Auditoren, Vorgänge anlegen, Abteilungen, alle übrigen; zusätzlich Verzeichnisgruppen mit Pflicht und Ausnahmen je Benutzer (Benutzer → Bearbeiten). Einrichtung mit QR-Code und Wiederherstellungscodes unter **Mein Konto**; Administratoren setzen den zweiten Faktor bei verlorenem Handy zurück.
- Neue Seite **Mein Konto** (Name oben rechts): Passwort ändern (eigene Konten), Zwei-Faktor, Fuchs-Helfer.
- **Hilfe** nach dem gemeinsamen Standard (`/hilfe`, alte Adresse `/support` leitet um): Kurzanleitung je Rolle, System mit Anmeldeart und eigenem Konto, Lizenz, Handbücher als formatierte Seiten, Änderungshistorie, letzte Fehler mit „Protokoll leeren“, Support.
- **Anmeldung mit und ohne Active Directory** (Standard 09): CrewGate läuft jetzt vollständig mit eigenen Konten. Neuer Menüpunkt **Benutzer** für Administratoren: eigene Konten anlegen, Rechte (HR, Vorgänge anlegen, Admin, Auditor) und Abteilungen vergeben, Passwort zurücksetzen (Startpasswort wird einmal angezeigt), Konten sperren. Verzeichniskonten erscheinen in derselben Liste mit Herkunft „Verzeichnis“.
- **Einstellungen → 3 · Anmeldung**: Verzeichnis (Active Directory, Samba AD, OpenLDAP, Univention) in der Oberfläche einrichten — Server, Port, LDAPS/STARTTLS, Zertifikatsprüfung, Suchbasis, Servicekonto (Passwort verschlüsselt gespeichert), Benutzerattribut und -filter, Vorlage ohne Servicekonto — mit Knopf **„Verbindung testen“**. Gruppen dürfen als DN oder nur als Gruppenname eingetragen werden; verschachtelte AD-Gruppen werden aufgelöst.
- Erster Administrator als eigenes Konto beim ersten Start (`ADMIN_USERNAME`, `ADMIN_PASSWORD`; leer = zufälliges Startpasswort im Container-Protokoll). Notzugang: `php artisan crewgate:admin-passwort`.
- **Fuchs-Helfer** wie in BilDaBooky: begrüßt, gibt Tipps passend zu Rolle und Seite, wirbt auf der Anmeldeseite für freie Software. Zentral abschaltbar (Einstellungen → 10), je Person unter **Hilfe**.
- Einheitliche Symbole: Emojis der Oberfläche werden als Twemoji-Grafiken gezeichnet und sehen auf jedem Gerät gleich aus (`werkzeuge/symbole.py` sammelt die benötigten Grafiken ein).
- Handbücher unter **Hilfe** werden als formatierte Seiten angezeigt (Markdown) statt als Rohtext; Hilfe-Seite mit Kurzanleitung, PHP/Laravel-Version, Anmeldeart und Links auf Quellcode und Projektseite.
- Nächtliche Sicherung um 02:30 Uhr: ZIP mit Datenbank und Uploads samt SHA-256-Prüfsumme im Ordner `./backups`, Aufbewahrung `BACKUP_KEEP_DAYS` (Standard 14, mindestens 4 Tage). „Jetzt sichern“ unter **Einstellungen** legt zusätzlich eine Sicherung in `./backups/manual` ab, die nie automatisch gelöscht wird.
- Impressum und Datenschutz: unter **Einstellungen → 10** einzeln einschaltbar, als eigener Text oder Link; ohne Anmeldung erreichbar (`/impressum`, `/datenschutz`), verlinkt auf der Anmeldeseite und im Footer. Mit Vorlage für die Datenschutzhinweise.
- Eigene Fehlerseiten (403, 404, 419, 429, 500, 503) im Erscheinungsbild der Anwendung.
- Footer nach dem gemeinsamen Standard: Produkt, Edition, Version, „freie Software (AGPL-3.0)“, Hilfe, Impressum, Datenschutz und die Zeile „Steffen Mai · www.mai-digital.de“.

### Geändert
- Die Demo-Konten (anna.hr, max.admin, … / Passwort `demo`) sind jetzt eigene Konten in der Datenbank; das fest verdrahtete Demo-Verzeichnis entfällt.
- LdapRecord wird nicht mehr benötigt; die Anbindung läuft über die PHP-Erweiterung `ldap` (`App\Support\Verzeichnis`). Bestehende Installationen mit `LDAP_*`-Variablen in der Compose-Datei laufen unverändert weiter; die Werte lassen sich danach in den Einstellungen pflegen.
- `.env.example` und `docker-compose.yml`: LDAP-Werte sind nur noch auskommentierte Beispiele; neu `ADMIN_USERNAME`/`ADMIN_PASSWORD`.
- Einstellungen vollständig übersetzt (Englisch); Kopfzeile markiert den aktiven Menüpunkt, Marke verlinkt auf die Übersicht; Knöpfe und Menüpunkte mindestens 44 px hoch (Standard 03).
- Nummerierung der Einstellungen: 3 Anmeldung, 4 Berechtigungen, 10 Fuchs-Helfer, 11 Impressum und Datenschutz.
- **Vor dem Update im Projektordner den Ordner `backups` anlegen** (`mkdir -p backups`, Synology: File Station). Er ist neu als Bind-Mount eingebunden; ohne ihn startet das Projekt nicht.
- `APP_KEY` wird beim ersten Start erzeugt und in `/data/.app_key` abgelegt. Ein in der Compose-Datei gesetzter Schlüssel gilt weiter. Ohne gesetzten Schlüssel müssen sich alle Benutzer nach diesem Update einmal neu anmelden.
- `TRUSTED_PROXIES` steht standardmäßig auf den internen Netzen statt `*`. Läuft der Reverse Proxy außerhalb dieser Netze, seine Adresse eintragen.
- PHP 8.4 und Laravel 13 (LdapRecord 3.4, Dompdf 3.1).
- „Support & Lizenz“ heißt jetzt **Hilfe**.
- Oberfläche durchgehend mit „Sie“.
- Der Scheduler läuft als `www-data`; App und Scheduler nutzen denselben Schlüssel.

### Behoben
- „Neues Token generieren“ unter Einstellungen → API führte zu einem Fehler (fehlende Aktion); erzeugt jetzt ein 48-stelliges Token.
- Docker-Bau: Leserechte der Dateien werden im Abbild gesetzt — auch wenn der Bauhost die Dateien mit Modus 600 ablegt (sonst „Forbidden“ wegen unlesbarer `.htaccess`).

### Sicherheit
- Sicherheits-Header für jede Antwort: Content-Security-Policy, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, hinter HTTPS HSTS und sichere Cookies.
- Bremse gegen Passwort-Raten: 10 Versuche je Minute und Adresse; nach 10 Fehlversuchen ist ein Benutzername 30 Minuten gesperrt.

### Dokumentation
- Anleitungen neu geschrieben und nach `installation/` verschoben: `docker.md`, `synology.md`, `reverse-proxy.md`, `betrieb.md`, englisch unter `installation/en/`.

## [26101701] — 2026-10-17

### Geändert
- CrewGate ist Open Source: Lizenz AGPL-3.0-or-later (`LICENSE`), dazu `CONTRIBUTING.md`, `SECURITY.md` und eine englische README (`README.en.md`).
- Neues Versionsschema JJMMTTNN statt „1.0 + Build“. Das Update von 1.0 läuft automatisch (der Versionsabgleich erkennt die neue Nummer als neuer).
- Docker-Abbild heißt jetzt `crewgate:latest` bzw. `crewgate:<version>`, die Container `crewgate` und `crewgate-scheduler` (vorher `hr-onboarding`). Die Daten in den Volumes bleiben erhalten, solange der Projektname im Container Manager gleich bleibt. Befehle lauten jetzt `docker exec crewgate …`.
- Abbild trägt Version und Lizenz als Kennzeichnung; GitHub baut es bei jedem Versions-Tag für amd64 und arm64 (`.github/workflows/docker.yml`).

### Dokumentation
- README neu gegliedert (Funktionen, Rollen, Schnellstart, Einstellungen, Betrieb, Versionen, Entwicklung).
- Anleitungen nach `docs/` verschoben (`ANLEITUNG-SYNOLOGY.md`, `ANLEITUNG-REVERSE-PROXY.md`), neu: `ANLEITUNG-DOCKER.md` und `ANLEITUNG-BETRIEB.md`, englische Fassungen unter `docs/en/`.
- Installation per `git clone` / ZIP von GitHub statt der früheren Pakete und `install.sh`.

### Werkzeuge
- `werkzeuge/version.py` und `werkzeuge/release.sh` für Versionen und Veröffentlichung, `werkzeuge/sprachen.py` prüft die Übersetzungen.

## 1.0 – Build 2607172243 (17.07.2026)
- Fehler 500 auf der Vorgangsseite behoben („Call to a member function
  isPast() on string"): die Fristen-Spalten waren nicht als Datum gecastet –
  betroffen waren alle Vorgänge mit gesetzter Frist (auch Erinnerungs-Job)
- Support & Lizenz: neues Panel „Dokumentation" zeigt die Handbücher direkt
  in der Anwendung (Benutzerhandbuch und Überblick für alle; Admin-Handbuch,
  API, Architektur und Sicherheit nur für Administratoren)
- Übersetzungen geprüft und vervollständigt (396 Einträge, 0 fehlend)
- Paketierung: es wird nur noch das Synology-Paket ausgeliefert

## 1.0 – Build 2607171753 (17.07.2026)
- Synology-Port von 7170 auf **7101** geändert (Compose-Portmapping, APP_URL
  und alle Anleitungen). Beim Update Projekt neu erstellen; Reverse-Proxy-
  Weiterleitung und Firewall-Regeln auf den neuen Port anpassen

## 1.0 – Build 2607171748 (17.07.2026)
- Support & Lizenz: neues Panel „Letzte Fehler" (nur Administratoren) zeigt
  die letzten Fehlereinträge aus dem Anwendungslog direkt im Browser –
  500er lassen sich damit ohne Terminal diagnostizieren

## 1.0 – Build 2607171320 (17.07.2026)
- Scheduler-Absturzschleife behoben („bootstrap/cache directory must be
  present and writable"): bootstrap/cache gehört jetzt schon im Image
  www-data, und der Scheduler-Zweig des Entrypoints stellt Ordner und
  Rechte als root sicher, bevor er die Privilegien auf www-data absenkt
  (bootstrap/cache ist kein Volume – das chown des App-Containers half dem
  Scheduler-Container daher nicht)

## 1.0 – Build 2607171117 (17.07.2026)
- Stabilität: Scheduler-Container wird jetzt am Kommando erkannt und führt
  nie mehr Setup/Migration aus – auch wenn SKIP_SETUP in der Compose fehlt
  (behebt Absturz-Schleifen durch SQLite-Sperrkonflikte); runuser mit
  Fallback (setpriv), Notfall-Reset FRESH_DB=1 wie bei FairShare
- Dokumentation strukturell an FairShare angeglichen: Ordner docs/ mit
  DOKUMENTATION.md (Module, Abläufe, Update-Verfahren), BENUTZERHANDBUCH.md,
  ADMIN-HANDBUCH.md, API.md (ausgegliedert), ARCHITEKTUR.md, SICHERHEIT.md;
  README verweist auf die neue Struktur

## 1.0 – Build 2607170027 (17.07.2026)
- Workflow-Grafik zeigt jetzt die vollständige Kette: Anlage (HR) →
  Vorgesetzter (Vorbereitung) → Abteilungen → Abschluss (HR). Der aktuell
  anstehende Schritt ist blau hervorgehoben, erledigte Schritte tragen den
  Haken, Tooltips nennen Details (Anlagedatum, Vorgesetzter, Quittierungen);
  bei abgebrochenen Vorgängen werden offene Schritte ausgegraut

## 1.0 – Build 2607170019 (17.07.2026)
- CSV-Import als geführter Assistent: Schritt 1 aktuelle Vorlage samt
  Spalten-Anleitung, Schritt 2 Upload mit Prüfung (ohne Anlage), Schritt 3
  jede Zeile als korrigierbare Karte mit allen Feldern, Vorgesetzten-Auswahl
  per AD-Suche und Einzel-Anlage je Zeile bis alles abgearbeitet ist;
  Fortschrittsanzeige, Zeilen verwerfen, Import abbrechen
- Vorlage enthält jetzt Beispiel-Zeilen mit den tatsächlich vorhandenen
  Prozessarten

## 1.0 – Build 2607170009 (17.07.2026)
- Vorgangsseite: neues Panel „Aktionen (HR)" macht nach der Anlage klar
  sichtbar, dass HR die Angaben selbst pflegen, den Vorgang abbrechen oder
  löschen kann (mit erklärenden Hinweisen)
- Abbruch informiert den Vorgesetzten jetzt automatisch per zweisprachiger
  E-Mail; Vorlage (DE/EN) in den Einstellungen anpassbar
- Beide Erinnerungs-Mails (Vorgesetzter und Abteilungen) sind jetzt als
  Vorlagen (DE/EN) mit Platzhaltern anpassbar
- Bugfixes: doppelt registrierte Routen (Abbrechen/Löschen) bereinigt,
  fehlendes @endif auf der Vorgangsseite, drei fehlende Übersetzungen
- Texte und UI/UX geprüft (Bestätigungsdialoge präzisiert)

## 1.0 – Build 2607161927 (16.07.2026)
- API v2 mit Token-Authentifizierung (Einstellungen → API: Token generieren
  oder manuell ändern, leer = deaktiviert): Vorgänge anlegen, Statusliste
  mit Filtern, Einzelstatus inkl. Quittierungen und aller gepflegten Werte
- CSV-Massenimport für HR auf „Neuen Vorgang anlegen": Vorlage zum Download,
  je Zeile ein Vorgang (Vorgesetzte werden benachrichtigt und ergänzen wie
  gewohnt), übersprungene Zeilen werden einzeln gemeldet
- UI/UX-Feinschliff (Import-Bereich, Fehlerliste auf der Übersicht,
  API-Panel) und englische Übersetzung durchgesehen (einheitlich, vollständig)
- Dokumentation erweitert: API-Kapitel und CSV-Import in den Handbüchern,
  Architektur- und Sicherheitsdokument ergänzt

## 1.0 – Build 2607161826 (16.07.2026)
- Dokumentation ergänzt: ARCHITEKTUR.md (Systemarchitektur mit Diagramm,
  Datenmodell, Statusmaschine, Update-System) und SICHERHEIT.md
  (Sicherheitsarchitektur: Authentifizierung, Berechtigungen, Sichtbarkeit,
  Protokollierung, Datenschutz, Härtungsempfehlungen) – beide werden wie
  der Changelog mit jedem Build aktuell gehalten

## 1.0 – Build 2607161418 (16.07.2026)
- Fehler 500 „Permission denied" (storage/framework/sessions) behoben:
  Dateirechte werden beim App-Start als letzter Schritt erzwungen und der
  Scheduler-Container läuft jetzt als www-data statt root – es entstehen
  keine root-eigenen Dateien mehr im geteilten Storage-Volume

## 1.0 – Build 2607161348 (16.07.2026)
- Apache-Startmeldung AH00558 unterdrückt (ServerName global gesetzt)

## 1.0 – Build 2607160731 (16.07.2026)
- Sicheres Update-System: beim Container-Start Versionsabgleich mit
  Downgrade-Schutz (alter Stand gegen neuere Datenbank startet nicht),
  automatisches Datenbank-Backup nach /data/backups (10 Stände),
  automatische Schema-Migration und versionsspezifische Konvertierungen
  alter Major-Stände; Version/Build/Update-Zeitpunkt werden vermerkt,
  protokolliert und unter Support & Lizenz angezeigt

## 1.0 – Build 2607160725 (16.07.2026)
- Changelog eingeführt: `CHANGELOG.md` im Paket, wird bei jedem Build
  fortgeschrieben; in der Anwendung einsehbar unter Support & Lizenz →
  Änderungshistorie (aufklappbar)

## 1.0 – Build 2607160701 (16.07.2026)
- Konfigurierbare Prozessarten: neuer Menüpunkt „Prozesse" (HR/Admin) zum
  Anlegen eigener Arten (z. B. Azubi-Übernahme) mit verkürztem Workflow –
  beteiligte Abteilungen je Prozess wählbar; nicht Beteiligte werden weder
  benachrichtigt noch quittieren sie, ihre Felder entfallen
- Fristen je Vorgang: Erledigungsdatum für den Vorgesetzten und späteres für die
  Abteilungen; automatische Erinnerung mit Zusammenfassung der offenen
  Aufgaben an den Vorgesetzten, Abteilungs-Erinnerung per Einstellung
  zuschaltbar (täglich 07:00, je einmalig); überfällige Fristen rot am Vorgang
- Demodaten: Prozess „Azubi-Übernahme" und Beispielvorgänge mit Fristen

## 1.0 – Build 2607130507 (13.07.2026)
- Test-Modus (TEST_MODE): TESTSYSTEM-Banner im Header, Kennzeichnung unter
  Support & Lizenz sowie auf allen Exporten (CSV/PDF)
- Version & Build auf Login-Seite und Support-Seite; Support-Seite vollständig
  ins Englische übersetzt
- Vierte Prozessart „Stammdatenänderung" (z. B. Namenswechsel) inkl. Felder,
  Demodaten und Datumsbezeichnung „Gültig ab"
- Bericht/Protokoll geprüft und korrigiert: alle fünf Status zweisprachig im
  PDF, Prozess-Spalte in PDF, CSV und Protokoll; Prozess in Log-Meldungen und
  Lösch-Details
- Produktname CrewGate (UI, Mails, Berichte, Doku, Logo/Favicon)

## 1.0 – Build 2607122100 (12.07.2026)
- Prozessarten Stellenwechsel und Austritt; Felder je Prozess an-/abwählbar
  oder exklusiv zuordenbar; Demodaten für alle Prozesse über den kompletten
  Lebenszyklus
- Drei HR-Feldarten: Anlage durch HR, Ausfüllen durch den Vorgesetzten in der
  Vorbereitung, „für alle Abteilungen sichtbar"
- Anpassbare E-Mail-Vorlagen mit Platzhaltern (DE/EN) in den Einstellungen;
  Standardtext mit Quittier-Aufforderung und Portal-Link
- Workflow-Grafik mit Kreisen (Übersicht zentriert groß, Vorgangsseite mit
  Quittier-Status); breitere Pflege-Felder; GD-Extension für PDF mit Bildern
- Benutzer- und Administratorhandbuch; Reverse-Proxy-Unterstützung
  (TrustProxies, forceScheme, Anleitung)

## 1.0 – Build 2607121700 (12.07.2026)
- Paralleles Quittieren: alle Abteilungen werden gleichzeitig benachrichtigt
  und quittieren einzeln; HR quittiert abschließend; ausstehende
  Quittierungen in allen Übersichten sichtbar
- HR kann Vorgänge abbrechen (Status „abgebrochen") und protokolliert löschen
- Kennzahlen-Karten; offene/abgeschlossene Vorgänge getrennt und nach Datum
  sortiert; Pflichtfeld-Meldung beim Absenden mit lesbaren Feldnamen
- Zweisprachigkeit (DE/EN) mit Sprachumschalter und Flaggen, automatische
  Browsersprache; Mails und Exporte zweisprachig; englische Bezeichnungen für
  Felder, Produkte und Kategorien
- iOS-Glass-Design und mobile Optimierung

## 1.0 – Build 2607112000 (11.07.2026)
- Vorbereitungsphase: Vorgesetzten-Mail nach Anlage (pauschaler Portal-Link),
  Datenpflege mit Zwischenspeichern und Absenden
- Mail-Log (Admin) mit vollständigem Nachrichtentext; Rollen-Mails als Text
  mit sortierten Daten inkl. freigegebener Rollen
- Support & Lizenz (Lizenzschema mit Kundennummer, Support-Ende, Anzahl);
  Einstellungen in nummerierte Kategorien gegliedert; Kategorien nur für
  Admins; Glas-Design
- Basis: Vorgänge mit AD-Anbindung, Rollen aus AD-Gruppen, konfigurierbare
  Felder und Produktkatalog, revisionssicheres Protokoll (SHA-256-Kette),
  CSV-/PDF-Export, monatlicher Audit-Bericht, Aufbewahrung & automatische
  Löschung, Demo-Modus
