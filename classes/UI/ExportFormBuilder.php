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

namespace ILIAS\Plugin\PersonalDataExport\UI;

use ILIAS\DI\Container;
use ILIAS\UI\Component\Input\Container\Form\Standard;
use ILIAS\Plugin\PersonalDataExport\Model\ExportFormat;
use ILIAS\Plugin\PersonalDataExport\Model\Timespan;
use ilPersonalDataExportPlugin;

class ExportFormBuilder
{
    private Container $dic;
    private ilPersonalDataExportPlugin $plugin;

    public function __construct(Container $dic, ilPersonalDataExportPlugin $plugin)
    {
        $this->dic = $dic;
        $this->plugin = $plugin;
    }

    public function buildForm(string $form_action): Standard
    {
        $ui_factory = $this->dic->ui()->factory();
        $field_factory = $ui_factory->input()->field();

        $providers = $this->plugin->getProviderCollector()->getProviders();
        $provider_options = [];
        foreach ($providers as $provider) {
            $provider_options[$provider->getProviderId()] = $provider->getProviderName($this->dic->language());
        }
        asort($provider_options);

        $user_input = $field_factory->text(
            $this->plugin->txt('personal_data_export_user_search'),
            $this->plugin->txt('personal_data_export_user_search_info')
        )->withRequired(true);

        $groups = [];
        foreach (Timespan::cases() as $ts) {
            if ($ts === Timespan::CUSTOM) {
                $groups[$ts->value] = $field_factory->group([
                    'start' => $field_factory->dateTime($this->plugin->txt('personal_data_export_date_start')),
                    'end' => $field_factory->dateTime($this->plugin->txt('personal_data_export_date_end')),
                ], $this->plugin->txt($ts->getLabelKey()));
                continue;
            }
            $groups[$ts->value] = $field_factory->group([], $this->plugin->txt($ts->getLabelKey()));
        }

        $timespan_input = $field_factory->switchableGroup(
            $groups,
            $this->plugin->txt('personal_data_export_timespan')
        )->withValue(Timespan::COMPLETE->value);

        $format_input = $field_factory->radio($this->plugin->txt('personal_data_export_format'))
            ->withOption(ExportFormat::HTML->value, 'HTML', $this->plugin->txt('personal_data_export_html_byline'))
            ->withOption(ExportFormat::JSON->value, 'JSON', $this->plugin->txt('personal_data_export_json_byline'))
            ->withValue(ExportFormat::HTML->value)
            ->withRequired(true);

        $provider_input = $field_factory->section(
            array_map(static fn($name) => $field_factory->checkbox($name), $provider_options),
            $this->plugin->txt('personal_data_export_components')
        );

        $fields = [
            'user' => $user_input,
            'timespan' => $timespan_input,
            'format' => $format_input,
            'providers' => $provider_input
        ];

        return $ui_factory->input()->container()->form()->standard($form_action, $fields);
    }
}
