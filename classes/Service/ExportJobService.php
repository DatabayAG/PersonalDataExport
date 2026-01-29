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

namespace ILIAS\Plugin\PersonalDataExport\Service;

use ILIAS\DI\Container;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\Model\ExportFormat;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Output\HtmlExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Output\JsonExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobDatabaseRepository;
use ilPersonalDataExportPlugin;

class ExportJobService
{
    protected Container $dic;
    protected ilPersonalDataExportPlugin $plugin;
    protected ExportJobDatabaseRepository $repository;

    public function __construct(Container $dic, ilPersonalDataExportPlugin $plugin, ExportJobDatabaseRepository $repository)
    {
        $this->dic = $dic;
        $this->plugin = $plugin;
        $this->repository = $repository;
    }

    /**
     * @throws \Exception
     */
    public function runJob(ExportJob $job): void
    {
        $job->running();
        $this->repository->updateJobStatus($job);

        try {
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

            $collector = $this->plugin->getProviderCollector();
            $export_groups = [];

            foreach ($providers_ids as $provider_id) {
                $provider = $collector->getProvider($provider_id);
                if ($provider) {
                    $export_groups[] = $provider->export($export_request);
                }
            }

            $filesystem = $this->dic->filesystem()->storage();
            $storage_dir = "personal_data_export/job_" . $job->getId();
            if (!$filesystem->hasDir($storage_dir)) {
                $filesystem->createDir($storage_dir);
            }

            if ($job->getFormat() === ExportFormat::JSON->value) {
                $formatter = new JsonExportFormatter($filesystem);
            } else {
                $formatter = new HtmlExportFormatter($filesystem, $this->plugin);
            }

            $file_path = $formatter->format($export_groups, $storage_dir, $job->getId());

            $job->finished($file_path);
            $this->repository->updateJobStatus($job);

        } catch (\Exception $e) {
            $job->failed();
            $this->repository->updateJobStatus($job);
            throw $e;
        }
    }

    public function deleteJob(ExportJob $job): bool
    {
        $file_was_deleted = $this->deleteFiles($job);
        $id = $this->dic['plugin.pdat_exp.repository']->delete($job->getId());

        return is_int($id);
    }

    private function deleteFiles(ExportJob $job): bool
    {
        $file_path = $job->getFilePath();
        if (empty($file_path)) {
            return false;
        }

        $filesystem = $this->dic->filesystem()->storage();
        $data_dir = \ilFileUtils::getDataDir();

        $relative_path = ltrim(substr($file_path, strlen($data_dir)), '/');
        $dir = dirname($relative_path);

        if ($filesystem->has($relative_path) && $filesystem->hasDir($dir)) {
            //$filesystem->delete($relative_path);
            $filesystem->deleteDir($dir);
        }

        return true;
    }
}
