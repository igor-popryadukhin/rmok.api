<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Exception;
use libphonenumber\PhoneNumberFormat;
use Src\Classes\AbstractController;
use Src\Entity\ContactPhone;
use Src\Entity\Project;
use Src\Entity\User;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\ContactRepository;
use Src\Service\LibPhoneNumber;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class LeadController
 *
 * @package Src\Controller\App
 * @Route("/leads")
 */
class LeadController extends AbstractController
{
		/**
		 * @Route(
		 *     methods={"GET"}
		 * )
		 * @param Request $request
		 * @param ContactRepository $contactRepository
		 * @param NormalizerInterface $normalizer
		 * @param User $currentUser
		 * @param UserRole $role
		 * @param LibPhoneNumber $libPhoneNumber
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function getLeads(
			Request $request,
			ContactRepository $contactRepository,
			NormalizerInterface $normalizer,
			User $currentUser,
			UserRole $role,
			LibPhoneNumber $libPhoneNumber
		): JsonResponse
		{
				$dateRange = [];
				if ($request->query->has("dates")) {
						$dateRange = array_map(function ($item) {
								$date = new DateTime();
								$date->setTimestamp($item);
								return $date;
						}, explode(",", $request->get("dates")));
				}

				$orderBy = [];
				$orderBy[] = ["sort" => "id", "order" => "ASC"];

				$contacts = $contactRepository->findContacts(
					$currentUser->getId(),
					$currentUser->getOrganization()->getId(),
					$currentUser->getProject()->getId(),
					$request->get("q", ""),
					$dateRange,
					$orderBy,
					$request->get("offset", 0),
					$request->get("count", 100)
				);

				$phoneNumberUtil = $libPhoneNumber->getPhoneUtil();
				$contactsNormalized = $normalizer->normalize($contacts->getData(), "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"firstName",
						"lastName",
						"middleName",
						"city",
						"defaultPhone" => ["id", "value", "label", "countryCode", "countryCallingCode"],
						"phones" => ["id", "value", "label", "countryCode", "countryCallingCode"],
						"responsible" => [
							"id", "firstName", "lastName", "middleName"
						],
						"createdAt",
					],
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},
						"value" => function ($inner, $outer) use ($phoneNumberUtil, $role, $libPhoneNumber) {

								if ($outer instanceof ContactPhone) {
										$phoneNumber = $libPhoneNumber->parsePhoneNumber($inner);

										try {
												$phoneNumberInternational = $phoneNumberUtil->format($phoneNumber, PhoneNumberFormat::INTERNATIONAL);
										} catch (Exception $exception) {
												$phoneNumberInternational = "";
										}

										try {
												$e164 = $phoneNumberUtil->format($phoneNumber, PhoneNumberFormat::E164);
										} catch (Exception $exception) {
												$e164 = "";
										}

										// Hide the number from the administrator
										if ($role->isAdmin()) {
												return [
													"international" => preg_replace('/([a-z0-9- ]{6})([0-9a-z- ]+)([a-z0-9- ]{6})$/ism', "$1***$3", $phoneNumberInternational),
													"e164" => preg_replace('/([a-z0-9- ]{4})([0-9a-z-]+)([a-z0-9-\s]{3})$/ism', "$1***$3", $e164)
												];
										} else {
												return [
													"international" => $phoneNumberInternational,
													"e164" => $e164
												];
										}
								}

								return $inner;
						}
					]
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
		 *     path="/next",
		 *     methods={"GET"}
		 * )
		 * @param Request $request
		 * @param ContactRepository $contactRepository
		 * @param PropertyValidator $propertyValidator
		 *
		 * @return JsonResponse
		 * @throws BadRequestException
		 * @throws NonUniqueResultException
		 * @throws NotFoundException
		 */
		public function getNext(
			Request $request,
			ContactRepository $contactRepository,
			PropertyValidator $propertyValidator
		): JsonResponse
		{
				$propertyValidator->validate($request->query->all(), [
					"contact_id" => [
						new Assert\Regex("/^\d+/")
					]
				], null, true);

				$currentProject = $this->getUser()->getProject();

				if (!is_a($currentProject, Project::class)) {
						throw new Exception("Project not found");
				}

				$qb = $contactRepository->createQueryBuilder("c");
				$qb->select("c.id");

				$qb = $qb->andWhere("c.project = :project_id")
					->setParameter("project_id", $currentProject->getId());

				$qb = $qb->andWhere("c.id > :contact_id")
					->setParameter("contact_id", $request->get("contact_id"));

				$qb = $qb->andWhere("c.calling = :calling")
					->setParameter("calling", false);

				$qb = $qb->andWhere("c.user = :user_id")
					->setParameter("user_id", $this->getUser()->getId());

				$qb = $qb->setMaxResults(1);

				try {
						$next_contact_id = $qb->getQuery()->getSingleScalarResult();
				} catch (NoResultException $exception) {
						throw new NotFoundException("Next Lead was not found");
				}

				return $this->json([
					"contact_id" => $next_contact_id
				]);
		}
}
