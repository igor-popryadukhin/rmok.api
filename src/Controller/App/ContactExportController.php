<?php

namespace Src\Controller\App;

use DateInterval;
use DatePeriod;
use DateTime;
use LogicException;
use PhpOffice\PhpSpreadsheet\Exception;
use Src\Classes\AbstractController;
use Src\DBAL\RoleUseType;
use Src\Repository\ContactRepository as ContactRepositoryAlias;
use Src\Service\ExportService;
use Src\Service\XlsxService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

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
		 * @param NormalizerInterface    $normalizer
		 * @param ExportService          $exportService
		 *
		 * @return BinaryFileResponse
		 * @throws ExceptionInterface
		 * @throws Exception
		 */
		public function exportContacts(
			Request $request,
			ContactRepositoryAlias $contactRepository,
			NormalizerInterface $normalizer,
			ExportService $exportService
		): BinaryFileResponse
		{
				$currentUser = $this->getUser();

				// Фильтрация выборки
				$filterOptions = [];
				$responsible_id = 0;
				$project_id = 0;
				if ($request->request->has("filters")) {
						if (is_array($reqData = $request->get("filters"))) {
								foreach ($reqData as $options) {
										["name" => $name, "value" => $value] = $options;
										if ($name === "tasks") {
												$filterOptions["task"] = $value;
										}

										if ($name === "project_id") {
												// Влияем на responsible_id и project_id
												if ($currentUser->getRole()->getUse() === RoleUseType::FOR_ADMINISTRATION) {
														$project_id = $value;
												} else if ($currentUser->getRole()->getUse() === RoleUseType::FOR_CALLS) {
														$project_id = 0;
												} else {
														throw new LogicException(sprintf("Не удаётся обработать тип роли, доступные варианты [%s]", join(", ", RoleUseType::toArray())));
												}
										}

										if ($name === "responsible_id") {
												if ($currentUser->getRole()->getUse() === RoleUseType::FOR_ADMINISTRATION) {
														$responsible_id = $value;
												} else if ($currentUser->getRole()->getUse() === RoleUseType::FOR_CALLS) {
														$responsible_id = $currentUser->getId(); // Только мои контакты
												} else {
														throw new LogicException(sprintf("Не удаётся обработать тип роли, доступные варианты [%s]", join(", ", RoleUseType::toArray())));
												}
										}

										if ($name === "last_call_at") {
												$filterOptions["last_call_at"] = $value === "yes";
										}

										if ($name === "contact_create_date") {
												// Дата начала
												$start = (new DateTime())->setTimestamp($value);

												// Дата конца
												$end = clone $start; // Клонирую, что бы не тратить пар на установку нового значения.
												$end = $end->modify('+23 hour +59 min +59 sec');

												/*
													 Диапазон условно с 2021-03-15 00:00:00.000000 по 2021-03-15 23:59:59.000000
													 Это нужно для того, что бы из базы можно было выбрать за весь день.
													 Но ты правильно понимаешь, да мы сожем выбирать диапазон дат.
												 */

												$filterOptions["date_created_period"] = new DatePeriod($start, new DateInterval('P1D'), $end);
										}
								}
						}
				}

				$targetContacts = [];
				if ($request->request->has("target_contacts")) {
						$targetContacts = $request->get("target_contacts");
				}

				$contactsToExport = $contactRepository->getContactsToExport(
					$responsible_id,
					$project_id,
					$targetContacts,
					$filterOptions,
				);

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

				// Имя файла с датой
				$fileName = "Contacts_" . (new DateTime("NOW"))->format('dmY_Hi') . $fileExt;

				return $this->file($filesTemp, $fileName);
		}
}
