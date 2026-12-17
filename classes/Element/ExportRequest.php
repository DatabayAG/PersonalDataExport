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

namespace ILIAS\Plugin\PersonalDataExport\Element;

use DateTimeImmutable;
use ILIAS\Plugin\PersonalDataExport\Enum\ExportDateRepresentation;
use ILIAS\Plugin\PersonalDataExport\Enum\ExportFormat;
use ILIAS\Plugin\PersonalDataExport\Enum\ExportLanguage;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ilLanguage;
use ilLanguageFactory;
use ilObjUser;

class ExportRequest
{
    private ilLanguage $lng;
    private ilObjUser $initiator_user;
    private ilObjUser $target_user;
    private DateTimeImmutable $start_date;
    private DateTimeImmutable $end_date;
    private ExportFormat $export_format;
    private ExportDateRepresentation $date_representation;
    private string $date_format;
    private string $timezone;

    public function __construct(ExportJob $job)
    {
        $this->date_representation = ExportDateRepresentation::tryFrom((string) $job->getDateRepresentation()) ?? ExportDateRepresentation::UTC;
        $this->initiator_user = new ilObjUser($job->getInitiatorId());
        $this->target_user = new ilObjUser($job->getSubjectId());

        $this->start_date = $job->getStartDate()
            ? (new DateTimeImmutable())->setTimestamp($job->getStartDate())
            : new DateTimeImmutable("1970-01-01");
        $this->end_date = $job->getEndDate()
            ? (new DateTimeImmutable())->setTimestamp($job->getEndDate())
            : new DateTimeImmutable();

        $this->lng = match ($job->getLanguage()) {
            ExportLanguage::INITIATOR->value => ilLanguageFactory::_getLanguage($this->initiator_user->getLanguage()),
            ExportLanguage::SUBJECT->value => ilLanguageFactory::_getLanguage($this->target_user->getLanguage()),
            default => ilLanguageFactory::_getLanguage($job->getLanguage()),
        };

        $this->export_format = ExportFormat::tryFrom($job->getFormat()) ?? ExportFormat::JSON;

        switch ($job->getDateRepresentation()) {
            case ExportDateRepresentation::UTC->value:
                $this->date_format = "Y-m-d\TH:i:s\Z";
                $this->timezone = "UTC";
                break;
            case ExportDateRepresentation::INITIATOR->value:
                $this->date_format = $this->initiator_user->getDateFormat()->toString();
                $this->timezone = $this->initiator_user->getTimeZone();
                break;
            case ExportDateRepresentation::SUBJECT->value:
                $this->date_format = $this->target_user->getDateFormat()->toString();
                $this->timezone = $this->target_user->getTimeZone();
                break;
        }
    }

    public function getTargetUser(): ilObjUser
    {
        return $this->target_user;
    }

    public function getTargetUserId(): int
    {
        return $this->target_user->getId();
    }

    public function getInitiatorUser(): ilObjUser
    {
        return $this->initiator_user;
    }

    public function getInitiatorUserId(): int
    {
        return $this->initiator_user->getId();
    }

    public function getDateStart(): DateTimeImmutable
    {
        return $this->start_date;
    }

    public function getDateEnd(): DateTimeImmutable
    {
        return $this->end_date;
    }

    public function getExportFormat(): ExportFormat
    {
        return $this->export_format;
    }

    public function getDateFormat(): string
    {
        return $this->date_format;
    }

    public function getTimezone(): string
    {
        return $this->timezone;
    }

    public function getLanguage(): ilLanguage
    {
        return $this->lng;
    }

    public function getDateRepresentation(): ExportDateRepresentation
    {
        return $this->date_representation;
    }
}
