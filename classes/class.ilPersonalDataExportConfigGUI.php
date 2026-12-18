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

use ILIAS\BackgroundTasks\BackgroundTaskServices;
use ILIAS\BackgroundTasks\Implementation\Bucket\BasicBucket;
use ILIAS\DI\Container;
use ILIAS\HTTP\Wrapper\WrapperFactory;
use ILIAS\Plugin\PersonalDataExport\BackgroundTask\ExportJobTask;
use ILIAS\Plugin\PersonalDataExport\Enum\JobStatus;
use ILIAS\Plugin\PersonalDataExport\Enum\PluginConfigCommand;
use ILIAS\Plugin\PersonalDataExport\Enum\Timespan;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobRepository;
use ILIAS\Plugin\PersonalDataExport\Service\ExportJobService;
use ILIAS\Plugin\PersonalDataExport\Table\ExportRequestOverviewTable;
use ILIAS\Plugin\PersonalDataExport\UI\ExportFormBuilder;
use ILIAS\Plugin\PersonalDataExport\Utils\UiUtil;
use ILIAS\Refinery\Factory as RefineryFactory;
use ILIAS\UI\Component\Input\Container\Form\Standard;
use ILIAS\UI\Factory;

/**
 * @ilCtrl_IsCalledBy ilPersonalDataExportConfigGUI: ilObjComponentSettingsGUI
 */
final class ilPersonalDataExportConfigGUI extends ilPluginConfigGUI
{
    public const TAB_EXPORT_REQUEST = "tab_export_request";

    private readonly Container $dic;
    private readonly ilCtrlInterface $ctrl;
    protected readonly WrapperFactory $wrapper;
    protected readonly RefineryFactory $refinery;
    protected readonly ilObjUser $user;
    private readonly ilPersonalDataExportPlugin $plugin;
    private ExportFormBuilder $form_builder;
    private UiUtil $ui_util;
    private Factory $ui_factory;
    private ilToolbarGUI $toolbar;
    private ilGlobalTemplateInterface $main_tpl;
    private \ILIAS\UI\Renderer $ui_renderer;
    private BackgroundTaskServices $background_tasks;
    private ExportJobRepository $export_job_repo;
    private ilTabsGUI $tabs;

    public function __construct()
    {
        global $DIC;
        $this->dic = $DIC;

        $this->ctrl = $this->dic->ctrl();
        $this->wrapper = $this->dic->http()->wrapper();
        $this->refinery = $this->dic->refinery();
        $this->user = $this->dic->user();
        $this->ui_factory = $this->dic->ui()->factory();
        $this->ui_renderer = $this->dic->ui()->renderer();
        $this->toolbar = $this->dic->toolbar();
        $this->main_tpl = $this->dic->ui()->mainTemplate();
        $this->background_tasks = $this->dic->backgroundTasks();
        $this->tabs = $this->dic->tabs();

        $this->plugin = ilPersonalDataExportPlugin::getInstance();

        $this->form_builder = new ExportFormBuilder(
            $this->dic->language(),
            $this->ui_factory,
            $this->plugin,
            $this->dic["plugin.pdat_exp.provider_collector"]
        );
        $this->ui_util = new UiUtil($this->dic);

        $this->export_job_repo = new ExportJobRepository($this->dic->database());
    }

    private function initExportForm(): Standard
    {
        $form_action = $this->ctrl->getFormAction($this, PluginConfigCommand::SAVE_CREATE_EXPORT_REQUEST->value);
        return $this->form_builder->buildForm($form_action);
    }

    public function showExportRequests(): void
    {
        $this->injectTabs(self::TAB_EXPORT_REQUEST);

        $this->toolbar->addComponent(
            $this->ui_factory->button()->standard(
                $this->plugin->txt("export.create.title"),
                $this->ctrl->getLinkTarget($this, PluginConfigCommand::SHOW_CREATE_EXPORT_REQUEST->value)
            )
        );

        $table = new ExportRequestOverviewTable();

        $this->main_tpl->setContent($table->render());
    }

    public function showCreateExportRequest(Standard $form = null): void
    {
        $this->injectTabs(self::TAB_EXPORT_REQUEST);

        if ($form === null) {
            $form = $this->initExportForm();
        }

        $this->main_tpl->setContent($this->ui_renderer->render($form));
    }

