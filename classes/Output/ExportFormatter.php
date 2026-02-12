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

namespace ILIAS\Plugin\PersonalDataExport\Output;

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;

interface ExportFormatter
{
    /**
     * @param ExportGroup[] $groups
     * @param string $storage_dir
     * @param int $job_id
     * @return string Final ZIP file path
     */
    public function formatAndZip(array $groups, string $storage_dir, int $job_id, string $date_string): string;
}
