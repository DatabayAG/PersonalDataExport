<?php

namespace ILIAS\Plugin\PersonalDataExport\DataTransferObject;

enum ExportDateRepresentation: string
{
    case SUBJECT = 'subject_date';
    case INITIATOR = 'initiator_date';
    case UTC = 'UTC';
}
