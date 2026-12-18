<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

namespace ILIAS\Plugin\PersonalDataExport\Table;

use DateTimeImmutable;
use DateTimeZone;
use Generator;
use ilCalendarSettings;
use ilCtrlInterface;
use ILIAS\Data\Factory as DataFactory;
use ILIAS\Data\Order;
use ILIAS\Data\Range;
use ILIAS\Plugin\PersonalDataExport\Enum\PluginConfigCommand;
use ILIAS\Plugin\PersonalDataExport\Enum\TableActionType;
use ILIAS\Plugin\PersonalDataExport\Enum\JobStatus;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobRepository;
use ILIAS\UI\Component\Input\Container\Filter\Standard;
use ILIAS\UI\Component\Table\Action\Multi as MultiTableAction;
use ILIAS\UI\Component\Table\Action\Single as SingleTableAction;
use ILIAS\UI\Component\Table\Action\Standard as StandardTableAction;
use ILIAS\UI\Component\Table\Data;
use ILIAS\UI\Component\Table\DataRetrieval;
use ILIAS\UI\Component\Table\DataRowBuilder;
use ILIAS\UI\Factory as UIFactory;
use ILIAS\UI\Renderer as UIRenderer;
use ILIAS\UI\URLBuilder;
use ilLogger;
use ilObjUser;
use ilPersonalDataExportConfigGUI;
use ilPersonalDataExportPlugin;
use ilUIService;
use ilUtil;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

class ExportRequestOverviewTable implements DataRetrieval
{
    private readonly ilUIService $ui_service;
    private readonly UIFactory $ui_factory;
    private readonly ServerRequestInterface $request;
    private readonly DataFactory $data_factory;
    private readonly ilCtrlInterface $ctrl;
    private readonly Standard $filter;
    private readonly Data $table;
    private readonly UIRenderer $ui_renderer;
    private readonly ilObjUser $user;
    private readonly DateTimeZone $user_timezone;
    private ilPersonalDataExportPlugin $plugin;
    private ExportJobRepository $repo;
    private ilLogger $logger;

    public function __construct()
    {
        global $DIC;
        $this->logger = $DIC->logger()->root();
        $this->ui_factory = $DIC->ui()->factory();
        $this->ui_service = $DIC->uiService();
        $this->request = $DIC->http()->request();
        $this->data_factory = new DataFactory();
        $this->ctrl = $DIC->ctrl();
        $this->ui_renderer = $DIC->ui()->renderer();
        $this->user = $DIC->user();
        $this->user_timezone = new DateTimeZone($this->user->getTimeZone());
        $this->plugin = ilPersonalDataExportPlugin::getInstance();
        $this->repo = new ExportJobRepository($DIC->database());

        $this->filter = $this->buildFilter();
        $this->table = $this->buildTable();
    }

    public function getRows(
        DataRowBuilder $row_builder,
        array $visible_column_ids,
        Range $range,
        Order $order,
        ?array $filter_data,
        ?array $additional_parameters
    ): Generator {
        [$order_field, $order_direction] = $order->join([], fn ($ret, $key, $value) => [$key, $value]);

        $ui_filter_data = $this->mapUiFilterData($this->ui_service->filter()->getData($this->filter) ?? []);

        $table_rows = $this->buildTableRows($this->repo->findAll(
            $ui_filter_data,
            $range,
            match ($order_field) {
                "status" => "status",
                "finished_at" => "finished_at",
                "initiator" => "initiator_usr_id",
                "subject" => "subject_usr_id",
                default => "created_at"
            },
            $order_direction
        ));

        foreach ($table_rows as $row) {
            $row["created_at"] = (new DateTimeImmutable())
                ->setTimestamp((int) $row["created_at"])
                ->setTimezone($this->user_timezone);

            if (!$row["finished_at"]) {
                unset($row["finished_at"]);
            } else {
                $row["finished_at"] = (new DateTimeImmutable())
                    ->setTimestamp((int) $row["finished_at"])
                    ->setTimezone($this->user_timezone);
            }

            yield $row_builder->buildDataRow((string) $row["id"], $row);
        }
    }

