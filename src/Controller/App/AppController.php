<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Entity\Organization;
use Src\Entity\OrganizationApp;
use Src\Entity\UserRole;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Repository\OrganizationAppRepository;
use Src\Repository\OrganizationRepository;
use Src\Service\RequestValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class AppController
 *
 * @package Src\Controller\App
 * @Route("/apps")
 */
class AppController extends AbstractController
{

		/**
		 * @Route(
		 *     methods={"GET"}
		 * )
		 * @param Request $request
		 * @param OrganizationAppRepository $organizationAppRepository
		 * @param UserRole $currentUserRole
		 * @param NormalizerInterface $normalizer
		 * @param RequestValidator $requestValidator
		 * @param TranslatorInterface $translator
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws ExceptionInterface
		 * @throws ForbiddenException
		 */
		public function getApps(
			Request $request,
			OrganizationAppRepository $organizationAppRepository,
			UserRole $currentUserRole,
			NormalizerInterface $normalizer,
			RequestValidator $requestValidator,
			TranslatorInterface $translator
		)
		{
				if (!$currentUserRole->isAdmin()) {
						throw new ForbiddenException(
							$translator->trans("You are not authorized to perform this action.", [], null, $request->getLocale())
						);
				}

				// Проверяю входящий запрос
				$requestValidator->addConstraint("organization_id", [
					new Assert\NotBlank(),
					new Assert\Positive()
				]);

				$requestValidator->validate($request->query, true);

				$appsCount = $organizationAppRepository->count([
					"organization" => $request->get("organization_id", 0)
				]);
				$apps = $organizationAppRepository->findBy([
					"organization" => $request->get("organization_id", 0)
				]);

				$appsNormalized = $normalizer->normalize($apps, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"name",
						"clientId",
						"createdAt"
					],
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						}
					]
				]);
				return $this->json([
					"count" => $appsCount,
					"items" => $appsNormalized
				]);
		}

		/**
		 * @Route(
		 *     path="/{app_id}",
		 *     requirements={"app_id": "\d+"},
		 *     methods={"GET"}
		 * )
		 * @param int $app_id
		 * @param Request $request
		 * @param OrganizationAppRepository $organizationAppRepository
		 * @param UserRole $currentUserRole
		 * @param NormalizerInterface $normalizer
		 * @param TranslatorInterface $translator
		 *
		 * @return Response
		 * @throws ExceptionInterface
		 */
		public function getById(
			int $app_id,
			Request $request,
			OrganizationAppRepository $organizationAppRepository,
			UserRole $currentUserRole,
			NormalizerInterface $normalizer,
			TranslatorInterface $translator
		)
		{
//		if ($currentUserRole->isAdmin()) {
//			throw new ForbiddenException(
//				$translator->trans("You are not authorized to perform this action.", [], null, $request->getLocale())
//			);
//		}

				$app = $organizationAppRepository->find($app_id);

				$appNormalized = $normalizer->normalize($app, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"name",
						"clientId",
						"createdAt"
					],
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						}
					]
				]);
				return $this->json($appNormalized);
		}

		/**
		 * @Route(
		 *     methods={"POST"}
		 * )
		 * @param Request $request
		 * @param OrganizationRepository $organizationRepository
		 * @param EntityManagerInterface $manager
		 * @param UserRole $currentUserRole
		 * @param ValidatorInterface $validator
		 * @param RequestValidator $requestValidator
		 * @param TranslatorInterface $translator
		 *
		 * @return Response
		 * @throws BadRequestException
		 * @throws ForbiddenException
		 * @throws NotFoundException
		 */
		public function post(
			Request $request,
			OrganizationRepository $organizationRepository,
			EntityManagerInterface $manager,
			UserRole $currentUserRole,
			ValidatorInterface $validator,
			RequestValidator $requestValidator,
			TranslatorInterface $translator
		)
		{
				if (!$currentUserRole->isAdmin()) {
						throw new ForbiddenException(
							$translator->trans("You are not authorized to perform this action.", [], null, $request->getLocale())
						);
				}

				// Проверяю входящий запрос
				$requestValidator->addConstraint("name", [
					new Assert\NotBlank(),
					new Assert\Length([
						"min" => 3,
						"max" => 100,
					])
				]);
				$requestValidator->addConstraint("organization_id", [
					new Assert\NotBlank(),
					new Assert\Positive()
				]);

				$requestValidator->validate($request->request, true);

				$organization = $organizationRepository->find($request->get("organization_id", 0));

				if (!$organization instanceof Organization) {
						throw new NotFoundException(
							$translator->trans("You are not authorized to perform this action.", [], null, $request->getLocale()),
							"organization_not_found"
						);
				}

				$clientId = bin2hex(random_bytes(16));
				$clientSecret = bin2hex(random_bytes(32));

				$organizationApp = new OrganizationApp();
				$organizationApp->setName($request->get("name"));
				$organizationApp->setOrganization($organization);
				$organizationApp->setClientId($clientId);
				$organizationApp->setClientSecret(password_hash($clientSecret, PASSWORD_BCRYPT));

				$violations = $validator->validate($organizationApp);

				if (count($violations) > 0) {
						$errors = [];
						foreach ($violations as $violation) {
								$errors[] = [
									"property_name" => $violation->getPropertyPath(),
									"message" => $violation->getMessage()
								];
						}
						throw new BadRequestException("", "bad_request", $errors);
				}

				$manager->persist($organizationApp);
				$manager->flush();

				return $this->json([
					"client_id" => $clientId,
					"client_secret" => $clientSecret
				], Response::HTTP_CREATED);
		}
}
