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

namespace ILIAS\Plugin\PersonalDataExport\BackgroundTask;

use ILIAS\BackgroundTasks\Implementation\Tasks\AbstractJob;
use ILIAS\BackgroundTasks\Implementation\Values\ScalarValues\IntegerValue;
use ILIAS\BackgroundTasks\Observer;
use ILIAS\BackgroundTasks\Types\SingleType;
use ILIAS\BackgroundTasks\Types\Type;
use ILIAS\BackgroundTasks\Value;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobDatabaseRepository;
use ILIAS\Plugin\PersonalDataExport\Service\ExportJobService;

class ExportJobTask extends AbstractJob
{
    public function run(array $input, Observer $observer): Value
    {
        /** @var IntegerValue $job_id_value */
        $job_id_value = $input[0];
        $job_id = $job_id_value->getValue();

        global $DIC;

        /** @var ExportJobService $service */
        $service = $DIC['plugin.pdat_exp.service'];

        /** @var ExportJobDatabaseRepository $repository */
        $repository = $DIC['plugin.pdat_exp.repository'];


        $job = $repository->findById($job_id);

        if ($job === null) {
            return $job_id_value;
        }

        try {
            $service->runExportJob($job);
        } catch (\Exception $e) {
            throw $e;
        }

        return $job_id_value;
    }

    public function isStateless(): bool
    {
        return false;
    }

    public function getExpectedTimeOfTaskInSeconds(): int
    {
        return 60;
    }

    public function getInputTypes(): array
    {
        return [
            new SingleType(IntegerValue::class),
        ];
    }

    public function getOutputType(): Type
    {
        return new SingleType(IntegerValue::class);
    }
}
