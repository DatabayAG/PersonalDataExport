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
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;

class JsonExportFormatter implements ExportFormatter
{
    use ZipTrait;

    public function __construct(
        private readonly Filesystem $fs,
        private readonly ExportJob $exp_job,
        private readonly ExportRequest $exp_req
    ){}

    /**
     * @param ExportGroup[] $groups
     * @return string Final ZIP file path
     */
    public function formatAndZip(array $groups): string
    {
        $storage_dir = "personal_data_export/job_" . $this->exp_job->getId();
        if (!$this->fs->hasDir($storage_dir)) {
            $this->fs->createDir($storage_dir);
        }

        $temp_dir = $storage_dir . "/json_temp";
        if (!$this->fs->hasDir($temp_dir)) {
            $this->fs->createDir($temp_dir);
        }

        $used_names = [];
        $index_data = [];
        foreach ($groups as $group) {
            $group_dir_name = $this->getUniqueDirName($group->getTitle(), $used_names);
            $group_dir = $temp_dir . "/" . $group_dir_name;
            if (!$this->fs->hasDir($group_dir)) {
                $this->fs->createDir($group_dir);
            }
            $this->formatGroupMerged($group, $group_dir);
            $index_data[] = $group_dir_name . "/index.json";
        }

        $index_file = $temp_dir . "/index.json";
        $this->fs->write($index_file, json_encode($index_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $absolute_storage_dir = \ilFileUtils::getDataDir() . "/" . $storage_dir;
        $absolute_temp_dir = \ilFileUtils::getDataDir() . "/" . $temp_dir;
        $zip_file = $absolute_storage_dir . "/export_" . $this->exp_job->getId() . ".zip";

        $this->createZip($zip_file, $absolute_temp_dir);

        $this->fs->deleteDir($temp_dir);

        return $zip_file;
    }

    private function formatGroupMerged(ExportGroup $group, string $current_dir): void
    {
        $data = [
            'title' => $group->getTitle(),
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
                $this->fs->write($filepath, $content);
            } else {
                $filename .= ".webp";
                $filepath = $current_dir . "/" . $filename;
                $this->fs->write($filepath, base64_decode($attachment->getSource()));
            }
            $attachment_names[] = $filename;
        }
        if (!empty($attachment_names)) {
            $data['attachments'] = $attachment_names;
        }

        foreach ($group->getSubGroups() as $sub_group) {
            $this->mergeSubGroup($sub_group, $data, $current_dir);
        }

        $this->fs->write($current_dir . "/index.json", json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function mergeSubGroup(ExportGroup $sub_group, array &$data, string $current_dir): void
    {
        $sub_data = [
            'title' => $sub_group->getTitle(),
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
            $this->fs->write(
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

    private function getUniqueDirName(string $name, array &$used_names): string
    {
        $sanitized = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
        $candidate = $sanitized;
        $count = 1;
        while (in_array($candidate, $used_names)) {
            $candidate = $sanitized . "_" . ++$count;
        }
        $used_names[] = $candidate;

        return $candidate;
    }
}
