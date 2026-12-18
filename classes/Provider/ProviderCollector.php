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

use ilDBInterface;
use ILIAS\Plugin\PersonalDataExport\Element\ExportRequest;
use ilLogger;
use ilPersonalDataExportPlugin;
use Throwable;

class ProviderCollector
{
    /** @var ExportProvider[] */
    private array $providers = [];

    public const PROVIDER_ARTIFACT_FILE = "pdat_exp_providers.php";

    public function __construct(
        private readonly ilLogger $logger,
        private readonly ilPersonalDataExportPlugin $plugin
    ) {
        $this->loadProviders();
    }

    private function loadProviders(): void
    {
        $artifact_path = "{$this->plugin->getDirectory()}/artifacts/" . self::PROVIDER_ARTIFACT_FILE;
        if (!file_exists($artifact_path)) {
            $this->logger->error("Provider artifact file not found: $artifact_path");
            return;
        }

        $class_names = include $artifact_path;
        if (!is_array($class_names)) {
            $this->logger->error("Provider artifact file does not contain an array of class names");
            return;
        }

        foreach ($class_names as $class_name) {
            try {
                if (!class_exists($class_name)) {
                    $this->logger->error("Provider class $class_name does not exist");
                    continue;
                }

                $provider_id = $class_name::getProviderId();
                if (!$provider_id) {
                    $this->logger->error("Provider class $class_name does not provide a provider id");
                    continue;
                }

                $this->addProvider($provider_id, $class_name);

            } catch (Throwable $e) {
                $this->logger->error(sprintf("Error loading provider '%s'. Ex.: %s", $class_name, $e->getMessage()));
                continue;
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
        ilDBInterface $db,
        ilLogger $logger,
        ExportRequest $request
    ): ?PreparedExportProvider {
        $provider_class = $this->providers[$id];

        return new $provider_class($db, $logger, $request);
    }
}
