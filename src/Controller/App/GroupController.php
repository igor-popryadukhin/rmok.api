<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Entity\Organization;
use Src\Entity\User;
use Src\Entity\UserGroup;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\OrganizationRepository;
use Src\Repository\UserGroupRepository;
use Src\Repository\UserRepository;
use Src\Security\Voter\GroupVoter;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class GroupController
 *
 * @package Src\Controller\App
 * @Route("/groups")
 */
class GroupController extends AbstractController
{
		/**
		 * @Route(methods={"GET"})
		 * @param Request $request
		 * @param UserGroupRepository $userGroupRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function find(
			Request $request,
			UserGroupRepository $userGroupRepository,
			NormalizerInterface $normalizer
		): JsonResponse
		{
		    /* Бизнес логика по влиянию/модификации $organizationId в зависимости от пользователя который выполняет запрос:
		       ---------------------------------------------------------------------------------------------------------
		                                |               SuperAdmin              |             НЕ SuperAdmin
		       ---------------------------------------------------------------------------------------------------------
		       organization_id задан    |    используем заданный параметр       |    поиск групп по своей организации
		       organization_id не задан | $organization_id = 0 (поиск по всем)  |    поиск групп по своей организации
		       ---------------------------------------------------------------------------------------------------------
		     */

        if ($this->getUser()->isSuperAdmin()) {
						$organizationId = $request->query->get("organization_id", 0);
        }else{
            $organizationId = $this->getUser()->getOrganization()->getId(); // поиск только по своей организации
        }

				$groups = $userGroupRepository->findGroups(
					$request->get("q", ""),
					$organizationId,
					$request->get("offset", 0),
					$request->get("count", 100)
				);

				$groupsNormalized = $normalizer->normalize($groups->getData(), "json", [
					"organization", "responsible"
				]);

				return $this->json([
					"meta" => [
						"type" => "array",
						"count" => $groups->getCount()
					],
					"data" => $groupsNormalized
				]);
		}

		/**
		 * @Route(methods={"POST"})
		 * @param Request $request
		 * @param UserRepository $userRepository
		 * @param OrganizationRepository $organizationRepository
		 * @param EntityManagerInterface $manager
		 * @param PropertyValidator $validator
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws UnprocessableEntity
		 */
		public function create(
			Request $request,
			UserRepository $userRepository,
			OrganizationRepository $organizationRepository,
			EntityManagerInterface $manager,
			PropertyValidator $validator
		): Response
		{

				$group = new UserGroup();
				$group->setName($request->get("name"));

				/* Здесь нет проверки разрешения создания группы и проверке Id организации, тут назначаем произвольно
				   (только SuperAdmin имеет право создать любую группу в любую организацию)
				   она (проверка) выполняется ниже перед сохранением группы в БД
				*/
        if ($request->request->has("organization_id")) {
						$organization = $organizationRepository->find($request->get("organization_id", 0));

						if (!$organization instanceof Organization) {
								throw new UnprocessableEntity("Organization does not exist", "organization_does_not_exist");
						}

						$group->setOrganization($organization);
				} else {
						$group->setOrganization($this->getUser()->getOrganization());
				}

        // Этот блок-условие пока не трогаем в рамках задачи #48
				if ($request->request->has("responsible_id")) {
						$userTarget = $userRepository->find($request->get("responsible_id", 0));

						if (!$userTarget instanceof User) {
								throw new UnprocessableEntity("User not found.", "user_not_found");
						}

						if ($userTarget->getIsLocked()) {
								throw new UnprocessableEntity("the user is blocked", "user_is_locked");
						}

						$group->setTeamLeader($userTarget);
						$userTarget->setGroup($group);
				}

				$validator->validateEntity($group);

				$this->denyAccessUnlessGranted(GroupVoter::CREATE, $group);

				$manager->persist($group);
				$manager->flush();

				return $this->json([
					"id" => $group->getId()
				], Response::HTTP_CREATED);
		}

		/**
		 * @Route(
		 *     path="/{id}",
		 *     requirements={"id": "\d+"},
		 *     methods={"PATCH"}
		 * )
		 * @param int $id
		 * @param Request $request
		 * @param UserRepository $userRepository
		 * @param UserGroupRepository $userGroupRepository
		 * @param EntityManagerInterface $manager
		 *
		 * @return Response
		 * @throws NotFoundException
		 * @throws UnprocessableEntity
		 */
		public function edit(
			int $id,
			Request $request,
			UserRepository $userRepository,
			UserGroupRepository $userGroupRepository,
			EntityManagerInterface $manager
		): Response
		{
				$group = $userGroupRepository->find($id);

				if (!$group instanceof UserGroup) {
						throw new NotFoundException("Group not found.", "group_not_found");
				}

        // Этот блок-условие пока не трогаем в рамках задачи #48
				if ($request->request->has("responsible_id")) {
						$userTarget = $userRepository->find($request->get("responsible_id", 0));

						if (!$userTarget instanceof User) {
								throw new UnprocessableEntity("User not found.", "user_not_found");
						}

						if ($userTarget->getIsLocked()) {
								throw new UnprocessableEntity("the user is blocked", "user_is_locked");
						}

						$group->setTeamLeader($userTarget);
						$userTarget->setGroup($group);
				}

				$group->setName($request->get("name"));

        $this->denyAccessUnlessGranted(GroupVoter::EDIT, $group, "You are not allowed to change the parameters of the group.");

				$manager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}

		/**
		 * @Route(
		 *     path="/{id}",
		 *     requirements={"id": "\d+"},
		 *     methods={"DELETE"}
		 * )
		 * @param string $id
		 * @param UserGroupRepository $groupRepository
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return Response
		 * @throws NotFoundException
		 */
		public function delete(string $id, UserGroupRepository $groupRepository, EntityManagerInterface $entityManager): Response
		{
				$group = $groupRepository->find($id);

				if (!$group instanceof UserGroup) {
						throw new NotFoundException("Group not found", "group_not_found");
				}

        $this->denyAccessUnlessGranted(GroupVoter::DELETE, $group); // Пропускаем через механизм разрешений

        $entityManager->remove($group);
				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}


		/**
		 * @Route(
		 *     path="/{id}",
		 *     requirements={"id": "\d+"},
		 *     methods={"GET"}
		 * )
		 * @param int $id
		 * @param UserGroupRepository $userGroupRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 * @throws NotFoundException
		 */
		public function getById(int $id, UserGroupRepository $userGroupRepository, NormalizerInterface $normalizer): JsonResponse
		{
				$group = $userGroupRepository->find($id);

				if (!$group instanceof UserGroup) {
						throw new NotFoundException("Group not found..", "group_not_found");
				}

				$groupNormalized = $normalizer->normalize($group, "json", [
					"organization", "responsible"
				]);

				return $this->json($groupNormalized);
		}
}
