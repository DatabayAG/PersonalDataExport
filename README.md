# Personal Data Export

A plugin to provide an interface to export personal data in ILIAS (GDPR/DSGVO compliance).

It allows global administrators to generate a customized and comprehensive export
of a user's personal data stored within ILIAS. The export can be customized to include a specific
date range and a collection of data providers (e.g. user profile, learning progress, badges, ...).

Developers can easily implement their own data providers to include additional data in the export.

## Requirements

| Component | Version(s)                                                                                           | Link                      |
|-----------|------------------------------------------------------------------------------------------------------|---------------------------|
| PHP       | ![](https://img.shields.io/badge/8.1-blue.svg) ![](https://img.shields.io/badge/8.2-blue.svg)        | [PHP](https://php.net)    |
| ILIAS     | ![](https://img.shields.io/badge/9-orange.svg) to ![](https://img.shields.io/badge/9.999-orange.svg) | [ILIAS](https://ilias.de) |

---

## Table of contents

- [Overview](https://www.google.com/url?sa=E&q=#overview)
- [Installation](https://www.google.com/url?sa=E&q=#installation)
- [Usage](https://www.google.com/url?sa=E&q=#usage)
- [Supported Data Types](https://www.google.com/url?sa=E&q=#supported-data-types)
- [Developer Guide](https://www.google.com/url?sa=E&q=#developer-guide)
  - [Implementing a Provider](https://www.google.com/url?sa=E&q=#implementing-a-provider)
  - [The ExportGroup DTO](https://www.google.com/url?sa=E&q=#the-exportgroup-dto)
- [Security & Retention](https://www.google.com/url?sa=E&q=#security--retention)
- [TODO](#todo)

---

## Installation

- Clone this repository to `Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/`
- Install the Composer dependencies:
  ```bash
  cd Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/PersonalDataExport
  composer install --no-dev
  ```
- Login to ILIAS with an administrator account.
- Select the menu **Administration** → **Extending ILIAS** → **Plugins**.
- Search for the **PersonalDataExport** plugin and choose **Install** from the **Actions** drop-down.
- Choose **Activate** from the **Actions** dropdown.
- Click **Configure** to access the export dashboard.

---

## Usage

- Open the plugin configuration. You will see a list of past exports.
- Click "Create Export" to initiate a new export.
- select a user, a format and a date range.
- Check the boxes for the components you want to include.
- Save the configuration. You will receive an email notification once the export is ready for download.

---

## Developer Guide

Other ILIAS components or plugins can register as a **Provider** to add their data to the export file.
Data is created in a tree-like structure.

### Implementing a Provider

Inside `classes` create a folder `Export`.
Create a provider class implementing `ILIAS\Plugin\PersonalDataExport\Provider\ExportProviderInterface`.

Let's assume we want to implement a "UserDataProvider" to export personal data of a specific user.
For this example we assume the user can customize two types of data in their profile:
- Personal information: name and birthdate
- Contact information: postal address and phone number
The postal address can be further split into street, zip code and city.

That means we create a main node "UserProfile" with two sub-nodes "Personal Data" and "Contact Info". 
And "Contact Info" contains the sub-node "Postal Address".

```PHP
namespace ILIAS\User\Export;

use ILIAS\Plugin\PersonalDataExport\Provider\ExportProvider;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroupAttribute;

class UserProfileExportProvider implements ExportProvider
{
    public function getProviderId(): string
    {
        return 'user_profile';
    }

    public function getProviderName(\ilLanguage $lng): string
    {
        return "Profile Data";
    }

    public function export(ExportRequest $request): ExportGroup
    {
        $user = new \ilObjUser($request->getTargetUserId());
        
        // Create a root node
        $group = new ExportGroup("Profile Data");

        // Create the first sub-node for "personal data"
        $personal_data = new ExportGroup('Personal Data');
        $personal_data->addAttribute(new ExportGroupAttribute('name', $user->getName()));
        $personal_data->addAttribute(new ExportGroupAttribute('birthday', $user->getBirthday()));
        // Now we add the "personal data" node to the root node
        $group->addSubGroup($personal_data);

        // Create the second sub-node for "contact data"
        $contact_data = new ExportGroup('Contact Data');
        $contact_data->addAttribute(new ExportGroupAttribute('phone', $user->getPhone()));
        
        // Create a sub-sub-node for the "postal address"
        $postal_address = new ExportGroup('Postal Address');
        $postal_address->addAttribute(new ExportGroupAttribute('street', $user->getStreet()));
        $postal_address->addAttribute(new ExportGroupAttribute('zipcode', $user->getZipCode()));
        $postal_address->addAttribute(new ExportGroupAttribute('city', $user->getCity()));
        // Add the "postal address" node to the contact node
        $contact_data->addSubGroup($postal_address);
        
        // Now we add the "contact" node to the root node
        $group->addSubGroup($contact_data);

        return $group;
    }
}

```

Providers get automatically collected during the ILIAS setup run process.

---

## Additional Information

- **Cleanup:** A Cron-Job automatically deletes export files and database entries **7 days** after generation.

## ToDo

- **Zugriffsrechte für Routen und Exporte**
  - [x] Action/Command-Methoden (globaler Administrator mit Berechtigung, die Plugin-Administration aufzurufen)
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
