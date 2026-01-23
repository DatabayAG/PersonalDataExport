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

class ExportJob
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $initiatorId,
        private readonly int $subjectId,
        private JobStatus $status,
        private readonly string $format,
        private readonly int $createdAt,
        private int $finishedAt = 0,
        private string $filePath = '',
        private string $filterConfig = '',
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInitiatorId(): int
    {
        return $this->initiatorId;
    }

    public function getSubjectId(): int
    {
        return $this->subjectId;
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
        return $this->createdAt;
    }

    public function getFinishedAt(): int
    {
        return $this->finishedAt;
    }

    public function setFinishedAt(int $finishedAt): void
    {
        $this->finishedAt = $finishedAt;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function setFilePath(string $filePath): void
    {
        $this->filePath = $filePath;
    }

    public function getFilterConfig(): string
    {
        return $this->filterConfig;
    }

    public function setFilterConfig(string $filterConfig): void
    {
        $this->filterConfig = $filterConfig;
    }

    public function running(): void
    {
        $this->status = JobStatus::RUNNING;
    }

    public function finished(string $filePath): void
    {
        $this->status = JobStatus::FINISHED;
        $this->finishedAt = time();
        $this->filePath = $filePath;
    }

    public function failed(): void
    {
        $this->status = JobStatus::FAILED;
    }
}
