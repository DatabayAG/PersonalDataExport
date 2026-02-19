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
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\FileAttachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ImageAttachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\PdfAttachment;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ilPersonalDataExportPlugin;

class HtmlExportFormatter implements ExportFormatter
{
    use ZipTrait;

    public function __construct(
        private readonly Filesystem $fs,
        private readonly ilPersonalDataExportPlugin $plugin,
        private readonly ExportJob $exp_job,
        private readonly ExportRequest $exp_req
    ){}

    /**
     * @param ExportGroup[] $groups
     * @return string
     */
    public function formatAndZip(array $groups): string
    {
        $storage_dir = "personal_data_export/job_" . $this->exp_job->getId();
        if (!$this->fs->hasDir($storage_dir)) {
            $this->fs->createDir($storage_dir);
        }

        $lng = $this->exp_req->getLanguage();
        $this->plugin->loadLngModule($lng);

        $temp_dir = $storage_dir . "/html_temp";
        if (!$this->fs->hasDir($temp_dir)) {
            $this->fs->createDir($temp_dir);
        }

        $tpl = $this->plugin->getTemplate('tpl.export_index.html');
        $subject_user = $this->exp_req->getTargetUser();

        $tpl->setVariable('TITLE', $this->plugin->translate('pdat_exp_title', $lng));

        $tpl->setVariable('GENERAL_INFO_TITLE', $this->plugin->translate('pdat_exp_general_title', $lng));
        $tpl->setVariable('GENERAL_INFO', $this->plugin->translate('pdat_exp_general', $lng));

        $tpl->setVariable('EXPORT_INFO_TITLE', $this->plugin->translate('pdat_exp_export_info_title', $lng));
        $tpl->setVariable('DATE_RANGE_TITLE', $this->plugin->translate('pdat_exp_date_range', $lng));
        $tpl->setVariable('DATE_RANGE', $this->getDateRangeString());
        $tpl->setVariable('REQUESTED_AT_TITLE', $this->plugin->translate('pdat_exp_requested_at', $lng));
        $tpl->setVariable('REQUESTED_AT', date($this->exp_req->getDateFormat(), $this->exp_job->getCreatedAt()));
        $tpl->setVariable('EXPORTED_AT_TITLE', $this->plugin->translate('pdat_exp_exported_at', $lng));
        $tpl->setVariable('EXPORTED_AT', date($this->exp_req->getDateFormat()));
        $tpl->setVariable('USER_TITLE', $this->plugin->translate('pdat_exp_about_user', $lng));
        $tpl->setVariable('USER_LOGIN_TITLE', $this->plugin->translate('pdat_exp_about_user_login', $lng));
        $tpl->setVariable('USER_LOGIN', $subject_user->getLogin());
        $tpl->setVariable('USER_NAME_TITLE', $this->plugin->translate('pdat_exp_about_user_name', $lng));
        $tpl->setVariable('USER_NAME', $subject_user->getFullname());
        $tpl->setVariable('ILIAS_VERSION_TITLE', $this->plugin->translate('pdat_exp_about_ilias_version', $lng));
        $tpl->setVariable('ILIAS_VERSION', ILIAS_VERSION_NUMERIC);
        $tpl->setVariable('ILIAS_ID_TITLE', $this->plugin->translate('pdat_exp_about_ilias_id', $lng));
        $tpl->setVariable('ILIAS_ID', CLIENT_ID);

        foreach ($groups as $group) {
            $group_dir_name = $this->sanitizeFileName($group->title);
            $group_dir = $temp_dir . "/" . $group_dir_name;
            if (!$this->fs->hasDir($group_dir)) {
                $this->fs->createDir($group_dir);
            }

            $this->formatGroup($group, $group_dir);

            $tpl->setCurrentBlock('group_item');
            $tpl->setVariable('GROUP_HREF', $group_dir_name . '/index.html');
            $tpl->setVariable('GROUP_TITLE', $group->title);
            $tpl->parseCurrentBlock();
        }

        $this->fs->write($temp_dir . "/index.html", $tpl->get());

        $absolute_storage_dir = \ilFileUtils::getDataDir() . "/" . $storage_dir;
        $absolute_temp_dir = \ilFileUtils::getDataDir() . "/" . $temp_dir;
        $zip_file = $absolute_storage_dir . "/export_" . $this->exp_job->getId() . ".zip";

        $this->createZip($zip_file, $absolute_temp_dir);

        $this->fs->deleteDir($temp_dir);

        return $zip_file;
    }

