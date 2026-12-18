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

use ILIAS\Data\DateFormat\Factory;
use ILIAS\Data\DateFormat\FormatBuilder;
use ILIAS\Data\Factory as DataFactory;
use ILIAS\DI\Container;
use ILIAS\Plugin\PersonalDataExport\Cron\ExportJobCleanupCron;
use ILIAS\Plugin\PersonalDataExport\Cron\ExportJobRunnerCron;
use ILIAS\Plugin\PersonalDataExport\Enum\PluginAsset;
use ILIAS\Plugin\PersonalDataExport\Provider\ProviderCollector;
use ILIAS\Plugin\PersonalDataExport\Repository\ExportJobRepository;
use ILIAS\Plugin\PersonalDataExport\Service\ExportJobService;
use ILIAS\Plugin\PersonalDataExport\Setup\Database\UpdateSteps;

final class ilPersonalDataExportPlugin extends ilUserInterfaceHookPlugin implements ilCronJobProvider
{
    public const ID = "personal_data_export";

    private static ?self $instance = null;
    private static bool $initialized = false;
    private Container $dic;
    private readonly ilSetting $settings;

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

        $this->dic["plugin.pdat_exp.logger"] = static fn (Container $c) => $c->logger()->otpl();
        $this->dic["plugin.pdat_exp.provider_collector"] = static fn (Container $c) => new ProviderCollector(
            $c["plugin.pdat_exp.logger"],
            self::getInstance()
        );
        $this->dic["plugin.pdat_exp.service"] = static fn (Container $c) => new ExportJobService(
            $c->ctrl(),
            $c->http()->wrapper(),
            $c->refinery(),
            $c->database(),
            $c->language(),
            $c->filesystem()->storage(),
            $c["plugin.pdat_exp.logger"],
            new DataFactory(),
            new Factory(new FormatBuilder()),
            self::getInstance(),
            $c["plugin.pdat_exp.provider_collector"],
            new ExportJobRepository($c->database())
        );
    }

    public static function getInstance(): self
    {
        if (self::$instance) {
            return self::$instance;
        }

        global $DIC;

        /** @var ilComponentFactory $component_factory */
        $component_factory = $DIC["component.factory"];
        self::$instance = $component_factory->getPlugin(self::ID);
        self::$instance->init();

        return self::$instance;
    }

    /**
     * @return list<ilCronJob>
     */
    public function getCronJobInstances(): array
    {
        return [
            new ExportJobRunnerCron($this->dic),
            new ExportJobCleanupCron($this->dic)
        ];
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

    public function getPrefix(): string
    {
        return "ui_uihk_{$this->getId()}";
    }

    public function loadLngModule(ilLanguage $lng): void
    {
        $lng->loadLanguageModule($this->getPrefix());
    }

    public function translate(string $key, ilLanguage $lng): string
    {
        return $lng->txt("{$this->getPrefix()}_$key");
    }

    public function install(): void
    {
        (new UpdateSteps())->install($this->db);
        parent::install();
    }

    public function update(): bool
    {
        //UpdateSteps should be executed before the parent update so potential exceptions result in no il_plugin db changes
        (new UpdateSteps())->install($this->db);

        return parent::update();
    }

    protected function beforeUninstall(): bool
    {
        $this->settings->deleteAll();
        (new UpdateSteps())->uninstall($this->db);

        return true;
    }

    public function redirectToHome(): never
    {
        $this->dic->ctrl()->redirectByClass("ilDashboardGUI", "show");
        exit;
    }

    public function assetsFile(PluginAsset $asset_type, string $file): string
    {
        return $this->getDirectory() . "/assets/" . $asset_type->value . "/" . $file;
    }
}
