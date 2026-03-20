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

use ILIAS\Plugin\PersonalDataExport\Element\Base64Attachment;
use ILIAS\Plugin\PersonalDataExport\Element\ExportAttribute;
use ILIAS\Plugin\PersonalDataExport\Element\ExportDivider;
use ILIAS\Plugin\PersonalDataExport\Element\ExportGroup;
use ILIAS\Plugin\PersonalDataExport\Element\FileAttachment;
use ILIAS\Plugin\PersonalDataExport\Element\ImageAttachment;
use ILIAS\Plugin\PersonalDataExport\Element\PdfAttachment;

interface ExportVisitor
{
    public function visitAttribute(ExportAttribute $attribute): mixed;

    public function visitDivider(ExportDivider $divider): mixed;

    public function visitImageAttachment(ImageAttachment $attachment): mixed;

    public function visitPdfAttachment(PdfAttachment $attachment): mixed;

    public function visitFileAttachment(FileAttachment $attachment): mixed;

    public function visitBase64Attachment(Base64Attachment $attachment): mixed;

    public function visitGroup(ExportGroup $group): mixed;
}
