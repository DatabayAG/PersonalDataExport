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

use ILIAS\BackgroundTasks\Implementation\Bucket\BasicBucket;
use ILIAS\DI\Container;
use ILIAS\HTTP\Wrapper\WrapperFactory;
use ILIAS\Plugin\PersonalDataExport\BackgroundTask\ExportJobTask;
use ILIAS\Plugin\PersonalDataExport\Enum\JobStatus;
use ILIAS\Plugin\PersonalDataExport\Enum\Timespan;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Service\ExportJobService;
use ILIAS\Plugin\PersonalDataExport\Table\ExportRequestOverviewTable;
use ILIAS\Refinery\Factory as RefineryFactory;
use ILIAS\UI\Component\Input\Container\Form\Standard;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobRepository;
use ILIAS\Plugin\PersonalDataExport\UI\ExportFormBuilder;

/**
 * @ilCtrl_IsCalledBy ilPersonalDataExportConfigGUI: ilObjComponentSettingsGUI
 */
final class ilPersonalDataExportConfigGUI extends ilPluginConfigGUI
{
    private readonly Container $dic;
    private readonly ilCtrl $ctrl;
    protected readonly WrapperFactory $wrapper;
    protected readonly RefineryFactory $refinery;
    protected readonly ilObjUser $user;
    private readonly ilPersonalDataExportPlugin $plugin;
    private ExportFormBuilder $form_builder;

    public function __construct()
    {
        global $DIC;
        $this->dic = $DIC;

        $this->ctrl = $DIC->ctrl();
        $this->wrapper = $DIC->http()->wrapper();
        $this->refinery = $DIC->refinery();
        $this->user = $DIC->user();
        $this->plugin = ilPersonalDataExportPlugin::getInstance();
        $this->form_builder = new ExportFormBuilder(
            $this->dic->language(),
            $this->dic->ui()->factory(),
            $this->plugin,
            $this->dic['plugin.pdat_exp.provider_collector']
        );
    }

    public function performCommand(string $cmd): void
    {
        match ($cmd) {
            'configure' => $this->list(),
            'create' => $this->create(),
            'save' => $this->save(),
            'download' => $this->download(),
            'mail' => $this->mail(),
            'delete' => $this->delete(),
            'multiDelete' => $this->multiDelete(),
            default => $this->list(),
        };
    }

    private function list(): void
    {
        $f = $this->dic->ui()->factory();
        $toolbar = $this->dic->toolbar();

        $toolbar->addComponent(
            $f->button()->standard(
                $this->plugin->txt('pdat_exp_add_export'),
                $this->dic->ctrl()->getLinkTarget($this, 'create')
            )
        );

        $table = new ExportRequestOverviewTable();

        $this->dic->ui()->mainTemplate()->setContent($table->render());
    }

    private function create(Standard $form = null): void
    {
        if ($form === null) {
            $form = $this->initExportForm();
        }

        $this->dic->ui()->mainTemplate()->setContent($this->dic->ui()->renderer()->render($form));
    }

    private function initExportForm(): Standard
    {
        $form_action = $this->dic->ctrl()->getFormAction($this, 'save');
        return $this->form_builder->buildForm($form_action);
    }

    public function save(): void
    {
        $form = $this->initExportForm();
        $request = $this->dic->http()->request();
        $form = $form->withRequest($request);
        $data = $form->getData();

        if (!$data) {
            $this->create($form);
            return;
        }

        $user_login = $data['user'];
        $subject_id = ilObjUser::getUserIdByLogin($user_login);
        if ($subject_id === 0) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', "User not found: " . $user_login);
            $this->create($form);
            return;
        }

        $timespan_data = $data['timespan'];
        $timespan_key = (string) $timespan_data[0];
        $timespan_values = $timespan_data[1];

        $timespan_enum = Timespan::tryFrom($timespan_key) ?? Timespan::COMPLETE;

        $custom_start = $timespan_values['start'] ?? null;
        $custom_end = $timespan_values['end'] ?? null;

        if (is_string($custom_start)) {
            $custom_start = new DateTimeImmutable($custom_start);
        }
        if (is_string($custom_end)) {
            $custom_end = new DateTimeImmutable($custom_end);
        }

        [$start_date_obj, $end_date_obj] = $timespan_enum->getDateRange($custom_start, $custom_end);

        $start_date = $start_date_obj?->getTimestamp();
        $end_date = $end_date_obj?->getTimestamp();

        $providers_data = $data['providers'] ?? [];
        $providers_key = (string) $providers_data[0];
        $providers_values = $providers_data[1];

        if ($providers_key === 'all') {
            $providers = array_keys($this->form_builder->collector->getProviders());
        } else {
            $providers = array_keys(array_filter($providers_values));
        }

        $export_job = new ExportJob(
            null,
            $this->dic->user()->getId(),
            $subject_id,
            JobStatus::PENDING,
            $data['format'],
            time(),
            0,
            '',
            $start_date,
            $end_date,
            $providers,
            ($data['language'][0] === 'custom') ? $data['language'][1]['language'] : $data['language'][0],
            $data['date_representation']
        );

