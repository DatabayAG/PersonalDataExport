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

use Exception;
use ilCronJob;
use ilCronJobResult;
use ILIAS\Cron\Schedule\CronJobScheduleType;
use ILIAS\DI\Container;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobRepository;
use ILIAS\Plugin\PersonalDataExport\Service\ExportJobService;
use ilPersonalDataExportPlugin;
use ilLogger;

class ExportJobRunnerCron extends ilCronJob
{
    public const ID = "pdat_exp_export_job_runner";

    protected Container $dic;
    protected ilPersonalDataExportPlugin $plugin;
    protected ilLogger $logger;
    protected ExportJobRepository $repository;
    protected ExportJobService $service;

    public function __construct(Container $dic)
    {
        $this->dic = $dic;
        $this->logger = $dic["plugin.pdat_exp.logger"];
        $this->repository = $dic["plugin.pdat_exp.repository"];
        $this->service = $dic["plugin.pdat_exp.service"];
        $this->plugin = ilPersonalDataExportPlugin::getInstance();
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function getTitle(): string
    {
        return $this->plugin->txt("pdat_exp_export_job_runner_title");
    }

    public function getDescription(): string
    {
        return $this->plugin->txt("pdat_exp_export_job_runner_description");
    }

    public function hasAutoActivation(): bool
    {
        return false;
    }

    public function hasFlexibleSchedule(): bool
    {
        return true;
    }

    public function getDefaultScheduleType(): CronJobScheduleType
    {
        return CronJobScheduleType::SCHEDULE_TYPE_IN_MINUTES;
    }

    public function getDefaultScheduleValue(): ?int
    {
        return 5;
    }

    public function run(): ilCronJobResult
    {
        $pending_export_jobs = $this->repository->getPendingExportJobs();

        foreach ($pending_export_jobs as $job) {
            try {
                $this->service->runExportJob($job);
            } catch (Exception $e) {
                $this->logger->error("Cron job failed for export job with id '{$job->getId()}'. Ex.: {$e->getMessage()}");
            }

            $this->dic->cron()->manager()->ping($this->getId());
        }

        $result = new ilCronJobResult();
        $result->setStatus(ilCronJobResult::STATUS_OK);

        return $result;
    }
}
