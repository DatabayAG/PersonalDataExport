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

namespace ILIAS\Plugin\PersonalDataExport\Factory;

use ILIAS\Plugin\PersonalDataExport\Element\ExportLanguageAttribute;
use ILIAS\Plugin\PersonalDataExport\Model\Enum\ExportFormat;
use ilLanguage;

class ExportLanguageAttributeFactory
{
    public function __construct(
        private readonly ExportFormat $format,
        private readonly ilLanguage $lng_to_translate_to
    ) {
    }

    public function create(string $key, ilLanguage $value): ExportLanguageAttribute
    {
        return new ExportLanguageAttribute(
            $key,
            $value,
            $this->format,
            $this->lng_to_translate_to
        );
    }
}
