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

namespace ILIAS\Plugin\PersonalDataExport\Table;

use ILIAS\UI\Component\Table as I;
use ILIAS\Data\Range;
use ILIAS\Data\Order;
use Generator;
use ILIAS\UI\Component\Table\DataRowBuilder;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobRepository;
use ILIAS\UI\Factory;
use ILIAS\UI\Renderer;
use ILIAS\Plugin\PersonalDataExport\Model\JobStatus;

final class ExportTableDataRetrieval implements I\DataRetrieval
{
    /** @var array<int, array<string, mixed>> */
    private array $records;

    /** @var \ILIAS\UI\Component\Modal\RoundTrip[] */
    private array $modals = [];

    public function __construct(
        private readonly ExportJobRepository $repository,
        private readonly Factory $ui_factory,
        private readonly Renderer $renderer,
        private readonly \ilCtrlInterface $ctrl,
        private readonly \ilPersonalDataExportPlugin $plugin,
    ) {
        $this->records = $this->loadRecords();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadRecords(): array
    {
        $export_jobs = $this->repository->findAll();

        $rows = [];
        foreach ($export_jobs as $export_job) {
            $created_at = date('Y-m-d H:i', $export_job->getCreatedAt());
            $status = $export_job->getStatus()->value;
            $format = $export_job->getFormat();
            $finished_at = $export_job->getFinishedAt() ? date('Y-m-d H:i', $export_job->getFinishedAt()) : '-';
            $initiator = new \ilObjUser($export_job->getInitiatorId());
            $subject = new \ilObjUser($export_job->getSubjectId());

            $this->ctrl->setParameterByClass(\ilPersonalDataExportConfigGUI::class, 'job_id', (string) $export_job->getId());
            $download_url = $this->ctrl->getLinkTargetByClass(\ilPersonalDataExportConfigGUI::class, 'download');
            $delete_url = $this->ctrl->getLinkTargetByClass(\ilPersonalDataExportConfigGUI::class, 'delete');

            $delete_button = $this->ui_factory->button()->primary($this->plugin->txt('personal_data_export_delete'), $delete_url);
            $delete_modal = $this->ui_factory->modal()->roundtrip(
                $this->plugin->txt('personal_data_export_delete'),
                [$this->ui_factory->messageBox()->info($this->plugin->txt('personal_data_export_confirm_delete'))]
            )->withActionButtons([$delete_button]);

            $this->modals[] = $delete_modal;

            $action_items = [];
            if ($export_job->getStatus() === JobStatus::FINISHED) {
                $action_items[] = $this->ui_factory->link()->standard($this->plugin->txt('personal_data_export_download'), $download_url);
            }
            $action_items[] = $this->ui_factory->button()->shy($this->plugin->txt('personal_data_export_delete'), '#')->withOnClick($delete_modal->getShowSignal());

            $actions = $this->ui_factory->dropdown()->standard($action_items);

            $file_path = $export_job->getFilePath();
            if (!$file_path || !file_exists($file_path)) {
                $file_size = '-';
            } else {
                $file_size = \ilUtil::formatSize(filesize($file_path));
            }

            $rows[] = [
                'id' => $export_job->getId(),
                'created_at' => $created_at,
                'status' => $status,
                'format' => $format,
                'finished_at' => $finished_at,
                'initiator' => $initiator->getLogin(),
                'subject' => $subject->getLogin(),
                'file_size' => $file_size,
                'actions' => $this->renderer->render($actions),
            ];
        }

        return $rows;
    }

    /**
     * @return \ILIAS\UI\Component\Modal\RoundTrip[]
     */
    public function getModals(): array
    {
        return $this->modals;
    }

    public function getRows(
        DataRowBuilder $row_builder,
        array $visible_column_ids,
        Range $range,
        Order $order,
        ?array $filter_data,
        ?array $additional_parameters
    ): Generator
    {
        [$field, $dir] = $order->join([], fn ($ret, $k, $v) => [$k, $v]);
        usort($this->records, static function ($a, $b) use ($field) {
            $va = $a[$field] ?? null;
            $vb = $b[$field] ?? null;
            return $va <=> $vb;
        });
        if ($dir === 'DESC') {
            $this->records = array_reverse($this->records);
        }

        $this->records = array_slice($this->records, $range->getStart(), $range->getLength());

        foreach ($this->records as $rec) {
            yield $row_builder->buildDataRow((string) $rec['id'], $rec);
        }
    }

    public function getTotalRowCount(?array $filter_data, ?array $additional_parameters): ?int
    {
        return count($this->repository->findAll());
    }
}
