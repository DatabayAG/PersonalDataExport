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
- 

## Aufgabe

Ein ILIAS-Plugin, um Betroffenenrechte nach DSGVO (GDPR) umzusetzen. In der ersten Ausbaustufe soll ein globaler Administrator über die Plugin-Verwaltung persönliche Daten eines bestimmten Benutzerkontos exportieren können. Dazu gehört eine Benutzeroberfläche mit Suchfeld (Autocomplete/Type-Ahead) zum Finden von Benutzerkonten, Auswahl des Zeitraums und Formats (HTML oder JSON) sowie auswählbaren Komponenten (z. B. Profildaten, Lernfortschritt, Zertifikate, Badges, Forenbeiträge).

Der Exportprozess läuft im Hintergrund (über BackgroundTasks/Cron-Jobs) und informiert den Initiator per E-Mail oder Notification über Abschluss und Löschfrist (7 Tage). Die Exporte können anschließend heruntergeladen, gelöscht oder im ILIAS-Mail-System an den betroffenen Nutzer gesendet werden. Eine tabellarische Übersicht mit Filter-, Sortier- und Paginierungsfunktionen zeigt alle Exporte samt Metadaten (Benutzername, Erstellungsdatum, Format, Zeitraum, Größe).

Technisch gelten hohe Anforderungen: Zugriffsschutz aller Aktionen und Dateien, Nutzung aktueller ILIAS-APIs, PHP 8.1 und ILIAS ≥ 9, konsequente Dependency-Injection ohne globale Variablen oder Singletons, Verwendung von Value-Objects/Entities, sauberes Error-Handling und Logging, performanceorientierte Implementierung (Lazy Loading, Generatoren). Es ist eine zentrale Export-Komponente zu schaffen, die Schnittstellen für Datenlieferanten (Provider) definiert. HTML- und JSON-Exporte sollen strukturiert (analog Facebook) als ZIP bereitgestellt werden, mit indexbasiertem HTML-Verzeichnis, komponentenbasierten Unterordnern sowie ggf. base64-kodierten Bildern.

## Umsetzung Plugin

### Grundstruktur von `PersonalDataExport`

- classes
    - Provider
        - ExportProvider.php `Interface`
        - ProviderCollector.php `Sammelt registrierte Provider ein`
    - Repository
        - ExportJobRepository.php `Interface`
        - ExportJobDatabaseRepository.php `Implementierung`
    - Model
        - ExportJob.php `Entity`
        - JobStatus.php `Enum`
    - DTO
        - ExportRequest.php `Filterdaten: Wer, wann, welches Format`
        - ExportGroup.php `Container für Provider-Daten (Daten aus Profil, Forum...)`
    - Exception
        - ExportException.php `Platzhalter für ggf. benötigte Exceptions...`
    - Output
        - Formatter.php `Interface`
        - JsonFormatter.php `Wandelt ExportGroup in JSON um`
        - HtmlFormatter.php `Wandelt ExportGroup in HTML um`
    - Filesystem
        - ZipBuilder.php `Erstellt ZIP aus einem Verzeichnis`
    - BackgroundTask
        - ExportJobTask.php `Asynchroner Export`
    - Cron
        - ExportJobCleanupCron.php `Abgelaufene Exports aufräumen`

### Das Provider-Interface

Jedes Modul, das Daten exportieren will, muss dieses Interface implementieren.

```php
namespace ILIAS\Plugin\PersonalDataExport\Provider;

use ILIAS\Plugin\PersonalDataExport\Domain\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\Domain\ExportGroup;

interface ExportProvider
{
    /**
     * Eindeutige ID des Providers (z.B. "core_user_profile" oder "plugin_xy_cert")
     */
    public function getProviderId(): string;

    /**
     * Anzeigename für die Checkbox in der UI
     */
    public function getProviderName(\ilLanguage $lng): string;

    /**
     *  Liefert Export-Daten zurück.
     * 
     * @return ExportGroup
     */
    public function export(ExportRequest $request): ExportGroup;
}
```

### 2.2 DTOs

**ExportRequest:**  
Kapselt die beim Export eingestellten Filter.

```php
readonly class ExportRequest {
    public function __construct(
        public int $targetUserId,
        public \DateTimeImmutable $dateStart,
        public \DateTimeImmutable $dateEnd,
        public string $format // 'json' | 'html' - hier ggf. ein Enum verwenden 
    ) {}
}
```

**ExportGroup:**  
z.B. "Profil Daten" oder "Forum Postings".

```php
class ExportGroup {
    public function __construct(
        public readonly string $title,  // z.B. "Beitrag im Kurs A"
        private array $attributes = [], // Key-Value Paare (Das sind die Nodes/"Blätter" vom Export-Tree/-Baum)
        private array $subGroups = [],  // Verschachtelung ermöglichen
        private array $attachments = [] // Dateipfade der Anhänge
    ) {}
    
    public function addAttribute(string $key, mixed $value): self
    public function addSubGroup(ExportGroup $group): self
    public function addAttachment(string $sourceAbsolutePath, string $targetFileName): self
}
```

