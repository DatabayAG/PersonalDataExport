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

namespace ILIAS\LearningProgress\Export;

use ilDBConstants;
use ILIAS\Plugin\PersonalDataExport\Element\ExportDateTime;
use ILIAS\Plugin\PersonalDataExport\Provider\PreparedExportProvider;
use ILIAS\Plugin\PersonalDataExport\Element\ExportGroup;
use ILIAS\Plugin\PersonalDataExport\Element\ExportStringAttribute;
use ilLanguage;
use ilLearningProgressBaseGUI;

class LearningProgressExportProvider extends PreparedExportProvider
{
    public static function getProviderId(): string
    {
        return "learning_progress";
    }

    public static function getProviderName(ilLanguage $lng): string
    {
        return $lng->txt("learning_progress");
    }

    public function export(): ExportGroup
    {
        $this->logger->info(sprintf("Starting learning progress export for user '%s'", $this->export_request->getTargetUserId()));
        $this->lng->loadLanguageModule("exercise");
        $this->lng->loadLanguageModule("assessment");
        $this->lng->loadLanguageModule("trac");

        $group = $this->createGroup(self::getProviderName($this->lng));

        $this->logger->info("Fetching learning progress data from database");
        $res = $this->db->queryF(
            "
            SELECT lp.obj_id, obj.title, lp.status, lp.mark, lp.percentage, lp.status_changed
            FROM ut_lp_marks as lp
            LEFT JOIN object_data as obj
            ON lp.obj_id = obj.obj_id
            WHERE usr_id = %s AND lp.status_changed BETWEEN %s AND %s
            ",
            [ilDBConstants::T_INTEGER, ilDBConstants::T_TEXT, ilDBConstants::T_TEXT],
            [
                $this->export_request->getTargetUserId(),
                $this->export_request->getDateStart()->format("Y-m-d H:i:s"),
                $this->export_request->getDateEnd()->format("Y-m-d H:i:s")
            ]
        );

        $status_label = $this->lng->txt("exc_status");
        $mark_label = $this->lng->txt("exc_mark");
        $percentage_label = $this->lng->txt("percentage");
        $changed_label = $this->lng->txt("last_change");

        while ($row = $res->fetchAssoc()) {
            $row["title"] = $row["title"] ?? $this->lng->txt("deleted");
            $this->logger->info(sprintf("Processing learning progress for object %d (%s)", $row["obj_id"], $row["title"]));
            $obj_group = $this->createGroup($row["title"]);
            $obj_group->addAttribute(new ExportStringAttribute($status_label, ilLearningProgressBaseGUI::_getStatusText((int) $row["status"], $this->lng)));
            if ($row["mark"]) {
                $obj_group->addAttribute(new ExportStringAttribute($mark_label, $row["mark"]));
            }
            $obj_group->addAttribute(new ExportStringAttribute($percentage_label, "{$row["percentage"]} %"));

            if ($row["status_changed"]) {
                $status_changed_date = ExportDateTime::fromSystemTimezone($row["status_changed"]);
                if ($status_changed_date) {
                    $obj_group->addDateAttribute($changed_label, $status_changed_date);
                }
            }

            $group->addSubGroup($obj_group);
        }

        $this->logger->info("Finished learning progress export");

        return $group;
    }
}
