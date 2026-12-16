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

namespace ILIAS\Plugin\PersonalDataExport\Element;

use ILIAS\Plugin\PersonalDataExport\Element\Visitor\ExportVisitor;
use ILIAS\Plugin\PersonalDataExport\Factory\ExportDateAttributeFactory;
use ILIAS\Plugin\PersonalDataExport\Factory\ExportLanguageAttributeFactory;
use ilLanguage;

class ExportGroup implements ExportElement
{
    /** @var ExportAttribute[]|ExportDivider[] */
    private array $attributes = [];

    /** @var self[] */
    private array $sub_groups = [];

    /** @var Attachment[] */
    private array $attachments = [];

    public function __construct(
        private readonly string $title,
        private readonly ExportDateAttributeFactory $date_attribute_factory,
        private readonly ExportLanguageAttributeFactory $language_attribute_factory,
    ) {
    }

    public function addAttribute(ExportAttribute|ExportDivider $attribute): self
    {
        $this->attributes[] = $attribute;
        return $this;
    }

    public function addHeading(?string $title = ''): self
    {
        $this->attributes[] = new ExportDivider($title);
        return $this;
    }

    public function addSubGroup(self $group): self
    {
        $this->sub_groups[] = $group;
        return $this;
    }

    public function addAttachment(Attachment $attachment): self
    {
        $this->attachments[] = $attachment;
        return $this;
    }

    public function addStringAttribute(string $key, string $value): self
    {
        if ($value !== '') {
            $this->attributes[] = new ExportStringAttribute($key, $value);
        }
        return $this;
    }

    public function addDateAttribute(string $key, ExportDateTime $value): self
    {
        $this->attributes[] = $this->date_attribute_factory->create($key, $value);
        return $this;
    }

    public function addLanguageAttribute(string $key, ilLanguage $value): self
    {
        $this->attributes[] = $this->language_attribute_factory->create($key, $value);
        return $this;
    }

    public function addImageAttachment(ImageAttachment $attachment): self
    {
        $this->attachments[] = $attachment;
        return $this;
    }

    public function addPdfAttachment(PdfAttachment $attachment): self
    {
        $this->attachments[] = $attachment;
        return $this;
    }

    public function addFileAttachment(FileAttachment $attachment): self
    {
        $this->attachments[] = $attachment;
        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /** @return ExportAttribute[]|ExportDivider[] */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /** @return self[] */
    public function getSubGroups(): array
    {
        return $this->sub_groups;
    }

    /** @return Attachment[] */
    public function getAttachments(): array
    {
        return $this->attachments;
    }

    public function accept(ExportVisitor $visitor): mixed
    {
        return $visitor->visitGroup($this);
    }
}
