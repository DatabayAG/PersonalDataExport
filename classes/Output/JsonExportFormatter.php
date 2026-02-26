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
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroupDivider;

class JsonExportFormatter extends BaseExportFormatter
{
    /**
     * @param ExportGroup[] $groups
     * @return string
     */
    public function formatAndZip(array $groups): string
    {
        $this->logger->info(sprintf("JsonExportFormatter starting for job %d", $this->exp_job->getId()));
        $storage_dir = "personal_data_export/job_" . $this->exp_job->getId();
        if (!$this->fs->hasDir($storage_dir)) {
            $this->logger->info(sprintf("Creating storage directory %s", $storage_dir));
            $this->fs->createDir($storage_dir);
        }

        $temp_dir = $storage_dir . "/json_temp";
        if (!$this->fs->hasDir($temp_dir)) {
            $this->logger->info(sprintf("Creating temporary directory %s", $temp_dir));
            $this->fs->createDir($temp_dir);
        }

        $used_names = [];
        $index_data = [];
        foreach ($groups as $group) {
            $group_dir_name = $this->getUniqueDirName($group->getTitle(), $used_names);
            $group_dir = $temp_dir . "/" . $group_dir_name;
            if (!$this->fs->hasDir($group_dir)) {
                $this->logger->info(sprintf("Creating group directory %s for group '%s'", $group_dir, $group->getTitle()));
                $this->fs->createDir($group_dir);
            }
            $this->formatGroupMerged($group, $group_dir);
            $index_data[] = $group_dir_name . "/index.json";
        }

        $index_file = $temp_dir . "/index.json";
        $this->logger->info(sprintf("Writing index file %s", $index_file));
        $this->fs->write($index_file, json_encode($index_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $absolute_storage_dir = \ilFileUtils::getDataDir() . "/" . $storage_dir;
        $absolute_temp_dir = \ilFileUtils::getDataDir() . "/" . $temp_dir;
        $zip_file = $absolute_storage_dir . "/export_" . $this->exp_job->getId() . ".zip";

        $this->createZip($zip_file, $absolute_temp_dir);

        $this->logger->info(sprintf("Cleaning up temporary directory %s", $temp_dir));
        $this->fs->deleteDir($temp_dir);

        return $zip_file;
    }

    private function formatGroupMerged(ExportGroup $group, string $group_dir): void
    {
        $this->logger->info(sprintf("Formatting group '%s' in %s", $group->getTitle(), $group_dir));
        $data = $this->mergeSubGroup($group, $group_dir, "");

        $this->fs->write($group_dir . "/index.json", json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function mergeSubGroup(ExportGroup $group, string $base_dir, string $relative_path): array
    {
        $this->logger->info(sprintf("Merging subgroup '%s' (relative path: '%s')", $group->getTitle(), $relative_path));
        $data = [
            'title' => $group->getTitle(),
            'attributes' => [],
            'attachments' => [],
            'sub_groups' => [],
        ];

        foreach ($group->getAttributes() as $attribute) {
            if ($attribute instanceof ExportGroupDivider) {
                continue;
            }
            $data['attributes'][] = [
                'key' => $attribute->getKey(),
                'value' => $attribute->getValue()
            ];
        }

        $current_dir = $relative_path === "" ? $base_dir : $base_dir . "/" . $relative_path;

        foreach ($group->getAttachments() as $attachment) {
            $filename = $attachment->getName();
            $this->logger->info(sprintf("Adding attachment '%s' to group '%s'", $filename, $group->getTitle()));
            $this->fs->write(
                $current_dir . "/" . $filename,
                (string) file_get_contents($attachment->getSource())
            );

            $data['attachments'][] = $relative_path === "" ? $filename : $relative_path . "/" . $filename;
        }

        if (empty($data['attributes'])) {
            unset($data['attributes']);
        }

        if (empty($data['attachments'])) {
            unset($data['attachments']);
        }

        $used_sub_names = [];
        foreach ($group->getSubGroups() as $sub_group) {
            if (!$this->hasAttachmentsRecursive($sub_group)) {
                $data['sub_groups'][] = $this->mergeSubGroup($sub_group, $base_dir, $relative_path);
                continue;
            }

            $sub_dir_name = $this->getUniqueDirName($sub_group->getTitle(), $used_sub_names);
            $sub_rel_path = $relative_path === "" ? $sub_dir_name : $relative_path . "/" . $sub_dir_name;

            $sub_dir = $base_dir . "/" . $sub_rel_path;
            if (!$this->fs->hasDir($sub_dir)) {
                $this->fs->createDir($sub_dir);
            }

            $data['sub_groups'][] = $this->mergeSubGroup($sub_group, $base_dir, $sub_rel_path);
        }

        if (empty($data['sub_groups'])) {
            unset($data['sub_groups']);
        }

        return $data;
    }

    private function hasAttachmentsRecursive(ExportGroup $group): bool
    {
        if (!empty($group->getAttachments())) {
            return true;
        }

        foreach ($group->getSubGroups() as $sub_group) {
            if ($this->hasAttachmentsRecursive($sub_group)) {
                return true;
            }
        }

        return false;
    }
}
