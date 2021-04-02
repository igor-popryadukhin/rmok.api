<?php

namespace Src\Controller\App;

use Src\Repository\StatusRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
				$statuses = $statusRepository->findAll();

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
