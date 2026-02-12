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

namespace ILIAS\Plugin\PersonalDataExport\Provider;

use ILIAS\Data\DateFormat\DateFormat;

class ProviderCollector
{
    /** @var ExportProvider[] */
    private array $providers = [];

    public function __construct()
    {
        $this->loadProviders();
    }

    private function loadProviders(): void
    {
        $plugin_path = "/Customizing/global/plugins/Services/UIComponent/UserInterfaceHook/PersonalDataExport/artifacts/";
        $file_name = "pdat_exp_providers.php";

        $artifact_path = ILIAS_ABSOLUTE_PATH . $plugin_path . $file_name;
        if (!file_exists($artifact_path)) {
            return;
        }

        $class_names = include $artifact_path;
        if (!is_array($class_names)) {
            return;
        }

        foreach ($class_names as $class_name) {
            try {
                if (!class_exists($class_name)) {
                    // error logging
                    continue;
                }

                $provider_id = $class_name::getProviderId();
                if (!$provider_id) {
                    // error logging
                    continue;
                }

                $this->addProvider($provider_id, $class_name);

            } catch (\Throwable $e) {
                // error logging
                dd($e);
            }
        }
    }

    public function addProvider(string $provider_id, string $provider_class): void
    {
        $this->providers[$provider_id] = $provider_class;
    }

    /**
     * @return ExportProvider[]
     */
    public function getProviders(): array
    {
        return $this->providers;
    }

    public function getProvider(
        string $id,
        \ilDBInterface $db,
        \ilLanguage $lng,
        DateFormat $date_format,
        string $timezone,
        string $date_representation
    ): ?PreparedExportProvider
    {
        $provider_class = $this->providers[$id];

        return new $provider_class(
            $db,
            $lng,
            $date_format,
            $timezone,
            $date_representation
        );
    }
}
