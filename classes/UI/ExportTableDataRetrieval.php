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

namespace ILIAS\Plugin\PersonalDataExport\UI;

use DateTimeImmutable;
use DateTimeZone;
use ilCtrlInterface;
use ILIAS\Plugin\PersonalDataExport\Model\Enum\JobStatus;
use ILIAS\UI\Component\Modal\RoundTrip;
use ILIAS\UI\Component\Table as I;
use ILIAS\Data\Range;
use ILIAS\Data\Order;
use Generator;
use ILIAS\UI\Component\Table\DataRowBuilder;
use ILIAS\Plugin\PersonalDataExport\Repository\Repository;
use ILIAS\UI\Factory;
use ILIAS\UI\Renderer;
use ilObjUser;
use ilPersonalDataExportConfigGUI;
use ilPersonalDataExportPlugin;
use ilUtil;

final class ExportTableDataRetrieval implements I\DataRetrieval
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $records = null;

    /** @var RoundTrip[] */
    private array $modals = [];

    private ?array $filter_data = null;

    public function __construct(
        private readonly ilCtrlInterface $ctrl,
        private readonly Factory $ui_factory,
        private readonly Renderer $renderer,
        private readonly ilObjUser $current_user,
        private readonly ilPersonalDataExportPlugin $plugin,
        private readonly Repository $repository,
    ) {
    }

    private function parseDateString(?string $str): ?int
    {
        if (!$str) {
            return null;
        }
        $formats = [
            'Y-m-d H:i',
            'Y-m-d',
            'Y.m.d H:i',
            'Y.m.d',
        ];
        foreach ($formats as $format) {
            $dt = DateTimeImmutable::createFromFormat($format, $str);
            if ($dt !== false) {
                return $dt->getTimestamp();
            }
        }
        return null;
    }

    private function loadRecords(?array $filter_data = null, ?Range $range = null, ?Order $order = null): array
    {
        $this->filter_data = $filter_data;

        $db_filter = [];
        if ($filter_data !== null) {
            if (isset($filter_data['status']) && trim($filter_data['status']) !== '') {
                $db_filter['status'] = $filter_data['status'];
            }
            if (isset($filter_data['format']) && trim($filter_data['format']) !== '') {
                $db_filter['format'] = $filter_data['format'];
            }
            if (isset($filter_data['initiator']) && trim($filter_data['initiator']) !== '') {
                $db_filter['initiator_usr_id'] = ilObjUser::getUserIdByLogin($filter_data['initiator']);
            }
            if (isset($filter_data['subject']) && trim($filter_data['subject']) !== '') {
                $db_filter['subject_usr_id'] = ilObjUser::getUserIdByLogin($filter_data['subject']);
            }
            if (isset($filter_data['created_at_from']) && trim($filter_data['created_at_from']) !== '') {
                $db_filter['created_at_from'] = $this->parseDateString($filter_data['created_at_from']);
            }
            if (isset($filter_data['created_at_to']) && trim($filter_data['created_at_to']) !== '') {
                $db_filter['created_at_to'] = $this->parseDateString($filter_data['created_at_to']);
            }
        }

        $limit = $range?->getLength();
        $offset = $range?->getStart();

        $order_column = null;
        $order_direction = null;

        if ($order !== null) {
            foreach ($order->get() as $column => $direction) {
                $order_direction = $direction;
                $order_column = match ($column) {
                    'status' => 'status',
                    'format' => 'format',
                    'finished_at' => 'finished_at',
                    'initiator' => 'initiator_usr_id',
                    'subject' => 'subject_usr_id',
                    default => 'created_at'
                };
                break;
            }
        }

        $export_jobs = $this->repository->findAll($limit, $offset, $db_filter, $order_column, $order_direction);

        $rows = [];
        $this->modals = [];
        foreach ($export_jobs as $export_job) {
            $status = $export_job->getStatus()->getTranslation();
            $format = $export_job->getFormat();

            $initiator = new ilObjUser($export_job->getInitiatorId());
            $subject = new ilObjUser($export_job->getSubjectId());

            $initiator_login = $initiator->getLogin();
            $subject_login = $subject->getLogin();

            $this->ctrl->setParameterByClass(ilPersonalDataExportConfigGUI::class, 'job_id', (string) $export_job->getId());
            $download_url = $this->ctrl->getLinkTargetByClass(ilPersonalDataExportConfigGUI::class, 'download');
            $mail_url = $this->ctrl->getLinkTargetByClass(ilPersonalDataExportConfigGUI::class, 'mail');
            $delete_url = $this->ctrl->getLinkTargetByClass(ilPersonalDataExportConfigGUI::class, 'delete');

            $delete_button = $this->ui_factory->button()->primary($this->plugin->txt('pdat_exp_delete'), $delete_url);
            $delete_modal = $this->ui_factory->modal()->roundtrip(
                $this->plugin->txt('pdat_exp_delete'),
                [$this->ui_factory->messageBox()->info($this->plugin->txt('pdat_exp_confirm_delete'))]
            )->withActionButtons([$delete_button]);

            $this->modals[] = $delete_modal;

            $action_items = [];
            if ($export_job->getStatus() === JobStatus::FINISHED) {
                $action_items[] = $this->ui_factory->link()->standard($this->plugin->txt('pdat_exp_download'), $download_url);
                $action_items[] = $this->ui_factory->link()->standard($this->plugin->txt('pdat_exp_mail'), $mail_url);
            }
            $action_items[] = $this->ui_factory->button()->shy($this->plugin->txt('pdat_exp_delete'), '#')->withOnClick($delete_modal->getShowSignal());

            $actions = $this->ui_factory->dropdown()->standard($action_items);

            $file_path = $export_job->getFilePath();
            if (!$file_path || !file_exists($file_path)) {
                $file_size = '-';
            } else {
                $file_size = ilUtil::formatSize(filesize($file_path));
            }

            $rows[] = [
                'id' => $export_job->getId(),
                'created_at' => $export_job->getCreatedAt(),
                'finished_at' => $export_job->getFinishedAt(),
                'status' => $status,
                'initiator' => $initiator_login,
                'subject' => $subject_login,
                'format' => $format,
                'file_size' => $file_size,
                'actions' => $this->renderer->render($actions),
            ];
        }

        return $rows;
    }

    /**
     * @return RoundTrip[]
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
        $records = $this->loadRecords($filter_data, $range, $order);

        foreach ($records as $rec) {
            $tz = new DateTimeZone($this->current_user->getTimeZone());

            $rec["created_at"] = (new DateTimeImmutable())
                ->setTimestamp((int) $rec["created_at"])
                ->setTimezone($tz);

            if ($rec["finished_at"] === 0) {
                unset($rec["finished_at"]);
            } else {
                $rec["finished_at"] = (new DateTimeImmutable())
                    ->setTimestamp((int) $rec["finished_at"])
                    ->setTimezone($tz);
            }

            yield $row_builder->buildDataRow((string) $rec['id'], $rec);
        }
    }

    public function getTotalRowCount(?array $filter_data, ?array $additional_parameters): ?int
    {
        $db_filter = [];
        if ($filter_data !== null) {
            if (isset($filter_data['status']) && trim($filter_data['status']) !== '') {
                $db_filter['status'] = $filter_data['status'];
            }
            if (isset($filter_data['format']) && trim($filter_data['format']) !== '') {
                $db_filter['format'] = $filter_data['format'];
            }
            if (isset($filter_data['initiator']) && trim($filter_data['initiator']) !== '') {
                $db_filter['initiator_usr_id'] = ilObjUser::getUserIdByLogin($filter_data['initiator']);
            }
            if (isset($filter_data['subject']) && trim($filter_data['subject']) !== '') {
                $db_filter['subject_usr_id'] = ilObjUser::getUserIdByLogin($filter_data['subject']);
            }
            if (isset($filter_data['created_at_from']) && trim($filter_data['created_at_from']) !== '') {
                $db_filter['created_at_from'] = $this->parseDateString($filter_data['created_at_from']);
            }
            if (isset($filter_data['created_at_to']) && trim($filter_data['created_at_to']) !== '') {
                $db_filter['created_at_to'] = $this->parseDateString($filter_data['created_at_to']);
            }
        }

        return $this->repository->countAll($db_filter);
    }
}
