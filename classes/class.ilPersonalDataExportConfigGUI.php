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
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Model\JobStatus;
use ILIAS\Plugin\PersonalDataExport\Model\Timespan;
use ILIAS\Refinery\Factory as RefineryFactory;
use ILIAS\UI\Component\Input\Container\Form\Standard;
use ILIAS\Plugin\PersonalDataExport\Table\ExportTableDataRetrieval;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobDatabaseRepository;
use ILIAS\Plugin\PersonalDataExport\UI\ExportFormBuilder;
use ILIAS\Data\Range;
use ILIAS\Data\Order;

/**
 * @ilCtrl_IsCalledBy ilPersonalDataExportConfigGUI: ilObjComponentSettingsGUI
 */
final class ilPersonalDataExportConfigGUI extends ilPluginConfigGUI
{
    private Container $dic;
    protected WrapperFactory $wrapper;
    protected RefineryFactory $refinery;
    private ExportFormBuilder $form_builder;

    public function __construct()
    {
        global $DIC;
        $this->dic = $DIC;
        $this->wrapper = $DIC->http()->wrapper();
        $this->refinery = $DIC->refinery();
        $plugin = \ilPersonalDataExportPlugin::getInstance();
        $this->form_builder = new ExportFormBuilder($this->dic, $plugin);
    }

    public function performCommand(string $cmd): void
    {
        match ($cmd) {
            'configure' => $this->list(),
            'create' => $this->create(),
            'save' => $this->save(),
            'download' => $this->download(),
            'delete' => $this->delete(),
            default => $this->list(),
        };
    }

    private function list(): void
    {
        $f = $this->dic->ui()->factory();

        $toolbar = $this->dic->toolbar();
        /** @var ilPersonalDataExportPlugin $plugin */
        $plugin = $this->getPluginObject();

        $toolbar->addComponent(
            $f->button()->standard(
                $plugin->txt('pdat_exp_add_export'),
                $this->dic->ctrl()->getLinkTarget($this, 'create')
            )
        );

        $columns = [
            'initiator' => $f->table()->column()->text($plugin->txt('pdat_exp_initiator')),
            'subject' => $f->table()->column()->text($plugin->txt('pdat_exp_subject')),
            'status' => $f->table()->column()->text($plugin->txt('pdat_exp_status')),
            'format' => $f->table()->column()->text($plugin->txt('pdat_exp_format')),
            'created_at' => $f->table()->column()->text($plugin->txt('pdat_exp_created_at')),
            'finished_at' => $f->table()->column()->text($plugin->txt('pdat_exp_finished_at')),
            'file_size' => $f->table()->column()->text($plugin->txt('pdat_exp_file_size')),
            'actions' => $f->table()->column()->text($plugin->txt('pdat_exp_actions')),
        ];

        $retrieval = new ExportTableDataRetrieval(
            $this->dic['plugin.pdat_exp.repository'],
            $this->dic->ui()->factory(),
            $this->dic->ui()->renderer(),
            $this->dic->ctrl(),
            $plugin,
        );

        $filter_inputs = [
            'status' => $f->input()->field()->select(
                $plugin->txt('pdat_exp_filter_status'),
                JobStatus::getStatusesWithLabel()
            ),
            'initiator' => $f->input()->field()->text($plugin->txt('pdat_exp_filter_initiator')),
            'subject' => $f->input()->field()->text($plugin->txt('pdat_exp_filter_subject')),
        ];

        $filter = $this->dic->uiService()->filter()->standard(
            'pdat_exp_filter',
            $this->dic->ctrl()->getLinkTarget($this, 'list'),
            $filter_inputs,
            [true, true, true],
            true,
            true
        );

        $filter_data = $this->dic->uiService()->filter()->getData($filter);

        $table = $f->table()->data($plugin->txt('pdat_exp_exports'), $columns, $retrieval)
            ->withRange(new Range(0, 10))
            ->withOrder(new Order('created_at', Order::DESC))
            ->withRequest($this->dic->http()->request())
            ->withFilter($filter_data);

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

        $start_date = $start_date_obj?->format('Y-m-d H:i:s');
        $end_date = $end_date_obj?->format('Y-m-d H:i:s');

        $exportJob = new ExportJob(
            null,
            $this->dic->user()->getId(),
            $subject_id,
            JobStatus::PENDING,
            $data['format'],
            time(),
            0,
            '',
            json_encode([
                'start' => $start_date,
                'end' => $end_date,
                'providers' => array_keys(array_filter($data['providers'] ?? [])),
            ])
        );

        $repository = new ExportJobDatabaseRepository($this->dic->database());
        $repository->create($exportJob);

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
        if (empty($file_path) || !file_exists($file_path)) {
            $this->dic->ui()->mainTemplate()->setOnScreenMessage('failure', $this->getPluginObject()->txt('pdat_exp_job_file_not_found'), true);
            $this->dic->ctrl()->redirect($this, 'list');
        }

        \ilFileDelivery::deliverFileAttached($file_path, basename($file_path));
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

        $file_path = $job->getFilePath();
        if (!empty($file_path)) {
            $filesystem = $this->dic->filesystem()->storage();
            $data_dir = \ilFileUtils::getDataDir();
            if (strpos($file_path, $data_dir) === 0) {
                $relative_path = ltrim(substr($file_path, strlen($data_dir)), '/');
                if ($filesystem->has($relative_path)) {
                    $filesystem->delete($relative_path);

                    $dir = dirname($relative_path);
                    if ($filesystem->hasDir($dir) && count($filesystem->listContents($dir)) === 0) {
                        $filesystem->deleteDir($dir);
                    }
                }
            } elseif (file_exists($file_path)) {
                @unlink($file_path);
            }
        }

        $repository->delete($job_id);

        $this->dic->ui()->mainTemplate()->setOnScreenMessage('success', $this->getPluginObject()->txt('pdat_exp_delete_success'), true);
        $this->dic->ctrl()->redirect($this, 'list');
    }

    private function triggerBackgroundTask(int $job_id): void
    {
        $factory = $this->dic->backgroundTasks()->taskFactory();
        $manager = $this->dic->backgroundTasks()->taskManager();
        $renderer = $this->dic->ui()->renderer();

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