```php
$profileGroup = new ExportGroup('profile_v2');

$nameGroup = new ExportGroup('name');
$nameGroup
    ->addAttribute('full_name', 'Michael Jansen')
    ->addAttribute('first_name', 'Michael')
    ->addAttribute('last_name', 'Jansen');
$profileGroup->addSubGroup($nameGroup);

$emailCurrentGroup = new ExportGroup('emails');
$emailCurrentGroup
    ->addAttribute('1', 'xxx@googlemail.com')
    ->addAttribute('2', 'yyy@web.de');

$emailPreviousGroup = new ExportGroup('previous_emails');
$emailPreviousGroup->addAttribute('0', 'zzz7@facebook.com');

$emailGroup = new ExportGroup('emails');
$emailGroup
    ->addSubGroup($emailCurrentGroup)
    ->addSubGroup($emailPreviousGroup);

$profileGroup->addSubGroup($emailGroup);

$bdayGroup = new ExportGroup('birthday');
$bdayGroup
    ->addAttribute('year', 1234)
    ->addAttribute('month', 1)
    ->addAttribute('day', 1);
$rootGroup->addSubGroup($bdayGroup);

$genderGroup = new ExportGroup('gender');
$genderGroup
    ->addAttribute('gender_option', 'MALE')
    ->addAttribute('pronoun', 'MALE');
$rootGroup->addSubGroup($genderGroup);

$previousNamesGroup = new ExportGroup('previous_names');
$rootGroup->addSubGroup($previousNamesGroup);

$otherNamesGroup = new ExportGroup('other_names');
$rootGroup->addSubGroup($otherNamesGroup);

$currentCityGroup = new ExportGroup('current_city');
$currentCityGroup->addAttribute('name', 'Alsdorf');
$currentCityGroup->addAttribute('timestamp', 0);
$rootGroup->addSubGroup($currentCityGroup);

$hometownGroup = new ExportGroup('hometown');
$currentCityGroup->addAttribute('name', 'Alsdorf');
$currentCityGroup->addAttribute('timestamp', 0);
$rootGroup->addSubGroup($hometownGroup);
```

### 2.3 Registrierung von Providern und "Provider Discovery"

- Entweder: `\ILIAS\Setup\ImplementationOfInterfaceFinder`
- Oder: durch eine Art Service-Tagging in der **services.xml**

Das Plugin scannt beim Start (mit cache?) alle registrierten Klassen.

---

## 3. Datenbank-Schema

Status der asynchronen Jobs:

**Tabelle:** `pdat_exp_jobs`

| Column             | Typ      | Beschreibung                               |
|--------------------|----------|--------------------------------------------|
| `id`               | INT (PK) | Auto Increment                             |
| `initiator_usr_id` | INT      | Wer hat den Export gestartet?              |
| `subject_usr_id`   | INT      | Wessen Daten werden exportiert?            |
| `status`           | TEXT     | 'pending', 'running', 'finished', 'failed' |
| `format`           | TEXT     | 'html', 'json'                             |
| `created_at`       | DATETIME | Erstellungsdatum (in UTC)                  |
| `finished_at`      | DATETIME | Abschlussdatum (in UTC)                    |
| `file_path`        | TEXT     | Relativer Pfad                             |
| `filter_config`    | JSON     | Ausgewählte Provider & Zeitraum            |

---

## 4. Implementierung

### Background Task

```php
class ExportExecutionTask extends SomeBackendTask {
    public function __construct(
        private ProviderRegistry $registry,
        private JobRepository $jobRepo,
        private ZipBuilder $zipBuilder,
        private Notifier $notifier
    ) {}

    public function run(array $input, Observer $observer): mixed {
        $jobId = $input[0];
        $job = $this->jobRepo->find($jobId);
        $this->jobRepo->setStatus($jobId, 'running');

        try {
            // Temp Verzeichnis erstellen
            $tmpDir = $this->zipBuilder->createTempDir();
            
            foreach ($job->getSelectedProviders() as $providerId) {
                $provider = $this->registry->getProvider($providerId);
                
                // Generator iterieren
                foreach ($provider->export($job->getRequest()) as $exportGroup) {
                    
                    // Formatierung (Strategy Pattern: JsonFormatter oder HtmlFormatter)
                    $this->formatter->writeToDisk($tmpDir, $provider->getId(), $exportGroup);
                }
            }

            // ZIP builden
            $zipPath = $this->zipBuilder->closeAndZip($tmpDir);
            
            // Job aktualisieren
            $job->setFile($zipPath);
            $this->jobRepo->save($job);
            
            // Benachrichtigung
            $this->notifier->sendSuccessMail($job);

        } catch (\Throwable $e) {
            $this->jobRepo->markFailed($jobId, $e);
            $this->logger->error("Export failed: " . $e->getMessage());
        }
        
        return true;
    }
}
```

### 4.4 Formatierung (HTML oder JSON)

- **JSON:** Die DTO-Struktur (ExportGroup) wird rekursiv zu Arrays gewandelt und als `.json` gespeichert.
  Ordnerstruktur: `data/{provider_id}/data.json`
- **HTML:**
    - verwendung der ILIAS-Template-Engine
    - `index.html`: Inhaltsverzeichnis aller Provider
    - `{provider_id}/index.html`: Liste der Einträge eines bestimmten Providers
    - Assets (CSS/Bilder) liegen in der ZIP
    - Base64 Encoding für kleine Bilder? große Anhänge sollten immer physisch im ZIP liegen und relativ verlinkt werden

### 4.5 Filesystem

- Speicherort noch zu entscheiden ...
- Download nur über eine Route, die prüft:
    - Ist User Global Admin?
    - Ist User der Initiator?
    - `\ILIAS\FileDelivery\Delivery` um die Datei auszuliefern

---

## 5. Implementierung der Komponenten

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

## 6. Cron-Job

`ExportCleanupJob extends ilCronJob`

- **Logik:**
    - `SELECT \* FROM pdat_exp_jobs WHERE finished_at < NOW() - INTERVAL 7 DAY`
    - Löscht Datei vom Filesystem
    - Löscht Eintrag aus DB
- Läuft Täglich einmal

---
