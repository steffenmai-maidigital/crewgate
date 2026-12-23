# CrewGate auf Synology (Container Manager) und QNAP installieren

*English version: [en/synology.md](en/synology.md)*

> **Namen:** Bei **Synology** heißt die Docker-Oberfläche **Container
> Manager** (DSM 7.2 und neuer; auf älteren DSM-Versionen das Paket
> „Docker“). Bei **QNAP** heißt das Gegenstück **Container Station**. Beide
> Wege stehen in dieser Anleitung, QNAP weiter unten.

## Voraussetzungen

- Synology NAS mit **DSM 7.2** oder neuer
- Paket **Container Manager** aus dem Paket-Zentrum
- mindestens 2 GB Arbeitsspeicher im NAS
- Intel/AMD-Modelle (z. B. Plus-Serie) und ARM-Modelle werden unterstützt
- Internetzugang des NAS zu `ghcr.io` für das Image (rund 260 MB) und seine
  Updates; im Betrieb braucht CrewGate kein Internet
- für die Anmeldung über ein Verzeichnis (freiwillig): Netzwerkzugriff vom NAS auf
  den Domain Controller

## 1. Ordner und Compose-Datei anlegen

1. In der **File Station** im freigegebenen Ordner `docker` einen Ordner
   `crewgate` anlegen und darin einen leeren Ordner **`backups`**. Die Synology
   legt `backups` nicht selbst an; ohne ihn startet das Projekt nicht.
