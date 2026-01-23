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

use ILIAS\DI\Container;
use ILIAS\Plugin\PersonalDataExport\UI\ExportFormBuilder;

/**
 * @ilCtrl_isCalledBy ilPersonalDataExportPluginGUI: ilPCPluggedGUI
 */
final class ilPersonalDataExportPluginGUI extends ilPageComponentPluginGUI
{
    protected Container $dic;
    protected ExportFormBuilder $form_builder;

    public function __construct()
    {
        parent::__construct();
        global $DIC;
        $this->dic = $DIC;
        /** @var ilPersonalDataExportPlugin $plugin */
        $plugin = $this->plugin;
        $this->form_builder = new ExportFormBuilder($this->dic, $plugin);
    }

    public function executeCommand(): void
    {
        dd("executeCommand");
    }

    public function insert(): void
    {
        // TODO: Implement insert() method.
    }

    public function edit(): void
    {
        // TODO: Implement edit() method.
    }

    public function create(): void
    {
        // TODO: Implement create() method.
    }

    public function getElementHTML(string $a_mode, array $a_properties, string $plugin_version): string
    {
        // TODO: Implement getElementHTML() method.
    }
}
