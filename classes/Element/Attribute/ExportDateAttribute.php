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

use DateTimeInterface;
use DateTimeZone;
use ILIAS\Plugin\PersonalDataExport\Element\Visitor\ExportVisitor;
use ILIAS\Plugin\PersonalDataExport\Model\Enum\ExportDateRepresentation;

class ExportDateAttribute implements ExportAttribute
{
    public function __construct(
        public string $key,
        public ExportDateTime $value,
        public string $format = 'Y-m-d',
        public string $timezone = 'UTC',
        public ExportDateRepresentation $date_representation = ExportDateRepresentation::UTC
    ) {
    }

    public function getValue(): string
    {
        if ($this->date_representation === ExportDateRepresentation::UTC) {
            return $this->value->setTimezone(new DateTimeZone($this->timezone))->format(DateTimeInterface::ATOM);
        }

        $user_time = $this->value->setTimezone(new DateTimeZone($this->timezone))->format($this->format);
        $utc_time = $this->value->setTimezone(new DateTimeZone('UTC'))->format(DateTimeInterface::ATOM);

        return $user_time . ' (' . $utc_time . ')';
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
