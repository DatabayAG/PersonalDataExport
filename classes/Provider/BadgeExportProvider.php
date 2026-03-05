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

namespace ILIAS\Badge\Export;

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportDateTime;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ImageAttachment;
use ILIAS\Plugin\PersonalDataExport\Provider\PreparedExportProvider;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;

class BadgeExportProvider extends PreparedExportProvider
{
    public static function getProviderId(): string
    {
        return 'badge';
    }

    public static function getProviderName(\ilLanguage $lng): string
    {
        $lng->loadLanguageModule('badge');

        return $lng->txt('badge_badge');
    }

    public function export(): ExportGroup
    {
        $this->logger->info("Starting badge export for user " . $this->export_request->getTargetUserId());
        $this->lng->loadLanguageModule('badge');
        $pdat_exp_plugin = \ilPersonalDataExportPlugin::getInstance();
        $pdat_exp_plugin->loadLngModule($this->lng);

        $group = $this->createGroup(self::getProviderName($this->lng));

        $badges = \ilBadgeAssignment::getBadgesForUser(
            $this->export_request->getTargetUserId(),
            $this->export_request->getDateStart()->getTimestamp(),
            $this->export_request->getDateEnd()->getTimestamp()
        );
        $this->logger->info(sprintf("Found %d received badges", count($badges)));

        $received_group = $this->createGroup($pdat_exp_plugin->translate('pdat_exp_badge_received', $this->lng));

        foreach ($badges as $badge) {
            $badge_group = $this->createGroup($badge['title']);

            $this->logger->info(sprintf("Processing received badge %d (%s)", $badge['id'], $badge['title']));
            $badge_obj = new \ilBadge($badge['id']);

            $badge_group->addStringAttribute(
                $pdat_exp_plugin->translate('pdat_exp_badge_id', $this->lng),
                (string) $badge['id']
            );
            $badge_group->addDateAttribute(
                $pdat_exp_plugin->translate('pdat_exp_badge_received_on', $this->lng),
                ExportDateTime::fromUnixTimestamp($badge['tstamp'])
            );
            $this->logger->info(sprintf("Adding image attachment for badge %d from path %s", $badge['id'], $badge_obj->getImagePath()));
            $badge_group->addImageAttachment(
                ImageAttachment::fromFilePath($badge_obj->getImagePath(), $this->lng->txt('image'))
            );

            $received_group->addSubGroup($badge_group);
        }

        $group->addSubGroup($received_group);

        $awarded_badges = \ilBadgeAssignment::getBadgesAwardedByUser(
            $this->export_request->getTargetUserId(),
            $this->export_request->getDateStart()->getTimestamp(),
            $this->export_request->getDateEnd()->getTimestamp()
        );
        $this->logger->info(sprintf("Found %d awarded badges", count($awarded_badges)));

        $awarded_group = $this->createGroup($pdat_exp_plugin->translate('pdat_exp_badge_issued', $this->lng));

        foreach ($awarded_badges as $badge) {
            $badge_group = $this->createGroup($badge['title']);

            $this->logger->info(sprintf("Processing awarded badge %d (%s)", $badge['id'], $badge['title']));

            $badge_group->addStringAttribute(
                $pdat_exp_plugin->translate('pdat_exp_badge_id', $this->lng),
                (string) $badge['id']
            );
            $badge_group->addDateAttribute(
                $pdat_exp_plugin->translate('pdat_exp_badge_issued_on', $this->lng),
                ExportDateTime::fromUnixTimestamp($badge['tstamp'])
            );

            $awarded_group->addSubGroup($badge_group);
        }
        $group->addSubGroup($awarded_group);

        $this->logger->info("Finished badge export");

        return $group;
    }
}
