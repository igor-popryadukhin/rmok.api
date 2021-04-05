<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Entity\Project;
use Src\Repository\StatusRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class StatusController
 *
 * @package Src\Controller\App
 * @Route("/database")
 */
class StatusController extends AbstractController
{

		/**
		 *
		 * Список всех статусов организации
		 *
		 * @Route(
		 *     path="/statuses",
		 *     methods={"GET"}
		 * )
		 *
		 * @param StatusRepository    $statusRepository
		 * @param NormalizerInterface $normalizer
		 *
		 * @return JsonResponse
		 * @throws ExceptionInterface
		 */
		public function getAllStatuses(
			StatusRepository $statusRepository,
			NormalizerInterface $normalizer
		): JsonResponse
		{
				$project_id = 0;
				if ($this->getUser()->getProject() instanceof Project) {
						$project_id = $this->getUser()->getProject()->getId();
				}

				$statuses = $statusRepository->findBy([
					"project" => $project_id
				]);

				$statusesNormalized = $normalizer->normalize($statuses, "json", [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"name",
					]
				]);

				return $this->json([
					"data" => $statusesNormalized
				]);
		}
}
