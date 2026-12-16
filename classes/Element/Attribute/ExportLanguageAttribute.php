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

namespace ILIAS\Plugin\PersonalDataExport\Element;

use ILIAS\Plugin\PersonalDataExport\Element\Visitor\ExportVisitor;
use ILIAS\Plugin\PersonalDataExport\Model\Enum\ExportFormat;
use ilLanguage;

class ExportLanguageAttribute implements ExportAttribute
{
    public function __construct(
        private readonly string $key,
        private readonly ilLanguage $value,
        private readonly ExportFormat $format,
        private readonly ilLanguage $lng_to_translate_to
    ) {
    }

    public function getValue(): string
    {
        if ($this->format === ExportFormat::HTML) {
            return $this->lng_to_translate_to->txt('meta_l_' . $this->value->getLangKey());
        }

        return $this->value->getLangKey();
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function accept(ExportVisitor $visitor): mixed
    {
        return $visitor->visitAttribute($this);
    }
}
