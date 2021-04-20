<?php

namespace Src\Controller\App;

use DateInterval;
use DatePeriod;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Exception;
use libphonenumber\PhoneNumberFormat;
use LogicException;
use Src\Classes\AbstractController;
use Src\Classes\Functions;
use Src\DBAL\RoleUseType;
use Src\DTO\ContactRepositoryFindContactsParams;
use Src\Entity\Contact;
use Src\Entity\ContactEmail;
use Src\Entity\ContactPhone;
use Src\Entity\Project;
use Src\Entity\Task;
use Src\Entity\User;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\ContactPhoneRepository;
use Src\Repository\ContactRepository as ContactRepositoryAlias;
use Src\Repository\ProjectRepository;
use Src\Repository\UserRepository;
use Src\Security\Voter\ContactVoter;
use Src\Service\LibPhoneNumber;
use Src\Validator\PropertyValidator\Constraints\ContactScheme;
use Src\Validator\PropertyValidator\Constraints\ContactTransferScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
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
 * @Route("/contacts")
 */
class ContactController extends AbstractController
{
		/**
		 * @Route(
		 *     methods={"GET"}
		 * )
		 * @param Request                $request
		 * @param ContactRepositoryAlias $contactRepository
		 * @param NormalizerInterface    $normalizer
		 *
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function getContacts(
			Request $request,
			ContactRepositoryAlias $contactRepository,
			NormalizerInterface $normalizer,
			EntityManagerInterface $entityManager
		): JsonResponse
		{
				$currentUser = $this->getUser();

				/* Модификация параметров */

				// Влияем на responsible_id и project_id
				if ($currentUser->getRole()->getUse() === RoleUseType::FOR_ADMINISTRATION) {
						$responsible_id = $request->get("responsible_id", 0);
						$project_id = $request->get("project_id", 0);
				} else if ($currentUser->getRole()->getUse() === RoleUseType::FOR_CALLS) {
						$responsible_id = $currentUser->getId(); // Только мои контакты
						$project_id = 0;
				} else {
						throw new LogicException(sprintf("Не удаётся обработать тип роли, доступные варианты [%s]", join(", ", RoleUseType::toArray())));
				}

				$findContactOptions = [];

				if ($request->query->has("last_call_at")) {
						$findContactOptions["last_call_at"] = boolval($request->get("last_call_at")); // yes или no
				}

				$prams = new ContactRepositoryFindContactsParams();

				if ($responsible_id) {
						$prams->users_ids[] = $responsible_id;
				}

				if ($project_id) {
						$prams->project_ids[] = $project_id;
				}

				if ($request->query->has("task")) {
						$prams->task = $request->get("task");
				}

				if ($request->query->has("sort_by")) {
						foreach ((array)$request->get("sort_by", []) as $orderBy => $value) {
								switch ($orderBy) {
										case "contact": {
												$prams->sort_by["c.last_name"] = strtoupper($value);
												$prams->sort_by["c.first_name"] = strtoupper($value);
												break;
										}
										case "responsible": {
												$prams->sort_by["owner.last_name"] = strtoupper($value);
												$prams->sort_by["owner.first_name"] = strtoupper($value);
												break;
										}
										case "project": {
												$prams->sort_by["project.name"] = strtoupper($value);
												break;
										}
										case "last_call_at": {
												$prams->sort_by["c.last_call_at"] = strtoupper($value);
												break;
										}
								}
						}
				}

				if ($request->query->has("call_up")) {
						$prams->call_up = (boolean)$request->get("call_up", null);
				}

				if ($request->query->has("last_call_at")) {
						$prams->last_call_at = $request->get("last_call_at", null);
				}

				if ($request->query->has("contact_created_at")) {
						// Дата начала
						$start = new DateTime();
						$start->setTimestamp((int)$request->get("contact_created_at"));

						// Дата конца
						$end = clone $start; // Клонирую, что бы не тратить пар на установку нового значения.
						$end = $end->modify('+23 hour +59 min +59 sec');

						/*
						   Диапазон условно с 2021-03-15 00:00:00.000000 по 2021-03-15 23:59:59.000000
						   Это нужно для того, что бы из базы можно было выбрать за весь день.
							 Но ты правильно понимаешь, да мы сожем выбирать диапазон дат.
						 */

						$prams->created_at = new DatePeriod($start, new DateInterval('P1D') ,$end);
				}


