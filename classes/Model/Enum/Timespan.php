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

namespace ILIAS\Plugin\PersonalDataExport\Model\Enum;

use DateTimeImmutable;

enum Timespan: string
{
    case LAST_WEEK = 'last_week';
    case LAST_MONTH = 'last_month';
    case LAST_3_MONTHS = 'last_3_months';
    case LAST_6_MONTHS = 'last_6_months';
    case LAST_YEAR = 'last_year';
    case LAST_3_YEARS = 'last_3_years';
    case COMPLETE = 'complete';
    case CUSTOM = 'custom';

    /**
     * @return array{0: ?DateTimeImmutable, 1: ?DateTimeImmutable}
     */
    public function getDateRange(?DateTimeImmutable $custom_start = null, ?DateTimeImmutable $custom_end = null): array
    {
        $now = new DateTimeImmutable();

        return match ($this) {
            self::LAST_WEEK => [$now->modify('-1 week'), $now],
            self::LAST_MONTH => [$now->modify('-1 month'), $now],
            self::LAST_3_MONTHS => [$now->modify('-3 months'), $now],
            self::LAST_6_MONTHS => [$now->modify('-6 months'), $now],
            self::LAST_YEAR => [$now->modify('-1 year'), $now],
            self::LAST_3_YEARS => [$now->modify('-3 years'), $now],
            self::CUSTOM => [$custom_start, $custom_end],
            self::COMPLETE => [null, null],
        };
    }

    public function getLabelKey(): string
    {
        return 'pdat_exp_timespan_' . $this->value;
    }
}
