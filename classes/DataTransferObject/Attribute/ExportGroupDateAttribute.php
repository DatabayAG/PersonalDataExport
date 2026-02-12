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

namespace ILIAS\Plugin\PersonalDataExport\DataTransferObject;

class ExportGroupDateAttribute implements ExportGroupAttribute
{
    public function __construct(
        public string $key,
        public ExportDateTime $value,
        public string $format = 'Y-m-d',
        public string $timezone = 'UTC'
    ) {}

    public function getValue(): string
    {
        return $this->value->setTimezone(new \DateTimeZone($this->timezone))->format($this->format);
    }

    public function getKey(): string
    {
        return $this->key;
    }
}
