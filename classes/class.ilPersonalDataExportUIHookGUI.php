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
use ILIAS\Refinery\Factory;

/**
 * @ilCtrl_isCalledBy ilPersonalDataExportUIHookGUI: ilUIPluginRouterGUI
 */
final class ilPersonalDataExportUIHookGUI extends ilUIHookPluginGUI
{
    public function __construct()
    {
    }

    public function modifyGUI(string $a_comp, string $a_part, array $a_par = []): void
    {
    }
}
