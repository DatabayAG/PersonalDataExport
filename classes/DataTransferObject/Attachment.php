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

class Attachment
{
    public function __construct(
        public string $sourceAbsolutePath,
        public string $targetFileName
    ) {}

    public function __toString(): string
    {
        return $this->targetFileName;
    }

    public function getSourceAbsolutePath(): string
    {
        return $this->sourceAbsolutePath;
    }

    public function getTargetFileName(): string
    {
        return $this->targetFileName;
    }
}
