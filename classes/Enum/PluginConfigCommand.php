<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

namespace ILIAS\Plugin\PersonalDataExport\Enum;

enum PluginConfigCommand: string
{
    case SHOW_EXPORT_REQUESTS = "showExportRequests";
    case SHOW_CREATE_EXPORT_REQUEST = "showCreateExportRequest";
    case SAVE_CREATE_EXPORT_REQUEST = "saveCreateExportRequest";
    case DELETE_EXPORT_REQUEST = "deleteExportRequest";
    case MULTI_DELETE_EXPORT_REQUEST = "multiDeleteExportRequest";
    case DOWNLOAD_EXPORT_REQUEST = "downloadExportRequest";
    case MAIL_EXPORT_REQUEST = "mailExportRequest";
}
