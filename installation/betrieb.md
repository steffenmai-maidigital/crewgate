# CrewGate betreiben: Update, Sicherung, Wiederherstellung, Notfälle

*English version: [en/operations.md](en/operations.md)*

Gilt für Docker allgemein und für Synology/QNAP. Per SSH auf dem NAS jeweils
`sudo` voranstellen. Die Beispiele gehen davon aus, dass das Compose-Projekt
`crewgate` heißt und im Ordner `crewgate` liegt – dann heißen die Volumes
`crewgate_app-data` usw. (`docker volume ls` zeigt die tatsächlichen Namen).

## Was liegt wo?

| Ort | Inhalt |
|---|---|
| Volume `crewgate_app-data` (`/data`) | Datenbank `database.sqlite`, Schlüssel `.app_key`, Sicherungen vor jedem Update unter `backups/` |
| Volume `crewgate_app-storage` | Sitzungen, Zwischenspeicher, Protokolle |
| Volume `crewgate_app-uploads` | Firmenlogo und Produktbilder |
| Ordner `./backups` | nächtliche Sicherungen; `manual/` für Sicherungen, die von Hand angelegt wurden; jede enthält auch `.app_key` |
| `docker-compose.yml` | alle Einstellungen, auch Zugangsdaten für AD und SMTP |

Die Compose-Datei enthält Zugangsdaten. Sie gehört in die Sicherung, aber
nicht in einen Ordner, den viele lesen können. Datenbank und Sicherungen enthalten Personaldaten – den Ordner `backups` nur Administratoren zugänglich machen. CrewGate legt die ZIP-Dateien ohne Leserecht für andere an (`0640`); zum Prüfen oder Kopieren auf dem Host `sudo` verwenden.

**`.app_key` ist wichtig:** Mit diesem Schlüssel sind das Passwort des
Servicekontos und die Zwei-Faktor-Geheimnisse verschlüsselt. Jede Sicherung
enthält ihn, damit eine Wiederherstellung auf neuer Hardware vollständig ist.
Wer eine Sicherung lesen kann, kann damit auch diese Angaben entschlüsseln.

## Update

```bash
cd crewgate
docker compose pull
docker compose up -d
docker compose logs -f app
```

