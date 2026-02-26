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

namespace ILIAS\Certificate\Export;

use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportDateTime;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ImageAttachment;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\PdfAttachment;
use ILIAS\Plugin\PersonalDataExport\Provider\PreparedExportProvider;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroup;
use ILIAS\Plugin\PersonalDataExport\DataTransferObject\ExportGroupStringAttribute;

class CertificateExportProvider extends PreparedExportProvider
{
    public static function getProviderId(): string
    {
        return 'certificate';
    }

    public static function getProviderName(\ilLanguage $lng): string
    {
        return $lng->txt('certificates');
    }

    public function export(): ExportGroup
    {
        $this->logger->info("Starting certificate export for user " . $this->export_request->getTargetUserId());
        $group = $this->createGroup(self::getProviderName($this->lng));

        $pdat_exp_plugin = \ilPersonalDataExportPlugin::getInstance();
        $pdat_exp_plugin->loadLngModule($this->lng);

        $repository = new \ilUserCertificateRepository();
        $certificates = $repository->fetchActiveCertificates($this->export_request->getTargetUserId());
        $this->logger->info(sprintf("Found %d active certificates", count($certificates)));
        $generator = (new \ilPdfGenerator($repository)); // ->withLogger($this->logger), Ab ILIAS 10
        foreach ($certificates as $certificate) {
            $this->logger->info(sprintf("Checking certificate %d (%s)", $certificate->getUserCertificate()->getId(), $certificate->getObjectTitle()));
            $issued_on = $certificate->getUserCertificate()->getAcquiredTimestamp();
            if (
                $issued_on < $this->export_request->getDateStart()->getTimestamp()
                || $issued_on > $this->export_request->getDateEnd()->getTimestamp()
            ) {
                $this->logger->info(sprintf("Certificate %d is outside date range, skipping", $certificate->getUserCertificate()->getId()));
                continue;
            }

            $file_name = $generator->generateFileName($this->export_request->getTargetUserId(), $certificate->getObjId());
            $action = (new \ilCertificatePdfAction(
                $generator,
                new \ilCertificateUtilHelper(),
                $this->lng->txt('error_creating_certificate_pdf')
            )); // ->withLogger($this->logger); ab ILIAS 10

            $cert_group = $this->createGroup($certificate->getObjectTitle());

//            $source_path = CLIENT_WEB_DIR . $certificate->getUserCertificate()->getBackgroundImagePath();
//            $cert_group->addImageAttachment(ImageAttachment::fromFilePath($source_path, $this->lng->txt('certificate')));

            $cert_group->addAttribute(new ExportGroupStringAttribute(
                $this->lng->txt('title'),
                $certificate->getObjectTitle()
            ));

            $cert_group->addStringAttribute(
                $pdat_exp_plugin->translate('pdat_exp_certificate_id', $this->lng),
                (string) $certificate->getUserCertificate()->getId()
            );
            $cert_group->addDateAttribute(
                $this->lng->txt('issued_on'),
                ExportDateTime::fromUnixTimestamp($certificate->getUserCertificate()->getAcquiredTimestamp()),
            );

            try {
                $this->logger->info(sprintf("Generating PDF for certificate %d", $certificate->getUserCertificate()->getId()));
                $pdf_content = $action->createPdf($this->export_request->getTargetUserId(), $certificate->getObjId());

                $this->logger->info(sprintf("Adding PDF attachment for certificate %d: %s", $certificate->getUserCertificate()->getId(), $file_name));
                $cert_group->addPdfAttachment(PdfAttachment::fromBase64String($pdf_content, $file_name));
//                $cert_group->addStringAttribute($this->lng->txt('certificate'), $file_name);
            } catch (\Exception $e) {
                $this->logger->error(sprintf(
                    "Error creating certificate PDF for user %d and object %d: %s",
                    $this->export_request->getTargetUserId(),
                    $certificate->getObjId(),
                    $e->getMessage()
                ));
            }

            $group->addSubGroup($cert_group);
        }

        $this->logger->info("Finished certificate export");

        return $group;
    }
}
