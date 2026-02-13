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

use ILIAS\Data\DateFormat\DateFormat;
use ILIAS\Data\DateFormat\Factory as DateFormatFactory;
use ILIAS\Data\DateFormat\FormatBuilder;
use ILIAS\Data\Factory as DataFactory;
use ILIAS\DI\Container;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportDateRepresentation;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportLanguage;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\Model\ExportFormat;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Output\HtmlExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Output\JsonExportFormatter;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobDatabaseRepository;
use ilObjUser;
use ilPersonalDataExportPlugin;

class ExportJobService
{
    protected Container $dic;
    protected DataFactory $df;
    protected DateFormatFactory $dff;
    protected ilPersonalDataExportPlugin $plugin;
    protected ExportJobDatabaseRepository $repository;

    public function __construct(Container $dic, ilPersonalDataExportPlugin $plugin, ExportJobDatabaseRepository $repository)
    {
        $this->dic = $dic;
        $this->df = new DataFactory();
        $this->dff = new DateFormatFactory(new FormatBuilder());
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
                ExportFormat::from($job->getFormat()),
                $job->getDateRepresentation()
            );

            $db = $this->dic->database();
            $collector = $this->plugin->getProviderCollector();
            $export_groups = [];

            $initiator_user = new \ilObjUser($job->getInitiatorId());
            $subject_user = new \ilObjUser($job->getSubjectId());

            $lang = match ($job->getLanguage()) {
                ExportLanguage::INITIATOR->value => \ilLanguageFactory::_getLanguage($initiator_user->getLanguage()),
                ExportLanguage::SUBJECT->value   => \ilLanguageFactory::_getLanguage($subject_user->getLanguage()),
                default                          => \ilLanguageFactory::_getLanguage($job->getLanguage()),
            };

            [$date_format, $timezone] = $this->getDateAndTimezoneFormat($job);

            foreach ($providers_ids as $provider_id) {
                $provider = $collector->getProvider($provider_id, $db, $lang, $date_format, $timezone, $job->getDateRepresentation());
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
                $export_formatter = new JsonExportFormatter($filesystem);
            } else {
                $export_formatter = new HtmlExportFormatter($filesystem, $this->plugin, $lang);
            }

            $date_string = $start_date->format('Y-m-d'); // todo: ändern!
            $zip_file_path = $export_formatter->formatAndZip($export_groups, $storage_dir, $job->getId(), $date_string);

            $job->finished($zip_file_path);
            $this->repository->updateJobStatus($job);

            $this->sendNotification($job);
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
            $filesystem->deleteDir($dir);
        }

        return true;
    }

    private function sendNotification(ExportJob $export_job): void
    {
        $initiator_user = new ilObjUser($export_job->getInitiatorId());
        $subject_user = new ilObjUser($export_job->getSubjectId());

        $mail_subject = sprintf(
            $this->translate('pdat_exp_mail_finished_subject', $initiator_user->getLanguage()),
            $subject_user->getLogin()
        );

        $list_link = ILIAS_HTTP_PATH . '/' . $this->dic->ctrl()->getLinkTargetByClass(
            \ilPersonalDataExportConfigGUI::class,
            'list'
        );

        $mail_body = sprintf(
            $this->translate('pdat_exp_mail_finished_body', $initiator_user->getLanguage()),
            $subject_user->getLogin(),
            $list_link
        );

        $mail = new \ilMail(ANONYMOUS_USER_ID);

        $mail->appendInstallationSignature(true);

        $errors = $mail->enqueue(
            ilObjUser::_lookupLogin($export_job->getInitiatorId()),
            '',
            '',
            $mail_subject,
            $mail_body,
            []
        );
    }

    private function translate(string $lng_var, string $user_lng): string
    {
        $plugin_lng_module = 'ui_uihk_' . ilPersonalDataExportPlugin::ID;

        return $this->dic->language()->txtlng(
            $plugin_lng_module,
            "{$plugin_lng_module}_{$lng_var}",
            $user_lng
        );
    }

    /**
     * @param ExportJob $job
     * @return DateFormat|array
     */
    private function getDateAndTimezoneFormat(ExportJob $job): DateFormat|array
    {
        $user = null;
        switch ($job->getDateRepresentation()) {
            case ExportDateRepresentation::UTC->value:
                $job->getSubjectObj()->getDateFormat();
                // $date_format = "YYYY-MM-DDThh:mm:ssZ";
                $date_format = $this->dff->custom()
                    ->year()
                    ->dash()->month()
                    ->dash()->day()
                    ->space()->hours12()
                    ->colon()->minutes()
                    ->colon()->seconds()
                    ->get();
                return [$date_format, 'UTC'];

            case ExportDateRepresentation::INITIATOR->value:
                $user = $job->getInitiatorObj();
                break;

            case ExportDateRepresentation::SUBJECT->value:
                $user = $job->getSubjectObj();
                break;
        }

        return [$user->getDateFormat(), $user->getTimeZone()];
    }
}
