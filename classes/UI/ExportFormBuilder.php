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
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportDateRepresentation;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportLanguage;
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
        $provider_options = array_map(function ($class) {
            return $class::getProviderName($this->dic->language());
        }, $providers);

        asort($provider_options);

        $user_input = $field_factory->text(
            $this->plugin->txt('pdat_exp_user_search'),
            $this->plugin->txt('pdat_exp_user_search_info')
        )->withRequired(true);

        $groups = [];
        foreach (Timespan::cases() as $ts) {
            if ($ts === Timespan::CUSTOM) {
                $groups[$ts->value] = $field_factory->group([
                    'start' => $field_factory->dateTime($this->plugin->txt('pdat_exp_date_start')),
                    'end' => $field_factory->dateTime($this->plugin->txt('pdat_exp_date_end')),
                ], $this->plugin->txt($ts->getLabelKey()));
                continue;
            }
            $groups[$ts->value] = $field_factory->group([], $this->plugin->txt($ts->getLabelKey()));
        }

        $timespan_input = $field_factory->switchableGroup(
            $groups,
            $this->plugin->txt('pdat_exp_timespan')
        )->withValue(Timespan::COMPLETE->value);

        $format_input = $field_factory->radio($this->plugin->txt('pdat_exp_format'))
            ->withOption(ExportFormat::HTML->value, 'HTML', $this->plugin->txt('pdat_exp_html_byline'))
            ->withOption(ExportFormat::JSON->value, 'JSON', $this->plugin->txt('pdat_exp_json_byline'))
            ->withValue(ExportFormat::HTML->value)
            ->withRequired(true);

        $provider_input = $field_factory->section(
            array_map(static fn($name) => $field_factory->checkbox($name), $provider_options),
            $this->plugin->txt('pdat_exp_components')
        );

        $installed_languages = $this->dic->language()->getInstalledLanguages();

        $language_options = [];
        foreach ($installed_languages as $lang_key) {
            $language_options[$lang_key] = \ilLanguage::_lookupEntry($lang_key, 'meta', 'meta_l_' . $lang_key);
        }

        $subject_lang_group = $field_factory->group([], $this->plugin->txt('pdat_exp_lang_subject'));
        $initiator_lang_group = $field_factory->group([], $this->plugin->txt('pdat_exp_lang_initiator'). ' (' . $this->plugin->txt('pdat_exp_your_lang') . ')');
        $custom_lang_group = $field_factory->group(
            [
                'language' => $field_factory->select($this->plugin->txt('pdat_exp_choose_lang'), $language_options)
            ],
            $this->plugin->txt('pdat_exp_lang_custom')
        )->withRequired(true);

        $language_input = $field_factory->switchableGroup(
            [
                ExportLanguage::SUBJECT->value => $subject_lang_group,
                ExportLanguage::INITIATOR->value => $initiator_lang_group,
                ExportLanguage::CUSTOM->value => $custom_lang_group
            ],
            $this->plugin->txt('pdat_exp_lang'),
        )->withValue(ExportLanguage::SUBJECT->value)->withRequired(true);

        $date_representation_input = $field_factory->radio($this->plugin->txt('pdat_exp_date_rep'))
            ->withOption(ExportDateRepresentation::SUBJECT->value, $this->plugin->txt('pdat_exp_date_rep_subject'))
            ->withOption(
                ExportDateRepresentation::INITIATOR->value,
                $this->plugin->txt('pdat_exp_date_rep_initiator') . ' (' . $this->plugin->txt('pdat_exp_your_date_rep') . ')'
            )
            ->withOption(ExportDateRepresentation::UTC->value, $this->plugin->txt('pdat_exp_date_rep_utc'))
            ->withValue(ExportDateRepresentation::SUBJECT->value)
            ->withRequired(true);

        $fields = [
            'user' => $user_input,
            'timespan' => $timespan_input,
            'format' => $format_input,
            'language' => $language_input,
            'date_representation' => $date_representation_input,
            'providers' => $provider_input,
        ];

        return $ui_factory->input()->container()->form()->standard($form_action, $fields);
    }
}
