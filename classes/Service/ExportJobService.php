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

use DateTime;
use Exception;
use ilCtrlInterface;
use ilDBInterface;
use ilFileUtils;
use ILIAS\Data\DateFormat\Factory as DateFormatFactory;
use ILIAS\Data\Factory as DataFactory;
use ILIAS\Filesystem\Filesystem;
use ILIAS\HTTP\Wrapper\WrapperFactory;
use ILIAS\Plugin\PersonalDataExport\Element\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\Model\Enum\ExportFormat;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Output\HtmlExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Output\JsonExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Provider\ProviderCollector;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobRepository;
use ILIAS\Refinery\Factory as RefineryFactory;
use ilLanguage;
use ilLink;
use ilLogger;
use ilMail;
use ilObjUser;
use ilPersonalDataExportPlugin;

class ExportJobService
{
    public function __construct(
        protected ilCtrlInterface $ctrl,
        protected WrapperFactory $wrapper,
        protected RefineryFactory $refinery,
        protected ilDBInterface $db,
        protected ilLanguage $lng,
        protected Filesystem $fs,
        protected ilLogger $logger,
        protected DataFactory $df,
        protected DateFormatFactory $dff,
        protected ilPersonalDataExportPlugin $plugin,
        protected ProviderCollector $collector,
        protected ExportJobRepository $repository,
    ) {
    }

    /**
     * @throws Exception
     */
    public function runExportJob(ExportJob $job): void
    {
        $this->logger->info(sprintf("Starting export job %d for user %d", $job->getId(), $job->getSubjectId()));
        $job->running();
        $this->repository->updateJobStatus($job);

        try {
            $providers_ids = $job->getProviders();
            $this->logger->info(sprintf("Executing providers: %s", implode(', ', $providers_ids)));

            $export_request = new ExportRequest($job);

            $export_groups = [];
            foreach ($providers_ids as $id) {
                $this->logger->info(sprintf("Processing provider '%s'", $id));
                $provider = $this->collector->getProvider($id, $this->db, $this->logger, $export_request);
                if ($provider) {
                    $export_groups[] = $provider->export();
                } else {
                    $this->logger->error(sprintf("Provider '%s' could not be found or initialized", $id));
                }
            }

            $this->logger->info("Sorting export groups by title");
            usort($export_groups, static function ($a, $b) {
                return strcmp($a->getTitle(), $b->getTitle());
            });

            if ($job->getFormat() === ExportFormat::JSON->value) {
                $this->logger->info("Using JsonExportFormatter");
                $export_formatter = new JsonExportFormatter($this->fs, $this->logger, $this->plugin, $job, $export_request);
            } else {
                $this->logger->info("Using HtmlExportFormatter");
                $export_formatter = new HtmlExportFormatter($this->fs, $this->logger, $this->plugin, $job, $export_request);
            }

            $this->logger->info("Formatting data and creating zip file");
            $zip_file_path = $export_formatter->formatAndZip($export_groups);

            $this->logger->info(sprintf("Export job %d finished successfully. Zip file: %s", $job->getId(), $zip_file_path));
            $job->finished($zip_file_path);
            $this->repository->updateJobStatus($job);
        } catch (Exception $e) {
            $this->logger->error(sprintf("Export job %d failed: %s", $job->getId(), $e->getMessage()));
            $job->failed();
            $this->repository->updateJobStatus($job);
            throw $e;
        }

        $this->logger->info("Sending completion notification");
        try {
            $this->sendNotification($export_request);
        } catch (Exception $e) {
            $this->logger->error(sprintf("Failed to send completion notification for job %d: %s", $job->getId(), $e->getMessage()));
        }
    }

    public function deleteJob(ExportJob $job): bool
    {
        $this->logger->info(sprintf("Deleting export job %d", $job->getId()));
        $file_was_deleted = $this->deleteFiles($job);
        $res = $this->repository->delete($job->getId());
        $this->logger->info(sprintf("Job deletion from repository: %s", $res ? 'success' : 'failed'));
        return $res;
    }

    private function deleteFiles(ExportJob $job): bool
    {
        $file_path = $job->getFilePath();
        if (empty($file_path)) {
            $this->logger->info(sprintf("No file path for job %d, skipping file deletion", $job->getId()));
            return false;
        }

        $data_dir = ilFileUtils::getDataDir();

        $relative_path = ltrim(substr($file_path, strlen($data_dir)), '/');
        $dir = dirname($relative_path);
        $expected_dir = 'personal_data_export/job_' . $job->getId();

        if ($dir !== $expected_dir) {
            $this->logger->error(sprintf("Security: Prevented deletion of unexpected directory %s for job %d", $dir, $job->getId()));
            return false;
        }

        $this->logger->info(sprintf("Attempting to delete files for job %d in directory %s", $job->getId(), $dir));
        if ($this->fs->has($relative_path) && $this->fs->hasDir($dir)) {
            $this->fs->deleteDir($dir);
            $this->logger->info(sprintf("Directory %s deleted successfully", $dir));
        } else {
            $this->logger->info(sprintf("Directory %s or file %s does not exist", $dir, $relative_path));
        }

        return true;
    }

    private function sendNotification(ExportRequest $export_request): void
    {
        $initiator_user = new ilObjUser($export_request->getInitiatorUserId());
        $target_user = new ilObjUser($export_request->getTargetUserId());

        $plugin_lng_module = 'ui_uihk_' . ilPersonalDataExportPlugin::ID;

        $mail_subject = sprintf(
            $this->lng->txtlng(
                $plugin_lng_module,
                "{$plugin_lng_module}_pdat_exp_mail_finished_subject",
                $initiator_user->getLanguage()
            ),
            $target_user->getLogin()
        );

        $ref_id = $this->wrapper->query()->retrieve(
            'ref_id',
            $this->refinery->byTrying([
                $this->refinery->kindlyTo()->int(),
                $this->refinery->always(null)
            ])
        );

        $list_link = ilLink::_getStaticLink($ref_id, "userdataexport");

        $mail_body = sprintf(
            $this->lng->txtlng(
                $plugin_lng_module,
                "{$plugin_lng_module}_pdat_exp_mail_finished_body",
                $initiator_user->getLanguage()
            ),
            $target_user->getLogin(),
            $list_link,
            (new DateTime())->modify('+7 days')->format($initiator_user->getDateFormat()->toString())
        );

        $mail = new ilMail(ANONYMOUS_USER_ID);

        $mail->appendInstallationSignature(true);

        $errors = $mail->enqueue(
            ilObjUser::_lookupLogin($export_request->getInitiatorUserId()),
            '',
            '',
            $mail_subject,
            $mail_body,
            []
        );
    }
}
