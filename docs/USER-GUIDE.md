# CrewGate – Benutzerhandbuch

Dieses Handbuch richtet sich an alle Anwender des CrewGate-Portals:
**Personalabteilung (HR)**, **Vorgesetzte** und die **Fachabteilungen**
(z. B. IT, Einkauf, Facility). Für die Konfiguration der Anwendung gibt es
ein eigenes **Admin-Handbuch** (`docs/ADMIN-GUIDE.md`).

---

## 1. Was macht die Anwendung?

Wenn ein neuer Mitarbeiter eingestellt wird, müssen mehrere Abteilungen etwas
vorbereiten: die IT ein Notebook und ein Benutzerkonto, der Einkauf Möbel, das
Facility-Management Schlüssel und Zutritt. Das Portal bildet genau diesen
Ablauf ab – nachvollziehbar, protokolliert und ohne E-Mail-Pingpong.

Der Ablauf in vier Schritten:

1. **HR legt den Vorgang an** (Name, Eintritt, Vorgesetzter) → Status
   *in Vorbereitung*.
2. **Der Vorgesetzte pflegt die Angaben** für alle beteiligten Abteilungen
   und sendet den Vorgang ab.
3. **Alle Fachabteilungen** werden gleichzeitig per E-Mail informiert und
   **quittieren jeweils den Erhalt** ihrer Informationen.
4. **HR quittiert abschließend** und schließt den Vorgang ab. Danach beginnt
   die Aufbewahrungsfrist.

---

## 2. Anmelden

Die Anmeldung erfolgt mit einem **CrewGate-Konto** (Benutzername und Passwort
vom Administrator) oder, wenn eingerichtet, mit dem **Firmenkonto** aus dem
Verzeichnis – also mit demselben Benutzernamen und Passwort wie am
Arbeitsplatzrechner. Die Rechte vergibt der Administrator bzw. ergeben sich aus
Ihren Gruppen im Verzeichnis.

**Startpasswort:** Haben Sie Ihr Passwort vom Administrator bekommen (neues
Konto oder zurückgesetzt), öffnet sich nach der Anmeldung zuerst **Mein
Konto**. Vergeben Sie dort unter **Passwort ändern** ein eigenes; vorher
erreichen Sie keine andere Seite.

**Passwort ändern:** unter **Mein Konto** (Ihr Name oben rechts). Danach sind
Ihre anderen Anmeldungen mit diesem Konto beendet, etwa auf einem zweiten
Rechner; die aktuelle bleibt. Das Passwort eines Firmenkontos ändern Sie im
Verzeichnis, nicht hier.

> **Demo-Modus:** Läuft die Anwendung als Demo, sind auf der Anmeldeseite
> Testkonten aufgelistet (Passwort jeweils `demo`). Es ist keine AD-Verbindung
> nötig.

### Sprache umschalten

Oben rechts finden Sie den **Sprachumschalter** (DE oder EN), am Telefon unter
**Menü**. Beim ersten Aufruf wählt das Portal die bevorzugte Sprache Ihres
Browsers (Deutsch oder Englisch, sonst Englisch). Ihre Auswahl bleibt für die
Sitzung erhalten.

### Hell/Dunkel

Der halb gefüllte Kreis oben rechts wechselt zwischen hellem und dunklem Design,
am Telefon steht er unter **Menü**.

---

## 3. Die Übersicht (Startseite)

Oben steht, was Sie jetzt tun können:

- **Zu erledigen** – Ihre Aufgaben, das Dringendste zuerst: Angaben pflegen
  (Vorgesetzte), Erhalt quittieren (Abteilungen), abschließen (HR). Der Knopf in
  der Zeile führt direkt zum nächsten Schritt.
- **Offene Vorgänge** (HR), **Ihre Vorgänge** (als Vorgesetzter eingetragen oder
  selbst angelegt) und die übrigen Vorgänge Ihrer Abteilung. Die Spalte
  **Liegt bei** nennt, wer gerade an der Reihe ist; die kleinen Kästchen davor
  zeigen, wie weit der Vorgang ist.
- **Abgeschlossene Vorgänge** und **So läuft ein Vorgang** sind zugeklappt. Ein
  Klick öffnet sie.

Ist eine **Frist** überschritten, steht sie rot in der Zeile („2 Tage
überfällig“), und neben der Überschrift erscheint, wie viele Vorgänge es betrifft.

Die Zahlen unter der Überschrift zählen die für Sie sichtbaren Vorgänge:

