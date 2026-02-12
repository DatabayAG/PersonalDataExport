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

use ILIAS\Plugin\PersonalDataExport\Model\ExportFormat;

class ExportRequest {
    public function __construct(
        public int $targetUserId,
        public \DateTimeImmutable $dateStart,
        public \DateTimeImmutable $dateEnd,
        public ExportFormat $format,
        public string $dateRepresentation
    ) {}

    public function getTargetUserId(): int
    {
        return $this->targetUserId;
    }

    public function getTargetUser(): ?\ilObjUser
    {
        return null;
    }

    public function getDateStart(): \DateTimeImmutable
    {
        return $this->dateStart;
    }

    public function getDateEnd(): \DateTimeImmutable
    {
        return $this->dateEnd;
    }

    public function getFormat(): ExportFormat
    {
        return $this->format;
    }

    public function getDateRepresentation(): string
    {
        return $this->dateRepresentation;
    }
}
