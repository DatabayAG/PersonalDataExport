<?php

namespace ILIAS\Plugin\PersonalDataExport\DataTransferObject;

enum ExportLanguage: string
{
    case SUBJECT = 'subject_lang';
    case INITIATOR = 'initiator_lang';
    case CUSTOM = 'custom';
}
