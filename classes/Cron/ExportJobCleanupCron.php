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

namespace ILIAS\Plugin\PersonalDataExport\Cron;

use ilCronJob;
use ilCronJobResult;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobDatabaseRepository;
use ilPersonalDataExportPlugin;
use ILIAS\Cron\Schedule\CronJobScheduleType;
use ILIAS\DI\Container;
use ilLogger;

final class ExportJobCleanupCron extends ilCronJob
{
    public const ID = 'pdat_exp_export_job_cleanup';

    protected Container $dic;
    protected ilPersonalDataExportPlugin $plugin;
    protected ilLogger $logger;
    protected ExportJobDatabaseRepository $repository;

    public function __construct(Container $dic)
    {
        $this->dic = $dic;
        $this->logger = $dic['plugin.pdat_exp.logger'];
        $this->repository = $dic['plugin.pdat_exp.repository'];
        $this->plugin = ilPersonalDataExportPlugin::getInstance();
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function getTitle(): string
    {
        return $this->plugin->txt('pdat_exp_export_job_cleanup_title');
    }

    public function getDescription(): string
    {
        return $this->plugin->txt('pdat_exp_export_job_cleanup_description');
    }

    public function hasAutoActivation(): bool
    {
        return true;
    }

    public function hasFlexibleSchedule(): bool
    {
        return true;
    }

    public function run(): ilCronJobResult
    {
        $this->logger->info('Starting ExportJobCleanupCron');

        $ts_7_days_ago = time() - (7 * 24 * 60 * 60);
        $jobs_to_delete = $this->repository->findOlderThan($ts_7_days_ago);

        $job_service = $this->dic['plugin.pdat_exp.service'];
        foreach ($jobs_to_delete as $job_to_delete) {
            $file_was_deleted = $job_service->deleteJob($job_to_delete);

            $this->logger->info("Deleted export job with id {$job_to_delete->getId()}");
        }

        $result = new ilCronJobResult();
        $result->setStatus(ilCronJobResult::STATUS_OK);

        $this->logger->info('Finished ExportJobCleanupCron');

        return $result;
    }

    public function getDefaultScheduleType(): CronJobScheduleType
    {
        return CronJobScheduleType::SCHEDULE_TYPE_DAILY;
    }

    public function getDefaultScheduleValue(): ?int
    {
        return 1;
    }
}
