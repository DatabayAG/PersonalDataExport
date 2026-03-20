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

class PdfAttachment extends FileAttachment
{
    public static function fromFilePath(string $path, ?string $name = null): self
    {
        $name = $name ?? basename($path);
        return new self($path, $name);
    }

    public static function fromBase64String(string $base64, string $name): self
    {

        // global $DIC;
        // $tmp = $DIC->filesystem()->temp();
        $tmp = tempnam(sys_get_temp_dir(), 'pdf_');
        file_put_contents($tmp, $base64);
        return new self($tmp, $name);
    }

    public function accept(ExportVisitor $visitor): mixed
    {
        return $visitor->visitPdfAttachment($this);
    }
}
