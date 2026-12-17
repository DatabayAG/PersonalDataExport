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

namespace ILIAS\Plugin\PersonalDataExport\Repository;

use DateTimeImmutable;
use ilDBConstants;
use ilDBInterface;
use ILIAS\Data\Range;
use ILIAS\Plugin\PersonalDataExport\Enum\JobStatus;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;

class ExportJobRepository
{
    public const TABLE_NAME = "pdat_exp_jobs";
    private ilDBInterface $db;

    public function __construct(?ilDBInterface $db = null)
    {
        global $DIC;
        $this->db = $db ?: $DIC->database();
    }
    public function create(ExportJob $export_job): int
    {
        $id = $this->db->nextId(self::TABLE_NAME);
        $this->db->insert(self::TABLE_NAME, [
            "id" => [ilDBConstants::T_INTEGER, $id],
            "initiator_usr_id" => [ilDBConstants::T_INTEGER, $export_job->getInitiatorId()],
            "subject_usr_id" => [ilDBConstants::T_INTEGER, $export_job->getSubjectId()],
            "status" => [ilDBConstants::T_TEXT, $export_job->getStatus()->value],
            "format" => [ilDBConstants::T_TEXT, $export_job->getFormat()],
            "created_at" => [ilDBConstants::T_INTEGER, $export_job->getCreatedAt()],
            "finished_at" => [ilDBConstants::T_INTEGER, $export_job->getFinishedAt()],
            "file_path" => [ilDBConstants::T_TEXT, $export_job->getFilePath()],
            "start_date" => [ilDBConstants::T_INTEGER, $export_job->getStartDate()],
            "end_date" => [ilDBConstants::T_INTEGER, $export_job->getEndDate()],
            "providers" => [ilDBConstants::T_TEXT, json_encode($export_job->getProviders(), JSON_THROW_ON_ERROR)],
            "language" => [ilDBConstants::T_TEXT, $export_job->getLanguage()],
            "date_representation" => [ilDBConstants::T_TEXT, $export_job->getDateRepresentation()],
        ]);

        return $id;
    }

    /**
     * @param array{
     *     status: null|string,
     *     initiator_usr_id: null|int,
     *     subject_usr_id: null|int,
     *     created_at: array{
     *       from: null|DateTimeImmutable,
     *       to: null|DateTimeImmutable
     *     }
     * } $filter
     * @return ExportJob[]
     */
    public function findAll(
        array $filter = [],
        ?Range $range = null,
        string $order_column = "created_at",
        string $order_direction = "DESC"
    ): array {
        $sql_filters = $this->buildSqlFilters($filter);

        if ($range) {
            $this->db->setLimit($range->getLength(), $range->getStart());
        }

        $result = $this->db->query(
            "SELECT * FROM " . self::TABLE_NAME
            . ($sql_filters !== [] ? " WHERE " . implode(" AND ", $sql_filters) : "")
            . " ORDER BY $order_column " . (strtoupper($order_direction) === "ASC" ? "ASC" : "DESC")
        );

        $rows = [];
        while ($row = $this->db->fetchAssoc($result)) {
            $rows[] = $this->map($row);
        }

        return $rows;
    }

    /**
     * @param array{
     *     status: null|string,
     *     initiator_usr_id: null|int,
     *     subject_usr_id: null|int,
     *     created_at: array{
     *       from: null|DateTimeImmutable,
     *       to: null|DateTimeImmutable
     *     }
     * } $filter
     */
    public function countAll(array $filter = []): int
    {
        $sql_filters = $this->buildSqlFilters($filter);

        $result = $this->db->query(
            "SELECT COUNT(*) as cnt FROM " . self::TABLE_NAME
            . ($sql_filters !== [] ? " WHERE " . implode(" AND ", $sql_filters) : "")
        );
        $row = $this->db->fetchAssoc($result);

        return (int) $row["cnt"];
    }

    /**
     * @param array{
     *     status: null|string,
     *     initiator_usr_id: null|int,
     *     subject_usr_id: null|int,
     *     created_at: array{
     *       from: null|DateTimeImmutable,
     *       to: null|DateTimeImmutable
     *     }
     * } $filter
     */
    private function buildSqlFilters(array $filter): array
    {
        $sql_filters = [];
        foreach ($filter as $key => $value) {
            if ($value === null) {
                continue;
            }

            if ($key === "created_at") {
                $sql_filter = $this->getDateFromToFilter($key, is_array($value) ? $value : []);
                if ($sql_filter) {
                    $sql_filters[] = $sql_filter;
                }
            } elseif (is_int($value)) {
                $sql_filters[] = $this->db->equals($key, $value, ilDBConstants::T_INTEGER);
            } else {
                $sql_filters[] = $this->db->like($key, ilDBConstants::T_TEXT, "%$value%");
            }
        }
        return $sql_filters;
    }

