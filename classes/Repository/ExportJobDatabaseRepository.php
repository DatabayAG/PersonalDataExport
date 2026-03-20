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

use ILIAS\Plugin\PersonalDataExport\Model\Enum\JobStatus;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ilDBConstants;

class ExportJobDatabaseRepository implements ExportJobRepository
{
    private \ilDBInterface $db;

    public function __construct(\ilDBInterface $db)
    {
        $this->db = $db;
    }

    public function create(ExportJob $exportJob): int
    {
        $id = $this->db->nextId('pdat_exp_jobs');

        $this->db->insert('pdat_exp_jobs', [
            'id' => [ilDBConstants::T_INTEGER, $id],
            'initiator_usr_id' => [ilDBConstants::T_INTEGER, $exportJob->getInitiatorId()],
            'subject_usr_id' => [ilDBConstants::T_INTEGER, $exportJob->getSubjectId()],
            'status' => [ilDBConstants::T_TEXT, $exportJob->getStatus()->value],
            'format' => [ilDBConstants::T_TEXT, $exportJob->getFormat()],
            'created_at' => [ilDBConstants::T_INTEGER, $exportJob->getCreatedAt()],
            'finished_at' => [ilDBConstants::T_INTEGER, $exportJob->getFinishedAt()],
            'file_path' => [ilDBConstants::T_TEXT, $exportJob->getFilePath()],
            'start_date' => [ilDBConstants::T_INTEGER, $exportJob->getStartDate()],
            'end_date' => [ilDBConstants::T_INTEGER, $exportJob->getEndDate()],
            'providers' => [ilDBConstants::T_TEXT, json_encode($exportJob->getProviders())],
            'language' => [ilDBConstants::T_TEXT, $exportJob->getLanguage()],
            'date_representation' => [ilDBConstants::T_TEXT, $exportJob->getDateRepresentation()],
        ]);

        return $id;
    }

    /**
     * @return ExportJob[]
     */
    public function findAll(): array
    {
        $res = $this->db->query("SELECT * FROM pdat_exp_jobs ORDER BY created_at DESC");

        $rows = [];
        while ($row = $this->db->fetchAssoc($res)) {
            $rows[] = new ExportJob(
                (int) $row['id'],
                (int) $row['initiator_usr_id'],
                (int) $row['subject_usr_id'],
                JobStatus::from($row['status']),
                $row['format'],
                (int) $row['created_at'],
                (int) $row['finished_at'],
                $row['file_path'],
                isset($row['start_date']) ? (int) $row['start_date'] : null,
                isset($row['end_date']) ? (int) $row['end_date'] : null,
                isset($row['providers']) ? json_decode($row['providers'], true) : [],
                $row['language'] ?? null,
                $row['date_representation'] ?? null
            );
        }

        return $rows;
    }

    public function findById(int $id): ?ExportJob
    {
        $res = $this->db->queryF(
            "SELECT * FROM pdat_exp_jobs WHERE id = %s",
            [ilDBConstants::T_INTEGER],
            [$id]
        );

        $row = $this->db->fetchAssoc($res);
        if (!$row) {
            return null;
        }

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
            isset($row['providers']) ? json_decode($row['providers'], true) : [],
            $row['language'] ?? null,
            $row['date_representation'] ?? null
        );
    }

    public function delete(int $id): bool
    {
        $result = $this->db->manipulateF(
            "DELETE FROM pdat_exp_jobs WHERE id = %s",
            [ilDBConstants::T_INTEGER],
            [$id]
        );

        return $result === 1;
    }

    public function updateJobStatus(ExportJob $job): void
    {
        $this->db->update('pdat_exp_jobs', [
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
        $this->db->update('pdat_exp_jobs', [
            'initiator_usr_id' => [ilDBConstants::T_INTEGER, $job->getInitiatorId()],
            'subject_usr_id' => [ilDBConstants::T_INTEGER, $job->getSubjectId()],
            'status' => [ilDBConstants::T_TEXT, $job->getStatus()->value],
            'format' => [ilDBConstants::T_TEXT, $job->getFormat()],
            'created_at' => [ilDBConstants::T_INTEGER, $job->getCreatedAt()],
            'finished_at' => [ilDBConstants::T_INTEGER, $job->getFinishedAt()],
            'file_path' => [ilDBConstants::T_TEXT, $job->getFilePath()],
            'start_date' => [ilDBConstants::T_INTEGER, $job->getStartDate()],
            'end_date' => [ilDBConstants::T_INTEGER, $job->getEndDate()],
            'providers' => [ilDBConstants::T_TEXT, json_encode($job->getProviders())],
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
            "SELECT * FROM pdat_exp_jobs WHERE status = %s ORDER BY created_at ASC",
            [ilDBConstants::T_TEXT],
            [JobStatus::PENDING->value]
        );

        $rows = [];
        while ($row = $this->db->fetchAssoc($res)) {
            $rows[] = new ExportJob(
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
                isset($row['providers']) ? json_decode($row['providers'], true) : [],
                $row['language'] ?? null,
                $row['date_representation'] ?? null
            );
        }

        return $rows;
    }

    /**
     * @return ExportJob[]
     */
    public function findOlderThan(int $timestamp): array
    {
        $result = $this->db->queryF(
            'SELECT * FROM pdat_exp_jobs WHERE created_at < %s',
            [ilDBConstants::T_INTEGER],
            [$timestamp]
        );

        $jobs = [];
        while ($row = $this->db->fetchAssoc($result)) {
            $jobs[] = new ExportJob(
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
                isset($row['providers']) ? json_decode($row['providers'], true) : [],
                $row['language'] ?? null,
                $row['date_representation'] ?? null
            );
        }

        return $jobs;
    }
}
