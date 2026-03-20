<?php

namespace ILIAS\Plugin\PersonalDataExport\Model\Enum;

enum ExportDateRepresentation: string
{
    case SUBJECT = 'subject_date';
    case INITIATOR = 'initiator_date';
    case UTC = 'UTC';
}
