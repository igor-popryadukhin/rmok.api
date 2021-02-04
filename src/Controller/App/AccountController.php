<?php


namespace Src\Controller\App;


use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\PersistentCollection;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Signature\Algorithm\HS256;
use Jose\Component\Signature\Algorithm\HS512;
use Src\Classes\AbstractController;
use Src\Entity\User;
use Src\Entity\UserRole;
use Src\Exception\Http\NotFoundException;
use Src\Exception\Http\UnauthorizedException;
use Src\Repository\UserRepository;
use Src\Repository\UserRoleRepository;
use Src\Service\JWT;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class AccountController
 *
 * @package Src\Controller\App
 * @Route("/account")
 */
class AccountController extends AbstractController
{
		private EntityManagerInterface $em;

		/**
		 * AuthorizationController constructor.
		 *
		 * @param EntityManagerInterface $em
		 * @param NormalizerInterface $normalizer
		 */
		public function __construct(EntityManagerInterface $em, NormalizerInterface $normalizer)
		{
				$this->em = $em;
				$this->normalizer = $normalizer;
				$this->algorithmManager = new AlgorithmManager([new HS512(), new HS256()]);
		}

		/**
		 * @Route(
		 *     path="/authorization",
		 *     methods={"POST"}
		 * )
		 * @param Request $request
		 * @param JWT $JWT
		 * @param UserRepository $userRepository
		 *
		 * @return JsonResponse
		 * @throws UnauthorizedException
		 */
		public function authorization(Request $request, JWT $JWT, UserRepository $userRepository): JsonResponse
		{
				$user = $userRepository->findOneBy(["login" => $request->get("login")]);

				if (!$user instanceof User) {
						throw new UnauthorizedException("User is not found", "user_not_found");
				}

				$password_hash = $user->getPassword();
				$password = $request->get("password");

				if (password_verify($password, $password_hash)) {

						$access_token = $JWT->makeAccessToken([
							"user_id" => $user->getId(),
							"login" => $user->getLogin()
						]);

						// make refresh token
						$refresh_token = $this->makeRefreshToken($access_token);
						$user->setRefreshToken($refresh_token);

						$this->em->flush();

						return $this->json([
							"access_token" => $access_token,
							"expires_in" => $JWT->getJwtExp(),
							"token_type" => "Bearer",
							"refresh_token" => $refresh_token
						]);
				} else {
						throw new UnauthorizedException("Incorrect login or password", "invalid_client");
				}

		}


		/**
		 * @Route(
		 *     path="/authorization/refresh-token",
		 *     methods={"POST"}
		 * )
		 * @param Request $request
		 * @param JWT $JWT
		 * @param UserRepository $userRepository
		 *
		 * @return JsonResponse
		 * @throws UnauthorizedException
		 */
		public function refreshToken(Request $request, JWT $JWT, UserRepository $userRepository): JsonResponse
		{
				$user = $userRepository->findOneBy(["refresh_token" => $request->get("refresh_token")]);

				if (!$user instanceof User) {
						throw new UnauthorizedException("User is not found", "user_not_found");
				}

				$access_token = $JWT->makeAccessToken([
					"user_id" => $user->getId(),
					"login" => $user->getLogin()
				]);

				// make refresh token
				$refresh_token = $this->makeRefreshToken($access_token);
				$user->setRefreshToken($refresh_token);

				$this->em->flush();

				return $this->json([
					"access_token" => $access_token,
					"expires_in" => $JWT->getJwtExp(),
					"token_type" => "Bearer",
					"refresh_token" => $refresh_token
				]);
		}

		/**
		 * @Route(
		 *     path="/profile",
		 *     methods={"GET"}
		 * )
		 * @param UserRepository $userRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function getProfile(UserRepository $userRepository, NormalizerInterface $normalizer): JsonResponse
		{
				/** @var User $user */
				$user = $this->getUser();

				$userNormalized = $normalizer->normalize($user, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"login",
						"firstName",
						"lastName",
						"middleName",
						"userpic",
						"email",
						"phone",
						"status",
						"permissions",
						"organization" => [
							"id",
							"name",
							"city",
							"region",
							"region",
							"description",
							"address"
						],
						"project" => [
							"id",
							"name",
							"comment"
						],
						"role" => [
							"id",
							"name",
							"attributes",
						],
						"createdAt"
					],
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},
						"permissions" => function ($inner) {
								if ($inner instanceof PersistentCollection) {
										return $inner->map(function ($e) {
												return $e->getName();
										})->toArray();
								}
								return [];
						}
					],
					AbstractNormalizer::IGNORED_ATTRIBUTES => [
						"password"
					]
				]);
				return $this->json($userNormalized);
		}

		/**
		 * @Route(
		 *     path="/profile",
		 *     methods={"PATCH"}
		 * )
		 * @param Request $request
		 * @param User $currentUser
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return Response
		 */
		public function updateProfile(
			Request $request,
			User $currentUser,
			EntityManagerInterface $entityManager
		)
		{
				$currentUser->setFirstName($request->get("first_name", $currentUser->getFirstName()));
				$currentUser->setLastName($request->get("last_name", $currentUser->getLastName()));
				$currentUser->setMiddleName($request->get("middle_name", $currentUser->getMiddleName()));
				$currentUser->setEmail($request->get("email", $currentUser->getEmail()));

				if ($request->request->has("phone")) {
						$currentUser->setPhone($request->get("phone", $currentUser->getPhone()));
				}

				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}


		/**
		 * @Route(
		 *     path="/roles",
		 *     methods={"GET"}
		 * )
		 * @param UserRoleRepository $userRoleRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function getRoles(UserRoleRepository $userRoleRepository, NormalizerInterface $normalizer)
		{
				/** @var User $user */
				$roles = $userRoleRepository->findAll();

				$usersNormalized = $normalizer->normalize($roles, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"name",
						"attributes"
					]
				]);
				return $this->json($usersNormalized);
		}

		/**
		 * @Route(
		 *     path="/roles/is/{role_id}",
		 *     requirements={"role_id": "^\w+"},
		 *     methods={"GET"}
		 * )
		 * @param string $role_id
		 *
		 * @return Response
		 * @throws NotFoundException
		 */
		public function isRole(string $role_id)
		{
				/** @var User $user */
				$user = $this->getUser();

				$role = $user->getRole();

				if (!$role instanceof UserRole) {
						throw new NotFoundException('Role is not found.', 'role_not_found');
				}

				return $this->json([
					"result" => $role_id === $role->getId()
				]);
		}

		/**
		 * @Route(
		 *     path="/status/{status}",
		 *     requirements={"status": "^\w+"},
		 *     methods={"GET"}
		 * )
		 * @param string $status
		 * @param EntityManagerInterface $entityManager
		 *
		 * @return Response
		 */
		public function setStatus(string $status, EntityManagerInterface $entityManager): Response
		{
				$currentUser = $this->getUser();
				$currentUser->setStatus($status);

				$entityManager->flush();

				return new Response("", Response::HTTP_NO_CONTENT);
		}


		/**
		 * @param $token
		 *
		 * @return string
		 */
		private function makeRefreshToken(string $token)
		{
				return sha1(uniqid("", true) . $token);
		}
}
