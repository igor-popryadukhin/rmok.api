<?php


namespace Src\Normalizer;


use DateTime;
use Src\Entity\Task;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 * Class TaskNormalizer
 *
 * @package Src\Normalizer
 */
class TaskNormalizer implements ContextAwareNormalizerInterface
{

		private UrlGeneratorInterface $router;
		private ObjectNormalizer $normalizer;

		public function __construct(UrlGeneratorInterface $router, ObjectNormalizer $normalizer)
		{
				$this->router = $router;
				$this->normalizer = $normalizer;
		}

		public function normalize($object, string $format = null, array $context = [])
		{
				$normalized =  $this->normalizer->normalize($object, $format, [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"type",
						"plannedFor",
						"description",
						"done",
						"contact" => [
							"id",
							"firstName",
							"lastName",
							"middleName",
							"city",
							"createdAt",
						],
						"performer" => ["id", "firstName", "lastName", "middleName"],
						"author" => ["id", "firstName", "lastName", "middleName"],
						"createdAt",
						"updatedAt"
					],
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},
						"updatedAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},
						"plannedFor" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						}
					]
				]);

				$dateTime = new DateTime();

				// Постобработка
				$normalized["expired"] = false;

				if ($normalized["planned_for"] < $dateTime->getTimestamp()) {
						$normalized["expired"] = true;
				}

				return $normalized;
		}

		public function supportsNormalization($data, string $format = null, array $context = [])
		{
				return $data instanceof Task;
		}
}