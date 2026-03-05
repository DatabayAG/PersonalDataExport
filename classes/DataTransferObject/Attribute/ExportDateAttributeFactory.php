<?php

namespace ILIAS\Plugin\PersonalDataExport\DataTransferObject;

class ExportDateAttributeFactory
{
    private string $format;
    private string $timezone;
    private ExportDateRepresentation $dateRepresentation;

    public function __construct(string $format, string $timezone, ExportDateRepresentation $dateRepresentation)
    {
        $this->format = $format;
        $this->timezone = $timezone;
        $this->dateRepresentation = $dateRepresentation;
    }

    public function create(string $key, ExportDateTime $value): ExportDateAttribute
    {
        return new ExportDateAttribute(
            $key,
            $value,
            $this->format,
            $this->timezone,
            $this->dateRepresentation
        );
    }
}
