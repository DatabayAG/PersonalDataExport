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
use ilPersonalDataExportPlugin;

class HtmlExportFormatter implements ExportFormatter
{
    private Filesystem $filesystem;
    private ilPersonalDataExportPlugin $plugin;

    public function __construct(Filesystem $filesystem, ilPersonalDataExportPlugin $plugin)
    {
        $this->filesystem = $filesystem;
        $this->plugin = $plugin;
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

        $tpl = $this->plugin->getTemplate('tpl.export_index.html');
        $tpl->setVariable('TITLE', 'Personal Data Export');

        foreach ($groups as $group) {
            $group_dir_name = $this->sanitizeFileName($group->title);
            $group_dir = $temp_dir . "/" . $group_dir_name;
            if (!$this->filesystem->hasDir($group_dir)) {
                $this->filesystem->createDir($group_dir);
            }

            $this->formatGroup($group, $group_dir);

            $tpl->setCurrentBlock('group_item');
            $tpl->setVariable('GROUP_HREF', $group_dir_name . '/index.html');
            $tpl->setVariable('GROUP_TITLE', $group->title);
            $tpl->parseCurrentBlock();
        }

        $this->filesystem->write($temp_dir . "/index.html", $tpl->get());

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

    private function formatGroup(ExportGroup $group, string $current_dir): void
    {
        $tpl = $this->plugin->getTemplate('tpl.export_group.html');
        $tpl->setVariable('TITLE', $group->title);
        $tpl->setVariable('TXT_BACK', $this->plugin->txt('back'));
        $tpl->setVariable('BACK_HREF', '../index.html');

        if (!empty($group->getAttributes())) {
            $tpl->setCurrentBlock('attributes_table');
            foreach ($group->getAttributes() as $attribute) {
                $value = $attribute->getValue();
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                $tpl->setCurrentBlock('attribute_row');
                $tpl->setVariable('ATTRIBUTE_KEY', htmlspecialchars($attribute->getKey()));
                $tpl->setVariable('ATTRIBUTE_VALUE', htmlspecialchars((string) $value));
                $tpl->parseCurrentBlock();
            }
            $tpl->setCurrentBlock('attributes_table');
            $tpl->parseCurrentBlock();
        }

        if (!empty($group->getAttachments())) {
            $tpl->setCurrentBlock('attachments_section');
            $tpl->setVariable('TXT_ATTACHMENTS', $this->plugin->txt('attachments'));
            foreach ($group->getAttachments() as $attachment) {
                if (file_exists($attachment->getSourceAbsolutePath())) {
                    $target_file = $attachment->getTargetFileName();

                    $content_to_copy = file_get_contents($attachment->getSourceAbsolutePath());
                    $this->filesystem->write($current_dir . "/" . $target_file, $content_to_copy);

                    $tpl->setCurrentBlock('attachment_item');
                    if ($this->isImage($target_file)) {
                        $base64 = $this->getBase64Image($attachment->getSourceAbsolutePath());
                        $tpl->setCurrentBlock('attachment_image');
                        $tpl->setVariable('IMAGE_BASE64', $base64);
                        $tpl->parseCurrentBlock();

                        $tpl->setCurrentBlock('attachment_text');
                        $tpl->setVariable('ATTACHMENT_NAME_TEXT', $target_file);
                    } else {
                        $tpl->setCurrentBlock('attachment_link');
                        $tpl->setVariable('ATTACHMENT_HREF', $target_file);
                        $tpl->setVariable('ATTACHMENT_NAME', $target_file);
                    }
                    $tpl->parseCurrentBlock();
                    $tpl->setCurrentBlock('attachment_item');
                    $tpl->parseCurrentBlock();
                }
            }
            $tpl->setCurrentBlock('attachments_section');
            $tpl->parseCurrentBlock();
        }

        if (!empty($group->getSubGroups())) {
            $tpl->setCurrentBlock('subgroups_section');
            foreach ($group->getSubGroups() as $sub_group) {
                $sub_dir_name = $this->sanitizeFileName($sub_group->title);
                $sub_dir = $current_dir . "/" . $sub_dir_name;
                if (!$this->filesystem->hasDir($sub_dir)) {
                    $this->filesystem->createDir($sub_dir);
                }

                $this->formatGroup($sub_group, $sub_dir);

                $tpl->setCurrentBlock('subgroup_item');
                $tpl->setVariable('SUBGROUP_HREF', $sub_dir_name . '/index.html');
                $tpl->setVariable('SUBGROUP_TITLE', $sub_group->title);
                $tpl->parseCurrentBlock();
            }
            $tpl->setCurrentBlock('subgroups_section');
            $tpl->parseCurrentBlock();
        }

        $this->filesystem->write($current_dir . "/index.html", $tpl->get());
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
