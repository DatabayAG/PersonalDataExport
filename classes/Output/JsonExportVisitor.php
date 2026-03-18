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

namespace ILIAS\Plugin\PersonalDataExport\Output;

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportVisitor;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportAttribute;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportDivider;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ImageAttachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\PdfAttachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\FileAttachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\Base64Attachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;

class JsonExportVisitor implements ExportVisitor
{
    public function visitAttribute(ExportAttribute $attribute): mixed
    {
        return [
            'key' => $attribute->getKey(),
            'value' => $attribute->getValue(),
        ];
    }

    public function visitDivider(ExportDivider $divider): mixed
    {
        return null;
    }

    public function visitImageAttachment(ImageAttachment $attachment): mixed
    {
        return $attachment->getName();
    }

    public function visitPdfAttachment(PdfAttachment $attachment): mixed
    {
        return $attachment->getName();
    }

    public function visitFileAttachment(FileAttachment $attachment): mixed
    {
        return $attachment->getName();
    }

    public function visitBase64Attachment(Base64Attachment $attachment): mixed
    {
        return $attachment->getName();
    }

    public function visitGroup(ExportGroup $group): mixed
    {
        return null;
    }
}
