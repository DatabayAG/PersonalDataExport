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
use ilTemplate;

class HtmlExportVisitor implements ExportVisitor
{
    protected ilTemplate $tpl;

    public function __construct(ilTemplate $tpl)
    {
        $this->tpl = $tpl;
    }

    public function visitAttribute(ExportAttribute $attribute): mixed
    {
        $value = $attribute->getValue();
        if (is_array($value)) {
            $value = json_encode($value);
        }
        $this->tpl->setCurrentBlock('attribute_row');
        $this->tpl->setVariable('ATTRIBUTE_KEY', htmlspecialchars($attribute->getKey()));
        $this->tpl->setVariable('ATTRIBUTE_VALUE', htmlspecialchars((string) $value));
        $this->tpl->parseCurrentBlock();

        return null;
    }

    public function visitDivider(ExportDivider $divider): mixed
    {
        if (!$divider->getTitle()) {
            return null;
        }
        $this->tpl->setCurrentBlock('divider_row');
        $this->tpl->setVariable('DIVIDER_TITLE', htmlspecialchars($divider->getTitle()));
        $this->tpl->parseCurrentBlock();

        return null;
    }

    public function visitImageAttachment(ImageAttachment $attachment): mixed
    {
        $filename = $attachment->getName();
        $this->tpl->setCurrentBlock('attachment_image');
        $this->tpl->setVariable('IMAGE_FILENAME', htmlspecialchars($filename));
        $this->tpl->setVariable('IMAGE_SRC', htmlspecialchars($filename));
        $this->tpl->parseCurrentBlock();

        return null;
    }

    public function visitPdfAttachment(PdfAttachment $attachment): mixed
    {
        $filename = $attachment->getName();
        $this->tpl->setCurrentBlock('attachment_pdf');
        $this->tpl->setVariable('PDF_HREF', htmlspecialchars($filename));
        $this->tpl->setVariable('PDF_FILENAME', htmlspecialchars($filename));
        $this->tpl->parseCurrentBlock();

        return null;
    }

    public function visitFileAttachment(FileAttachment $attachment): mixed
    {
        $filename = $attachment->getName();
        $this->tpl->setCurrentBlock('attachment_file');
        $this->tpl->setVariable('FILE_HREF', htmlspecialchars($filename));
        $this->tpl->setVariable('FILE_FILENAME', htmlspecialchars($filename));
        $this->tpl->parseCurrentBlock();

        return null;
    }

    public function visitBase64Attachment(Base64Attachment $attachment): mixed
    {
        $filename = $attachment->getName();
        $this->tpl->setCurrentBlock('attachment_file');
        $this->tpl->setVariable('FILE_HREF', htmlspecialchars($filename));
        $this->tpl->setVariable('FILE_FILENAME', htmlspecialchars($filename));
        $this->tpl->parseCurrentBlock();

        return null;
    }

    public function visitGroup(ExportGroup $group): mixed
    {
        return null;
    }
}
