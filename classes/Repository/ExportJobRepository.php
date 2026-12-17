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
    public const TABLE_NAME = 'pdat_exp_jobs';
    private ilDBInterface $db;

    public function __construct(ilDBInterface $db)
    {
        $this->db = $db;
    }

    public function create(ExportJob $export_job): int
    {
        $id = $this->db->nextId(self::TABLE_NAME);
        $this->db->insert(self::TABLE_NAME, [
            'id' => [ilDBConstants::T_INTEGER, $id],
            'initiator_usr_id' => [ilDBConstants::T_INTEGER, $export_job->getInitiatorId()],
            'subject_usr_id' => [ilDBConstants::T_INTEGER, $export_job->getSubjectId()],
            'status' => [ilDBConstants::T_TEXT, $export_job->getStatus()->value],
            'format' => [ilDBConstants::T_TEXT, $export_job->getFormat()],
            'created_at' => [ilDBConstants::T_INTEGER, $export_job->getCreatedAt()],
            'finished_at' => [ilDBConstants::T_INTEGER, $export_job->getFinishedAt()],
            'file_path' => [ilDBConstants::T_TEXT, $export_job->getFilePath()],
            'start_date' => [ilDBConstants::T_INTEGER, $export_job->getStartDate()],
            'end_date' => [ilDBConstants::T_INTEGER, $export_job->getEndDate()],
            'providers' => [ilDBConstants::T_TEXT, json_encode($export_job->getProviders(), JSON_THROW_ON_ERROR)],
            'language' => [ilDBConstants::T_TEXT, $export_job->getLanguage()],
            'date_representation' => [ilDBConstants::T_TEXT, $export_job->getDateRepresentation()],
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
        string $order_column = 'created_at',
        string $order_direction = "DESC"
    ): array {
        $where = $this->buildWhere($filter);

        if ($range) {
            $this->db->setLimit($range->getLength(), $range->getStart());
        }

        $res = $this->db->query(
            "SELECT * FROM " . self::TABLE_NAME
            . " $where"
            . " ORDER BY $order_column " . (strtoupper($order_direction) === 'ASC' ? 'ASC' : 'DESC')
        );

        $rows = [];
        while ($row = $this->db->fetchAssoc($res)) {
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
        $where = $this->buildWhere($filter);
        $res = $this->db->query("SELECT COUNT(*) as cnt FROM " . self::TABLE_NAME . " $where");
        $row = $this->db->fetchAssoc($res);

        return (int) $row['cnt'];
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
    private function buildWhere(array $filter = []): string
    {
        if ($filter === []) {
            return "";
        }

        $clauses = [];
        if (isset($filter['subject_usr_id'])) {
            $clauses[] = "subject_usr_id = " . $this->db->quote($filter['subject_usr_id'], ilDBConstants::T_INTEGER);
        }
        if (isset($filter['initiator_usr_id'])) {
            $clauses[] = "initiator_usr_id = " . $this->db->quote($filter['initiator_usr_id'], ilDBConstants::T_INTEGER);
        }
        if (isset($filter['status'])) {
            $clauses[] = "status = " . $this->db->quote($filter['status'], ilDBConstants::T_TEXT);
        }
        if (isset($filter['created_at'])) {
            if ($filter['created_at']['from'] instanceof DateTimeImmutable) {
                $clauses[] = "created_at >= " . $this->db->quote($filter['created_at']['from']->getTimestamp(), ilDBConstants::T_INTEGER);
            }

            if ($filter['created_at']['to'] instanceof DateTimeImmutable) {
                $clauses[] = "created_at <= " . $this->db->quote($filter['created_at']['to']->getTimestamp(), ilDBConstants::T_INTEGER);
            }
        }

        return count($clauses) > 0 ? " WHERE " . implode(" AND ", $clauses) : "";
    }

    private function map(array $row): ExportJob
    {
        return new ExportJob(
            (int) $row['id'],
            (int) $row['initiator_usr_id'],
            (int) $row['subject_usr_id'],
            JobStatus::from($row['status']),
            (string) $row['format'],
            (int) $row['created_at'],
            (int) $row['finished_at'],
            (string) $row['file_path'],
            isset($row['start_date']) ? (int) $row['start_date'] : null,
            isset($row['end_date']) ? (int) $row['end_date'] : null,
            isset($row['providers']) ? json_decode($row['providers'], true, 512, JSON_THROW_ON_ERROR) : [],
            $row['language'] ?? null,
            $row['date_representation'] ?? null
        );
    }

    public function findById(int $id): ?ExportJob
    {
        $res = $this->db->queryF(
            "SELECT * FROM " . self::TABLE_NAME . " WHERE id = %s",
            [ilDBConstants::T_INTEGER],
            [$id]
        );

        $row = $this->db->fetchAssoc($res);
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
            'status' => [ilDBConstants::T_TEXT, $job->getStatus()->value],
            'finished_at' => [ilDBConstants::T_INTEGER, $job->getFinishedAt()],
            'file_path' => [ilDBConstants::T_TEXT, $job->getFilePath()],
            'language' => [ilDBConstants::T_TEXT, $job->getLanguage()],
            'date_representation' => [ilDBConstants::T_TEXT, $job->getDateRepresentation()],
        ], [
            'id' => [ilDBConstants::T_INTEGER, $job->getId()]
        ]);
    }

    public function update(ExportJob $job): void
    {
        $this->db->update(self::TABLE_NAME, [
            'initiator_usr_id' => [ilDBConstants::T_INTEGER, $job->getInitiatorId()],
            'subject_usr_id' => [ilDBConstants::T_INTEGER, $job->getSubjectId()],
            'status' => [ilDBConstants::T_TEXT, $job->getStatus()->value],
            'format' => [ilDBConstants::T_TEXT, $job->getFormat()],
            'created_at' => [ilDBConstants::T_INTEGER, $job->getCreatedAt()],
            'finished_at' => [ilDBConstants::T_INTEGER, $job->getFinishedAt()],
            'file_path' => [ilDBConstants::T_TEXT, $job->getFilePath()],
            'start_date' => [ilDBConstants::T_INTEGER, $job->getStartDate()],
            'end_date' => [ilDBConstants::T_INTEGER, $job->getEndDate()],
            'providers' => [ilDBConstants::T_TEXT, json_encode($job->getProviders(), JSON_THROW_ON_ERROR)],
            'language' => [ilDBConstants::T_TEXT, $job->getLanguage()],
            'date_representation' => [ilDBConstants::T_TEXT, $job->getDateRepresentation()],
        ], [
            'id' => [ilDBConstants::T_INTEGER, $job->getId()]
        ]);
    }

    /**
     * @return ExportJob[]
     */
    public function getPendingExportJobs(): array
    {
        $res = $this->db->queryF(
            "SELECT * FROM " . self::TABLE_NAME . " WHERE status = %s ORDER BY created_at ASC",
            [ilDBConstants::T_TEXT],
            [JobStatus::PENDING->value]
        );

        $rows = [];
        while ($row = $this->db->fetchAssoc($res)) {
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
            'SELECT * FROM ' . self::TABLE_NAME . ' WHERE created_at < %s',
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
