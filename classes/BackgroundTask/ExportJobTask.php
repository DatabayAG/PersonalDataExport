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
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\Model\ExportFormat;
use ILIAS\Plugin\PersonalDataExport\Output\HtmlExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Output\JsonExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobDatabaseRepository;
use ilPersonalDataExportPlugin;

class ExportJobTask extends AbstractJob
{
    public function run(array $input, Observer $observer): Value
    {
        /** @var IntegerValue $job_id_value */
        $job_id_value = $input[0];
        $job_id = $job_id_value->getValue();

        global $DIC;
        $db = $DIC->database();
        $repository = new ExportJobDatabaseRepository($db);
        $job = $repository->findById($job_id);

        if ($job === null) {
            return $job_id_value;
        }

        $job->running();
        $repository->updateJobStatus($job);

        try {
            $personal_data_export_plugin = ilPersonalDataExportPlugin::getInstance();
            $filter_config = json_decode($job->getFilterConfig(), true);
            $providers_ids = $filter_config['providers'] ?? [];
            $start_date = isset($filter_config['start']) ? new \DateTimeImmutable($filter_config['start']) : new \DateTimeImmutable('1970-01-01');
            $end_date = isset($filter_config['end']) ? new \DateTimeImmutable($filter_config['end']) : new \DateTimeImmutable();

            $export_request = new ExportRequest(
                $job->getSubjectId(),
                $start_date,
                $end_date,
                ExportFormat::from($job->getFormat())
            );

            $collector = $personal_data_export_plugin->getProviderCollector();
            $export_groups = [];

            foreach ($providers_ids as $provider_id) {
                $provider = $collector->getProvider($provider_id);
                if ($provider) {
                    $export_groups[] = $provider->export($export_request);
                }
            }

            $filesystem = $DIC->filesystem()->storage();
            $storage_dir = "personal_data_export/job_" . $job_id;
            if (!$filesystem->hasDir($storage_dir)) {
                $filesystem->createDir($storage_dir);
            }

            if ($job->getFormat() === ExportFormat::JSON->value) {
                $formatter = new JsonExportFormatter($filesystem);
            } else {
                $formatter = new HtmlExportFormatter($filesystem);
            }

            $file_path = $formatter->format($export_groups, $storage_dir, $job_id);

            $job->finished($file_path);
            $repository->updateJobStatus($job);

        } catch (\Exception $e) {
            $job->failed();
            $repository->updateJobStatus($job);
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
