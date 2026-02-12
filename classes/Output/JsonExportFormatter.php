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

        $export_data = [];
        foreach ($groups as $group) {
            $export_data[] = $this->groupToArray($group, $date_string);
        }

        $json_file = $temp_dir . "/export.json";
        $this->filesystem->write($json_file, json_encode($export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        foreach ($groups as $group) {
            $this->copyAttachments($group, $temp_dir, "");
        }

        $absolute_storage_dir = \ilFileUtils::getDataDir() . "/" . $storage_dir;
        $absolute_temp_dir = \ilFileUtils::getDataDir() . "/" . $temp_dir;
        $zip_file = $absolute_storage_dir . "/export_" . $job_id . ".zip";

        $this->createZip($zip_file, $absolute_temp_dir);

        $this->filesystem->deleteDir($temp_dir);

        return $zip_file;
    }

    private function copyAttachments(ExportGroup $group, string $base_dir, string $path): void
    {
        $current_path = $path . $group->title . "/";
        if (!$this->filesystem->hasDir($base_dir . "/" . $current_path)) {
            $this->filesystem->createDir($base_dir . "/" . $current_path);
        }

        foreach ($group->getAttachments() as $attachment) {
            $filepath = $base_dir . "/" . $current_path;
            if (file_exists($attachment->getSource())) {
                $content = file_get_contents($attachment->getSource());
                $this->filesystem->write($filepath . $attachment->getName(), $content);
            } else {
                $filename = $attachment->getName() . ".webp";
                $this->filesystem->write($filepath . $filename, base64_decode($attachment->getSource()));
            }
        }

        foreach ($group->getSubGroups() as $sub_group) {
            $this->copyAttachments($sub_group, $base_dir, $current_path);
        }
    }

    private function groupToArray(ExportGroup $group, string $date_string): array
    {
        $data = [
            'title' => $group->title,
            'attributes' => [],
            'sub_groups' => [],
            'attachments' => []
        ];

        foreach ($group->getAttributes() as $attribute) {
            if ($attribute instanceof ExportGroupDivider) {
                continue;
            }
            $data['attributes'][$attribute->getKey()] = $attribute->getValue();
        }

        foreach ($group->getSubGroups() as $sub_group) {
            $data['sub_groups'][] = $this->groupToArray($sub_group, $date_string);
        }

        foreach ($group->getAttachments() as $attachment) {
            $data['attachments'][] = $attachment->getName();
        }

        return $data;
    }
}
