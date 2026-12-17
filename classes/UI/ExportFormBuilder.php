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

use ILIAS\Plugin\PersonalDataExport\Enum\ExportDateRepresentation;
use ILIAS\Plugin\PersonalDataExport\Enum\ExportFormat;
use ILIAS\Plugin\PersonalDataExport\Enum\ExportLanguage;
use ILIAS\Plugin\PersonalDataExport\Enum\Timespan;
use ILIAS\UI\Component\Input\Field\Radio;
use ILIAS\UI\Factory;
use ILIAS\Plugin\PersonalDataExport\Provider\ProviderCollector;
use ILIAS\UI\Component\Input\Container\Form\Standard;
use ilLanguage;
use ilPersonalDataExportPlugin;

class ExportFormBuilder
{
    public function __construct(
        private readonly ilLanguage $lng,
        private readonly Factory $uf,
        private readonly ilPersonalDataExportPlugin $plugin,
        public readonly ProviderCollector $collector
    ) {
    }

    public function buildForm(string $form_action): Standard
    {
        $field_factory = $this->uf->input()->field();

        $providers = $this->collector->getProviders();
        $provider_options = array_map(function ($class) {
            return $class::getProviderName($this->lng);
        }, $providers);

        asort($provider_options);

        $provider_checkboxes = [];
        foreach ($provider_options as $class => $name) {
            $provider_checkboxes[$class] = $field_factory->checkbox($name);
        }

        $providers_switchable_group = $field_factory->switchableGroup(
            [
                "all" => $field_factory->group([], $this->plugin->txt("pdat_exp_all_providers")),
                "manual" => $field_factory->group($provider_checkboxes, $this->plugin->txt("pdat_exp_manual_selection"))
            ],
            $this->plugin->txt("pdat_exp_components")
        )->withValue("all")
            ->withRequired(true)
            ->withByline($this->plugin->txt("pdat_exp_components_byline"));

        $user_input = $field_factory->text(
            $this->plugin->txt("pdat_exp_user_search"),
            $this->plugin->txt("pdat_exp_user_search_info")
        )->withRequired(true);

        $groups = [];
        foreach (Timespan::cases() as $ts) {
            if ($ts === Timespan::CUSTOM) {
                $groups[$ts->value] = $field_factory->group([
                    "start" => $field_factory->dateTime($this->plugin->txt("pdat_exp_date_start")),
                    "end" => $field_factory->dateTime($this->plugin->txt("pdat_exp_date_end")),
                ], $this->plugin->txt($ts->getLabelKey()));
                continue;
            }
            $groups[$ts->value] = $field_factory->group([], $this->plugin->txt($ts->getLabelKey()));
        }

        $timespan_input = $field_factory->switchableGroup(
            $groups,
            $this->plugin->txt("pdat_exp_timespan")
        )->withValue(Timespan::COMPLETE->value)
            ->withRequired(true)
            ->withByline($this->plugin->txt("pdat_exp_timespan_byline"));

        /** @var Radio $format_input */
        $format_input = $field_factory->radio($this->plugin->txt("pdat_exp_format"))
            ->withRequired(true);

        foreach (ExportFormat::cases() as $case) {
            $format_input = $format_input->withOption($case->value, $case->name, $this->plugin->txt("pdat_exp_{$case->value}_byline"));
        }

        $format_input = $format_input->withValue(ExportFormat::HTML->value);


        $installed_languages = $this->lng->getInstalledLanguages();

        $language_options = [];
        foreach ($installed_languages as $lang_key) {
            $language_options[$lang_key] = ilLanguage::_lookupEntry($lang_key, "meta", "meta_l_$lang_key");
        }

        $subject_lang_group = $field_factory->group([], $this->plugin->txt("pdat_exp_lang_subject"));
        $initiator_lang_group = $field_factory->group([], sprintf(
            "%s (%s)",
            $this->plugin->txt("pdat_exp_lang_initiator"),
            $this->plugin->txt("pdat_exp_your_lang")
        ));
        $custom_lang_group = $field_factory->group(
            [
                "language" => $field_factory->select($this->plugin->txt("pdat_exp_choose_lang"), $language_options)
            ],
            $this->plugin->txt("pdat_exp_lang_custom")
        )->withRequired(true);

        $language_input = $field_factory->switchableGroup(
            [
                ExportLanguage::SUBJECT->value => $subject_lang_group,
                ExportLanguage::INITIATOR->value => $initiator_lang_group,
                ExportLanguage::CUSTOM->value => $custom_lang_group
            ],
            $this->plugin->txt("pdat_exp_lang"),
        )->withValue(ExportLanguage::SUBJECT->value)
            ->withRequired(true)
            ->withByline($this->plugin->txt("pdat_exp_lang_byline"));

        $date_representation_input = $field_factory->radio($this->plugin->txt("pdat_exp_date_rep"))
            ->withOption(ExportDateRepresentation::SUBJECT->value, $this->plugin->txt("pdat_exp_date_rep_subject"))
            ->withOption(
                ExportDateRepresentation::INITIATOR->value,
                sprintf(
                    "%s (%s)",
                    $this->plugin->txt("pdat_exp_date_rep_initiator"),
                    $this->plugin->txt("pdat_exp_your_date_rep")
                )
            )
            ->withOption(ExportDateRepresentation::UTC->value, $this->plugin->txt("pdat_exp_date_rep_utc"))
            ->withValue(ExportDateRepresentation::SUBJECT->value)
            ->withRequired(true)
            ->withByline($this->plugin->txt("pdat_exp_date_rep_byline"));

        $fields = [
            "user" => $user_input,
            "timespan" => $timespan_input,
            "format" => $format_input,
            "language" => $language_input,
            "date_representation" => $date_representation_input,
            "providers" => $providers_switchable_group,
        ];

        return $this->uf->input()->container()->form()->standard($form_action, $fields);
    }
}
