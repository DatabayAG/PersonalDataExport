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

namespace ILIAS\User\Export;

use ILIAS\Plugin\PersonalDataExport\Element\ExportDateTime;
use ILIAS\Plugin\PersonalDataExport\Element\ImageAttachment;
use ILIAS\Plugin\PersonalDataExport\Provider\PreparedExportProvider;
use ILIAS\Plugin\PersonalDataExport\Element\ExportGroup;
use ILIAS\User\Profile\ilUserProfileDefaultFields;
use ilLanguage;
use ilLanguageFactory;
use ilObjUser;
use ilUserDefinedFields;

class UserProfileExportProvider extends PreparedExportProvider
{
    public static function getProviderId(): string
    {
        return "user_profile";
    }

    public static function getProviderName(ilLanguage $lng): string
    {
        return $lng->txt("userdata");
    }

    public function export(): ExportGroup
    {
        $this->logger->info(sprintf("Starting user profile export for user '%s'", $this->export_request->getTargetUserId()));
        $this->lng->loadLanguageModule("buddysystem");
        $this->lng->loadLanguageModule("chatroom");
        $this->lng->loadLanguageModule("awrn");
        $this->lng->loadLanguageModule("style");

        $user = new ilObjUser($this->export_request->getTargetUserId());

        $this->logger->info(sprintf("Loaded user %s (%d)", $user->getLogin(), $user->getId()));

        $group = $this->createGroup(self::getProviderName($this->lng));
        $group->addSubGroup($this->createSystemGroup($user));
        $group->addSubGroup($this->createPersonalDataGroup($user));
        $group->addSubGroup($this->createContactGroup($user));
        $group->addSubGroup($this->createUserPrefsGroup($user));
        $group->addSubGroup($this->createAddInfoGroup($user));

        $this->logger->info("Finished user profile export");

        return $group;
    }

    private function createSystemGroup(ilObjUser $user): ExportGroup
    {
        $system_group = $this->createGroup($this->lng->txt("system_information"));
        $system_group->addStringAttribute(
            $this->lng->txt("login"),
            $user->getLogin()
        );
        $system_group->addLanguageAttribute(
            $this->lng->txt("language"),
            ilLanguageFactory::_getLanguage($user->getLanguage())
        );
        $system_group->addDateAttribute(
            $this->lng->txt("create_date"),
            ExportDateTime::fromSystemTimezone($user->getCreateDate()),
        );
        $system_group->addDateAttribute(
            $this->lng->txt("last_login"),
            ExportDateTime::fromSystemTimezone($user->getLastLogin()),
        );
        $system_group->addStringAttribute(
            $this->lng->txt("active"),
            $user->getActive() ? $this->lng->txt("active") : $this->lng->txt("inactive")
        );

        return $system_group;
    }

    private function createPersonalDataGroup(ilObjUser $user): ExportGroup
    {
        $personal_data = $this->createGroup($this->lng->txt("personal_data"));
        $img_path = ilObjUser::_getPersonalPicturePath(
            $user->getId(),
            "small",
            true,
            true
        );

        $this->logger->info(sprintf("Processing personal picture from path %s", $img_path));

        if (str_starts_with($img_path, "data:image")) {
            $attachment = ImageAttachment::fromBase64String(
                explode(",", $img_path, 2)[1],
                $this->lng->txt("personal_picture")
            );
        } else {
            $attachment = ImageAttachment::fromFilePath(
                $img_path,
                $this->lng->txt("personal_picture")
            );
        }

        $personal_data->addImageAttachment($attachment);
        $personal_data->addStringAttribute(
            $this->lng->txt("firstname"),
            $user->getFirstname()
        );
        $personal_data->addStringAttribute(
            $this->lng->txt("lastname"),
            $user->getLastname()
        );
        $personal_data->addStringAttribute(
            $this->lng->txt("gender"),
            $user->getGender()
        );
        $personal_data->addStringAttribute(
            $this->lng->txt("birthday"),
            (string) $user->getBirthday()
        );

        return $personal_data;
    }

    private function createContactGroup(ilObjUser $user): ExportGroup
    {
        $contact_group = $this->createGroup($this->lng->txt("contact_data"));
        $contact_group->addStringAttribute(
            $this->lng->txt("email"),
            $user->getEmail()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("institution"),
            $user->getInstitution()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("department"),
            $user->getDepartment()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("street"),
            $user->getStreet()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("city"),
            $user->getCity()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("zipcode"),
            $user->getZipCode()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("country"),
            $user->getCountry()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("phone_home"),
            $user->getPhoneHome()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("phone_mobile"),
            $user->getPhoneMobile()
        );
        $contact_group->addStringAttribute(
            $this->lng->txt("phone_office"),
            $user->getPhoneOffice()
        );

        return $contact_group;
    }

    private function createUserPrefsGroup(ilObjUser $user): ExportGroup
    {
        $user_preferences = ilObjUser::_getPreferences($user->getId());

        $this->logger->info(sprintf("Processing %d user preferences", count($user_preferences)));

        $user_fields = (new ilUserProfileDefaultFields())->getDefaultProfileFields();
        $preferences_group = $this->createGroup($this->lng->txt("preferences"));
        foreach ($user_preferences as $key => $value) {
            if (!isset($user_fields[$key])) {
                continue;
            }
            $info = $user_fields[$key];
            $lang_var = $info["lang_var"] ?? $key;
            $preferences_group->addStringAttribute(
                $this->lng->txt($lang_var),
                $value
            );
            unset($user_preferences[$key]);
        }

        if (isset($user_preferences["skin"])) {
            $preferences_group->addStringAttribute(
                $this->lng->txt("skin"),
                $user_preferences["skin"]
            );
        }

        if (isset($user_preferences["style"])) {
            $preferences_group->addStringAttribute(
                $this->lng->txt("style"),
                $user_preferences["style"]
            );
        }

        return $preferences_group;
    }

    private function createAddInfoGroup(ilObjUser $user): ExportGroup
    {
        $additional_info_group = $this->createGroup($this->lng->txt("further_informations"));
        $udf_data = $user->getUserDefinedData();

        $this->logger->info(sprintf("Processing %d user defined fields", count($udf_data)));

        foreach ($udf_data as $key => $value) {
            $field_id = (int) str_replace("f_", "", $key);
            $field = ilUserDefinedFields::_getInstance()->getDefinition($field_id);
            $additional_info_group->addStringAttribute(
                $field["field_name"],
                $value
            );
        }

        return $additional_info_group;
    }
}