    /**
     * @param ?array{
     *     status: null|string,
     *     initiator: null|string,
     *     subject: null|string,
     *     created_at_from: null|string,
     *     created_at_to: null|string
     * } $filter_data
     * @return array{
     *     status: null|string,
     *     initiator_usr_id: null|int,
     *     subject_usr_id: null|int,
     *     created_at: array{
     *       from: null|DateTimeImmutable,
     *       to: null|DateTimeImmutable
     *     }
     * } $filter_data
     */
    private function mapUiFilterData(?array $filter_data): array
    {
        $mapped_filter_data = [
            "status" => null,
            "initiator_usr_id" => null,
            "subject_usr_id" => null,
            "created_at" => [
                "from" => null,
                "to" => null,
            ]
        ];

        if (isset($filter_data["status"]) && trim($filter_data["status"]) !== "") {
            $mapped_filter_data["status"] = $filter_data["status"];
        }
        if (isset($filter_data["initiator"]) && trim($filter_data["initiator"]) !== "") {
            $mapped_filter_data["initiator_usr_id"] = ilObjUser::getUserIdByLogin($filter_data["initiator"]);
        }

        if (isset($filter_data["subject"]) && trim($filter_data["subject"]) !== "") {
            $mapped_filter_data["subject_usr_id"] = ilObjUser::getUserIdByLogin($filter_data["subject"]);
        }

        $created_at_from = null;
        $created_at_to = null;
        if (isset($filter_data["created_at_from"]) && trim($filter_data["created_at_from"]) !== "") {
            try {
                $created_at_from = new DateTimeImmutable($filter_data["created_at_from"], $this->user_timezone);
            } catch (Throwable $ex) {
                $this->logger->debug(sprintf(
                    "Error occurred trying to build DateTime object from string '%s'. Ex.: %s",
                    $filter_data["created_at_from"],
                    $ex->getMessage()
                ));
            }
        }

        if (isset($filter_data["created_at_to"]) && trim($filter_data["created_at_to"]) !== "") {
            try {
                $created_at_to = new DateTimeImmutable($filter_data["created_at_to"], $this->user_timezone);

                $parsed_date = date_parse($filter_data["created_at_to"]);
                if (
                    $parsed_date["hour"] === false
                    && $parsed_date["minute"] === false
                    && $parsed_date["second"] === false
                ) {
                    $created_at_to = $created_at_to->setTime(23, 59, 59);
                }
            } catch (Throwable $ex) {
                $this->logger->debug(sprintf(
                    "Error occurred trying to build DateTime object from string '%s'. Ex.: %s",
                    $filter_data["created_at_from"],
                    $ex->getMessage()
                ));
            }
        }

        $mapped_filter_data["created_at"] = [
            "from" => $created_at_from,
            "to" => $created_at_to
        ];


        return $mapped_filter_data;
    }

    public function getTotalRowCount(?array $filter_data, ?array $additional_parameters): ?int
    {
        $ui_filter_data = $this->mapUiFilterData($this->ui_service->filter()->getData($this->filter) ?? []);

        return $this->repo->countAll($ui_filter_data);
    }

    private function buildFilter(): Standard
    {
        return $this->ui_service->filter()->standard(
            "pdat_exp_filter",
            $this->ctrl->getLinkTargetByClass(ilPersonalDataExportConfigGUI::class, PluginConfigCommand::SHOW_EXPORT_REQUESTS->value),
            [
                "status" => $this->ui_factory->input()->field()->select(
                    $this->plugin->txt("overview.filter.status"),
                    JobStatus::getStatusesWithLabel()
                ),
                "initiator" => $this->ui_factory->input()->field()->text($this->plugin->txt("overview.filter.initiator")),
                "subject" => $this->ui_factory->input()->field()->text($this->plugin->txt("overview.filter.subject")),
                "created_at_from" => $this->ui_factory->input()->field()->text($this->plugin->txt("overview.filter.created_at_from")),
                "created_at_to" => $this->ui_factory->input()->field()->text($this->plugin->txt("overview.filter.created_at_to")),
            ],
            [true, true, true, true, true],
            true,
            true
        );
    }

    private function buildTable(): Data
    {
        $ui_table = $this->ui_factory->table();

        if ((int) $this->user->getTimeFormat() === ilCalendarSettings::TIME_FORMAT_12) {
            $date_format = $this->data_factory->dateFormat()->withTime12($this->user->getDateFormat());
        } else {
            $date_format = $this->data_factory->dateFormat()->withTime24($this->user->getDateFormat());
        }

        return $ui_table->data(
            $this->plugin->txt("overview.table.title"),
            [
                "created_at" => $ui_table->column()->date($this->plugin->txt("overview.table.created_at"), $date_format)
                    ->withIsSortable(true),
                "finished_at" => $ui_table->column()->date($this->plugin->txt("overview.table.finished_at"), $date_format)
                    ->withIsSortable(true),
                "status" => $ui_table->column()->text($this->plugin->txt("export.status.title"))
                    ->withIsSortable(false),
                "initiator" => $ui_table->column()->text($this->plugin->txt("overview.table.initiator"))
                    ->withIsSortable(true),
                "subject" => $ui_table->column()->text($this->plugin->txt("overview.table.subject"))
                    ->withIsSortable(true),
                "format" => $ui_table->column()->text($this->plugin->txt("export.format.title"))
                    ->withIsSortable(false),
                "file_size" => $ui_table->column()->text($this->plugin->txt("overview.table.file_size"))
                    ->withIsSortable(true),
                "actions" => $ui_table->column()->text($this->plugin->txt("overview.table.actions"))
                    ->withIsSortable(false),
            ],
            $this
        )
            ->withRange(new Range(0, 11))
            ->withOrder(new Order("created_at", Order::DESC))
            ->withId("ExportRequestOverviewTable")
            ->withRequest($this->request)
            ->withActions([
                "multiDelete" => $this->buildTableAction(
                    $this->plugin->txt("overview.table.actions.delete.multi.title"),
                    "multiDelete",
                    PluginConfigCommand::MULTI_DELETE_EXPORT_REQUEST,
                    TableActionType::MULTI
                )
            ]);

    }

