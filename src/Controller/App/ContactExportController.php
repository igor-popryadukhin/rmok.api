<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\AbstractQuery;
use PhpOffice\PhpSpreadsheet\Exception;
use Src\Classes\AbstractController;
use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\DBAL\LogActionType;
use Src\DTO\ContactRepositoryFindContactsParams;
use Src\Repository\ContactRepository as ContactRepositoryAlias;
use Src\Service\ExportService;
use Src\Service\XlsxService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ContactExportController
 *
 * @package Src\Controller\App
 * @Route("/contacts/export")
 */
class ContactExportController extends AbstractController
{
    /**
     * @Route(
     *     methods={"POST"}
     * )
     * @param Request                $request
     * @param ContactRepositoryAlias $contactRepository
     * @param ExportService          $exportService
     *
     * @return BinaryFileResponse
     * @throws Exception
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function exportContacts(
        Request $request,
        ContactRepositoryAlias $contactRepository,
        ExportService $exportService
    ): BinaryFileResponse
    {
        // Если передали пустой массив
        $params = new ContactRepositoryFindContactsParams();
        $params->count_amount = false; // Говорим, что нам не нужно считать количество возвращаемых элементов.
        $params->count = 10000; // Физически не более 10 000 тыс.
        $params->hydration_mode = AbstractQuery::HYDRATE_ARRAY; // Не будем увлажнять.

        if (count((array)$request->get("target_contacts", [])) > 0) {
            $params->ids = (array)$request->get("target_contacts", []);

            $contactsToExport = new ArrayCollection($contactRepository->findContacts($params)->getQuery()->getResult());
        } else {
            if ($request->request->has("filters")) {
                $filters = $request->get("filters");

                if (isset($filters["tasks"])) {
                    $params->task = $filters["tasks"];
                }

                if (isset($filters["project_id"])) {
                    $params->project_ids[] = $filters["project_id"];
                }

                if (isset($filters["responsible_id"])) {
                    $params->users_ids[] = $filters["responsible_id"];
                }

                if (isset($filters["last_call_at"])) {
                    $params->last_call_at = $filters["last_call_at"];
                }

                if (isset($filters["call_up"])) {
                    $params->call_up = $filters["call_up"];
                }

                if (isset($filters["contact_created_at"])) {
                    $params->created_at = Helper::unixtimeToDatePeriod($filters["contact_created_at"]);
                }

                if (isset($filters["status_ids"])) {
                    $params->status_ids = Functions::explode(",", $filters["status_ids"], PHP_INT_MAX, 'trim');
                }

                if (isset($filters["tag_ids"])) {
                    $params->tag_ids = Functions::explode(",", $filters["tag_ids"], PHP_INT_MAX, 'trim');
                }
            }

            $contactsToExport = new ArrayCollection($contactRepository->findContacts($params)->getQuery()->getResult());
        }

        // Проверяем тип файла
        if ($request->request->has("format")) {
            switch ($request->get("format", "excel")) {
                case "excel":
                {
                    $filesTemp = $exportService->setData($contactsToExport)->generateXlsx();
                    $fileExt = ".xlsx";
                    break;
                }
                case "csv":
                {
                    $filesTemp = $exportService->setData($contactsToExport)->generateCsv();
                    $fileExt = ".csv";
                    break;
                }
                default:
                {
                    $filesTemp = $exportService->setData($contactsToExport)->generateXlsx();
                    $fileExt = ".xlsx";
                }
            }
        } else {
            $filesTemp = $exportService->setData($contactsToExport)->generateXlsx();
            $fileExt = ".xlsx";
        }

        $this->logInfo(LogActionType::CONTACTEXPORT_EXPORTCONTACTS);

        // Имя файла с датой
        $fileName = "Contacts_" . (new DateTime("NOW"))->format('dmY_Hi') . $fileExt;

        return $this->file($filesTemp, $fileName);
    }
}
