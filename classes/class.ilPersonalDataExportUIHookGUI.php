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
}
