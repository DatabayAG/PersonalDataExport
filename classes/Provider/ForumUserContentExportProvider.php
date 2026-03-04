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

namespace ILIAS\Forum\Export;

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportDateTime;
use ILIAS\Plugin\PersonalDataExport\Provider\PreparedExportProvider;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroupStringAttribute;

class ForumUserContentExportProvider extends PreparedExportProvider
{
    public static function getProviderId(): string
    {
        return 'forum';
    }

    public static function getProviderName(\ilLanguage $lng): string
    {
        return $lng->txt('forum');
    }

    public function export(): ExportGroup
    {
        $this->logger->info("Starting forum content export for user " . $this->export_request->getTargetUserId());
        $pdat_exp_plugin = \ilPersonalDataExportPlugin::getInstance();
        $pdat_exp_plugin->loadLngModule($this->lng);

        $start_date = $this->export_request->getDateStart()->format('Y-m-d H:i:s');
        $end_date = $this->export_request->getDateEnd()->format('Y-m-d H:i:s');

        $group = $this->createGroup(self::getProviderName($this->lng));
        $target_id = $this->export_request->getTargetUserId();

        $int = \ilDBConstants::T_INTEGER;
        $txt = \ilDBConstants::T_TEXT;

        $this->logger->info("Fetching forum data from database");
        $res = $this->db->queryF(
            $this->getQuery(),
            [
                // Forum
                $int, $int, $txt, $txt,
                // Thread
                $int, $int, $txt, $txt,
                // Post
                $int, $int, $txt, $txt,
                // Drafts
                $int, $int, $txt, $txt
            ],
            [
                // Forum
                $target_id, $target_id, $start_date, $end_date,
                // Thread
                $target_id, $target_id, $start_date, $end_date,
                // Post
                $target_id, $target_id, $start_date, $end_date,
                // Drafts
                $target_id, $target_id, $start_date, $end_date
            ]
        );

        $current_forum_id = -1;

        $forum_group = null;
        $thread_group = null;

        $draft_text = $pdat_exp_plugin->translate('pdat_exp_draft', $this->lng);

        $row_count = 0;
        while ($row = $res->fetchAssoc()) {
            $row_count++;
            $type = $row['type'];
            $this->logger->info(sprintf("Processing row %d: Type %s, ID %d", $row_count, $type, $row['id']));
            $forum_id = (int) $row['forum_id'];
            $forum_title = $row['forum'] ?? $this->lng->txt('deleted');

            $thread_title = (string) $row['thread_title'];

            $subject = $row['subject'];
            $type = $row['type'];

            if ($forum_id !== $current_forum_id) {
                $this->logger->info(sprintf("Switching to forum ID %d (%s)", $forum_id, $forum_title));
                if ($thread_group !== null && $forum_group !== null) {
                    $forum_group->addSubGroup($thread_group);
                }
                if ($forum_group !== null) {
                    $group->addSubGroup($forum_group);
                }

                $current_forum_id = $forum_id;
                $forum_group = $this->createGroup($forum_title);

                $thread_group = null;
            }

            if ($type === 'Thread' || $type === 'ThreadDraft') {
                $this->logger->info(sprintf("Processing thread/thread draft %d (%s)", $row['id'], $thread_title));
                if ($thread_group !== null) {
                    $forum_group->addSubGroup($thread_group);
                }

                $prefix = ($type === 'ThreadDraft') ? '[' . $draft_text . '] ' : '';
                $thread_group = $this->createGroup($prefix . $thread_title);
            }

            $export_date = ExportDateTime::fromSystemTimezone($row['created_date']);

            switch ($type) {
                case 'Forum':
                    $forum_group->addHeading($this->lng->txt('forum'));
                    $forum_group->addStringAttribute(
                        $pdat_exp_plugin->translate('pdat_exp_forum_id', $this->lng),
                        (string) $row['id']
                    );
                    $forum_group->addAttribute(new ExportGroupStringAttribute($this->lng->txt('title'), $subject));
                    $forum_group->addDateAttribute(
                        $this->lng->txt('create_date'),
                        $export_date,
                    );
                    break;

                case 'ThreadDraft':
                case 'Thread':
                    $prefix = ($type === 'ThreadDraft') ? '[' . $draft_text . '] ' : '';
                    $thread_group->addHeading($prefix . $this->lng->txt('thread'));
                    $thread_group->addStringAttribute(
                        $pdat_exp_plugin->translate('pdat_exp_forum_thread_id', $this->lng),
                        (string) $row['id']
                    );
                    $thread_group->addAttribute(new ExportGroupStringAttribute($this->lng->txt('title'), $subject));
                    if ($row['message'] !== null) {
                        $thread_group->addAttribute(new ExportGroupStringAttribute($this->lng->txt('message'), trim(strip_tags((string) $row['message']))));
                    }
                    $thread_group->addDateAttribute(
                        $this->lng->txt('create_date'),
                        $export_date,
                    );
                    break;

                case 'Post':
                case 'PostDraft':
                    $this->logger->info(sprintf("Processing post/post draft %d (%s)", $row['id'], $subject));
                    if (!$row['message']) {
                        continue 2;
                    }
                    if ($thread_group === null) {
                        continue 2;
                    }

                    $prefix = ($type === 'PostDraft') ? '[' . $draft_text . '] ' : '';
                    $thread_group->addHeading($prefix . $pdat_exp_plugin->translate('pdat_exp_post', $this->lng));
                    $thread_group->addStringAttribute(
                        $pdat_exp_plugin->translate('pdat_exp_forum_post_id', $this->lng),
                        (string) $row['id']
                    );
                    $thread_group->addAttribute(new ExportGroupStringAttribute($this->lng->txt('subject'), $subject));
                    $thread_group->addAttribute(new ExportGroupStringAttribute($this->lng->txt('message'), trim(strip_tags((string) $row['message']))));
                    $thread_group->addDateAttribute(
                        $this->lng->txt('create_date'),
                        $export_date,
                    );
                    break;
            }
        }

        if ($thread_group !== null && $forum_group !== null) {
            $forum_group->addSubGroup($thread_group);
        }

        if ($forum_group !== null) {
            $group->addSubGroup($forum_group);
        }

        $this->logger->info("Finished forum content export");

        return $group;
    }

