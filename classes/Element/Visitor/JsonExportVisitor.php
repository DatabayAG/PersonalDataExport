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

namespace ILIAS\Plugin\PersonalDataExport\Element\Visitor;

use ILIAS\Plugin\PersonalDataExport\Element\ExportAttribute;
use ILIAS\Plugin\PersonalDataExport\Element\ExportDivider;
use ILIAS\Plugin\PersonalDataExport\Element\ImageAttachment;
use ILIAS\Plugin\PersonalDataExport\Element\PdfAttachment;
use ILIAS\Plugin\PersonalDataExport\Element\FileAttachment;
use ILIAS\Plugin\PersonalDataExport\Element\Base64Attachment;
use ILIAS\Plugin\PersonalDataExport\Element\ExportGroup;

class JsonExportVisitor implements ExportVisitor
{
    /**
     * @return array{key: string, value: array|string}
     */
    public function visitAttribute(ExportAttribute $attribute): array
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

    public function visitImageAttachment(ImageAttachment $attachment): string
    {
        return $attachment->getName();
    }

    public function visitPdfAttachment(PdfAttachment $attachment): string
    {
        return $attachment->getName();
    }

    public function visitFileAttachment(FileAttachment $attachment): string
    {
        return $attachment->getName();
    }

    public function visitBase64Attachment(Base64Attachment $attachment): string
    {
        return $attachment->getName();
    }

    public function visitGroup(ExportGroup $group): mixed
    {
        return null;
    }
}
