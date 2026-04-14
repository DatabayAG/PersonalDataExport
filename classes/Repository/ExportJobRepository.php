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

namespace ILIAS\Plugin\PersonalDataExport\Repository;

use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;

interface ExportJobRepository
{
    /**
     * @return ExportJob[]
     */
    public function findAll(?int $limit = null, ?int $offset = null, ?array $filter = null, ?string $order_column = null, ?string $order_direction = null): array;

    public function countAll(?array $filter = null): int;

    public function findById(int $id): ?ExportJob;

    public function delete(int $id): bool;

    public function updateJobStatus(ExportJob $job): void;

    public function update(ExportJob $job): void;
}