2. Die [docker-compose.yml auf GitHub](https://github.com/steffenmai-maidigital/crewgate/blob/main/docker-compose.yml)
   öffnen und mit **Download raw file** herunterladen.
3. Die Datei in der File Station nach `docker/crewgate` hochladen.

Mehr Dateien sind nicht nötig, das Programm steckt im fertigen Image.

## 2. Einstellungen anpassen

Zum Ausprobieren `DEMO_MODE: "true"` setzen, dann startet CrewGate im Demo-Modus
(ausgeliefert wird `"false"`).
Für den Normalbetrieb die `docker-compose.yml` mit dem **Text-Editor** des
DSM öffnen (Paket „Text Editor“) oder später im Container Manager unter
**Projekt → YAML konfigurieren** bearbeiten:

- `DEMO_MODE: "false"` (so ausgeliefert; nach dem Ausprobieren zurückstellen)
- `APP_URL: "https://onboarding.firma.de"` (oder vorerst `http://<NAS-IP>:7101`)
- die `LDAP_*`- und `AD_GROUP_*`-Zeilen: das `#` am Zeilenanfang entfernen und
  die eigenen Werte eintragen. Was wohin gehört, erklärt
  [docker.md](docker.md#31-compose-datei-anpassen).
- Port `"7101:80"`: links einen freien Port wählen, falls 7101 belegt ist

## 3. Projekt anlegen

1. **Container Manager** öffnen → **Projekt** → **Erstellen**.
2. **Projektname:** `crewgate`
3. **Pfad:** den Ordner `docker/crewgate` wählen.
4. **Quelle:** „Vorhandene docker-compose.yml verwenden“ (wird erkannt).
5. Den Schritt **Webportal** überspringen – HTTPS kommt in Schritt 5.
6. **Fertig**. Der erste Start lädt das Image und dauert wenige
   Minuten. Den Fortschritt zeigt **Projekt `crewgate` → Protokoll**.

Fertig ist es, wenn beide Container **`crewgate`** und **`crewgate-scheduler`**
grün laufen. Dann im Browser öffnen: `http://<NAS-IP>:7101`.

## 4. Erste Schritte

Im Demo-Modus mit `anna.hr` (Personalabteilung) oder `max.admin`
(Administrator) und dem Passwort `demo` anmelden. Für den Normalbetrieb mit
einem Konto aus der Administratoren-Gruppe anmelden und die
**Einstellungen** ausfüllen (Firma, E-Mail-Versand mit Portal-Link,
Berechtigungen), dann unter **Rollen** die Gruppen aus dem Verzeichnis einlesen. Die ausführliche
Reihenfolge steht in [docker.md](docker.md#33-in-der-oberfläche-einrichten).

Wer vom Demo-Modus auf Normalbetrieb umstellt, ohne die Datenbank zu leeren:
Die Demo-Konten bekommen beim ersten Start neue Startpasswörter (im Protokoll
des Containers, **Container → crewgate → Protokoll**), Demo-Konten ohne
Admin-Recht werden gesperrt. Siehe [docker.md](docker.md#32-neu-starten).

## 5. HTTPS über den Reverse Proxy des DSM

1. **Zertifikat:** Systemsteuerung → **Sicherheit → Zertifikat** →
   **Hinzufügen** → „Zertifikat von Let's Encrypt abrufen“ für
   `onboarding.firma.de`. Der Name muss per DNS auf das NAS zeigen, und Port 80
   muss erreichbar sein. Im reinen Firmennetz geht auch ein Zertifikat der
   eigenen Zertifizierungsstelle.
2. **Reverse Proxy:** Systemsteuerung → **Anmeldeportal → Erweitert →
   Reverse Proxy** → **Erstellen**:
   - Quelle: Protokoll **HTTPS**, Hostname `onboarding.firma.de`, Port **443**
   - Ziel: Protokoll **HTTP**, Hostname `localhost`, Port **7101**
   - Reiter **Benutzerdefinierte Kopfzeile** → **Erstellen → WebSocket**
3. Unter Systemsteuerung → Sicherheit → Zertifikat → **Einstellungen** dem
   neuen Eintrag das Zertifikat zuordnen.
4. In der `docker-compose.yml` `APP_URL: "https://onboarding.firma.de"` setzen
   und das Projekt neu erstellen (**Aktion → Bereinigen**, dann **Aktion
   → Erstellen**).
5. CrewGate über `https://onboarding.firma.de` öffnen.

Mehr dazu, auch für Nginx Proxy Manager:
[reverse-proxy.md](reverse-proxy.md).

## 6. Firewall und Portfreigaben

- Von außen erreichbar sein muss höchstens **443** (HTTPS) und für Let's
  Encrypt **80**. Den Port **7101** nicht im Router freigeben.
- In der DSM-Firewall den Port 7101 höchstens für das lokale Netz öffnen.

## Update

DSM meldet neue Images von `ghcr.io` meist nicht von selbst. Zwei Wege führen zum
Update; die Daten in den Volumes und der Ordner `backups` bleiben bei beiden
erhalten.

**Per SSH, zwei Befehle:**

```bash
cd /volume1/docker/crewgate
sudo docker compose pull
sudo docker compose up -d
```

**Im Container Manager:**

1. **Projekt** → `crewgate` → **Aktion → Stoppen**, danach **Aktion →
   Bereinigen**. Das löscht nur die beiden Container.
2. **Image** → `ghcr.io/steffenmai-maidigital/crewgate` auswählen → **Löschen**.
3. **Projekt** → `crewgate` → **Aktion → Erstellen**. Container Manager lädt das
   neue Image und startet beide Container.

Beim Start prüft CrewGate die Version, sichert die Datenbank und spielt
Änderungen automatisch ein. Ausführlich: [betrieb.md](betrieb.md#update).

**Bisher selbst gebaut?** Bis Version 26112001 hat das NAS das Image selbst
gebaut. So geht der Umstieg:
[betrieb.md](betrieb.md#umstieg-von-einer-selbst-gebauten-installation).

## Alternative: per SSH

SSH aktivieren (Systemsteuerung → **Terminal & SNMP**), dann:

```bash
ssh admin@<NAS-IP>
cd /volume1/docker/crewgate
sudo docker compose up -d
sudo docker compose logs -f app
```

---

## QNAP Container Station

1. In der **File Station** z. B. den Ordner `/Container/crewgate` anlegen und darin
   einen Ordner `backups`.
2. Die `docker-compose.yml` wie in Schritt 1 herunterladen und wie in Schritt 2
   anpassen. Bei beiden Diensten den Sicherungsordner mit vollem Pfad eintragen:
   `/share/Container/crewgate/backups:/backups` statt `./backups:/backups`.
3. **Container Station** öffnen → **Anwendungen** → **Erstellen** →
   Anwendungsname `crewgate` → den Inhalt der `docker-compose.yml` einfügen.
   Klappt das in der Oberfläche nicht, ist SSH der verlässliche Weg:

   ```bash
   ssh admin@<NAS-IP>
   cd /share/Container/crewgate
   docker compose up -d
   ```
4. `http://<NAS-IP>:7101` öffnen und wie in Schritt 4 weitermachen.
5. **HTTPS:** In QTS bzw. QuTS hero unter **Systemsteuerung → Netzwerk- &
   Dateidienste → Reverse Proxy** eine Regel von
   `https://onboarding.firma.de:443` auf `http://localhost:7101` anlegen und ein
   Zertifikat zuweisen.

## Häufige Probleme

| Problem | Lösung |
|---|---|
| Projekt lässt sich nicht erstellen: „bind source path does not exist“ | Der Ordner `backups` fehlt im Projektordner (Schritt 1). |
| Das Image lässt sich nicht laden | Protokoll ansehen. Meist fehlte kurz das Internet, oder eine Firewall sperrt `ghcr.io`: danach erneut **Erstellen**. |
| Container startet nicht, Protokoll meldet „Downgrade abgelehnt“ | Siehe [betrieb.md](betrieb.md#zurück-zu-einer-älteren-version). |
| „Server Error“ im Browser | `APP_DEBUG: "true"` setzen, Projekt neu erstellen, Fehlermeldung lesen, danach wieder `"false"`. |
| Seite ohne Gestaltung oder „Zu viele Weiterleitungen“ | [reverse-proxy.md](reverse-proxy.md#häufige-fehler) |
| Anmeldung über das Verzeichnis schlägt fehl | **Einstellungen → Anmeldung → Verbindung testen**; die genaue Meldung steht unter **Hilfe → Letzte Fehler**. |
| Nach dem Update alte Ansicht | Seite mit **Strg+F5** bzw. **Umschalt+Neu laden** aufrufen. |
