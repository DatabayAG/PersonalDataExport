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

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroupDateAttributeFactory;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;

abstract class PreparedExportProvider implements ExportProvider
{
    protected \ilLanguage $lng;
    protected ExportGroupDateAttributeFactory $daf;

    public function __construct(
        protected \ilDBInterface $db,
        protected ExportRequest $export_request
    )
    {
        $this->lng = $this->export_request->getLanguage();
        $this->daf = new ExportGroupDateAttributeFactory(
            $export_request->getDateFormat(),
            $export_request->getTimezone(),
            $export_request->getDateRepresentation()
        );
    }

    protected function formatDate(string $timestamp): string
    {
        $date_obj = new \ilDateTime($timestamp, IL_CAL_DATETIME, $this->export_request->getTimezone());
        return $date_obj->get(IL_CAL_FKT_DATE, $this->export_request->getDateFormat(), $this->export_request->getTimezone());
    }
}
