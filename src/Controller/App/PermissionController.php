<?php

namespace Src\Controller\App;

use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Expr\Comparison;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\Entity\Permission;
use Src\Entity\User;
use Src\Exception\Http\NotFoundException;
use Src\Repository\UserRepository;
use Src\Security\Voter\UserVoter;
use Src\Security\Voter\VoterInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class PermissionController
 *
 * @package Src\Controller\App
 * @Route ("/permissions")
 */
class PermissionController extends AbstractController
{

		/**
		 * @Route(
		 *     path="/{user_id}",
		 *     methods={"GET"}
		 * )
		 * @param int $user_id
		 * @param UserRepository $userRepository
		 * @param TranslatorInterface $translator
		 *
		 * @return Response
		 * @throws NotFoundException
		 */
		public function getPermissions(
			int $user_id,
			UserRepository $userRepository,
			TranslatorInterface $translator
		): Response
		{
				$user = $userRepository->find($user_id);

				if (!$user instanceof User) {
						throw new NotFoundException("User not found.", "user_not_found");
				}

				$permissions = $user->getPermissions();
				$stack = [];
				foreach ($this->getParameter("app.voters") as $item) {

						$attributes = [];
						foreach ($item::getAttributes() as $attribute) {
								$attributes[] = [
									"title" => $translator->trans($attribute),
									"name" => $attribute,
									"granted" => $permissions->exists(function ($i, $e) use ($attribute) {
											return $attribute === $e->getName();
									})
								];
						}

						/** @var $item VoterInterface */
						$stack[] = [
							"title" => $translator->trans($item::getName()),
							"attributes" => $attributes
						];
				}
				return $this->json($stack);
		}


		/**
		 * @Route(
		 *     path="/{user_id}",
		 *     methods={"PATCH"}
		 * )
		 * @param int $user_id
		 * @param Request $request
		 * @param UserRepository $userRepository
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return Response
		 * @throws NotFoundException
		 */
		public function setPermission(
			int $user_id,
			Request $request,
			UserRepository $userRepository,
			EntityManagerInterface $entityManager
		): Response
		{
				$this->denyAccessUnlessGranted(UserVoter::SET_PERMISSION, $this->getUser());

				$user = $userRepository->find($user_id);

				if (!$user instanceof User) {
						throw new NotFoundException("User not found.", "user_not_found");
				}

				$exists = function ($i, $e) use ($request) {
						return $request->get("name") === $e->getName();
				};

				$criteria = Criteria::create()
					->where(new Comparison("name", Comparison::EQ, $request->get("name")))
					->andWhere(new Comparison("user", Comparison::EQ, $user_id))
					->setMaxResults(1);

				// Если пользователь намерен установить разрешение пользователю
				if ($request->get("granted") === true) {
						if (!$user->getPermissions()->exists($exists)) {
								$permission = new Permission();
								$permission->setName($request->get("name"));
								$permission->setUser($user);
								$entityManager->persist($permission);
								$user->getPermissions()->add($permission);
						}
				} else {
						// Если пользователь намерен аннулировать разрешение пользователю
						if ($user->getPermissions()->exists($exists)) {
								/** @var Permission $item */
								foreach ($user->getPermissions()->getIterator() as $item) {
									if ($item->getName() === $request->get("name")) {
											$entityManager->remove($item);
											break;
									}
								}
						}
				}

				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}
}
