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

use ZipArchive;

trait ZipTrait
{
    private function createZip(string $zip_file, string $source_dir): void
    {
        $zip = new ZipArchive();

        if ($zip->open($zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $this->addRecursiveToZip($source_dir, $zip, "");

            $zip->close();
        }
    }

    private function addRecursiveToZip(string $dir, ZipArchive $zip, string $zip_path): void
    {
        $handle = opendir($dir);
        if (!$handle) {
            return;
        }

        while (($file = readdir($handle)) !== false) {
            if ($file === "." || $file === "..") {
                continue;
            }

            $full_path = $dir . "/" . $file;
            $current_zip_path = $zip_path ? $zip_path . "/" . $file : $file;

            if (is_dir($full_path)) {
                $zip->addEmptyDir($current_zip_path);
                $this->addRecursiveToZip($full_path, $zip, $current_zip_path);
            } else {
                $zip->addFile($full_path, $current_zip_path);
            }
        }

        closedir($handle);
    }
}