    /**
     * @param ExportJob[] $export_jobs
     * @return list<array{"login": string, "mail": string, "login_success_date": string}>
     */
    private function buildTableRows(array $export_jobs): array
    {
        $table_rows = [];

        foreach ($export_jobs as $export_job) {
            $initiator = new ilObjUser($export_job->getInitiatorId());
            $subject = new ilObjUser($export_job->getSubjectId());

            $this->ctrl->setParameterByClass(ilPersonalDataExportConfigGUI::class, "job_id", (string) $export_job->getId());

            $delete_modal = $this->ui_factory->modal()->roundtrip(
                $this->plugin->txt("overview.table.actions.delete.single"),
                [$this->ui_factory->messageBox()->info($this->plugin->txt("overview.table.actions.delete.single.confirm"))]
            )->withActionButtons([
                $this->ui_factory->button()->primary(
                    $this->plugin->txt("overview.table.actions.delete.single"),
                    $this->ctrl->getLinkTargetByClass(ilPersonalDataExportConfigGUI::class, PluginConfigCommand::DELETE_EXPORT_REQUEST->value)
                )
            ]);

            $action_items = [];
            if ($export_job->getStatus() === JobStatus::FINISHED) {
                $action_items[] = $this->ui_factory->link()->standard(
                    $this->plugin->txt("overview.table.actions.download"),
                    $this->ctrl->getLinkTargetByClass(ilPersonalDataExportConfigGUI::class, PluginConfigCommand::DOWNLOAD_EXPORT_REQUEST->value)
                );
                $action_items[] = $this->ui_factory->link()->standard(
                    $this->plugin->txt("mail.title"),
                    $this->ctrl->getLinkTargetByClass(ilPersonalDataExportConfigGUI::class, PluginConfigCommand::MAIL_EXPORT_REQUEST->value)
                );
            }
            $action_items[] = $this->ui_factory->button()
                ->shy($this->plugin->txt("overview.table.actions.delete.single"), "#")
                ->withOnClick($delete_modal->getShowSignal());

            $actions = $this->ui_factory->dropdown()->standard($action_items);

            $file_path = $export_job->getFilePath();
            if (!$file_path || !file_exists($file_path)) {
                $file_size = "-";
            } else {
                $file_size = ilUtil::formatSize(filesize($file_path));
            }

            $table_rows[] = [
                "id" => $export_job->getId(),
                "created_at" => $export_job->getCreatedAt(),
                "finished_at" => $export_job->getFinishedAt(),
                "status" => $export_job->getStatus()->getTranslation(),
                "initiator" => $initiator->getLogin(),
                "subject" => $subject->getLogin(),
                "format" => $export_job->getFormat(),
                "file_size" => $file_size,
                "actions" => $this->ui_renderer->render([$actions, $delete_modal]),
            ];
        }

        return $table_rows;
    }

    private function buildTableAction(string $title, string $parameter, PluginConfigCommand $cmd, TableActionType $type = TableActionType::STANDARD): StandardTableAction|SingleTableAction|MultiTableAction
    {
        $url_builder = new URLBuilder($this->data_factory->uri(ILIAS_HTTP_PATH . "/" . $this->ctrl->getLinkTargetByClass(
            ilPersonalDataExportConfigGUI::class,
            $cmd->value
        )));

        [$url_builder, $action_token, $row_token] = $url_builder->acquireParameters(
            [ilPersonalDataExportPlugin::ID],
            "table_action",
            "export_request_id"
        );

        switch ($type) {
            default:
                return $this->ui_factory->table()->action()->standard(
                    $title,
                    $url_builder->withParameter($action_token, $parameter),
                    $row_token
                );
            case TableActionType::SINGLE:
                return $this->ui_factory->table()->action()->single(
                    $title,
                    $url_builder->withParameter($action_token, $parameter),
                    $row_token
                );
            case TableActionType::MULTI:
                return $this->ui_factory->table()->action()->multi(
                    $title,
                    $url_builder->withParameter($action_token, $parameter),
                    $row_token
                );
        }
    }

    public function render(): string
    {
        return $this->ui_renderer->render([$this->filter, $this->table]);
    }
}
