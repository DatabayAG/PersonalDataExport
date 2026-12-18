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

use ilFileUtils;
use ILIAS\Plugin\PersonalDataExport\Element\ExportGroup;
use ILIAS\Plugin\PersonalDataExport\Element\Visitor\HtmlExportVisitor;
use ILIAS\Plugin\PersonalDataExport\Enum\PluginAsset;
use ilTemplate;

class HtmlExportFormatter extends BaseExportFormatter
{
    /**
     * @param ExportGroup[] $groups
     */
    public function formatAndZip(array $groups): string
    {
        $this->logger->info(sprintf("HtmlExportFormatter starting for job %d", $this->exp_job->getId()));
        $storage_dir = "personal_data_export/job_{$this->exp_job->getId()}";
        if (!$this->fs->hasDir($storage_dir)) {
            $this->logger->info(sprintf("Creating storage directory %s", $storage_dir));
            $this->fs->createDir($storage_dir);
        }

        $temp_dir = "$storage_dir/html_temp";
        if (!$this->fs->hasDir($temp_dir)) {
            $this->logger->info(sprintf("Creating temporary directory %s", $temp_dir));
            $this->fs->createDir($temp_dir);
        }

        $tpl = new ilTemplate($this->plugin->assetsFile(PluginAsset::TEMPLATES, "tpl.export_index.html"), true, true);
        $subject_user = $this->exp_req->getTargetUser();

        $tpl->setVariable("TITLE", $this->plugin->translate("export.title", $this->lng));

        $tpl->setVariable("GENERAL_INFO_TITLE", $this->plugin->translate("export.general.title", $this->lng));
        $tpl->setVariable("GENERAL_INFO", $this->plugin->translate("export.general.info", $this->lng));

        $tpl->setVariable("EXPORT_INFO_TITLE", $this->plugin->translate("export.info.title", $this->lng));
        $tpl->setVariable("DATE_RANGE_TITLE", $this->plugin->translate("export.date.range.title", $this->lng));
        $tpl->setVariable("DATE_RANGE", $this->getDateRangeString());
        $tpl->setVariable("REQUESTED_AT_TITLE", $this->plugin->translate("export.requested_at", $this->lng));
        $tpl->setVariable("REQUESTED_AT", date($this->exp_req->getDateFormat(), $this->exp_job->getCreatedAt()));
        $tpl->setVariable("EXPORTED_AT_TITLE", $this->plugin->translate("export.exported_at", $this->lng));
        $tpl->setVariable("EXPORTED_AT", date($this->exp_req->getDateFormat()));
        $tpl->setVariable("USER_TITLE", $this->plugin->translate("export.about.user.title", $this->lng));
        $tpl->setVariable("USER_LOGIN_TITLE", $this->plugin->translate("export.about.user.login", $this->lng));
        $tpl->setVariable("USER_LOGIN", $subject_user->getLogin());
        $tpl->setVariable("USER_NAME_TITLE", $this->plugin->translate("export.about.user.name", $this->lng));
        $tpl->setVariable("USER_NAME", $subject_user->getFullname());
        $tpl->setVariable("ILIAS_VERSION_TITLE", $this->plugin->translate("export.about.ilias.version", $this->lng));
        $tpl->setVariable("ILIAS_VERSION", ILIAS_VERSION_NUMERIC);
        $tpl->setVariable("ILIAS_ID_TITLE", $this->plugin->translate("export.about.ilias.id", $this->lng));
        $tpl->setVariable("ILIAS_ID", CLIENT_ID);

        $used_names = [];
        foreach ($groups as $group) {
            $group_dir_name = $this->getUniqueDirName($group->getTitle(), $used_names);
            $group_dir = "$temp_dir/$group_dir_name";
            if (!$this->fs->hasDir($group_dir)) {
                $this->logger->info(sprintf("Creating group directory %s for group '%s'", $group_dir, $group->getTitle()));
                $this->fs->createDir($group_dir);
            }

            $this->formatGroup($group, $group_dir);

            $tpl->setCurrentBlock("group_item");
            $tpl->setVariable("GROUP_HREF", "$group_dir_name/index.html");
            $tpl->setVariable("GROUP_TITLE", $group->getTitle());
            $tpl->parseCurrentBlock();
        }

        $this->logger->info(sprintf("Writing index file %s/index.html", $temp_dir));
        $this->fs->write("$temp_dir/index.html", $tpl->get());

        $absolute_storage_dir = ilFileUtils::getDataDir() . "/$storage_dir";
        $absolute_temp_dir = ilFileUtils::getDataDir() . "/$temp_dir";
        $zip_file = "$absolute_storage_dir/export_{$this->exp_job->getId()}.zip";

        $this->createZip($zip_file, $absolute_temp_dir);

        $this->logger->info(sprintf("Cleaning up temporary directory %s", $temp_dir));
        $this->fs->deleteDir($temp_dir);

        return $zip_file;
    }

    private function formatGroup(ExportGroup $group, string $current_dir): void
    {
        $this->logger->info(sprintf("Formatting group '%s' in %s", $group->getTitle(), $current_dir));
        $tpl = new ilTemplate($this->plugin->assetsFile(PluginAsset::TEMPLATES, "tpl.export_group.html"), true, true);
        $tpl->setVariable("TITLE", $group->getTitle());
        $tpl->setVariable("TXT_BACK", $this->lng->txt("back"));
        $tpl->setVariable("BACK_HREF", "../index.html");

        $visitor = new HtmlExportVisitor($tpl);

        if ($group->getAttributes()) {
            $tpl->setCurrentBlock("attributes_table");

            foreach ($group->getAttributes() as $attribute) {
                $attribute->accept($visitor);
                $tpl->setCurrentBlock("row");
                $tpl->parseCurrentBlock();
            }

            $tpl->setCurrentBlock("attributes_table");
            $tpl->parseCurrentBlock();
        }

        if ($group->getAttachments()) {
            $tpl->setCurrentBlock("attachments_section");
            $tpl->setVariable("TXT_ATTACHMENTS", $this->lng->txt("attachments"));

            foreach ($group->getAttachments() as $attachment) {
                $filename = $attachment->getName();
                $this->logger->info(sprintf("Adding attachment '%s' to group '%s'", $filename, $group->getTitle()));
                $this->fs->write("$current_dir/$filename", (string) file_get_contents($attachment->getSource()));

                $attachment->accept($visitor);
            }

            $tpl->parseCurrentBlock();
        }

        if (!empty($group->getSubGroups())) {
            $tpl->setCurrentBlock("subgroups_section");
            $used_sub_names = [];

            foreach ($group->getSubGroups() as $sub_group) {
                $sub_dir_name = $this->getUniqueDirName($sub_group->getTitle(), $used_sub_names);
                $sub_dir = "$current_dir/$sub_dir_name";
                if (!$this->fs->hasDir($sub_dir)) {
                    $this->logger->info(sprintf("Creating subgroup directory %s for subgroup '%s'", $sub_dir, $sub_group->getTitle()));
                    $this->fs->createDir($sub_dir);
                }

                $this->formatGroup($sub_group, $sub_dir);

                $tpl->setCurrentBlock("subgroup_item");
                $tpl->setVariable("SUBGROUP_HREF", "$sub_dir_name/index.html");
                $tpl->setVariable("SUBGROUP_TITLE", $sub_group->getTitle());
                $tpl->parseCurrentBlock();
            }

            $tpl->setCurrentBlock("subgroups_section");
            $tpl->parseCurrentBlock();
        }

        $this->fs->write("$current_dir/index.html", $tpl->get());
    }
}
