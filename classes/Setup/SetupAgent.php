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

use ilDatabaseUpdateStepsExecutedObjective;
use ILIAS\Plugin\PersonalDataExport\Setup\Database\UpdateSteps;
use ILIAS\Setup;
use ILIAS\Setup\Config;
use ILIAS\Setup\Metrics\Storage;
use ILIAS\Setup\Objective;
use ILIAS\Setup\Objective\NullObjective;
use ILIAS\Refinery\Transformation;

class SetupAgent implements Setup\Agent
{
    public function hasConfig(): bool
    {
        return false;
    }

    public function getArrayToConfigTransformation(): Transformation
    {
        throw new \Exception("Agent has no config.");
    }

    public function getInstallObjective(Config $config = null): Objective
    {
        return new Setup\ObjectiveCollection(
            "ILIAS\Plugin\OnlyOffice",
            true,
            new ilDatabaseUpdateStepsExecutedObjective(new UpdateSteps()),
            new BuildProviderMapObjective()
        );
    }

    public function getUpdateObjective(Config $config = null): Objective
    {
        return new Setup\ObjectiveCollection(
            "ILIAS\Plugin\OnlyOffice",
            true,
            new ilDatabaseUpdateStepsExecutedObjective(new UpdateSteps()),
            new BuildProviderMapObjective()
        );
    }

    public function getBuildArtifactObjective(): Objective
    {
        return new NullObjective();
    }

    public function getStatusObjective(Storage $storage): Objective
    {
        return new NullObjective();
    }

    public function getMigrations(): array
    {
        return [];
    }

    public function getNamedObjectives(?Config $config = null): array
    {
        return [];
    }
}