				$prams->offset = (int)$request->get("offset", 0);
				$prams->count = (int)$request->get("count", 50);

				$contacts = $contactRepository->findContacts($prams);

        // Дополнительные поля в Response
				$fields = Functions::explode(",", $request->get("fields", ""), PHP_INT_MAX, 'trim');
				$contactsNormalized = $normalizer->normalize($contacts->getData(), null, [
					...$fields
				]);

				return $this->json([
					"meta" => [
						"type" => "array",
						"count" => $contacts->getCount()
					],
					"data" => $contactsNormalized
				]);
		}

		/**
		 * @Route(
		 *     methods={"POST"}
		 * )
		 * @param Request $request
		 * @param EntityManagerInterface $manager
		 * @param LibPhoneNumber $libPhoneNumber
		 * @param PropertyValidator $propertyValidator
		 *
		 * @return Response
		 * @throws BadRequestException
		 */
		public function postContacts(
			Request $request,
			EntityManagerInterface $manager,
			LibPhoneNumber $libPhoneNumber,
			PropertyValidator $propertyValidator
		): Response
		{
				// Проверяю входящие данные
				$propertyValidator->validate($request->request->all(), ContactScheme::class);

				$contact = new Contact();
				$contact->setFirstName($request->get("first_name"));
				$contact->setLastName($request->get("last_name"));
				$contact->setMiddleName($request->get("middle_name"));
				$contact->setNotes($request->get("notes"));
				$contact->setCity($request->get("city"));
				$contact->setRegion($request->get("region"));
				$contact->setAddress($request->get("address"));

				$contact->setOwner($this->getUser());
				$contact->setOrganization($this->getUser()->getOrganization());
				$contact->setProject($this->getUser()->getProject());

				// Emails
				$emails = $request->get("emails", []);
				foreach ($emails as $item) {

						$contactEmail = new ContactEmail();
						$contactEmail->setValue($item["value"]);
						$contactEmail->setLabel($item["label"]);
						$contactEmail->setContact($contact);

						$manager->persist($contactEmail);
				}

				// Phones
				$phones = $request->get("phones", []);
				foreach ($phones as $item) {

						$number = $libPhoneNumber->parsePhoneNumber($item["raw"], $item["country_code"]);

						$contactPhone = new ContactPhone();
						$contactPhone->setRaw($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
						$contactPhone->setCountryCode($item["country_code"]);
						$contactPhone->setCountryCallingCode($number->getCountryCode());
						$contactPhone->setInternational($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
						$contactPhone->setLabel(empty(!$item["label"]) ? $item["label"] : null);
						$contactPhone->setContact($contact);

						$manager->persist($contactPhone);
				}
				$manager->persist($contact);
				$manager->flush();

				return $this->json([
					"id" => $contact->getId()
				], Response::HTTP_CREATED);
		}


		/**
		 * @Route(
		 *     path="/{contact_id}",
		 *     methods={"PATCH"}
		 * )
		 * @param int                    $contact_id
		 * @param Request                $request
		 * @param EntityManagerInterface $manager
		 * @param ContactRepositoryAlias $contactRepository
		 * @param LibPhoneNumber         $libPhoneNumber
		 * @param PropertyValidator      $propertyValidator
		 *
		 * @return Response
		 * @throws BadRequestException
		 */
		public function patchContacts(
			int $contact_id,
			Request $request,
			EntityManagerInterface $manager,
			ContactRepositoryAlias $contactRepository,
			LibPhoneNumber $libPhoneNumber,
			PropertyValidator $propertyValidator
		): Response
		{
				$propertyValidator->validate($request->request->all(), ContactScheme::class);

				$contact = $contactRepository->find($contact_id);

				$contact->setFirstName($request->get("first_name", $contact->getFirstName()));
				$contact->setLastName($request->get("last_name", $contact->getLastName()));
				$contact->setMiddleName($request->get("middle_name", $contact->getMiddleName()));
				$contact->setNotes($request->get("notes", $contact->getNotes()));
				$contact->setCity($request->get("city", $contact->getCity()));
				$contact->setRegion($request->get("region", $contact->getRegion()));
				$contact->setAddress($request->get("address", $contact->getRegion()));

				// Emails
				$emails = $request->get("emails", []);

				if (count($emails) > 0) {
						foreach ($contact->getEmails() as $value) {
								$manager->remove($value);
						}
						$manager->flush();
				}

				foreach ($emails as $item) {

						$contactEmail = new ContactEmail();
						$contactEmail->setValue($item["value"]);
						$contactEmail->setLabel($item["label"]);
						$contactEmail->setContact($contact);

						$manager->persist($contactEmail);
				}

				// Phones
				$phones = $request->get("phones", []);

				if (count($phones) > 0) {
						foreach ($contact->getPhones() as $value) {
								$manager->remove($value);
						}
						$manager->flush();
				}

				foreach ($phones as $item) {

						$number = $libPhoneNumber->parsePhoneNumber($item["raw"], $item["country_code"]);

						$contactPhone = new ContactPhone();
						$contactPhone->setRaw($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::E164));
						$contactPhone->setCountryCode($item["country_code"]);
						$contactPhone->setCountryCallingCode($number->getCountryCode());
						$contactPhone->setInternational($libPhoneNumber->getPhoneUtil()->format($number, PhoneNumberFormat::INTERNATIONAL));
						$contactPhone->setLabel(empty(!$item["label"]) ? $item["label"] : null);
						$contactPhone->setContact($contact);

						$manager->persist($contactPhone);
				}
				$manager->persist($contact);
				$manager->flush();
				return new Response("", Response::HTTP_CREATED);
		}


		/**
		 * @Route(
		 *     path="/{contact_id}/phone/{phone_number_id}/default",
		 *     requirements={"contact_id": "\d+", "phone_number_id": "\d+"},
		 *     methods={"PATCH"}
		 * )
		 * @param int                    $contact_id
		 * @param int                    $phone_number_id
		 * @param Request                $request
		 * @param ContactRepositoryAlias $contactRepository
		 * @param ContactPhoneRepository $contactPhoneRepository
		 * @param EntityManagerInterface $manager
		 * @param TranslatorInterface    $translator
		 *
		 * @return Response
		 * @throws NotFoundException
		 */
		public function setDefaultPhoneNumber(
			int $contact_id,
			int $phone_number_id,
			Request $request,
			ContactRepositoryAlias $contactRepository,
			ContactPhoneRepository $contactPhoneRepository,
			EntityManagerInterface $manager,
			TranslatorInterface $translator
		): Response
		{
				$contact = $contactRepository->find($contact_id);

				if (!$contact instanceof Contact) {
						throw new NotFoundException($translator->trans("Contact not found.", [], null, $request->getLocale()), "contact_not_found");
				}

				$contactPhone = $contactPhoneRepository->find($phone_number_id);

				if (!$contactPhone instanceof ContactPhone) {
						throw new NotFoundException($translator->trans("The phone number was not found.", [], null, $request->getLocale()), "phone_number_not_found");
				}

				$contact->setDefaultPhone($contactPhone);

				$manager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}


		/**
		 * @Route(
		 *     path="/{id}",
		 *     requirements={"id": "\d+"},
		 *     methods={"GET"}
		 * )
		 * @param int                    $id
		 * @param ContactRepositoryAlias $contactRepository
		 * @param NormalizerInterface    $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 * @throws NotFoundException
		 */
		public function getById(
			int $id,
			ContactRepositoryAlias $contactRepository,
			NormalizerInterface $normalizer
		): JsonResponse
		{
				$contact = $contactRepository->find($id);

				if (!$contact instanceof Contact) {
						throw new NotFoundException("Contact not found", "contact_not_found");
				}

				$this->denyAccessUnlessGranted(ContactVoter::VIEW, $contact, "Этот контакт вам не принадлежит!");

				$contactsNormalized = $normalizer->normalize($contact, "json", [
					"phones", "emails", "last_status"
				]);

				return $this->json($contactsNormalized);
		}


		/**
		 * @Route(
		 *     path="/{number}",
		 *     requirements={"number":
		 *     "^(8|\+\d{1,3})(\d{10}|\s([0-9]{1,3})\s(\d{3}-\d{2}-\d{2})|(|\s+)\((\d+)\)(|\s)([0-9]{7}|\s(\d{3})\s(\d{4})))"},
		 *     methods={"GET"}
		 * )
		 * @param string                 $number
		 * @param ContactRepositoryAlias $contactRepository
		 * @param NormalizerInterface    $normalizer
		 * @param LibPhoneNumber         $libPhoneNumber
		 *
		 * @return JsonResponse
		 * @throws BadRequestException
		 * @throws ExceptionInterface
		 * @throws NotFoundException
		 * @throws NonUniqueResultException
		 */
		public function getByPhoneNumber(
			string $number,
			ContactRepositoryAlias $contactRepository,
			NormalizerInterface $normalizer,
			LibPhoneNumber $libPhoneNumber
		): JsonResponse
		{
				if (!$libPhoneNumber->validate($number)) {
						throw new BadRequestException('The phone number is incorrect', 'invalid_phone_number');
				}
				$phoneNumber = $libPhoneNumber->parsePhoneNumber($number);
				$phoneUtils = $libPhoneNumber->getPhoneUtil();

				$contact = $contactRepository->findByPhoneNumber(
					$phoneUtils->format($phoneNumber, PhoneNumberFormat::E164)
				);

				if (!$contact instanceof Contact) {
						throw new NotFoundException("Contact not found", "contact_not_found");
				}

				$contactsNormalized = $normalizer->normalize($contact, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"firstName",
						"lastName",
						"middleName",
						"city",
						"region",
						"notes",
						"defaultPhone" => ["id", "raw", "international", "label", "countryCode", "countryCallingCode"],
						"phones" => ["id", "raw", "international", "label", "countryCode", "countryCallingCode"],
						"emails" => ["id", "value", "type"],
						"user" => ["id", "firstName", "lastName", "middleName"]
					],

					AbstractNormalizer::CALLBACKS => [
						"value" => function ($inner, $outer) use ($libPhoneNumber) {

								if ($outer instanceof ContactPhone) {
										$phoneNumber = $libPhoneNumber->parsePhoneNumber($inner);
										return $libPhoneNumber->getPhoneUtil()->format($phoneNumber, PhoneNumberFormat::E164);
								}

								return $inner;
						}
					]
				]);

				return $this->json($contactsNormalized);
		}


		/**
		 * @Route(
		 *     path="/{id}",
		 *     requirements={"id": "\d+"},
		 *     methods={"DELETE"}
		 * )
		 * @param int                    $id
		 * @param ContactRepositoryAlias $contactRepository
		 * @param EntityManagerInterface $manager
		 *
		 * @return Response
		 * @throws NotFoundException
     * @throws UnprocessableEntity
		 */
		public function delete(
			int $id,
			ContactRepositoryAlias $contactRepository,
			EntityManagerInterface $manager
		)
		{
				$this->denyAccessUnlessGranted(ContactVoter::DELETE, Contact::class);

				$contact = $contactRepository->find($id);

				if (!$contact instanceof Contact) {
						throw new NotFoundException("Contact not found", "contact_not_found");
				}

				$contact->setDeletedAt(new DateTime());

        $manager->persist($contact);
        $manager->flush();

			return new Response("", Response::HTTP_NO_CONTENT);
		}


		/**
		 * Выполнить передачу контактов по заданным параметрам.
		 *
		 * @Route(
		 *     path="/transfer",
		 *     methods={"POST"}
		 * )
		 *
		 * @param Request                $request
		 * @param ProjectRepository      $projectRepository
		 * @param UserRepository         $userRepository
		 * @param ContactRepositoryAlias $contactRepository
		 * @param PropertyValidator      $propertyValidator
		 * @param EntityManagerInterface $manager
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws ConflictException
		 */
		public function transfer(
			Request $request,
			ProjectRepository $projectRepository,
			UserRepository $userRepository,
			ContactRepositoryAlias $contactRepository,
			PropertyValidator $propertyValidator,
			EntityManagerInterface $manager
		)
		{
				$propertyValidator->validate($request->request->all(), ContactTransferScheme::class);

				$target_users = new ArrayCollection($userRepository->findBy(["id" => $request->get("target_users")]));

				if ($target_users->count() == 0) {
						throw new ConflictException("The target users are not available.", "users_unavailable");
				}


				if (count((array)$request->get("target_contacts", [])) > 0) {
						// Если передали не пустой массив
						$target_contacts = new ArrayCollection($contactRepository->findBy([
							"id" => (array)$request->get("target_contacts", [])
						]));
				} else {
						// Если передали пустой массив
						$params = new ContactRepositoryFindContactsParams();
						$params->count_amount = false; // Говорим, что нам не нужно считать количество возвращаемых элементов.
						$params->count = 10000; // Физически не более 10 000 тыс. TODO: Могут быть проблемы, так как фактически будет создано 10000 тыс объектов.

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

								if (isset($filters["contact_created_date"])) {
										$ds = new DateTime();
										$ds->setTimestamp((integer)$filters["contact_created_date"]);

										$de = clone $ds;
										$de->setTime(23, 59, 59);

										$params->created_at = new DatePeriod($ds, new DateInterval("P1D"), $de);
								}
						}

						$target_contacts = new ArrayCollection($contactRepository->findContacts($params)->getData());
				}


				if ($target_contacts->count() == 0) {
						throw new ConflictException("The target contacts are not available.", "contacts_unavailable");
				}

				$project = null;
				if ($request->request->has("target_project")) {
						$project = $projectRepository->find($request->get("target_project", 0));
						if (!$project instanceof Project) {
								throw new ConflictException("Project unavailable", "project_unavailable");
						}
				}

				$new_date_time = null;
				if ($request->request->has("new_date")) {
						$new_date_time = new DateTime();
						$new_date_time->setTimestamp($request->get("new_date"));
				}

				/**
				 * Итератор пользователей (получателей контактов)
				 */
				$target_user_iterator = $target_users->getIterator();

				/**
				 * В цикле реализован механизм передачи контактов следующему пользователю.
				 * @var Contact $target_contact
				 */
				foreach ($target_contacts as $target_contact) {

						if (!$target_user_iterator->current() instanceof User) {
								// Перехожу в начало массива
								$target_user_iterator->rewind();
						}

						// Устанавливаю нового владельца контакта.
						$target_contact->setOwner($target_user_iterator->current());

						// Опционально меняем проект контакта.
						if ($project instanceof Project) {
								$target_contact->setProject($project);
								$target_contact->setLastCallAt(null);
						} else {
								// Механизм передачи задач закреплённых за контактом
								$target_contact->getTasks()->forAll(function ($key, $task) use ($target_contact, $target_user_iterator) {

										/** @var Task $task */
										$task->setPerformer($target_user_iterator->current()); // Устанавливаю нового исполнителя.
										$task->setContact($target_contact);
										$task->setProject($target_contact->getProject()); // Текущий проект контакта передаём задаче.

										return true;
								});
						}

						// Если требуется установить новую дату создания контакта
						if ($new_date_time instanceof DateTime) {
								$target_contact->setCreatedAt($new_date_time);
						}

						$target_user_iterator->next();
				}


				try {
						$manager->flush();
				} catch (Exception $exception) {
						throw new ConflictException("Something went wrong", "conflict");
				}

				return new Response("", Response::HTTP_NO_CONTENT);
		}
}
