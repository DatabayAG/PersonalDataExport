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
    /** @var array<int, array<string, mixed>>|null */
    private ?array $records = null;

    /** @var \ILIAS\UI\Component\Modal\RoundTrip[] */
    private array $modals = [];

    private ?array $filter_data = null;

    public function __construct(
        private readonly \ilCtrlInterface $ctrl,
        private readonly Factory $ui_factory,
        private readonly Renderer $renderer,
        private readonly \ilObjUser $current_user,
        private readonly \ilPersonalDataExportPlugin $plugin,
        private readonly ExportJobRepository $repository,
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
            $dt = \DateTimeImmutable::createFromFormat($format, $str);
            if ($dt !== false) {
                return $dt->getTimestamp();
            }
        }
        return null;
    }

    /** @inheritdoc */
    private function loadRecords(?array $filter_data = null): array
    {
        if ($this->records !== null && $this->filter_data === $filter_data) {
            return $this->records;
        }

        $date_format = $this->current_user->getDateFormat()->toString();
        if ($this->current_user->getTimeFormat() === (string) \ilCalendarSettings::TIME_FORMAT_24) {
            $time_format = 'H:i';
        } else {
            $time_format = 'H:i:s';
        }
        $timezone = $this->current_user->getTimeZone();

        $this->filter_data = $filter_data;

        $export_jobs = $this->repository->findAll();

        $rows = [];
        $this->modals = [];
        foreach ($export_jobs as $export_job) {
            $status = $export_job->getStatus()->getTranslation();
            $format = $export_job->getFormat();

            $created_at_ts = $export_job->getCreatedAt();
            $created_at_date = new \DateTimeImmutable('@' . $created_at_ts);
            $created_at_date = $created_at_date->setTimezone(new \DateTimeZone($timezone));
            $created_at = $created_at_date->format($date_format . ' ' . $time_format);

            if ($export_job->getFinishedAt() === 0) {
                $finished_at_ts = null;
                $finished_at = '-';
            } else {
                $finished_at_ts = $export_job->getFinishedAt();
                $finished_at_date = new \DateTimeImmutable('@' . $finished_at_ts);
                $finished_at_date = $finished_at_date->setTimezone(new \DateTimeZone($timezone));
                $finished_at = $finished_at_date->format($date_format . ' ' . $time_format);
            }

            $initiator = new \ilObjUser($export_job->getInitiatorId());
            $subject = new \ilObjUser($export_job->getSubjectId());

            $initiator_login = $initiator->getLogin();
            $subject_login = $subject->getLogin();

            if ($filter_data !== null) {
                if (isset($filter_data['status']) && trim($filter_data['status']) !== '' && $export_job->getStatus()->value !== $filter_data['status']) {
                    continue;
                }
                if (isset($filter_data['initiator']) && trim($filter_data['initiator']) !== '' && stripos($initiator_login, $filter_data['initiator']) === false) {
                    continue;
                }
                if (isset($filter_data['subject']) && trim($filter_data['subject']) !== '' && stripos($subject_login, $filter_data['subject']) === false) {
                    continue;
                }
                if (isset($filter_data['created_at_from']) && trim($filter_data['created_at_from']) !== '' && $filter_data['created_at_from'] !== '') {
                    $from_ts = $this->parseDateString($filter_data['created_at_from']);
                    if ($from_ts !== null && $created_at_ts < $from_ts) {
                        continue;
                    }
                }
                if (isset($filter_data['created_at_to']) && trim($filter_data['created_at_to']) !== '' && $filter_data['created_at_to'] !== '') {
                    $to_ts = $this->parseDateString($filter_data['created_at_to']);
                    if ($to_ts !== null && $created_at_ts > $to_ts) {
                        continue;
                    }
                }
            }

            $this->ctrl->setParameterByClass(\ilPersonalDataExportConfigGUI::class, 'job_id', (string) $export_job->getId());
            $download_url = $this->ctrl->getLinkTargetByClass(\ilPersonalDataExportConfigGUI::class, 'download');
            $mail_url = $this->ctrl->getLinkTargetByClass(\ilPersonalDataExportConfigGUI::class, 'mail');
            $delete_url = $this->ctrl->getLinkTargetByClass(\ilPersonalDataExportConfigGUI::class, 'delete');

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
                $file_size = \ilUtil::formatSize(filesize($file_path));
            }

            $rows[] = [
                'id' => $export_job->getId(),
                'created_at' => $created_at,
                'created_at_ts' => $created_at_ts,
                'status' => $status,
                'format' => $format,
                'finished_at' => $finished_at,
                'finished_at_ts' => $finished_at_ts,
                'initiator' => $initiator_login,
                'subject' => $subject_login,
                'file_size' => $file_size,
                'actions' => $this->renderer->render($actions),
            ];
        }

        $this->records = $rows;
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
    ): Generator {
        if ($this->records === null || $this->filter_data !== $filter_data) {
            $this->records = $this->loadRecords($filter_data);
        }

        $field = $order->join([], fn($ret, $k, $v) => [$k, $v]);
        if (!empty($field)) {
            [$sort_field, $dir] = $field;

            $mapping = [
                'created_at' => 'created_at_ts',
                'finished_at' => 'finished_at_ts'
            ];
            $sort_key = $mapping[$sort_field] ?? $sort_field;

            usort($this->records, static function ($a, $b) use ($sort_key) {
                $va = $a[$sort_key] ?? null;
                $vb = $b[$sort_key] ?? null;
                return $va <=> $vb;
            });
            if ($dir === Order::DESC) {
                $this->records = array_reverse($this->records);
            }
        }

        $this->records = array_slice($this->records, $range->getStart(), $range->getLength());

        foreach ($this->records as $rec) {
            yield $row_builder->buildDataRow((string) $rec['id'], $rec);
        }
    }

    public function getTotalRowCount(?array $filter_data, ?array $additional_parameters): ?int
    {
        if ($this->records === null || $this->filter_data !== $filter_data) {
            return count($this->loadRecords($filter_data));
        }

        return count($this->records);
    }
}
