<#1>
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

/** @var ilDBInterface $ilDB */

$table_name = 'pdat_exp_jobs';
if (!$ilDB->tableExists($table_name)) {
    $fields = [
        'id' => [
            'type' => ilDBConstants::T_INTEGER,
            'length' => 8,
            'notnull' => true
        ],
        'initiator_usr_id' => [
            'type' => ilDBConstants::T_INTEGER,
            'length' => 8,
            'notnull' => true
        ],
        'subject_usr_id' => [
            'type' => ilDBConstants::T_INTEGER,
            'length' => 8,
            'notnull' => true
        ],
        'status' => [
            'type' => ildbConstants::T_TEXT,
            'length' => 32,
            'notnull' => true
        ],
        'format' => [
            'type' => ildbConstants::T_TEXT,
            'length' => 32,
            'notnull' => true
        ],
        'created_at' => [
            'type' => ilDBConstants::T_INTEGER,
            'length' => 8,
            'notnull' => true
        ],
        'finished_at' => [
            'type' => ilDBConstants::T_INTEGER,
            'length' => 8,
            'notnull' => true
        ],
        'file_path' => [
            'type' => ildbConstants::T_TEXT,
            'length' => 255,
            'notnull' => true
        ],
        'start_date' => [
            'type' => ilDBConstants::T_INTEGER,
            'length' => 8,
            'notnull' => false
        ],
        'end_date' => [
            'type' => ilDBConstants::T_INTEGER,
            'length' => 8,
            'notnull' => false
        ],
        'providers' => [
            'type' => ildbConstants::T_TEXT,
            'length' => 255,
            'notnull' => true
        ],
        'language' => [
            'type' => ildbConstants::T_TEXT,
            'length' => 32,
            'notnull' => false
        ],
        'date_representation' => [
            'type' => ildbConstants::T_TEXT,
            'length' => 32,
            'notnull' => false
        ],
    ];

    $ilDB->createTable($table_name, $fields);
    $ilDB->addPrimaryKey($table_name, ['id']);
    $ilDB->createSequence($table_name);
}

?>
