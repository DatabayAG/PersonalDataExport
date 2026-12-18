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

<!-- TOC -->
* [Personal Data Export](#personal-data-export)
    * [Requirements](#requirements)
    * [Overview](#overview)
    * [Installation](#installation)
    * [Usage](#usage)
    * [Additional Information](#additional-information)
    * [Developer Guide](#developer-guide)
        * [Implementing a Provider](#implementing-a-provider)
            * [1. Create the Provider Class](#1-create-the-provider-class)
            * [2. Available Tools and Data Objects](#2-available-tools-and-data-objects)
                * [ExportGroup](#exportgroup)
                * [Attributes](#attributes)
                * [Date Attributes](#date-attributes)
                * [Attribute Headings](#attribute-headings)
                * [Attachments](#attachments)
                * [Sub-Groups](#sub-groups)
    * [Mögliche Erweiterungen](#mögliche-erweiterungen)
<!-- TOC -->

---

## Overview

This plugin addresses the data subject's right of access (GDPR Art. 15). It allows global administrators to generate a comprehensive export of a user's personal data stored within ILIAS.

Features for developers:
- **Provider-Interface**: Developers can easily implement their own data providers to include additional data from their Component or Plugin in the export.
- **Tree-like Data Structure**: Provides a structured way to organize and present data in the export.
- **Helper-Methods**: Provides helper methods to format dates, add attachments and formatting the export data to their liking.
  
Features for users:
- **Formats:** Exports data as **HTML** (human-readable website in a ZIP) or **JSON** (machine-readable).
- **Filtering:** Select specific data categories (Providers) and date ranges.
- **Asynchronous Processing:** Uses Cron-jobs to handle large datasets without timeouts.

---

## Installation

- Clone this repository to `Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/`.
- Install the Composer dependencies in this newly created Plugin directory (`composer install --no-dev`).
- Run an ILIAS setup once to generate an `artifacts` file.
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

## Additional Information

- **Cleanup:** A Cron-Job automatically deletes export files and database entries **7 days** after generation.

---

## Developer Guide

Other ILIAS components or plugins can register as a **Provider** to add their data to the export file. Data is organized in a hierarchical tree-like structure.

### Implementing a Provider

#### 1. Create the Provider Class

Create a new PHP class that extends `ILIAS\Plugin\PersonalDataExport\Provider\PreparedExportProvider` inside your component's `classes/Export/` directory.

No further configuration is required. During the ILIAS setup process, an artifact with all the available providers is automatically generated
into `.../PersonalDataExport/artifacts/pdat_exp_providers.php`.

```php
namespace Your\Namespace\Export;

use ILIAS\Plugin\PersonalDataExport\Provider\PreparedExportProvider;

class YourComponentExportProvider extends PreparedExportProvider
{
    /** Unique ID of the provider (e.g. "learning_progress" or "plugin_ext_cert"). */
    public static function getProviderId(): string
    {
        return 'your_component_unique_name';
    }

    /** Translated name of this provider to be displayed in the export form. */
    public static function getProviderName(\ilLanguage $lng): string
    {
        return $lng->txt('your_component_name_lang_var');
    }

    /** Returns the tree-like structured export data. */
    public function export(): ExportGroup
    {
        $group = $this->createGroup(self::getProviderName($this->lng));

        // add data structures and return it
        return $group;
    }
}
```

#### 2. Available Tools and Data Objects

When extending `PreparedExportProvider`, you have access to:

*   `$this->lng`: The `ilLanguage` selected for the export.
*   `$this->db`: An instance of `ilDBInterface`.
*   `$this->export_request`: An `ExportRequest` DTO containing:
    *   `getTargetUser()`: The user whose data is being exported.
    *   `getInitiatorUser()`: The user who initiated the export.
    *   `getDateStart()` / `getDateEnd()`: `DateTimeImmutable` objects to filter the export data by date.
    *   `getLanguage()`: The `ilLanguage` selected for the export (same as `$this->lng`).
*   `$this->createGroup(string $title)`: Creates a new `ExportGroup` pre-configured with the date factory.

##### ExportGroup

A group is a node in the export tree that can contain attributes, attachments, and sub-groups.
```php
$group = $this->createGroup($this->lng->txt('example_group'));
```

##### Attributes

String attributes represent a single piece of exported data like the users' phone number or a message sent into a chat.
```php
$group->addStringAttribute($this->lng->txt('login'), $user->getLogin());
$group->addStringAttribute($this->lng->txt('language'), $user->getLanguage());

```

![attributes.png](docs/images/attributes.png)

##### Date Attributes

Dates should be added as specific date attributes using an instance of `ExportDateTime`:
```php
$date = ExportDateTime::fromUnixTimestamp($user->getCreateDate());
$group->addDateAttribute($this->lng->txt('create_date'), $date);

$date2 = ExportDateTime::fromSystemTimezone($user->getLastLogin());
$group->addDateAttribute($this->lng->txt('last_login'), $date2);
```
The `ExportDateTime` class is a simple wrapper around `DateTimeImmutable` that respects the user's timezone and format preferences.
It has helper methods like `fromUnixTimestamp`, `fromSystemTimezone`, and `fromLocalTimezone` 
to handle all the date formatting that can occur in ILIAS data.

![dates.png](docs/images/dates.png)

##### Attribute Headings

Headings can be added in between attributes to visually separate them. A title is optional:
```php
$group->addHeading($this->lng->txt('info'));
$group->addStringAttribute(...);
$group->addStringAttribute(...);
$group->addHeading($this->lng->txt('status'));
$group->addDateAttribute(...);
$group->addDateAttribute(...);
```

![divider.png](docs/images/divider.png)

##### Attachments

To add an attachment to the export, create an instance of `ImageAttachment` and add it to the group:
```php
$image_att = ImageAttachment::fromBase64String($base64, $label);
$group->addImageAttachment($attachment);

$image_att = ImageAttachment::fromFilePath($path, $label);
$group->addImageAttachment($attachment);

$pdf_att = PdfAttachment::fromBase64String($base64, $label);
$group->addPdfAttachment($pdf_att);

$file_att = FileAttachment::fromFilePath($path, $label);
$group->addFileAttachment($attachment);
```

![pdf.png](docs/images/pdf.png)
![image.png](docs/images/image.png)

##### Sub-Groups

Adding sub-groups is done by creating a new Group and adding it to the parent group:
```php
$sub_group = $this->createGroup("Sub-Group Title");
$group->addSubGroup($sub_group);
```
Sub-groups added via `addSubGroup()` automatically inherit the date factory from the parent group.

---

## Mögliche Erweiterungen

- [ ] Exporte für Benutzer: Ein Nutzerprofil soll den eigenen Datenexport initiieren können (Keine dritte Stelle - der Administrator).
- [ ] Partitionierung: Exporte werden in mehrere Prozesse aufgeteilt um die Auslastung zu verringern
- [ ] User-Autocomplete: Ab ILIAS 10 gibt es ein Kitchen-Sink-Element für das Autocomplete von Benutzern.

