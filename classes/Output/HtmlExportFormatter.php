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

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;
use ILIAS\Filesystem\Filesystem;

class HtmlExportFormatter implements ExportFormatter
{
    private Filesystem $filesystem;

    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    /**
     * @param ExportGroup[] $groups
     * @param string $storage_dir
     * @param int $job_id
     * @return string Final ZIP file path
     */
    public function format(array $groups, string $storage_dir, int $job_id): string
    {
        $temp_dir = $storage_dir . "/html_temp";
        if (!$this->filesystem->hasDir($temp_dir)) {
            $this->filesystem->createDir($temp_dir);
        }

        $index_content = "<html><head><title>Personal Data Export</title></head><body>";
        $index_content .= "<h1>Personal Data Export</h1><ul>";

        foreach ($groups as $group) {
            $group_dir_name = $this->sanitizeFileName($group->title);
            $group_dir = $temp_dir . "/" . $group_dir_name;
            if (!$this->filesystem->hasDir($group_dir)) {
                $this->filesystem->createDir($group_dir);
            }

            $this->formatGroup($group, $group_dir, ".");

            $index_content .= "<li><a href='{$group_dir_name}/index.html'>{$group->title}</a></li>";
        }

        $index_content .= "</ul></body></html>";
        $this->filesystem->write($temp_dir . "/index.html", $index_content);

        $absolute_storage_dir = \ilFileUtils::getDataDir() . "/" . $storage_dir;
        $absolute_temp_dir = \ilFileUtils::getDataDir() . "/" . $temp_dir;
        $zip_file = $absolute_storage_dir . "/export_" . $job_id . ".zip";

        $zip = new \ZipArchive();
        if ($zip->open($zip_file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            $this->addRecursiveToZip($absolute_temp_dir, $zip, "");
            $zip->close();
        }

        $this->filesystem->deleteDir($temp_dir);

        return $zip_file;
    }

    private function formatGroup(ExportGroup $group, string $current_dir, string $relative_root): void
    {
        $content = "<html><head><title>{$group->title}</title></head><body>";
        $content .= "<h1>{$group->title}</h1>";

        if (!empty($group->getAttributes())) {
            $content .= "<table>";
            foreach ($group->getAttributes() as $attribute) {
                $value = $attribute->getValue();
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                $content .= "<tr><th>" . htmlspecialchars($attribute->getKey()) . "</th><td>" . htmlspecialchars((string) $value) . "</td></tr>";
            }
            $content .= "</table>";
        }

        if (!empty($group->getAttachments())) {
            $content .= "<h2>Attachments</h2><ul>";
            foreach ($group->getAttachments() as $attachment) {
                if (file_exists($attachment->getSourceAbsolutePath())) {
                    $target_file = $attachment->getTargetFileName();

                    // We need to copy from a local absolute path to the filesystem
                    $content_to_copy = file_get_contents($attachment->getSourceAbsolutePath());
                    $this->filesystem->write($current_dir . "/" . $target_file, $content_to_copy);

                    if ($this->isImage($target_file)) {
                        $base64 = $this->getBase64Image($attachment->getSourceAbsolutePath());
                        $content .= "<li><img src='{$base64}' style='max-width: 200px;'><br>{$target_file}</li>";
                    } else {
                        $content .= "<li><a href='{$target_file}'>{$target_file}</a></li>";
                    }
                }
            }
            $content .= "</ul>";
        }

        if (!empty($group->getSubGroups())) {
            $content .= "<h2>Sub-Groups</h2><ul>";
            foreach ($group->getSubGroups() as $sub_group) {
                $sub_dir_name = $this->sanitizeFileName($sub_group->title);
                $sub_dir = $current_dir . "/" . $sub_dir_name;
                if (!$this->filesystem->hasDir($sub_dir)) {
                    $this->filesystem->createDir($sub_dir);
                }

                $this->formatGroup($sub_group, $sub_dir, $relative_root . "/..");
                $content .= "<li><a href='{$sub_dir_name}/index.html'>{$sub_group->title}</a></li>";
            }
            $content .= "</ul>";
        }

        $content .= "<p><a href='../index.html'>Back</a></p>";
        $content .= "</body></html>";

        $this->filesystem->write($current_dir . "/index.html", $content);
    }

    private function sanitizeFileName(string $name): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
    }

    private function isImage(string $filename): bool
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'svg']);
    }

    private function getBase64Image(string $path): string
    {
        $type = pathinfo($path, PATHINFO_EXTENSION);
        $data = file_get_contents($path);
        return 'data:image/' . $type . ';base64,' . base64_encode($data);
    }

    private function addRecursiveToZip(string $dir, \ZipArchive $zip, string $zip_path): void
    {
        $handle = opendir($dir);
        while (($file = readdir($handle)) !== false) {
            if ($file == "." || $file == "..") {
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
