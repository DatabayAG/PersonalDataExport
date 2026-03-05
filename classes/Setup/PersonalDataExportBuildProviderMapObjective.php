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

namespace ILIAS\Plugin\PersonalDataExport\Setup;

use ILIAS\Plugin\PersonalDataExport\Provider\ExportProvider;
use ILIAS\Setup;

class PersonalDataExportBuildProviderMapObjective extends Setup\Artifact\BuildArtifactObjective
{
    public function getLabel(): string
    {
        return "Building provider artifact for PersonalDataExport plugin";
    }

    public function getArtifactPath(): string
    {
        $plugin_path = "/Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/PersonalDataExport/artifacts/";
        $file_name = "pdat_exp_providers.php";

        return $plugin_path . $file_name;
    }

    public function build(): Setup\Artifact
    {
        $finder = new Setup\ImplementationOfInterfaceFinder();
        $class_names = iterator_to_array(
            $finder->getMatchingClassNames(ExportProvider::class)
        );

        return new Setup\Artifact\ArrayArtifact($class_names);
    }
}
