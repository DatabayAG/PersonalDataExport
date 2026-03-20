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

class ExportDivider implements ExportElement
{
    public function __construct(
        public string $title = ''
    ) {
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function accept(ExportVisitor $visitor): mixed
    {
        return $visitor->visitDivider($this);
    }
}
