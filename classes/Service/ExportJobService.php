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

use ILIAS\Data\DateFormat\Factory as DateFormatFactory;
use ILIAS\Data\Factory as DataFactory;
use ILIAS\Filesystem\Filesystem;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\Model\ExportFormat;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Output\HtmlExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Output\JsonExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Provider\ProviderCollector;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobDatabaseRepository;
use ilObjUser;
use ilPersonalDataExportPlugin;

class ExportJobService
{
    public function __construct(
        protected \ilCtrlInterface $ctrl,
        protected \ilDBInterface $db,
        protected \ilLanguage $lng,
        protected Filesystem $fs,
        protected \ilLogger $logger,
        protected DataFactory $df,
        protected DateFormatFactory $dff,
        protected ilPersonalDataExportPlugin $plugin,
        protected ProviderCollector $collector,
        protected ExportJobDatabaseRepository $repository,
    ) {}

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

            $export_groups = [];

            $export_request = new ExportRequest($job);

            foreach ($providers_ids as $id) {
                $provider = $this->collector->getProvider($id, $this->db, $export_request);
                if ($provider) {
                    $export_groups[] = $provider->export();
                }
            }

            $storage_dir = "personal_data_export/job_" . $job->getId();
            if (!$this->fs->hasDir($storage_dir)) {
                $this->fs->createDir($storage_dir);
            }

            if ($job->getFormat() === ExportFormat::JSON->value) {
                $export_formatter = new JsonExportFormatter($this->fs);
            } else {
                $export_formatter = new HtmlExportFormatter($this->fs, $this->plugin, $export_request->getLanguage());
            }

            $date_string = $export_request->getDateStart()->format('Y-m-d'); // todo: ändern!
            $zip_file_path = $export_formatter->formatAndZip($export_groups, $storage_dir, $job->getId(), $date_string);

            $job->finished($zip_file_path);
            $this->repository->updateJobStatus($job);
        } catch (\Exception $e) {
            $job->failed();
            $this->repository->updateJobStatus($job);
            throw $e;
        }

        $this->sendNotification($export_request);
    }

    public function deleteJob(ExportJob $job): bool
    {
        $file_was_deleted = $this->deleteFiles($job);
        return $this->repository->delete($job->getId());
    }

    private function deleteFiles(ExportJob $job): bool
    {
        $file_path = $job->getFilePath();
        if (empty($file_path)) {
            return false;
        }

        $data_dir = \ilFileUtils::getDataDir();

        $relative_path = ltrim(substr($file_path, strlen($data_dir)), '/');
        $dir = dirname($relative_path);

        if ($this->fs->has($relative_path) && $this->fs->hasDir($dir)) {
            $this->fs->deleteDir($dir);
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

        try {
            $list_link = ILIAS_HTTP_PATH . '/' . $this->ctrl->getLinkTargetByClass(
                \ilPersonalDataExportConfigGUI::class,
                'list'
            );
        } catch (\Exception $e) {
            $list_link = '';
        }

        $mail_body = sprintf(
            $this->lng->txtlng(
                $plugin_lng_module,
                "{$plugin_lng_module}_pdat_exp_mail_finished_body",
                $initiator_user->getLanguage()
            ),
            $target_user->getLogin(),
            $list_link
        );

        $mail = new \ilMail(ANONYMOUS_USER_ID);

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