    public function saveCreateExportRequest(): void
    {
        $form = $this->initExportForm();
        $request = $this->dic->http()->request();
        $form = $form->withRequest($request);
        $data = $form->getData();

        if (!$data) {
            $this->showCreateExportRequest($form);
            return;
        }

        $user_login = $data["user"];
        $subject_id = ilObjUser::getUserIdByLogin($user_login);
        if ($subject_id === 0) {
            $this->ui_util->sendFailure("User '$user_login' not found");
            $this->showCreateExportRequest($form);
            return;
        }

        $timespan_data = $data["timespan"];
        $timespan_key = (string) $timespan_data[0];
        $timespan_values = $timespan_data[1];

        $timespan_enum = Timespan::tryFrom($timespan_key) ?? Timespan::COMPLETE;

        $custom_start = $timespan_values["start"] ?? null;
        $custom_end = $timespan_values["end"] ?? null;

        if (is_string($custom_start)) {
            $custom_start = new DateTimeImmutable($custom_start);
        }
        if (is_string($custom_end)) {
            $custom_end = new DateTimeImmutable($custom_end);
        }

        [$start_date_obj, $end_date_obj] = $timespan_enum->getDateRange($custom_start, $custom_end);

        $start_date = $start_date_obj?->getTimestamp();
        $end_date = $end_date_obj?->getTimestamp();

        $providers_data = $data["providers"] ?? [];
        $providers_key = (string) $providers_data[0];
        $providers_values = $providers_data[1];

        if ($providers_key === "all") {
            $providers = array_keys($this->form_builder->collector->getProviders());
        } else {
            $providers = array_keys(array_filter($providers_values));
        }

        $export_job = new ExportJob(
            null,
            $this->user->getId(),
            $subject_id,
            JobStatus::PENDING,
            $data["format"],
            time(),
            0,
            "",
            $start_date,
            $end_date,
            $providers,
            ($data["language"][0] === "custom") ? $data["language"][1]["language"] : $data["language"][0],
            $data["date_representation"]
        );

        $id = $this->export_job_repo->create($export_job);

        $this->triggerBackgroundTask($id);

        $this->ui_util->sendSuccess($this->plugin->txt("export.create.success"));
        $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
    }

    public function downloadExportRequest(): void
    {
        $job_id = $this->retrieveJobId();

        $job = $this->export_job_repo->findById($job_id);

        if ($job === null) {
            $this->ui_util->sendFailure($this->plugin->txt("job.error.not_found"));
            $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
        }

        if ($job->getStatus() !== JobStatus::FINISHED) {
            $this->ui_util->sendFailure($this->plugin->txt("job.error.not_finished"));
            $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
        }

        $file_path = $job->getFilePath();
        $data_dir = ilFileUtils::getDataDir();
        $expected_prefix = "$data_dir/personal_data_export/job_{$job->getId()}/";

        if (empty($file_path) || !file_exists($file_path) || strpos($file_path, $expected_prefix) !== 0) {
            $this->ui_util->sendFailure($this->plugin->txt("job.error.file_not_found"));
            $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
        }

        ilFileDelivery::deliverFileAttached($file_path, basename($file_path));
    }

    public function mailExportRequest(): void
    {
        $export_job = $this->export_job_repo->findById($this->retrieveJobId());

        if (!$export_job) {
            $this->ui_util->sendFailure($this->plugin->txt("job.error.not_found"));
            $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
        }

        if ($export_job->getStatus() !== JobStatus::FINISHED) {
            $this->ui_util->sendFailure($this->plugin->txt("job.error.not_finished"));
            $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
        }

        $file_path = $export_job->getFilePath();
        if (empty($file_path) || !file_exists($file_path)) {
            $this->ui_util->sendFailure($this->plugin->txt("job.error.file_not_found"));
            $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
        }

        $subject_user = new ilObjUser($export_job->getSubjectId());
        $subject_login = $subject_user->getLogin();

        $mail = new ilMail($export_job->getInitiatorId());

        $attachment = new ilFileDataMail($export_job->getInitiatorId());

        $attachment_name = sprintf(
            "Export_%s_%s.zip",
            $subject_user->getLogin(),
            date("Y-m-d_H-i-s")
        );
        $attachment->copyAttachmentFile($export_job->getFilePath(), $attachment_name);

        $mail->persistToStage(
            $export_job->getInitiatorId(),
            [$attachment_name],
            $subject_login,
            "",
            "",
            $this->plugin->txt("mail.subject"),
            $this->plugin->txt("mail.message")
        );

        $this->ctrl->redirectToURL("ilias.php?baseClass=ilMailGUI&type=search_res");
    }

