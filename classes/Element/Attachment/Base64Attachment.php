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

use ILIAS\Plugin\PersonalDataExport\Element\Visitor\ExportVisitor;

class Base64Attachment implements Attachment
{
    public function __construct(
        public string $content,
        public string $file_name
    ) {
    }

    public function getSource(): string
    {
        return $this->content;
    }

    public function getName(): string
    {
        return $this->file_name;
    }

    public function accept(ExportVisitor $visitor): mixed
    {
        return $visitor->visitBase64Attachment($this);
    }
}