| Zahl | Bedeutung |
|---|---|
| **in Vorbereitung** | HR hat angelegt, der Vorgesetzte pflegt noch die Daten |
| **in Bearbeitung** | Abgesendet – die Abteilungen quittieren bzw. HR schließt ab |
| **abgeschlossen** | Fertig bearbeitet, Aufbewahrungsfrist läuft |

Der Status eines Vorgangs wird immer als farbige Plakette angezeigt:
*in Vorbereitung*, *in Bearbeitung*, *wartet auf HR-Abschluss*,
*abgeschlossen* oder *abgebrochen*.

---

## 4. Für die Personalabteilung (HR)

### 4.1 Neuen Vorgang anlegen

1. Menüpunkt **Neuer Vorgang**.
2. Vorname, Nachname und Eintrittsdatum eintragen.
3. **Vorgesetzter**: Benutzernamen oder Namen eingeben und auf
   **Suchen** klicken. Das Portal liest Namen und **Abteilung** aus dem
   Verzeichnis (z. B. Active Directory) oder aus dem CrewGate-Konto des
   Vorgesetzten – die Abteilung bestimmt, wo der Mitarbeiter arbeiten wird.
   Nur der hier eingetragene Vorgesetzte pflegt später die Vorbereitung. Findet
   CrewGate kein eindeutiges Konto oder keine E-Mail-Adresse, entsteht der
   Vorgang trotzdem, und ein gelber Hinweis nennt, was zu tun ist.
4. Die zusätzlichen **Anlage-Felder** ausfüllen (z. B. Stellenbezeichnung,
   Beschäftigungsart, Personalnummer). Welche Felder das sind, legt die
   Administration fest.
5. **Anlegen** – der Vorgang steht auf *in Vorbereitung*, und der
   Vorgesetzte erhält automatisch eine E-Mail mit einer Beschreibung und dem
   Link zum Portal.

> Die E-Mails enthalten immer nur einen **allgemeinen Portal-Link**, nie einen
> Direktlink auf einen konkreten Vorgang.

### 4.2 Den Fortschritt verfolgen

In der Liste **Offene Vorgänge** sehen Sie in der Spalte **Liegt bei**, wer noch
an der Reihe ist: der Vorgesetzte oder die Abteilungen, die noch nicht quittiert
haben. Haben alle quittiert, wandert der Vorgang nach oben zu **Zu erledigen**
und wartet auf Sie. Wer wann quittiert hat, steht auf dem **Laufzettel** des
Vorgangs.

### 4.3 Vorgang abschließen

Haben alle Abteilungen quittiert, steht der Vorgang unter **Zu erledigen** mit
dem Knopf **Abschließen**; auf der Vorgangsseite heißt er **Vorgang
abschließen**. Mit dem Klick quittieren Sie abschließend: Der Vorgang wechselt auf *abgeschlossen*, das
Abschlussdatum wird festgehalten und ab diesem Zeitpunkt läuft die
Aufbewahrungsfrist, nach der der Vorgang automatisch gelöscht wird.

### 4.4 Vorgang abbrechen oder löschen

Unten auf der Vorgangsseite, unter **Vorgang beenden**, stehen HR zwei weitere
Aktionen zur Verfügung:

- **Vorgang abbrechen** – z. B. wenn die Einstellung nicht zustande kommt. Der
  Workflow stoppt, der Vorgesetzte bekommt eine E-Mail, die Abteilungen nicht. Der
  Vorgang bleibt mit dem Status *abgebrochen* sichtbar, bis die
  Aufbewahrungsfrist abläuft.
- **Vorgang löschen** – entfernt den Vorgang endgültig, auch seine Angaben in
  Protokoll und Mail-Log. Im Protokoll bleibt, wer wann welche Vorgangsnummer
  gelöscht hat, ohne Namen.

Beide Aktionen fragen vorher noch einmal nach.

---

## 5. Für Vorgesetzte

### 5.1 Die Benachrichtigung

Sobald HR einen Vorgang für Ihren neuen Mitarbeiter angelegt hat, erhalten Sie
eine E-Mail mit einer kurzen Beschreibung und dem Link zum Portal. Melden Sie
sich dort an – der Vorgang steht in der Übersicht unter **Zu erledigen**.

### 5.2 Angaben pflegen

Klicken Sie auf **Angaben pflegen**. Im Bereich **Angaben für die Abteilungen
pflegen** finden Sie alle Felder – nach Abteilung gruppiert, z. B.:

