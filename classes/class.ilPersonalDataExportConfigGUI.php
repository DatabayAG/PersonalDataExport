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
use ILIAS\Data\Factory as DataFactory;
use ILIAS\DI\Container;
use ILIAS\HTTP\Wrapper\WrapperFactory;
use ILIAS\Plugin\PersonalDataExport\BackgroundTask\ExportJobTask;
use ILIAS\Plugin\PersonalDataExport\Model\Enum\JobStatus;
use ILIAS\Plugin\PersonalDataExport\Model\Enum\Timespan;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Service\ExportJobService;
use ILIAS\Refinery\Factory as RefineryFactory;
use ILIAS\UI\Component\Input\Container\Form\Standard;
use ILIAS\Plugin\PersonalDataExport\UI\ExportTableDataRetrieval;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobDatabaseRepository;
use ILIAS\Plugin\PersonalDataExport\UI\ExportFormBuilder;
use ILIAS\Data\Range;
use ILIAS\Data\Order;
use ILIAS\UI\URLBuilder;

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
        $this->plugin = \ilPersonalDataExportPlugin::getInstance();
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
        $df = new DataFactory();

        $toolbar->addComponent(
            $f->button()->standard(
                $this->plugin->txt('pdat_exp_add_export'),
                $this->dic->ctrl()->getLinkTarget($this, 'create')
            )
        );

        if ((int) $this->user->getTimeFormat() === ilCalendarSettings::TIME_FORMAT_12) {
            $date_format = $df->dateFormat()->withTime12($this->user->getDateFormat());
        } else {
            $date_format = $df->dateFormat()->withTime24($this->user->getDateFormat());
        }

        $columns = [
            'created_at' => $f->table()->column()->date($this->plugin->txt('pdat_exp_created_at'), $date_format)
                ->withIsSortable(true),
            'finished_at' => $f->table()->column()->date($this->plugin->txt('pdat_exp_finished_at'), $date_format)
                ->withIsSortable(true),
            'status' => $f->table()->column()->text($this->plugin->txt('pdat_exp_status'))
                ->withIsSortable(false),
            'initiator' => $f->table()->column()->text($this->plugin->txt('pdat_exp_initiator'))
                ->withIsSortable(true),
            'subject' => $f->table()->column()->text($this->plugin->txt('pdat_exp_subject'))
                ->withIsSortable(true),
            'format' => $f->table()->column()->text($this->plugin->txt('pdat_exp_format'))
                ->withIsSortable(false),
            'file_size' => $f->table()->column()->text($this->plugin->txt('pdat_exp_file_size'))
                ->withIsSortable(true),
            'actions' => $f->table()->column()->text($this->plugin->txt('pdat_exp_actions'))
                ->withIsSortable(false),
        ];

        $retrieval = new ExportTableDataRetrieval(
            $this->dic->ctrl(),
            $this->dic->ui()->factory(),
            $this->dic->ui()->renderer(),
            $this->dic->user(),
            $this->plugin,
            $this->dic['plugin.pdat_exp.repository'],
        );

        $here_uri = $df->uri(ILIAS_HTTP_PATH . '/' . $this->dic->ctrl()->getLinkTarget($this, 'multiDelete'));
        $url_builder = new URLBuilder($here_uri);

        [$url_builder, $action_parameter_token, $row_id_token] = $url_builder->acquireParameters(
            ['pdat_exp'],
            "table_action",
            "del_ids"
        );

        $actions = [
            'multiDelete' => $f->table()->action()->multi(
                $this->plugin->txt('pdat_exp_multi_delete'),
                $url_builder->withParameter($action_parameter_token, "multiDelete"),
                $row_id_token
            )
        ];

        $filter_inputs = [
            'status' => $f->input()->field()->select(
                $this->plugin->txt('pdat_exp_filter_status'),
                JobStatus::getStatusesWithLabel()
            ),
            'initiator' => $f->input()->field()->text($this->plugin->txt('pdat_exp_filter_initiator')),
            'subject' => $f->input()->field()->text($this->plugin->txt('pdat_exp_filter_subject')),
            'created_at_from' => $f->input()->field()->text($this->plugin->txt('pdat_exp_filter_created_at_from')),
            'created_at_to' => $f->input()->field()->text($this->plugin->txt('pdat_exp_filter_created_at_to')),
        ];

        $filter = $this->dic->uiService()->filter()->standard(
            'pdat_exp_filter',
            $this->dic->ctrl()->getLinkTarget($this, 'list'),
            $filter_inputs,
            [true, false, false, true, true],
            true,
            true
        );

        $filter_data = $this->dic->uiService()->filter()->getData($filter);

        $table = $f->table()->data($this->plugin->txt('pdat_exp_exports'), $columns, $retrieval)
            ->withId('pdat_exp_table')
            ->withRange(new Range(0, 11))
            ->withOrder(new Order('created_at', Order::DESC))
            ->withRequest($this->dic->http()->request())
            ->withFilter($filter_data)
            ->withActions($actions);

        $this->dic->ui()->mainTemplate()->setContent(
            $this->dic->ui()->renderer()->render(array_merge(
                [$filter],
                [$table],
                $retrieval->getModals()
            ))
        );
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
        $subject_id = \ilObjUser::getUserIdByLogin($user_login);
        if ($subject_id === 0) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', "User not found: " . $user_login);
            $this->create($form);
            return;
        }

        $timespan_data = $data['timespan'];
        $timespan_key = (string) $timespan_data[0];
        $timespan_values = $timespan_data[1];

        $timespan_enum = Timespan::from($timespan_key);

        $custom_start = $timespan_values['start'] ?? null;
        $custom_end = $timespan_values['end'] ?? null;

        if (is_string($custom_start)) {
            $custom_start = new \DateTimeImmutable($custom_start);
        }
        if (is_string($custom_end)) {
            $custom_end = new \DateTimeImmutable($custom_end);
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

        /** @var ExportJobDatabaseRepository $repository */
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

        /** @var ExportJobDatabaseRepository $repository */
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
        $data_dir = \ilFileUtils::getDataDir();
        $expected_prefix = $data_dir . '/personal_data_export/job_' . $job->getId() . '/';

        if (empty($file_path) || !file_exists($file_path) || strpos($file_path, $expected_prefix) !== 0) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_file_not_found'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        \ilFileDelivery::deliverFileAttached($file_path, basename($file_path));
    }

    private function mail(): void
    {
        /** @var ExportJobDatabaseRepository $repository */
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

        $subject_user = new \ilObjUser($export_job->getSubjectId());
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

        $ids = $query_params['pdat_exp_del_ids'] ?? [];
        if (empty($ids)) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('info', $this->getPluginObject()->txt('pdat_exp_no_entries_selected'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        /** @var ExportJobDatabaseRepository $repository */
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
