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
        $file_name = "personal_data_export_providers.php";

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

                $provider = new $class_name();
                if (!$provider instanceof ExportProvider) {
                    // error logging
                    continue;
                }

                $this->addProvider($provider);

            } catch (\Throwable $e) {
                // error logging
                dd($e);
            }
        }
    }

    public function addProvider(ExportProvider $provider): void
    {
        $this->providers[$provider->getProviderId()] = $provider;
    }

    /**
     * @return ExportProvider[]
     */
    public function getProviders(): array
    {
        return $this->providers;
    }

    public function getProvider(string $id): ?ExportProvider
    {
        return $this->providers[$id] ?? null;
    }
}