    public function deleteExportRequest(): void
    {
        $job_id = $this->retrieveJobId();
        $job = $this->export_job_repo->findById($job_id);

        if ($job === null) {
            $this->ui_util->sendFailure($this->plugin->txt("job.error.not_found"));
            $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
        }

        /** @var ExportJobService $job_service */
        $job_service = $this->dic["plugin.pdat_exp.service"];

        $file_was_deleted = $job_service->deleteJob($job);

        $this->ui_util->sendSuccess($this->plugin->txt("overview.table.actions.delete.success"));
        $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
    }

    public function multiDeleteExportRequest(): void
    {
        $request = $this->dic->http()->request();
        $query_params = $request->getQueryParams();

        $ids = $query_params[ilPersonalDataExportPlugin::ID . "_export_request_id"] ?? [];
        if (empty($ids)) {
            $this->ui_util->sendInfo($this->plugin->txt("overview.table.actions.delete.no_entries_selected"));
            $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
        }

        /** @var ExportJobService $job_service */
        $job_service = $this->dic["plugin.pdat_exp.service"];

        $jobs = [];

        if ($ids === ["ALL_OBJECTS"]) {
            $jobs = $this->export_job_repo->findAll();
        } else {
            foreach ($ids as $id) {
                $job = $this->export_job_repo->findById((int) $id);
                if ($job === null) {
                    continue;
                }

                $jobs[] = $job;
            }
        }

        foreach ($jobs as $job) {
            $job_service->deleteJob($job);
        }

        $this->ui_util->sendSuccess($this->plugin->txt("overview.table.actions.delete.multi.success"));
        $this->ctrl->redirect($this, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value);
    }

    private function triggerBackgroundTask(int $job_id): void
    {
        $factory = $this->background_tasks->taskFactory();
        $manager = $this->background_tasks->taskManager();

        $job_task = $factory->createTask(ExportJobTask::class, [$job_id]);

        $bucket = new BasicBucket();
        $bucket->setUserId($this->user->getId());
        $bucket->setTask($job_task);
        $bucket->setTitle(sprintf(
            "%s (job #%s)",
            $this->plugin->txt("export.title"),
            $job_id
        ));

        $manager->run($bucket);
    }

    private function injectTabs(?string $tab_id = null, ?string $sub_tab_id = null): void
    {
        $this->tabs->addTab(
            self::TAB_EXPORT_REQUEST,
            $this->plugin->txt("export.request.title"),
            $this->ctrl->getLinkTargetByClass(self::class, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value)
        );

        if ($tab_id) {
            $this->tabs->activateTab($tab_id);
        }

        if ($sub_tab_id) {
            $this->tabs->activateSubTab($sub_tab_id);
        }
    }

    protected function retrieveJobId(): ?int
    {
        return $this->wrapper->query()->retrieve(
            "job_id",
            $this->refinery->byTrying([
                $this->refinery->kindlyTo()->int(),
                $this->refinery->always(null)
            ])
        );
    }

    public function performCommand(string $cmd): void
    {
        $cmd = $cmd === "configure" ? $this->getDefaultCommand() : $cmd;

        if (method_exists($this, $cmd) && (new ReflectionMethod($this, $cmd))->isPublic()) {
            $this->{$cmd}();
        } else {
            $this->ui_util->sendFailure(sprintf($this->plugin->txt("general.cmd.notFound"), $cmd));
            $this->plugin->redirectToHome();
        }
    }

    protected function getDefaultCommand(): string
    {
        return PluginConfigCommand::SHOW_EXPORT_REQUESTS->value;
    }
}
