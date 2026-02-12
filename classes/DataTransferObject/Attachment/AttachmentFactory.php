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

namespace ILIAS\Plugin\PersonalDataExport\DataTransferObject;

use ILIAS\Filesystem\Filesystem;
use ILIAS\Filesystem\Filesystems;

class AttachmentFactory
{
    private Filesystem $temp_fs;

    public function __construct(Filesystem $temp_fs)
    {
        $this->temp_fs = $temp_fs;
    }

    public function createPdfAttachmentFromFilePath(string $path, string $name): PdfAttachment
    {
        return new PdfAttachment($path, $name);
    }

    public function createPdfAttachmentFromBase64String(string $base64, string $name): PdfAttachment
    {
        $this->temp_fs->createDir('pdat_export');
        $this->temp_fs->put('pdat_export', $name);
        return new PdfAttachment('pdat_export/' . $name, $name);
    }
}
