<?php

namespace ILIAS\Plugin\PersonalDataExport\Element;

use DateTimeImmutable;
use DateTimeZone;

class ExportDateTime extends DateTimeImmutable
{
    private function __construct(string $datetime = "now", ?DateTimeZone $timezone = null)
    {
        parent::__construct($datetime, $timezone);
    }

    public static function fromSystemTimezone(string $datetime, string $format = "Y-m-d H:i:s"): static|false
    {
        $dt = parent::createFromFormat($format, $datetime, new DateTimeZone(date_default_timezone_get()));
        if (!$dt) {
            return false;
        }
        return new static($dt->format("Y-m-d H:i:s"), $dt->getTimezone());
    }

    public static function fromUtc(string $datetime, string $format = "Y-m-d H:i:s"): static|false
    {
        $dt = parent::createFromFormat($format, $datetime, new DateTimeZone("UTC"));
        if (!$dt) {
            return false;
        }
        return new static($dt->format("Y-m-d H:i:s"), $dt->getTimezone());
    }

    public static function fromLocalTimezone(
        string $datetime,
        DateTimeZone $local_timezone,
        string $format = "Y-m-d H:i:s"
    ): static|false {
        $dt = parent::createFromFormat($format, $datetime, $local_timezone);
        if (!$dt) {
            return false;
        }
        return new static($dt->format("Y-m-d H:i:s"), $dt->getTimezone());
    }

    public static function fromUnixTimestamp(int $timestamp): static
    {
        return new static("@" . $timestamp);
    }
}