    private function formatGroup(ExportGroup $group, string $current_dir): void
    {
        $lng = $this->exp_req->getLanguage();

        $tpl = $this->plugin->getTemplate('tpl.export_group.html');
        $tpl->setVariable('TITLE', $group->title);
        $tpl->setVariable('TXT_BACK', $lng->txt('back'));
        $tpl->setVariable('BACK_HREF', '../index.html');

        if ($group->getAttributes()) {
            $tpl->setCurrentBlock('attributes_table');
            foreach ($group->getAttributes() as $attribute) {
                if ($attribute instanceof ExportGroupDivider) {
                    $tpl->setCurrentBlock('divider_row');
                    if ($attribute->getTitle()) {
                        $tpl->setVariable('DIVIDER_TITLE', htmlspecialchars($attribute->getTitle()));
                    }
                } else {
                    $value = $attribute->getValue();
                    if (is_array($value)) {
                        $value = json_encode($value);
                    }
                    $tpl->setCurrentBlock('attribute_row');
                    $tpl->setVariable('ATTRIBUTE_KEY', htmlspecialchars($attribute->getKey()));
                    $tpl->setVariable('ATTRIBUTE_VALUE', htmlspecialchars((string) $value));
                }
                $tpl->parseCurrentBlock();
                $tpl->setCurrentBlock('row');
                $tpl->parseCurrentBlock();
            }
            $tpl->setCurrentBlock('attributes_table');
            $tpl->parseCurrentBlock();
        }

        if ($group->getAttachments()) {
            $tpl->setCurrentBlock('attachments_section');
            $tpl->setVariable('TXT_ATTACHMENTS', $lng->txt('attachments'));
            foreach ($group->getAttachments() as $attachment) {
                $filename = $attachment->getName();
                if ($attachment instanceof ImageAttachment) {
                    $this->fs->write(
                        $current_dir . "/" . $filename,
                        file_get_contents($attachment->getSource())
                    );
                    $tpl->setCurrentBlock('attachment_image');
                    $tpl->setVariable('IMAGE_SRC', $filename);
                    $tpl->parseCurrentBlock();
                    $tpl->setCurrentBlock('attachment_text');
                    $tpl->setVariable('ATTACHMENT_NAME_TEXT', $attachment->getName());
                    $tpl->parseCurrentBlock();
                } elseif ($attachment instanceof PdfAttachment) {
                    $this->fs->write(
                        $current_dir . "/" . $filename,
                        file_get_contents($attachment->getSource())
                    );
                    $tpl->setCurrentBlock('attachment_pdf');
                    $tpl->setVariable('PDF_HREF', $filename);
                    $tpl->setVariable('PDF_NAME', $filename);
                    $tpl->parseCurrentBlock();
                } elseif ($attachment instanceof FileAttachment) {
                    $this->fs->write(
                        $current_dir . "/" . $filename,
                        file_get_contents($attachment->getSource())
                    );
                    $tpl->setCurrentBlock('attachment_file');
                    $tpl->setVariable('FILE_HREF', $filename);
                    $tpl->setVariable('FILE_NAME', $filename);
                    $tpl->parseCurrentBlock();
                }
                $tpl->setCurrentBlock('attachment_item');
                $tpl->parseCurrentBlock();
            }
            $tpl->setCurrentBlock('attachments_section');
            $tpl->parseCurrentBlock();
        }

        if (!empty($group->getSubGroups())) {
            $tpl->setCurrentBlock('subgroups_section');
            foreach ($group->getSubGroups() as $sub_group) {
                $sub_dir_name = $this->sanitizeFileName($sub_group->title);
                $sub_dir = $current_dir . "/" . $sub_dir_name;
                if (!$this->fs->hasDir($sub_dir)) {
                    $this->fs->createDir($sub_dir);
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

        $this->fs->write($current_dir . "/index.html", $tpl->get());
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

    /**
     * @return string
     */
    private function getDateRangeString(): string
    {
        $lng = $this->exp_req->getLanguage();
        $start = $this->exp_job->getStartDate();
        $end = $this->exp_job->getEndDate();
        if (!$start && !$end) {
            $date_range_str = $this->plugin->translate('pdat_exp_timespan_complete', $lng);
        } else {
            $start_date = $start ? date($this->exp_req->getDateFormat(), $start) : $this->plugin->translate('pdat_exp_timespan_begin', $lng);
            $end_date = $end ? date($this->exp_req->getDateFormat(), $end) : date($this->exp_req->getDateFormat());
            $date_range_str = sprintf(
                '%s %s %s %s',
                $this->plugin->translate('pdat_exp_timespan_from', $lng),
                $start_date,
                $this->plugin->translate('pdat_exp_timespan_until', $lng),
                $end_date
            );
        }
        return $date_range_str;
    }
}
