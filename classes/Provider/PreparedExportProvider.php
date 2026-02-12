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

use ILIAS\Data\DateFormat\DateFormat;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroupDateAttributeFactory;

abstract class PreparedExportProvider implements ExportProvider
{
    protected ExportGroupDateAttributeFactory $dateAttributeFactory;

    public function __construct(
        protected \ilDBInterface $db,
        protected \ilLanguage $lang,
        protected DateFormat $date_format,
        protected string $timezone,
        string $date_representation
    ) {
        $this->dateAttributeFactory = new ExportGroupDateAttributeFactory($date_format->toString(), $timezone, $date_representation);
    }

    protected function txt(string $topic): string
    {
        return $this->lang->txt($topic);
    }

    protected function formatDate(string $timestamp): string
    {
        $date_obj = new \ilDateTime($timestamp, IL_CAL_DATETIME, $this->timezone);
        return $date_obj->get(IL_CAL_FKT_DATE, $this->date_format->toString(), $this->timezone);
    }
}
