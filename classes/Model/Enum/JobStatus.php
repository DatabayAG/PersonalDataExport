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

use ilPersonalDataExportPlugin;

enum JobStatus: string
{
    case PENDING = 'pending';
    case RUNNING = 'running';
    case FINISHED = 'finished';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';

    public static function getStatuses(): array
    {
        return array_map(static fn (JobStatus $s) => $s->value, self::cases());
    }

    public function getTranslation(): string
    {
        return ilPersonalDataExportPlugin::getInstance()->txt('pdat_exp_status_' . $this->value);
    }

    public static function getStatusesWithLabel(): array
    {
        return array_combine(
            self::getStatuses(),
            array_map(static fn (JobStatus $s) => $s->getTranslation(), self::cases())
        );
    }
}
