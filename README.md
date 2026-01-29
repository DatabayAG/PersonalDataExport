# Personal Data Export Plugin

Das Plugin stellt die Infrastruktur (GUI, BackgroundTasks, File-Handling, Mail) bereit.
Die eigentlichen Daten werden von **Providern** geliefert.

## ToDo

- **Zugriffsrechte für Routen und Exporte**
  - [ ] Action/Command-Methoden (globaler Administrator mit Berechtigung, die Plugin-Administration aufzurufen)
     - Frage: Kann es sein, dass die ConfigGUI automatisch geschützt wird?
  - [x] Dateien und Artefakte
- **Formular/Model**
  - [ ] User-Input Autocomplete
  - [ ] `$filterConfig` aufteilen in atomare Properties
  - [x] Komponenten in der jeweiligen Sprache sortieren
- **BackgroundTask** 
  - [x] Asynchronität -> am simpelsten: mit Cronjob machen
  - [x] "memory_limit" und "max_execution_time" beachten ->ping()
- **CleanUp-Cron**
  - [x] Löschen nach 7 Tagen, 1x täglich
  - [ ] Löschfrist in der Benachrichtigung
  - [x] Löschen in DB und Dateisystem
- **Benachrichtigungen**
  - [ ] Mail an Initiator
  - [ ] Toast an Initiator
  - [ ] ggf. Notification-System nutzen
- **Verlinkung vom Export ins Mail-System**
  - [ ] Vorausgefüllte Mail mit Dateiversand an den Subject-User
- **Tabelle**
  - [ ] Sammelaktionen
  - [ ] Filter
  - [x] Spalte für Dateigröße
  - [x] Default Sortierung nach Erzeugungsdatum
  - [x] Pagination
- **Weitere Anforderungen**
  - [ ] Globals, Singletons oder statische Methoden vermeiden
  - [ ] Value-Objects, Entities und Immutable-Objects verwenden
  - [ ] Ausführliche Fehlerbehandlung
  - [ ] exzessives Logging in asynchronen Prozessen
  - [ ] "Lazy-Loading" und "Generators"
  - [ ] Datum in UTC
- **Exporte**
  - [ ] Relative Pfade
  - [ ] Images ggf. als base64
  - [ ] Escaping! (htmlspecialchars und `Refinery/src/Encode`)
- **Komponenten**
  - [ ] Profildaten
  - [ ] Lernfortschritte
  - [ ] Benutzerzertifikate
  - [ ] Badged
  - [ ] Forum: Themen & Forenbeiträge
  - [ ] _Benutzerkonten mit höheren Privilegien finden andere Benutzerkonten?_
- **Bugs**
  - [ ] Wenn der ExportFormatter fehlschlägt, ist der Export eternally auf "running"

## Ideen

- [ ] BackgroundTasks könnten pro Komponente einen Prozess haben, bzw. nach Abschluss eines Prozesses zwischenspeichern

## Aufgabe

Ein ILIAS-Plugin, um Betroffenenrechte nach DSGVO (GDPR) umzusetzen. In der ersten Ausbaustufe soll ein globaler Administrator über die Plugin-Verwaltung persönliche Daten eines bestimmten Benutzerkontos exportieren können. Dazu gehört eine Benutzeroberfläche mit Suchfeld (Autocomplete/Type-Ahead) zum Finden von Benutzerkonten, Auswahl des Zeitraums und Formats (HTML oder JSON) sowie auswählbaren Komponenten (z. B. Profildaten, Lernfortschritt, Zertifikate, Badges, Forenbeiträge).

Der Exportprozess läuft im Hintergrund (über BackgroundTasks/Cron-Jobs) und informiert den Initiator per E-Mail oder Notification über Abschluss und Löschfrist (7 Tage). Die Exporte können anschließend heruntergeladen, gelöscht oder im ILIAS-Mail-System an den betroffenen Nutzer gesendet werden. Eine tabellarische Übersicht mit Filter-, Sortier- und Paginierungsfunktionen zeigt alle Exporte samt Metadaten (Benutzername, Erstellungsdatum, Format, Zeitraum, Größe).

Technisch gelten hohe Anforderungen: Zugriffsschutz aller Aktionen und Dateien, Nutzung aktueller ILIAS-APIs, PHP 8.1 und ILIAS ≥ 9, konsequente Dependency-Injection ohne globale Variablen oder Singletons, Verwendung von Value-Objects/Entities, sauberes Error-Handling und Logging, performanceorientierte Implementierung (Lazy Loading, Generatoren). Es ist eine zentrale Export-Komponente zu schaffen, die Schnittstellen für Datenlieferanten (Provider) definiert. HTML- und JSON-Exporte sollen strukturiert (analog Facebook) als ZIP bereitgestellt werden, mit indexbasiertem HTML-Verzeichnis, komponentenbasierten Unterordnern sowie ggf. base64-kodierten Bildern.

## TODO: Implementierung der Komponenten

### Profildaten (Provider: UserProfileProvider)

- **Datenquelle:** die Getter des ilObjUser.
- **User Defined Fields:** Über `ilUserDefinedFields::_getInstance()->getDefinitions()`.
- **Export:** Ein ExportGroup "Profile" mit Key-Values.

### Lernfortschritte (Provider: LearningProgressProvider)

**API:** `\ilTrQuery` ?

  ```php
  $lpStatus = \ilTrQuery::getObjectsDataForUser($userId, ...);
  foreach ($lpStatus as $item) {
      yield new ExportGroup("Course: " . $item['title'], [
          'status' => $item['status_text'],
          'percentage' => $item['percentage'],
          'last_access' => $item['last_access']
      ]);
  }
  ```

### Zertifikate (Provider: CertificateProvider)

**API:** `...` ?  
Frage: Müssen hier PDF-Dateien generiert oder kopiert werden?

### Badges (Provider: BadgeProvider)

**API:** `\ilBadgeHandler` ?  
Wenn Badges kleine Grafiken enthalten, könnten diese als Base64 in das HTML eingebettet werden.

### Foren (Provider: ForumProvider)

- **API:** `ilObjForum` / `ilForumPost` ?

---

---
