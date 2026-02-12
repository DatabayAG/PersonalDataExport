<?php

namespace ILIAS\Plugin\PersonalDataExport\DataTransferObject;

class ExportDateTime extends \DateTimeImmutable
{
    private function __construct(string $datetime = "now", ?\DateTimeZone $timezone = null)
    {
        parent::__construct($datetime, $timezone);
    }

    public static function fromSystemTimezone(string $datetime, string $format = 'Y-m-d H:i:s'): static|false
    {
        return static::createFromFormat($format, $datetime, new \DateTimeZone(date_default_timezone_get()));
    }

    public static function fromUtc(string $datetime, string $format = 'Y-m-d H:i:s'): static|false
    {
        return static::createFromFormat($format, $datetime, new \DateTimeZone("UTC"));
    }

    public static function fromLocalTimezone(
        string $datetime,
        \DateTimeZone $local_timezone,
        string $format = 'Y-m-d H:i:s'
    ): static|false
    {
        return static::createFromFormat($format, $datetime, $local_timezone);
    }

    public static function fromUnixTimestamp(int $timestamp): static
    {
        return new static('@'. $timestamp);
    }
}

