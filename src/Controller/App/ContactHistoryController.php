<?php

namespace Src\Controller\App;

use Aws\Exception\AwsException;
use Aws\Sdk;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use GuzzleHttp\Psr7\Stream;
use Src\Classes\AbstractController;
use Src\DBAL\ContactCallOriginatorType;
use Src\DBAL\ContactHistoryType;
use Src\DBAL\RoleUseType;
use Src\Entity\Contact;
use Src\Entity\ContactHistory;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Entity\User;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactHistoryRepository;
use Src\Repository\ContactRepository;
use Src\Repository\StatusRepository;
use Src\Service\FileCache;
use Src\Validator\PropertyValidator\Constraints\HistoryScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class ContactController
 *
 * @package Src\Controller\App
 */
class ContactHistoryController extends AbstractController
{
		/**
		 * @Route(
		 *     path="/contacts/{contact_id}/history",
		 *     requirements={"contact_id": "\d+"},
		 *     methods={"GET"}
		 * )
		 * @param int $contact_id
		 * @param Request $request
		 * @param ContactHistoryRepository $contactHistoryRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function getHistory(int $contact_id, Request $request, ContactHistoryRepository $contactHistoryRepository, NormalizerInterface $normalizer): JsonResponse
		{
				$contactHistory = $contactHistoryRepository
					->findByContactId(
						$contact_id,
						ContactHistoryType::convert($request->get("filter", "")),
						$request->get("offset", 0),
						$request->get("count", 100)
					);

				$contactHistoryNormalized = $normalizer->normalize($contactHistory->getData(), "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"callStartTime",
						"sessionStartTime",
						"sessionEndTime",
						"callEndTime",
						"direction",
						"status" => [
							"id",
							"name"
						],
						"statusResult",
						"statusColor",
						"comment",
						"originator",
						"cause",
						"audioRecordingId",
						"type",
						"target",
						"createdAt"
					],

					AbstractNormalizer::CALLBACKS => [
						"sessionStartTime" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"sessionEndTime" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"callStartTime" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"callEndTime" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},
					]
				]);

				// Transformation
				$contactHistoryNormalized = array_map(function ($inner) {

						// Call time
						$inner["call_duration"] = (int)$inner["call_end_time"] - (int)$inner["call_start_time"];
						unset($inner["call_start_time"]);
						unset($inner["call_end_time"]);

						// Session time
						$inner["session_duration"] = (int)$inner["session_end_time"] - (int)$inner["session_start_time"];
						unset($inner["session_start_time"]);
						unset($inner["session_end_time"]);

						return $inner;
				}, $contactHistoryNormalized);

				return $this->json([
					"meta" => [
						"type" => "array",
						"count" => $contactHistory->getCount()
					],
					"data" => $contactHistoryNormalized
				]);
		}


		/**
		 * @Route(
		 *     path="/contacts/history/{history_id}",
		 *     requirements={"history_id": "\d+"},
		 *     methods={"GET"}
		 * )
		 * @param int $history_id
		 * @param Request $request
		 * @param ContactHistoryRepository $contactHistoryRepository
		 * @param NormalizerInterface $normalizer
		 * @param TranslatorInterface $translator
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 * @throws NotFoundException
		 */
		public function getHistoryById(int $history_id, Request $request, ContactHistoryRepository $contactHistoryRepository, NormalizerInterface $normalizer, TranslatorInterface $translator): JsonResponse
		{
				$contactHistory = $contactHistoryRepository->find($history_id);

				if (!$contactHistory instanceof ContactHistory) {
						throw new NotFoundException($translator->trans("Contact history not found.", [], null, $request->getLocale()));
				}

				$contactHistoryNormalized = $normalizer->normalize($contactHistory, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"callStartTime",
						"sessionStartTime",
						"sessionEndTime",
						"callEndTime",
						"direction",
						"status" => [
							"id",
							"name"
						],
						"statusResult",
						"statusColor",
						"comment",
						"type",
						"target",
						"createdAt"
					],

					AbstractNormalizer::CALLBACKS => [
						"sessionStartTime" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"sessionEndTime" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"callStartTime" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"callEndTime" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},
					]
				]);

				// Transformation
				// Call time
				try {
						$start = new DateTime();
						$end = new DateTime();

						$start->setTimestamp($contactHistoryNormalized["start_time"]);
						$end->setTimestamp($contactHistoryNormalized["end_time"]);

						$contactHistoryNormalized["duration"] = $end->diff($start, true)->s;
				} catch (Exception $exception) {
						$contactHistoryNormalized["duration"] = 0;
				}

				// Session time
				try {
						$sessionStart = new DateTime();
						$sessionEnd = new DateTime();
						$sessionStart->setTimestamp($contactHistoryNormalized["session_start_time"]);
						$sessionEnd->setTimestamp($contactHistoryNormalized["session_end_time"]);
						$contactHistoryNormalized["session_duration"] = $sessionEnd->diff($sessionStart, true)->s;
				} catch (Exception $exception) {
						$contactHistoryNormalized["session_duration"] = 0;
				}


				return $this->json($contactHistoryNormalized);
		}


		/**
		 * @Route(
		 *     path="/contacts/{contact_id}/history",
		 *     requirements={"contact_id": "\d+"},
		 *     methods={"POST"}
		 * )
		 * @param int                    $contact_id
		 * @param Request                $request
		 * @param ContactRepository      $contactRepository
		 * @param EntityManagerInterface $manager
		 * @param TranslatorInterface    $translator
		 * @param PropertyValidator      $propertyValidator
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws NotFoundException
		 * @throws ForbiddenException
		 * @throws ConflictException
		 */
		public function postHistory(
			int $contact_id,
			Request $request,
			ContactRepository $contactRepository,
			EntityManagerInterface $manager,
			TranslatorInterface $translator,
			PropertyValidator $propertyValidator
		): Response
		{
				// Проверяю входящие данные
				$propertyValidator->validate($request->request->all(), HistoryScheme::class);

				$contact = $contactRepository->find($contact_id);

				if (!$contact instanceof Contact) {
						throw new NotFoundException("Contact not found");
				}

				/*
				 * Если контакт вне проекта, не разрешать выполнение запроса, конфликт интересов.
				 * Такого в принципе не произойдёт, но мало ли.
				 * Потому что, далее это проект будет записан в историю.
				 */
				if (!$contact->getProject() instanceof Project) {
						throw new ConflictException("Project unavailable", "project_unavailable");
				}

				$contact->setUsed(true); // Помечаю, факт использования
				$contact->setLastCallAt(new DateTime()); // Устанавливаю дату и время последнего звонка

				// Если оператор, проверяем, принадлежность
				if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
						if ($contact->getOwner()->getId() != $contact->getOwner()->getId()) {
								throw new ForbiddenException(
									$translator->trans("You are prohibited from performing this operation.", null, null, $request->getLocale()),
									"forbidden"
								);
						}
				}

				// Объект Date, указывающий время начала сеанса звонка.
				$callStartTime = new DateTime();
				$callStartTime->setTimestamp($request->get("start_timestamp", $callStartTime->getTimestamp()));

				// Объект Date, указывающий время окончания сеанса звонка.
				$callEndTime = new DateTime();
				$callEndTime->setTimestamp($request->get("end_timestamp", $callEndTime->getTimestamp()));

				$contactHistory = new ContactHistory();

				// Session time
				if ($request->get("type") == ContactHistoryType::CALL) {
						if (!$request->request->has("session_start_time") or !$request->request->has("session_end_time")) {
								throw new BadRequestException($translator->trans("Falsch formulierte Anfrage", [], null, $request->getLocale()));
						}
						$sessionStartTime = new DateTime();
						$sessionStartTime->setTimestamp($request->get("session_start_time"));

						$sessionEndTime = new DateTime();
						$sessionEndTime->setTimestamp($request->get("session_end_time"));

						$contactHistory->setSessionStartTime($sessionStartTime);
						$contactHistory->setSessionEndTime($sessionEndTime);
				}

				$contactHistory->setContact($contact);
				$contactHistory->setCallStartTime($callStartTime);
				$contactHistory->setCallEndTime($callEndTime);
				$contactHistory->setType($request->get("type"));
				$contactHistory->setOriginator($request->get("originator", ContactCallOriginatorType::UNDEFINED));
				$contactHistory->setCause($request->get("cause", 0));
				$contactHistory->setDirection($request->get("direction"));
				$contactHistory->setTarget($request->get("target"));
				$contactHistory->setComment($request->get("comment"));
				$contactHistory->setOwner($contact->getOwner());
				$contactHistory->setAudioRecordingId($request->get("audio_record_id"));
				$contactHistory->setOrganization($contact->getOrganization());
				$contactHistory->setProject($contact->getProject()); // Устанавливаю проект контакта

				$manager->persist($contactHistory);
				$manager->flush();

				return $this->json([
					"id" => $contactHistory->getId()
				], Response::HTTP_CREATED);
		}


		/**
		 * @Route(
		 *     path="/contacts/history/{history_id}",
		 *     requirements={"history_id": "\d+"},
		 *     methods={"PATCH"}
		 * )
		 * @param int $history_id
		 * @param Request $request
		 * @param ContactHistoryRepository $contactHistoryRepository
		 * @param StatusRepository $statusRepository
		 * @param EntityManagerInterface $manager
		 * @param TranslatorInterface $translator
		 * @param User $currentUser
		 * @param UserRole $userRole
		 *
		 * @return Response
		 * @throws ForbiddenException
		 * @throws NotFoundException
		 */
		public function patchHistory(
			int $history_id,
			Request $request,
			ContactHistoryRepository $contactHistoryRepository,
			StatusRepository $statusRepository,
			EntityManagerInterface $manager,
			TranslatorInterface $translator,
			User $currentUser,
			UserRole $userRole
		): Response
		{
				$contactHistory = $contactHistoryRepository->find($history_id);

				if (!$contactHistory instanceof ContactHistory) {
						throw new NotFoundException($translator->trans("Contact history not found.", [], null, $request->getLocale()));
				}

				// If an operator tries to update the information of another operator, throw an exception!
				if ($userRole->getUse() === RoleUseType::FOR_CALLS) {
						if ($contactHistory->getOwner()->getId() !== $currentUser->getId()) {
								throw new ForbiddenException($translator->trans("Access denied!", [], null, $request->getLocale()));
						}
				}

				if ($request->request->has("status_id")) {
						$status = $statusRepository->find($request->get("status_id", 0));
						if ($status instanceof Status) {
								$contactHistory->setStatus($status);
								$contactHistory->setStatusResult($status->getName());
								$contactHistory->setStatusColor($status->getGroup()->getColor());
						}
				}

				$contactHistory->setComment($request->get("comment", $contactHistory->getComment()));
				$contactHistory->getContact()->setLastCallAt(new DateTime()); // Устанавливаю дату и время последнего звонка

				$manager->flush();

				return $this->json("", Response::HTTP_NO_CONTENT);
		}


		/**
		 * @Route(
		 *     path="/contacts/history/{history_id}/audio",
		 *     requirements={"history_id": "\d+"},
		 *     methods={"GET"}
		 * )
		 * @param int $history_id
		 * @param Request $request
		 * @param ContactHistoryRepository $contactHistoryRepository
		 * @param TranslatorInterface $translator
		 * @param FileCache $fileCache
		 *
		 * @return JsonResponse
		 * @throws NotFoundException
		 */
		public function getAudioRecord(
			int $history_id,
			Request $request,
			ContactHistoryRepository $contactHistoryRepository,
			TranslatorInterface $translator,
			FileCache $fileCache
		): JsonResponse
		{
				$contactHistory = $contactHistoryRepository->find($history_id);

				if (!$contactHistory instanceof ContactHistory) {
						throw new NotFoundException($translator->trans("Contact history not found.", [], null, $request->getLocale()));
				}

				$fileName = $contactHistory->getAudioRecordingId() . ".mp3";

				if ($fileCache->isStored($fileName)) {
						$url = $fileCache->resolve($fileName);
				} else {
						// Если файла в кеше нет, достаём его из S3
						// В конкретном случае, это временное решение
						// Логику можно вынести в отдельный сервис, мало ли где ещё понадобится доступ к внешнему хранилищу
						$sdk = new Sdk([
							"credentials" => [
								"key" => $_ENV["AWS_ACCESS_KEY_ID"],
								"secret" => $_ENV["AWS_SECRET_ACCESS_KEY"],
							],
							"region" => "us-east-1",
							"endpoint" => "https://storage.yandexcloud.net",
							"version" => "latest",
						]);
						$s3Client = $sdk->createS3();

						try {
								$result = $s3Client->getObject([
									"Bucket" => "crm-callrecords",
									"Key" => $contactHistory->getAudioRecordingId() . ".mp3",
								]);

						} catch (Exception | AwsException $exception) {

								if ($exception instanceof AwsException) {
										$message = $translator->trans("Audio file not found in cloud, cause: cause_param", [
											"cause_param" => $exception->getAwsErrorMessage()
										], null, $request->getLocale());
								} else {
										$message = $translator->trans("Audio file not found in cloud, cause: cause_param", [
											"cause_param" => $exception->getMessage()
										], null, $request->getLocale());
								}

								throw new NotFoundException($message, "audio_not_found");
						}

						/** @var Stream $stream */
						$stream = $result["Body"];

						$fileCache->store($fileName, $stream->getContents());
						$url = $fileCache->resolve($fileName);
				}

				return $this->json([
					"url" => $url
				]);
		}


		/**
		 * Отдача статического файла звукозаписи
		 * Что бы не зависеть от конфигурации сервера отдаём файл средствами Symfony
		 *
		 * @Route(
		 *     path="/contacts/history/audio/{file_name}",
		 *     requirements={"file_name": "([a-z0-9\-]+)\.(mp3)"},
		 *     methods={"GET"}
		 * )
		 * @param string $file_name
		 * @param FileCache $fileCache
		 *
		 * @return BinaryFileResponse
		 * @throws NotFoundException
		 */
		public function getAudioFile(
			string $file_name,
			FileCache $fileCache
		): BinaryFileResponse
		{
				if ($fileCache->isStored($file_name)) {
						return new BinaryFileResponse($fileCache->getFile($file_name));
				} else {
						throw new NotFoundException("Audio file not found in cache ", "audio_not_found");
				}
		}
}
