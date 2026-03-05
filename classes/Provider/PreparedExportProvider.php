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

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportDateAttributeFactory;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportLanguageAttributeFactory;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;

abstract class PreparedExportProvider implements ExportProvider
{
    protected \ilLanguage $lng;
    protected ExportDateAttributeFactory $daf;
    protected ExportLanguageAttributeFactory $laf;

    public function __construct(
        protected \ilDBInterface $db,
        protected \ilLogger $logger,
        protected ExportRequest $export_request
    )
    {
        $this->lng = $this->export_request->getLanguage();
        $this->lng->loadLanguageModule('meta');

        $this->daf = new ExportDateAttributeFactory(
            $export_request->getDateFormat(),
            $export_request->getTimezone(),
            $export_request->getDateRepresentation()
        );

        $this->laf = new ExportLanguageAttributeFactory(
            $this->export_request->getExportFormat(),
            $this->lng
        );
    }

    protected function createGroup(string $title): ExportGroup
    {
        return new ExportGroup($title, $this->daf, $this->laf);
    }
}
