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
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroupDivider;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\FileAttachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ImageAttachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\PdfAttachment;

class JsonExportFormatter implements ExportFormatter
{
    use ZipTrait;

    private Filesystem $filesystem;

    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    /**
     * @param ExportGroup[] $groups
     * @param string $storage_dir
     * @param int $job_id
     * @param string $date_string
     * @return string Final ZIP file path
     */
    public function formatAndZip(array $groups, string $storage_dir, int $job_id, string $date_string): string
    {
        $temp_dir = $storage_dir . "/json_temp";
        if (!$this->filesystem->hasDir($temp_dir)) {
            $this->filesystem->createDir($temp_dir);
        }

        $index_data = [];
        foreach ($groups as $group) {
            $group_dir_name = $this->sanitizeFileName($group->title);
            $group_dir = $temp_dir . "/" . $group_dir_name;
            if (!$this->filesystem->hasDir($group_dir)) {
                $this->filesystem->createDir($group_dir);
            }
            $this->formatGroupMerged($group, $group_dir, $date_string);
            $index_data[] = $group_dir_name . "/index.json";
        }

        $index_file = $temp_dir . "/index.json";
        $this->filesystem->write($index_file, json_encode($index_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $absolute_storage_dir = \ilFileUtils::getDataDir() . "/" . $storage_dir;
        $absolute_temp_dir = \ilFileUtils::getDataDir() . "/" . $temp_dir;
        $zip_file = $absolute_storage_dir . "/export_" . $job_id . ".zip";

        $this->createZip($zip_file, $absolute_temp_dir);

        $this->filesystem->deleteDir($temp_dir);

        return $zip_file;
    }

    private function formatGroupMerged(ExportGroup $group, string $current_dir, string $date_string): void
    {
        $data = [
            'title' => $group->title,
            'attributes' => [],
            'sub_groups' => [],
        ];

        foreach ($group->getAttributes() as $attribute) {
            if ($attribute instanceof ExportGroupDivider) {
                continue;
            }
            $data['attributes'][$attribute->getKey()] = $attribute->getValue();
        }

        $attachment_names = [];
        foreach ($group->getAttachments() as $attachment) {
            $filename = $attachment->getName();
            $filepath = $current_dir . "/" . $filename;
            if (file_exists($attachment->getSource())) {
                $content = file_get_contents($attachment->getSource());
                $this->filesystem->write($filepath, $content);
            } else {
                $filename .= ".webp";
                $filepath = $current_dir . "/" . $filename;
                $this->filesystem->write($filepath, base64_decode($attachment->getSource()));
            }
            $attachment_names[] = $filename;
        }
        if (!empty($attachment_names)) {
            $data['attachments'] = $attachment_names;
        }

        foreach ($group->getSubGroups() as $sub_group) {
            $this->mergeSubGroup($sub_group, $data, $current_dir);
        }

        $this->filesystem->write($current_dir . "/index.json", json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function mergeSubGroup(ExportGroup $sub_group, array &$data, string $current_dir): void
    {
        $sub_data = [
            'title' => $sub_group->title,
            'attributes' => []
        ];

        foreach ($sub_group->getAttributes() as $attribute) {
            if ($attribute instanceof ExportGroupDivider) {
                continue;
            }
            $sub_data['attributes'][$attribute->getKey()] = $attribute->getValue();
        }

        $attachment_names = [];
        foreach ($sub_group->getAttachments() as $attachment) {
            $filename = $attachment->getName();
            $this->filesystem->write(
                $current_dir . "/" . $filename,
                file_get_contents($attachment->getSource())
            );
            $attachment_names[] = $filename;
        }

        if (!empty($attachment_names)) {
            $sub_data['attachments'] = $attachment_names;
        }
        $data['sub_groups'][] = $sub_data;
        foreach ($sub_group->getSubGroups() as $sg) {
            $this->mergeSubGroup($sg, $data, $current_dir);
        }
    }

    private function sanitizeFileName(string $name): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
    }
}