- **IT**: Gerätetyp, benötigte Software, gewünschter Benutzername
- **Einkauf**: Möbelauswahl (mit Bildern, Preisen und Kategorien), Kostenstelle
- **Facility**: Zutrittsberechtigung, Schlüssel, Parkplatz-Kennzeichen

Zwei Schaltflächen stehen bereit:

| Schaltfläche | Wirkung |
|---|---|
| **Zwischenspeichern** | Speichert den aktuellen Stand, auch geleerte Felder und entfernte Haken. Pflichtfelder dürfen noch leer sein. Sie können jederzeit weiterarbeiten. |
| **An die Abteilungen absenden** | Prüft alle Pflichtfelder und benachrichtigt anschließend **alle Abteilungen gleichzeitig** per E-Mail. |

Fehlt beim Absenden ein Pflichtfeld, erscheint oben eine rote Meldung mit den
betroffenen Feldern – der Vorgang wird dann **nicht** abgesendet. Bekommt eine
Abteilung keine E-Mail (keine Adresse hinterlegt oder Mailserver nicht
erreichbar), nennt ein gelber Hinweis sie; bitte dann selbst informieren.

> Mit dem Absenden geben Sie die Angaben frei. Danach quittieren die
> Abteilungen; Änderungen sind ab diesem Punkt Sache der jeweiligen Abteilung.

### 5.3 Danach

Unter **Ihre Vorgänge** verfolgen Sie den Stand: Die Spalte **Liegt bei** zeigt,
welche Abteilung noch nicht quittiert hat.

---

## 6. Für Fachabteilungen (IT, Einkauf, Facility …)

### 6.1 Die Benachrichtigung

Ihre Abteilung erhält eine **E-Mail** an die zentrale Adresse der Rolle.
Darin stehen bereits alle für Sie relevanten Angaben – Ihre eigenen Felder und
zusätzlich die Daten, die für Ihre Rolle freigegeben wurden (z. B. sieht die IT
die Bestellung des Einkaufs). Die Mail ist zweisprachig: erst der deutsche,
darunter der englische Text.

### 6.2 Erhalt quittieren

Auf der Startseite erscheint der Vorgang unter **Zu erledigen**. Es gibt zwei
Wege:

1. **Direkt in der Liste**: Liegen alle Pflichtangaben für Ihre Abteilung vor,
   klicken Sie auf **Erhalt quittieren**. Die vorliegenden Daten werden
   unverändert übernommen. Fehlt noch etwas, heißt der Knopf **Angaben
   ergänzen** und öffnet den Vorgang.
2. **Im Vorgang**: Klicken Sie auf den Namen. Dort können Sie die Angaben
   Ihrer Abteilung prüfen, ergänzen oder korrigieren und dann auf
   **Speichern & Erhalt quittieren** klicken.

Jede Abteilung quittiert **unabhängig** von den anderen – es gibt keine
Wartezeit und keine Reihenfolge. Sobald alle quittiert haben, wandert der
Vorgang automatisch zu HR.

> Quittieren kann nur, wer zur Abteilung gehört (Gruppe im Verzeichnis oder
> Zuordnung unter **Benutzer**). Fehlen
> Pflichtangaben, weist das Portal Sie mit einer Meldung darauf hin, welche.

---

## 7. Protokoll (HR, Administratoren, Auditoren)

Der Menüpunkt **Protokoll** zeigt lückenlos jede Aktion: Anlage, ausgefüllte
Felder, Quittierungen, versendete E-Mails, Änderungen an Einstellungen,
Löschungen. Die Einträge sind fortlaufend über eine SHA-256-Hash-Kette
verkettet; nachträgliche Änderungen fallen bei der Prüfung auf.

- **Anzeigen** – die Auswahl begrenzt die Liste auf einen Typ (Vorgänge, Felder, Schritte, E-Mails, Löschungen …)
- **Hash-Kette prüfen** – rechnet nach, ob jemand Einträge geändert oder
  gelöscht hat. Einträge gelöschter Vorgänge gelten als gekürzt, nicht als
  verändert
- **Als CSV exportieren** – zweisprachige Spaltenköpfe
- **Audit-Bericht (PDF)** – vollständiger Bericht mit Firmenname, Firmenfarbe,
  Export-Zeitstempel, Löschungen und den zuletzt angelegten Vorgängen

