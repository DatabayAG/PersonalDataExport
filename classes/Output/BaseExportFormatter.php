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

use ILIAS\Filesystem\Filesystem;
use ILIAS\Plugin\PersonalDataExport\Element\ExportRequest;
use ILIAS\Plugin\PersonalDataExport\Model\ExportJob;
use ilLanguage;
use ilLogger;
use ilPersonalDataExportPlugin;
use ZipArchive;

abstract class BaseExportFormatter implements ExportFormatter
{
    public function __construct(
        protected readonly Filesystem                 $fs,
        protected readonly ilLogger                   $logger,
        protected readonly ilPersonalDataExportPlugin $plugin,
        protected readonly ExportJob                  $exp_job,
        protected readonly ExportRequest              $exp_req,
        protected ?ilLanguage                         $lng = null
    ) {
        if (!$this->lng) {
            $this->lng = $this->exp_req->getLanguage();
            $this->plugin->loadLngModule($this->lng);
        }
    }

    protected function getUniqueDirName(string $name, array &$used_names): string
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


    protected function getDateRangeString(): string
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

    protected function createZip(string $zip_file, string $source_dir): void
    {
        $this->logger->info(sprintf("Creating zip file %s from directory %s", $zip_file, $source_dir));
        $zip = new ZipArchive();

        if ($zip->open($zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $this->addRecursiveToZip($source_dir, $zip, "");

            $zip->close();
            $this->logger->info(sprintf("Zip file %s created successfully", $zip_file));
        } else {
            $this->logger->error(sprintf("Could not create zip file %s", $zip_file));
        }
    }

    protected function addRecursiveToZip(string $dir, ZipArchive $zip, string $zip_path): void
    {
        $this->logger->info(sprintf("Recursively adding directory %s to zip at path '%s'", $dir, $zip_path));
        $handle = opendir($dir);
        if (!$handle) {
            $this->logger->error(sprintf("Could not open directory %s", $dir));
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