`pull` lädt das neueste Image, `up -d` startet beide Container damit neu. Die
eigene `docker-compose.yml` bleibt dabei unverändert. Auf der Synology geht es
auch im Container Manager: [synology.md](synology.md#update).

Vorher im [CHANGELOG](../CHANGELOG.md) nachsehen, ob unter **Geändert** etwas zu
tun ist, z. B. eine neue Einstellung.

**Wann es etwas Neues gibt:** GitHub baut das Image bei jeder neuen Version und
zusätzlich jeden Montag. Der Neubau am Montag ändert am Programm nichts, er bringt
die aktuellen Patches für PHP, Debian und die PHP-Pakete. Ein Update lohnt sich
deshalb auch ohne neue Versionsnummer, am besten einmal im Monat. Von wann das
laufende Image ist, zeigt die Build-Nummer unter **Hilfe**.

### Umstieg von einer selbst gebauten Installation

Bis Version 26112001 hat jede Installation das Image selbst gebaut. Seitdem lädt
die `docker-compose.yml` das fertige Image. Der Umstieg ist einmal nötig und
dauert wenige Minuten. **Daten, Konten und Einstellungen bleiben erhalten:** Sie
liegen in den Volumes `crewgate_app-data` usw., und deren Namen hängen am Namen des
Projektordners. Deshalb im selben Ordner bleiben.

1. **Sicherung anlegen**, wie unter [Sicherung](#sicherung) beschrieben.
2. **Eigene Compose-Datei aufheben:**

   ```bash
   cd crewgate
   cp docker-compose.yml docker-compose.alt.yml
   ```

3. **Neue Datei holen.** Sie überschreibt die bisherige:

   ```bash
   curl -fLo docker-compose.yml https://raw.githubusercontent.com/steffenmai-maidigital/crewgate/main/docker-compose.yml
   ```

   Wer mit `git clone` installiert hat, nimmt stattdessen diese Befehle. Ohne den
   ersten bricht `git pull` ab, weil die Datei geändert ist:

   ```bash
   git checkout docker-compose.yml
   git pull
   ```

4. **Eigene Werte übertragen.** Die Unterschiede zeigt
   `diff docker-compose.alt.yml docker-compose.yml`. Meist sind es Port, `APP_URL`,
   `TRUSTED_PROXIES` und die `LDAP_…`-Zeilen. Steht in der alten Datei ein
   `APP_KEY`, muss er mit: Ohne ihn sind Servicekonto-Passwort und Zwei-Faktor-Geheimnisse
   nicht mehr lesbar. **Nicht** übertragen: `image: crewgate:latest` und `build: .`.
5. **Starten:**

   ```bash
   docker compose pull
   docker compose up -d
   ```

   Docker ersetzt die beiden Container und benutzt die vorhandenen Volumes weiter.
6. **Prüfen:** anmelden und unter **Hilfe** die Version ansehen. Verlangt CrewGate
   ein neues Startpasswort und ist leer, heißt das Projekt anders als vorher:
   [leere Installation nach dem Umstieg](#leere-installation-nach-dem-umstieg).
7. **Aufräumen**, wenn alles läuft: `docker image rm crewgate:latest` löscht das selbst
   gebaute Image. `docker-compose.alt.yml` kann Passwörter enthalten, also ebenfalls
   löschen. Vom Projektordner werden nur noch `docker-compose.yml` und `backups`
   gebraucht.

**Im Container Manager der Synology:** Projekt stoppen, die alte
`docker-compose.yml` in der File Station umbenennen, die neue hochladen und die
Werte übertragen. Dann **Aktion → Bereinigen** und **Aktion → Erstellen**. Der
Projektname bleibt derselbe.

Wer beim eigenen Bau bleiben möchte, z. B. wegen eigener Änderungen:
[docker.md](docker.md#selbst-bauen).

### Was beim Start passiert

Der App-Container führt bei jedem Start `php artisan app:upgrade` aus:

| Schritt | Wirkung |
|---|---|
| Versionsabgleich | Die Version in der Datenbank wird mit der Version des Images verglichen. Ist die Datenbank neuer (**Downgrade**), startet der Container nicht – es wird nichts verändert. |
| Sicherung | Vor jeder Änderung landet eine Kopie der Datenbank in `/data/backups/` (die 10 neuesten bleiben). |
| Migrationen | Neue Tabellen und Spalten werden angelegt. |
| Umbauten | Versionsabhängige Datenumbauten laufen genau einmal. |
| Vermerk | Version, Build und Zeitpunkt stehen danach unter **Hilfe** und im Protokoll. |

### Hinweise zu einzelnen Updates

| Ab Version | Was zu tun ist |
|---|---|
| nach 26112001 | **Fertiges Image statt eigenem Bau:** einmal [umsteigen](#umstieg-von-einer-selbst-gebauten-installation). |
| nach 26112001 | **Löschfrist:** Ist die automatische Löschung eingeschaltet, entfernt der erste nächtliche Lauf persönliche Angaben gelöschter Vorgänge auch aus Protokoll und Mail-Log und löscht abgebrochene Vorgänge, deren Frist abgelaufen ist. Das lässt sich nicht rückgängig machen. Wer die Angaben noch braucht, exportiert das Protokoll vorher. |
| nach 26112001 | **Mailversand prüfen:** STARTTLS ist jetzt verbindlich. Nach dem Update unter **Einstellungen** eine Testmail senden. Uhrzeiten gelten ab jetzt in `Europe/Berlin` statt UTC, einstellbar mit `APP_TIMEZONE`. |
| nach 26101802 | Alle Benutzer melden sich einmal neu an. Lief die Datenbank vorher im Demo-Modus, bekommen die Demo-Konten neue Passwörter; das für den Administrator steht im Container-Protokoll. **Alte Protokolle löschen:** Sie können Teile von Passwörtern aus dem Verzeichnis enthalten. Befehl unter [Fehlersuche](#fehlersuche). |

### Versionen

Versionsnummern folgen dem Schema **JJMMTTNN**: Datum plus laufende Nummer des
Tages (`26112001` = erste Version am 20.11.2026). Auf ghcr.io gibt es jedes Image
unter seiner Nummer; `latest` ist immer die neueste Version.

Wer selbst bestimmen will, wann eine neue Version kommt, trägt bei **beiden**
Diensten die Nummer statt `latest` ein, z. B. `ghcr.io/steffenmai-maidigital/crewgate:26112001`.
Die Patches vom Montag gibt es nur für die neueste Version, unter `latest` und
unter ihrer Nummer.

Welche Images auf dem Rechner liegen, zeigt:

```bash
docker image ls ghcr.io/steffenmai-maidigital/crewgate
```

### Zurück zu einer älteren Version

Weil CrewGate kein Downgrade zulässt, braucht der Rückweg auch die Datenbank von
vor dem Update.

1. Container stoppen: `docker compose down`
2. Die Sicherung von vor dem Update suchen und zurückspielen. Ihr Name nennt die
   alte Version und den Zeitpunkt, z. B. `backup_v26112001_…`:

   ```bash
   docker run --rm -v crewgate_app-data:/data alpine ls -1t /data/backups
   docker run --rm -v crewgate_app-data:/data alpine sh -c \
     'cp /data/backups/DATEI.sqlite /data/database.sqlite && rm -f /data/database.sqlite-wal /data/database.sqlite-shm'
   ```

3. In der `docker-compose.yml` bei **beiden** Diensten statt `latest` die alte
   Nummer eintragen, z. B. `image: ghcr.io/steffenmai-maidigital/crewgate:26112001`.
4. `docker compose up -d`. Fehlt das alte Image auf dem Rechner, lädt Docker es
   von ghcr.io.

Was seit dem Update eingegeben wurde, fehlt danach. Ältere Versionen bekommen
keine Patches mehr; der Rückweg ist nur eine Zwischenlösung.

## Sicherung

- **Automatisch:** jede Nacht um 2:30 Uhr legt der Container
  `crewgate-scheduler` ein ZIP mit Datenbank, Schlüssel `.app_key` und Uploads
  samt SHA-256-Prüfsumme in `./backups` ab. Aufbewahrt werden sie
  `BACKUP_KEEP_DAYS` Tage (Standard 14, mindestens 4).
- **Sofort, im Browser:** als Administrator unter **Einstellungen → Sicherung → Jetzt sichern**.
  Diese Sicherungen liegen in `./backups/manual` und werden nie automatisch
  gelöscht.
- **Zusätzlich auslagern:** den Ordner `backups` und die `docker-compose.yml`
  regelmäßig auf ein zweites Gerät kopieren, auf der Synology z. B. mit
  **Hyper Backup**; das Ziel verschlüsseln oder nur Administratoren freigeben.
- Einen Download der Sicherungen im Browser gibt es nicht; sie bleiben auf dem
  Server.

Eine Sicherung enthält: `database/database.sqlite` (konsistente Kopie, auch
während des Betriebs), `.app_key` und den Ordner `uploads/` (Logo,
Produktbilder). Steht `APP_KEY` fest in der `docker-compose.yml`, gibt es keine
Datei `.app_key`; dann gehört die Compose-Datei mit in die Sicherung.

Eine Sicherung prüfen:

```bash
cd backups && sudo sha256sum -c DATEI.zip.sha256
```

## Wiederherstellung

`DATEI.zip` durch den Namen der Sicherung ersetzen (bei Sicherungen von Hand:
`manual/DATEI.zip`).

```bash
cd crewgate
docker compose stop

sudo docker run --rm -v crewgate_app-data:/data -v crewgate_app-uploads:/uploads \
  -v "$PWD/backups:/backups:ro" alpine sh -c "
  set -e; mkdir /tmp/r && cd /tmp/r && unzip -q /backups/DATEI.zip
  rm -f /data/database.sqlite /data/database.sqlite-wal /data/database.sqlite-shm
  cp database/database.sqlite /data/database.sqlite
  if [ -f .app_key ]; then cp .app_key /data/.app_key && chmod 600 /data/.app_key; fi
  if [ -d uploads ]; then cp -r uploads/. /uploads/; fi
  echo wiederhergestellt"

docker compose start
```

Die Dateirechte setzt CrewGate beim Start selbst. Mit dem Schlüssel aus der
Sicherung sind Servicekonto-Passwort und Zwei-Faktor-Anmeldungen sofort wieder
gültig; alle Benutzer melden sich einmal neu an. Ältere Sicherungen ohne
`.app_key` stellen die Daten ebenfalls her; dann das Servicekonto-Passwort unter
**Einstellungen → Anmeldung** neu eintragen, und wer Zwei-Faktor nutzt, braucht
„Zwei-Faktor zurücksetzen“ unter **Benutzer**.

**Umzug auf einen anderen Server:** Dort CrewGate wie in der
Installationsanleitung einrichten (gleiche `docker-compose.yml`), einmal
starten und dann die Wiederherstellung wie oben ausführen. Danach `APP_URL`
und – falls genutzt – die Adressen in den Einstellungen prüfen.

## Testsystem

Ein Testsystem ist eine zweite, getrennte Instanz zum Ausprobieren von
Updates und für Schulungen:

1. Einen Ordner `crewgate-test` mit einem leeren Ordner `backups` anlegen und die
   `docker-compose.yml` hineinkopieren. Der andere Ordnername sorgt für eigene
   Volumes.
2. In der Kopie ändern: `container_name` auf `crewgate-test` bzw.
   `crewgate-test-scheduler`, den Port auf `"7102:80"`, `TEST_MODE: "true"` und
   `APP_URL` passend.
3. Im Ordner `crewgate-test` `docker compose up -d` ausführen (Synology: eigenes
   Projekt `crewgate-test`).
4. Den Mailversand unter **Einstellungen** auf eine Testadresse stellen, damit
   keine echten Abteilungen Post bekommen.

Das Testsystem zeigt oben ein rotes Banner **TESTSYSTEM**; alle Exporte sind
ebenfalls gekennzeichnet. Für Tests mit echten Daten eine Sicherung der
Produktion wie oben beschrieben einspielen – dann aber unbedingt zuerst den
Mailversand umstellen.

Tipp: In der Produktion eine feste Versionsnummer eintragen, im Testsystem
`latest`. So läuft jede neue Version zuerst im Testsystem.

## Notfälle

### Kein Administrator kommt hinein

Ein eigenes Admin-Konto anlegen bzw. sein Passwort neu setzen (Notzugang):

```bash
docker exec crewgate php artisan crewgate:admin-password admin
```

Der Befehl gibt ein Startpasswort aus; bei der Anmeldung muss ein eigenes
vergeben werden, laufende Sitzungen dieses Kontos enden. Fehlt das Konto, legt
der Befehl es an. Ist das Handy mit der Authenticator-App weg, setzt
`--disable-2fa` zusätzlich die Zwei-Faktor-Anmeldung dieses Kontos zurück:

```bash
docker exec crewgate php artisan crewgate:admin-password admin --disable-2fa
```

Ist die Zwei-Faktor-Anmeldung für Administratoren Pflicht, wird sie nach der
Anmeldung neu eingerichtet. Jeder Aufruf steht im Protokoll.

Bei Verzeichniskonten: Die Administratoren-Gruppe steht unter
**Einstellungen**, ersatzweise in `AD_GROUP_ADMIN`. Prüfen, ob das Konto **direktes** Mitglied dieser Gruppe ist
(eingetragen wird der vollständige DN, z. B. `CN=CrewGate-Admins,OU=Gruppen,DC=firma,DC=local`). Meldungen zum Verzeichnis stehen
im Laravel-Protokoll (siehe [Fehlersuche](#fehlersuche)).

### Ein Benutzername ist gesperrt

Nach 10 falschen Passwörtern ist ein Benutzername 30 Minuten gesperrt. Sofort
aufheben:

```bash
docker exec crewgate php artisan cache:clear
```

### Seite ohne Gestaltung oder „Zu viele Weiterleitungen“

Siehe [reverse-proxy.md](reverse-proxy.md#häufige-fehler).

### Fehlersuche

- Container-Protokoll: `docker compose logs -f app` (Synology: **Projekt → Protokoll**)
- Laravel-Protokoll: `docker exec crewgate sh -c 'tail -n 100 storage/logs/laravel-*.log'`
  (eine Datei je Tag, 30 Tage lang)
- Für eine genaue Fehlermeldung im Browser kurz `APP_DEBUG: "true"` setzen,
  neu starten und danach **unbedingt** wieder `"false"` setzen.
- Alte Protokolle löschen:

  ```bash
  docker exec crewgate sh -c 'rm -f storage/logs/laravel*.log'
  ```

  Das ist einmal nach dem Update von 26101802 oder älter ratsam. Bis dahin konnte
  der Anfang eines Verzeichnis-Passworts im Protokoll stehen, wenn das Verzeichnis
  bei der Anmeldung nicht erreichbar war. Kopien des Volumes
  `crewgate_app-storage` ebenfalls löschen.

### Leere Installation nach dem Umstieg

Die Daten sind nicht weg, CrewGate benutzt nur andere Volumes. Der Projektname
kommt vom Ordnernamen; er war vorher ein anderer, z. B. `crewgate-main`. Den alten
Namen zeigt:

```bash
docker volume ls | grep app-data
```

Mit dem Teil vor `_app-data` als Projektnamen neu starten:

```bash
docker compose down
docker compose -p crewgate-main up -d
```

Damit das so bleibt, in der `docker-compose.yml` vor `services:` die Zeile
`name: crewgate-main` ergänzen. Danach genügt wieder `docker compose up -d`.

### Alles zurücksetzen

`FRESH_DB: "1"` in der `docker-compose.yml` löscht beim nächsten Start die
Datenbank. Danach sofort wieder auf `"0"` stellen – sonst passiert es bei
jedem Start erneut.

## Wiederkehrende Aufgaben

| Wann | Was |
|---|---|
| monatlich | Blick in den Ordner `backups` (liegt jede Nacht eine neue Sicherung?) und unter **Hilfe** |
| vor jedem Update | **Sicherung → Jetzt sichern**, `CHANGELOG.md` lesen, Update erst im Testsystem probieren |
| jährlich | Gruppen unter **Einstellungen → Berechtigungen** und die Mitglieder der Rollen prüfen |

## Nützliche Befehle

Jeweils mit `docker exec crewgate` davor:

| Befehl | Zweck |
|---|---|
| `php artisan app:upgrade` | Versionsabgleich und Migrationen von Hand ausführen |
| `php artisan crewgate:admin-password [name] [--disable-2fa]` | Notzugang: eigenes Admin-Konto mit Startpasswort, optional ohne Zwei-Faktor |
| `php artisan schedule:list` | geplante Aufgaben und nächste Ausführung anzeigen |
| `php artisan cache:clear` | Zwischenspeicher leeren (hebt auch Anmeldesperren auf) |
| `php artisan ad:sync-groups` | Rollen sofort mit den AD-Gruppen abgleichen |
| `php artisan onboarding:purge` | Löschfrist sofort anwenden |
| `php artisan reminders:send` | Erinnerungen sofort verschicken |
| `php artisan audit:report` | Audit-Bericht sofort verschicken |
| `php artisan audit:verify` | Hash-Kette des Protokolls prüfen, Rückgabewert 1 bei einem Fehler |
| `php artisan demo:seed --fresh` | Demodaten neu aufbauen (**nur** im Demo-Modus!) |
