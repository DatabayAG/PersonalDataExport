<?php

namespace ILIAS\Plugin\PersonalDataExport\Factory;

use ILIAS\Plugin\PersonalDataExport\Element\ExportDateAttribute;
use ILIAS\Plugin\PersonalDataExport\Element\ExportDateTime;
use ILIAS\Plugin\PersonalDataExport\Model\Enum\ExportDateRepresentation;

class ExportDateAttributeFactory
{
    private string $format;
    private string $timezone;
    private ExportDateRepresentation $date_representation;

    public function __construct(string $format, string $timezone, ExportDateRepresentation $date_representation)
    {
        $this->format = $format;
        $this->timezone = $timezone;
        $this->date_representation = $date_representation;
    }

    public function create(string $key, ExportDateTime $value): ExportDateAttribute
    {
        return new ExportDateAttribute(
            $key,
            $value,
            $this->format,
            $this->timezone,
            $this->date_representation
        );
    }
}
