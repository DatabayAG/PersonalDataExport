<?php

/******************************************************************************
 *
 * This file is part of ILIAS, a powerful learning management system.
 *
 * ILIAS is licensed with the GPL-3.0, you should have received a copy
 * of said license along with the source code.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 *      https://www.ilias.de
 *      https://github.com/ILIAS-eLearning
 *
 *****************************************************************************/

declare(strict_types=1);

namespace ILIAS\Plugin\PersonalDataExport\Provider;

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;

interface ExportProvider
{
    /**
     * Unique ID of the provider (e.g. "core_user_profile" or "plugin_xy_cert")
     */
    public function getProviderId(): string;

    /**
     * Name of the provider to be displayed in the UI
     */
    public function getProviderName(\ilLanguage $lng): string;

    /**
     *  Returns export data.
     */
    public function export(\ilDBInterface $db, ExportRequest $request, \ilLanguage $lng): ExportGroup;
}
