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
use ILIAS\Plugin\PersonalDataExport\Provider\ProviderCollector;

final class ilPersonalDataExportPlugin extends ilUserInterfaceHookPlugin implements ilCronJobProvider
{
    public const ID = 'personal_data_export';
    private static ?self $instance = null;
    private static bool $initialized = false;
    private Container $dic;
    private readonly ilSetting $settings;
    private ?ProviderCollector $provider_collector = null;


    public function __construct(ilDBInterface $db, ilComponentRepositoryWrite $component_repository, string $id)
    {
        global $DIC;
        $this->dic = $DIC;

        parent::__construct($db, $component_repository, $id);

        $this->init();

        $this->settings = new ilSetting(self::ID);
    }

    protected function init(): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;
    }

    public static function getInstance(): self
    {
        if (self::$instance) {
            return self::$instance;
        }

        global $DIC;

        /** @var ilComponentFactory $component_factory */
        $component_factory = $DIC['component.factory'];
        self::$instance = $component_factory->getPlugin(self::ID);
        self::$instance->init();

        return self::$instance;
    }

    /**
     * @return list<ilCronJob>
     */
    public function getCronJobInstances(): array
    {
        return [];
    }

    public function getCronJobInstance(string $jobId): ilCronJob
    {
        foreach ($this->getCronJobInstances() as $cronjob_instance) {
            if ($cronjob_instance->getId() === $jobId) {
                return $cronjob_instance;
            }
        }
        throw new Exception("No cron job found with the id '$jobId'.");
    }

    public function settings(): ilSetting
    {
        return $this->settings;
    }

    public function getProviderCollector(): ProviderCollector
    {
        if (!$this->provider_collector) {
            $this->provider_collector = new ProviderCollector();
        }

        return $this->provider_collector;
    }
}
