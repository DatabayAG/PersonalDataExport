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
use ILIAS\HTTP\Wrapper\WrapperFactory;
use ILIAS\Plugin\PersonalDataExport\Enum\PluginConfigCommand;
use ILIAS\Refinery\Factory;

/**
 * @ilCtrl_isCalledBy ilPersonalDataExportUIHookGUI: ilUIPluginRouterGUI
 */
final class ilPersonalDataExportUIHookGUI extends ilUIHookPluginGUI
{
    public Container $dic;
    public ilCtrlInterface $ctrl;
    public Factory $refinery;
    public WrapperFactory $wrapper;

    public function __construct()
    {
        global $DIC;
        $this->dic = $DIC;
        $this->ctrl = $this->dic->ctrl();
        $this->refinery = $this->dic->refinery();
        $this->wrapper = $this->dic->http()->wrapper();
    }

    public function modifyGUI(string $a_comp, string $a_part, array $a_par = []): void
    {
    }

    public function checkGotoHook(string $a_target): array
    {
        global $DIC;

        $user = $DIC->user();

        if ($user->getId() === 0 || $user->isAnonymous()) {
            return parent::checkGotoHook($a_target);
        }

        if (str_contains($a_target, "userdataexport")) {
            $obj_data = ilObject::_getObjectsDataForType("cmps");
            $obj_id = array_values($obj_data)[0]["id"];
            $ref_id = array_values(ilObject::_getAllReferences($obj_id))[0];

            $this->ctrl->setParameterByClass(
                ilPersonalDataExportConfigGUI::class,
                "ref_id",
                $ref_id
            );
            $this->ctrl->setParameterByClass(
                ilPersonalDataExportConfigGUI::class,
                "ctype",
                "Services"
            );
            $this->ctrl->setParameterByClass(
                ilPersonalDataExportConfigGUI::class,
                "cname",
                "UIComponent"
            );
            $this->ctrl->setParameterByClass(
                ilPersonalDataExportConfigGUI::class,
                "slot_id",
                "uihk"
            );
            $this->ctrl->setParameterByClass(
                ilPersonalDataExportConfigGUI::class,
                "plugin_id",
                ilPersonalDataExportPlugin::ID
            );
            $this->ctrl->setParameterByClass(
                ilPersonalDataExportConfigGUI::class,
                "pname",
                "PersonalDataExport"
            );

            $this->ctrl->redirectByClass(
                [ilAdministrationGUI::class, ilObjComponentSettingsGUI::class, ilPersonalDataExportConfigGUI::class],
                PluginConfigCommand::SHOW_EXPORT_REQUESTS->value
            );
        }

        return parent::checkGotoHook($a_target);
    }
}
