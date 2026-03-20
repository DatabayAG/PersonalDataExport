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

namespace ILIAS\Plugin\PersonalDataExport\Model;

use ILIAS\Plugin\PersonalDataExport\Model\Enum\JobStatus;
use ilObjUser;

class ExportJob
{
    private ?ilObjUser $initiator_obj;
    private ?ilObjUser $subject_obj;

    public function __construct(
        private readonly ?int $id,
        private readonly int $initiator_id,
        private readonly int $subject_id,
        private JobStatus $status,
        private readonly string $format,
        private readonly int $created_at,
        private int $finished_at = 0,
        private string $file_path = '',
        private ?int $start_date = null,
        private ?int $end_date = null,
        private array $providers = [],
        private ?string $language = null,
        private ?string $date_representation = null
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInitiatorId(): int
    {
        return $this->initiator_id;
    }

    public function getInitiatorObj(): ilObjUser
    {
        if (!isset($this->initiator_obj)) {
            $this->initiator_obj = new ilObjUser($this->initiator_id);
        }

        return $this->initiator_obj;
    }

    public function getSubjectId(): int
    {
        return $this->subject_id;
    }

    public function getSubjectObj(): ilObjUser
    {
        if (!isset($this->subject_obj)) {
            $this->subject_obj = new ilObjUser($this->subject_id);
        }

        return $this->subject_obj;
    }

    public function getStatus(): JobStatus
    {
        return $this->status;
    }

    public function setStatus(JobStatus $status): void
    {
        $this->status = $status;
    }

    public function getFormat(): string
    {
        return $this->format;
    }

    public function getCreatedAt(): int
    {
        return $this->created_at;
    }

    public function getFinishedAt(): int
    {
        return $this->finished_at;
    }

    public function setFinishedAt(int $finished_at): void
    {
        $this->finished_at = $finished_at;
    }

    public function getFilePath(): string
    {
        return $this->file_path;
    }

    public function setFilePath(string $file_path): void
    {
        $this->file_path = $file_path;
    }

    public function getStartDate(): ?int
    {
        return $this->start_date;
    }

    public function setStartDate(?int $start_date): void
    {
        $this->start_date = $start_date;
    }

    public function getEndDate(): ?int
    {
        return $this->end_date;
    }

    public function setEndDate(?int $end_date): void
    {
        $this->end_date = $end_date;
    }

    public function getProviders(): array
    {
        return $this->providers;
    }

    public function setProviders(array $providers): void
    {
        $this->providers = $providers;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(?string $language): void
    {
        $this->language = $language;
    }

    public function getDateRepresentation(): ?string
    {
        return $this->date_representation;
    }

    public function setDateRepresentation(?string $date_representation): void
    {
        $this->date_representation = $date_representation;
    }

    public function running(): void
    {
        $this->status = JobStatus::RUNNING;
    }

    public function finished(string $file_path): void
    {
        $this->status = JobStatus::FINISHED;
        $this->finished_at = time();
        $this->file_path = $file_path;
    }

    public function failed(): void
    {
        $this->status = JobStatus::FAILED;
    }
}