Auf jeder Vorgangsseite finden HR, Administratoren und Auditoren zusätzlich
das **Protokoll zu diesem Vorgang**.

---

## 8. Hilfe

Der Link **Hilfe** im Footer zeigt Lizenzname (Standard oder
Enterprise), Lizenznehmer, Kundennummer, Anzahl, Lizenzcode und das Ende des
Supports. Ist das Support-Ende überschritten, erscheint es rot mit dem Hinweis
**Support abgelaufen** – rein informativ; die Anwendung läuft unverändert
weiter.

---

## 9. Häufige Fragen

**Ich sehe einen Vorgang, kann aber nicht alle Daten sehen.**
Fachabteilungen sehen nur ihre eigenen Felder plus die Daten, die für ihre
Rolle ausdrücklich freigegeben wurden. HR, Vorgesetzte, Administratoren und
Auditoren sehen alles.

**Beim Öffnen eines Vorgangs erscheint „Fehler 403“.**
Der Vorgang gehört nicht zu Ihrer Abteilung. Vorgänge öffnen HR,
Administratoren, Auditoren und die Abteilungen im Workflow; der Vorgesetzte die
Vorgänge, für die er eingetragen ist, jeder die selbst angelegten. Kollegen
derselben Abteilung sehen nur die Kopfdaten (Name, Prozess, Datum, Stand).

**Ich kann nicht quittieren – der Button fehlt.**
Entweder ist Ihre Abteilung nicht mehr offen (bereits quittiert), oder die
Pflichtdaten fehlen noch (dann heißt der Knopf **Angaben ergänzen**), oder Sie gehören nicht zu dieser Abteilung.

**Ich habe beim Absenden eine Fehlermeldung bekommen.**
Beim Absenden werden alle Pflichtfelder geprüft. Die rote Meldung nennt die
fehlenden Felder mit Abteilung und Bezeichnung. Ergänzen Sie sie und senden Sie
erneut ab. Zwischenspeichern funktioniert auch mit Lücken.

**Warum steht in der E-Mail kein Link zum Vorgang?**
Aus Datenschutzgründen enthalten alle E-Mails nur den allgemeinen Portal-Link.
Melden Sie sich an – Sie finden den Vorgang in Ihrer Übersicht.

**Ich wurde abgemeldet: „Das Passwort dieses Kontos wurde geändert“.**
Ihr Passwort wurde auf einem anderen Gerät oder vom Administrator geändert.
Melden Sie sich mit dem neuen Passwort an. Kennen Sie es nicht, hilft der
Administrator.

**Die Abteilungen heißen auf Englisch anders.**
Der Administrator kann je Abteilung einen englischen Namen pflegen; die
englische Oberfläche zeigt dann diesen.

**Wie lange bleiben Vorgänge gespeichert?**
Abgeschlossene und abgebrochene Vorgänge werden nach Ablauf der eingestellten
Aufbewahrungsfrist automatisch gelöscht, samt ihrer Angaben in Protokoll und
Mail-Log. Die Frist legt die Administration fest.


## Für HR: Mehrere Mitarbeiter auf einmal anlegen (CSV-Assistent)

Auf der Seite **Neuen Vorgang anlegen** öffnet **Mehrere per CSV anlegen** den
Assistenten. Er führt in drei Schritten durch den Import: (1) aktuelle Vorlage herunterladen
(mit Anleitung zu allen Spalten direkt auf der Seite), (2) ausgefüllte CSV
hochladen, (3) jede Zeile prüfen – alle Felder sind dort noch korrigierbar,
der Vorgesetzte wird über **Suchen** gewählt, die Angaben zur Stelle kommen
dazu – und den Vorgang per Klick anlegen. So arbeiten Sie Zeile für Zeile ab, bis alles angelegt
ist; nichts wird ungeprüft übernommen. Jeder Vorgang startet wie gewohnt in
der Vorbereitung, die Vorgesetzten erhalten sofort ihre E-Mail.


## Der Laufzettel

Auf jeder Vorgangsseite steht der **Laufzettel** mit allen Stationen: **Anlage
(HR)** → **Vorgesetzter** (Vorbereitung) → die beteiligten **Abteilungen**
(Quittierungen) → **Abschluss (HR)**. Erledigte Stationen tragen einen Haken,
darunter stehen Person und Zeitpunkt. Wo der Vorgang gerade liegt, ist farbig
hinterlegt, bei überschrittener Frist rot. Abgebrochene Vorgänge tragen den
Stempel *abgebrochen*.
