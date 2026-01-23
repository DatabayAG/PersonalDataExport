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

class JsonExportFormatter implements ExportFormatter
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
        $export_data = [];
        foreach ($groups as $group) {
            $export_data[] = $this->groupToArray($group);
        }

        $json_file = $storage_dir . "/export.json";
        $this->filesystem->write($json_file, json_encode($export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $zip_file = $storage_dir . "/export_" . $job_id . ".zip";

        $absolute_storage_dir = \ilFileUtils::getDataDir() . "/" . $storage_dir;
        $absolute_json_file = $absolute_storage_dir . "/export.json";
        $absolute_zip_file = $absolute_storage_dir . "/export_" . $job_id . ".zip";

        $zip = new \ZipArchive();
        if ($zip->open($absolute_zip_file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
            $zip->addFile($absolute_json_file, "export.json");

            foreach ($groups as $group) {
                $this->addAttachmentsToZip($group, $zip, "");
            }

            $zip->close();
        }

        $this->filesystem->delete($json_file);

        return $absolute_zip_file;
    }

    private function groupToArray(ExportGroup $group): array
    {
        $data = [
            'title' => $group->title,
            'attributes' => [],
            'sub_groups' => [],
            'attachments' => []
        ];

        foreach ($group->getAttributes() as $attribute) {
            $data['attributes'][$attribute->getKey()] = $attribute->getValue();
        }

        foreach ($group->getSubGroups() as $sub_group) {
            $data['sub_groups'][] = $this->groupToArray($sub_group);
        }

        foreach ($group->getAttachments() as $attachment) {
            $data['attachments'][] = $attachment->getTargetFileName();
        }

        return $data;
    }

    private function addAttachmentsToZip(ExportGroup $group, \ZipArchive $zip, string $path): void
    {
        $current_path = $path . $group->title . "/";
        foreach ($group->getAttachments() as $attachment) {
            if (file_exists($attachment->getSourceAbsolutePath())) {
                $zip->addFile($attachment->getSourceAbsolutePath(), $current_path . $attachment->getTargetFileName());
            }
        }

        foreach ($group->getSubGroups() as $sub_group) {
            $this->addAttachmentsToZip($sub_group, $zip, $current_path);
        }
    }
}