    private function getQuery(): string
    {
        return "
            SELECT 
                frm.top_pk AS forum_id,
                obj.title AS forum, 
                'Forum' AS type,
                0 AS thread_id,
                frm.top_pk AS id,
                '' AS thread_title,
                obj.title AS subject, 
                obj.description AS message,
                obj.create_date AS created_date
            FROM frm_data frm
            LEFT JOIN object_data obj ON frm.top_frm_fk = obj.obj_id
            WHERE (obj.owner = %s OR frm.top_usr_id = %s)
            AND obj.create_date BETWEEN %s AND %s

            UNION ALL

            SELECT 
                thr.thr_top_fk AS forum_id,
                obj.title AS forum,
                'Thread' AS type,
                thr.thr_pk AS thread_id,
                thr.thr_pk AS id,
                thr.thr_subject AS thread_title,
                thr.thr_subject AS subject,
                NULL AS message,
                thr.thr_date AS created_date
            FROM frm_threads thr
            LEFT JOIN frm_data frm ON thr.thr_top_fk = frm.top_pk
            LEFT JOIN object_data obj ON frm.top_frm_fk = obj.obj_id
            WHERE (thr.thr_author_id = %s OR thr.thr_display_user_id = %s)
            AND thr.thr_date BETWEEN %s AND %s

            UNION ALL

            SELECT 
                pos.pos_top_fk AS forum_id,
                obj.title AS forum,
                'Post' AS type,
                pos.pos_thr_fk AS thread_id,
                pos.pos_pk AS id,
                T.thr_subject AS thread_title,
                pos.pos_subject AS subject,
                pos.pos_message AS message,
                pos.pos_date AS created_date
            FROM frm_posts pos
            LEFT JOIN frm_threads T ON pos.pos_thr_fk = T.thr_pk 
            LEFT JOIN frm_data frm ON pos.pos_top_fk = frm.top_pk
            LEFT JOIN object_data obj ON frm.top_frm_fk = obj.obj_id
            WHERE (pos.pos_author_id = %s OR pos.pos_display_user_id = %s)
            AND pos.pos_date BETWEEN %s AND %s

            UNION ALL

            SELECT 
                d.forum_id AS forum_id,
                obj.title AS forum,
                CASE WHEN d.thread_id = 0 THEN 'ThreadDraft' ELSE 'PostDraft' END AS type,
                CASE WHEN d.thread_id = 0 THEN d.draft_id ELSE d.thread_id END AS thread_id,
                d.draft_id AS id,
                CASE WHEN d.thread_id = 0 THEN d.post_subject ELSE T.thr_subject END AS thread_title,
                d.post_subject AS subject,
                d.post_message AS message,
                d.post_date AS created_date
            FROM frm_posts_drafts d
            LEFT JOIN frm_threads T ON d.thread_id = T.thr_pk
            LEFT JOIN frm_data frm ON d.forum_id = frm.top_pk
            LEFT JOIN object_data obj ON frm.top_frm_fk = obj.obj_id
            WHERE (d.post_author_id = %s OR d.pos_display_usr_id = %s)
            AND d.post_date BETWEEN %s AND %s

            ORDER BY forum_id ASC, 
                thread_id ASC,
                CASE WHEN type = 'ThreadDraft' THEN 1 ELSE 0 END ASC,
                created_date ASC;
        ";
    }
}