        /** @var ExportJobRepository $repository */
        $repository = $this->dic['plugin.pdat_exp.repository'];
        $id = $repository->create($export_job);

        $this->triggerBackgroundTask($id);

        $this->dic->ui()->mainTemplate()->setOnScreenMessage(
            'success',
            $this->getPluginObject()->txt('pdat_exp_export_started'),
            true
        );
        $this->dic->ctrl()->redirect($this, 'list');
    }

    private function download(): void
    {
        $job_id = $this->retrieveJobId();

        /** @var ExportJobRepository $repository */
        $repository = $this->dic['plugin.pdat_exp.repository'];
        $job = $repository->findById($job_id);

        if ($job === null) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_not_found'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        if ($job->getStatus() !== JobStatus::FINISHED) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_not_finished'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        $file_path = $job->getFilePath();
        $data_dir = ilFileUtils::getDataDir();
        $expected_prefix = $data_dir . '/personal_data_export/job_' . $job->getId() . '/';

        if (empty($file_path) || !file_exists($file_path) || strpos($file_path, $expected_prefix) !== 0) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_file_not_found'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        ilFileDelivery::deliverFileAttached($file_path, basename($file_path));
    }

    private function mail(): void
    {
        /** @var ExportJobRepository $repository */
        $repository = $this->dic['plugin.pdat_exp.repository'];
        $export_job = $repository->findById($this->retrieveJobId());

        if (!$export_job) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_not_found'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        if ($export_job->getStatus() !== JobStatus::FINISHED) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_not_finished'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        $file_path = $export_job->getFilePath();
        if (empty($file_path) || !file_exists($file_path)) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_file_not_found'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        $subject_user = new ilObjUser($export_job->getSubjectId());
        $subject_login = $subject_user->getLogin();

        $mail = new ilMail($export_job->getInitiatorId());

        $attachment = new ilFileDataMail($export_job->getInitiatorId());

        $attachment_name = "Export_" . $subject_user->getLogin() . "_" . date('Y-m-d_H-i-s') . ".zip";
        $attachment->copyAttachmentFile($export_job->getFilePath(), $attachment_name);

        $mail->persistToStage(
            $export_job->getInitiatorId(),
            [$attachment_name],
            $subject_login,
            '',
            '',
            $this->plugin->txt('pdat_exp_mail_subject'),
            $this->plugin->txt('pdat_exp_mail_message'),
            false
        );

        $this->ctrl->redirectToURL('ilias.php?baseClass=ilMailGUI&type=search_res');
    }

    private function delete(): void
    {
        $job_id = $this->retrieveJobId();

        $repository = $this->dic['plugin.pdat_exp.repository'];
        $job = $repository->findById($job_id);

        if ($job === null) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_not_found'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        /** @var ExportJobService $job_service */
        $job_service = $this->dic['plugin.pdat_exp.service'];

        $file_was_deleted = $job_service->deleteJob($job);

        $this->dic->ui()->mainTemplate()->setOnScreenMessage('success', $this->getPluginObject()->txt('pdat_exp_delete_success'), true);
        $this->dic->ctrl()->redirect($this, 'list');
    }

    private function multiDelete(): void
    {
        $request = $this->dic->http()->request();
        $query_params = $request->getQueryParams();

        $ids = $query_params[ilPersonalDataExportPlugin::ID . '_export_request_id'] ?? [];
        if (empty($ids)) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('info', $this->getPluginObject()->txt('pdat_exp_no_entries_selected'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        /** @var ExportJobRepository $repository */
        $repository = $this->dic['plugin.pdat_exp.repository'];
        /** @var ExportJobService $job_service */
        $job_service = $this->dic['plugin.pdat_exp.service'];

        foreach ($ids as $id) {
            $job = $repository->findById((int) $id);
            if ($job === null) {
                continue;
            }

            $job_service->deleteJob($job);
        }

        $this->dic->ui()->mainTemplate()->setOnScreenMessage('success', $this->getPluginObject()->txt('pdat_exp_delete_multi_success'), true);
        $this->dic->ctrl()->redirect($this, 'list');
    }

    private function triggerBackgroundTask(int $job_id): void
    {
        $factory = $this->dic->backgroundTasks()->taskFactory();
        $manager = $this->dic->backgroundTasks()->taskManager();

        $job_task = $factory->createTask(ExportJobTask::class, [$job_id]);

        $bucket = new BasicBucket();
        $bucket->setUserId($this->dic->user()->getId());
        $bucket->setTask($job_task);
        $bucket->setTitle($this->getPluginObject()->txt('pdat_exp_title') . " (job #$job_id)");

        $manager->run($bucket);
    }

    protected function retrieveJobId(): ?int
    {
        return $this->wrapper->query()->retrieve(
            'job_id',
            $this->refinery->byTrying([
                $this->refinery->kindlyTo()->int(),
                $this->refinery->always(null)
            ])
        );
    }
}