    /**
     * @param array{from: null|DateTimeImmutable, to: null|DateTimeImmutable} $duration
     */
    private function getDateFromToFilter(string $column_name, array $duration): ?string
    {
        if (array_keys($duration) === ["from", "to"] && $duration !== ["from" => null, "to" => null]) {
            $from = $duration["from"];
            $to = $duration["to"];

            $sql_filter = "";
            if ($from && $to) {
                $sql_filter = $column_name
                    . " BETWEEN "
                    . $this->db->quote($from->getTimestamp(), ilDBConstants::T_INTEGER)
                    . " AND "
                    . $this->db->quote($to->getTimestamp(), ilDBConstants::T_INTEGER);
            }

            if ($from && !$to) {
                $sql_filter = $column_name
                    . " >= "
                    . $this->db->quote($from->getTimestamp(), ilDBConstants::T_INTEGER);
            }

            if (!$from && $to) {
                $sql_filter = $column_name
                    . " <= "
                    . $this->db->quote($to->getTimestamp(), ilDBConstants::T_INTEGER);
            }

            if ($sql_filter) {
                return $sql_filter;
            }
        }
        return null;
    }

    private function map(array $row): ExportJob
    {
        return new ExportJob(
            (int) $row["id"],
            (int) $row["initiator_usr_id"],
            (int) $row["subject_usr_id"],
            JobStatus::tryFrom($row["status"]) ?? JobStatus::FAILED,
            (string) $row["format"],
            (int) $row["created_at"],
            (int) $row["finished_at"],
            (string) $row["file_path"],
            isset($row["start_date"]) ? (int) $row["start_date"] : null,
            isset($row["end_date"]) ? (int) $row["end_date"] : null,
            isset($row["providers"]) ? json_decode($row["providers"], true, 512, JSON_THROW_ON_ERROR) : [],
            $row["language"] ?? null,
            $row["date_representation"] ?? null
        );
    }

    public function findById(int $id): ?ExportJob
    {
        $result = $this->db->queryF(
            "SELECT * FROM " . self::TABLE_NAME . " WHERE id = %s",
            [ilDBConstants::T_INTEGER],
            [$id]
        );

        $row = $this->db->fetchAssoc($result);
        if (!$row) {
            return null;
        }

        return $this->map($row);
    }

    public function delete(int $id): bool
    {
        $result = $this->db->manipulateF(
            "DELETE FROM " . self::TABLE_NAME . " WHERE id = %s",
            [ilDBConstants::T_INTEGER],
            [$id]
        );

        return $result === 1;
    }

    public function updateJobStatus(ExportJob $job): void
    {
        $this->db->update(self::TABLE_NAME, [
            "status" => [ilDBConstants::T_TEXT, $job->getStatus()->value],
            "finished_at" => [ilDBConstants::T_INTEGER, $job->getFinishedAt()],
            "file_path" => [ilDBConstants::T_TEXT, $job->getFilePath()],
            "language" => [ilDBConstants::T_TEXT, $job->getLanguage()],
            "date_representation" => [ilDBConstants::T_TEXT, $job->getDateRepresentation()],
        ], [
            "id" => [ilDBConstants::T_INTEGER, $job->getId()]
        ]);
    }

    public function update(ExportJob $job): void
    {
        $this->db->update(self::TABLE_NAME, [
            "initiator_usr_id" => [ilDBConstants::T_INTEGER, $job->getInitiatorId()],
            "subject_usr_id" => [ilDBConstants::T_INTEGER, $job->getSubjectId()],
            "status" => [ilDBConstants::T_TEXT, $job->getStatus()->value],
            "format" => [ilDBConstants::T_TEXT, $job->getFormat()],
            "created_at" => [ilDBConstants::T_INTEGER, $job->getCreatedAt()],
            "finished_at" => [ilDBConstants::T_INTEGER, $job->getFinishedAt()],
            "file_path" => [ilDBConstants::T_TEXT, $job->getFilePath()],
            "start_date" => [ilDBConstants::T_INTEGER, $job->getStartDate()],
            "end_date" => [ilDBConstants::T_INTEGER, $job->getEndDate()],
            "providers" => [ilDBConstants::T_TEXT, json_encode($job->getProviders(), JSON_THROW_ON_ERROR)],
            "language" => [ilDBConstants::T_TEXT, $job->getLanguage()],
            "date_representation" => [ilDBConstants::T_TEXT, $job->getDateRepresentation()],
        ], [
            "id" => [ilDBConstants::T_INTEGER, $job->getId()]
        ]);
    }

    /**
     * @return ExportJob[]
     */
    public function getPendingExportJobs(): array
    {
        $result = $this->db->queryF(
            "SELECT * FROM " . self::TABLE_NAME . " WHERE status = %s ORDER BY created_at ASC",
            [ilDBConstants::T_TEXT],
            [JobStatus::PENDING->value]
        );

        $rows = [];
        while ($row = $this->db->fetchAssoc($result)) {
            $rows[] = $this->map($row);
        }

        return $rows;
    }

    /**
     * @return ExportJob[]
     */
    public function findOlderThan(int $timestamp): array
    {
        $result = $this->db->queryF(
            "SELECT * FROM " . self::TABLE_NAME . " WHERE created_at < %s",
            [ilDBConstants::T_INTEGER],
            [$timestamp]
        );

        $jobs = [];
        while ($row = $this->db->fetchAssoc($result)) {
            $jobs[] = $this->map($row);
        }

        return $jobs;
    }
}
