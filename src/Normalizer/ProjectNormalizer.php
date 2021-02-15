<?php


namespace Src\Normalizer;


use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Entity\StatusGroup;
use Src\Entity\Task;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 * Class ProjectNormalizer
 *
 * @package Src\Normalizer
 */
class ProjectNormalizer implements ContextAwareNormalizerInterface
{
		private ObjectNormalizer $normalizer;

		/**
		 * ProjectNormalizer constructor.
		 *
		 * @param ObjectNormalizer $normalizer
		 */
		public function __construct(ObjectNormalizer $normalizer)
		{
				$this->normalizer = $normalizer;
		}

		public function normalize($object, string $format = null, array $context = [])
		{
				$normalized =  $this->normalizer->normalize($object, $format, [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"name",
						"owner" => ["id", "firstName", "lastName", "middleName"],
						"organization" => ["id", "name"],
						"statuses" => [
							"name",
							"color",
							"statuses",
						],
						"members" => ["id", "firstName", "lastName", "middleName"],
						"comment",
						"createdAt"
					],
					AbstractNormalizer::CALLBACKS => [
						"statuses" => function ($group) {
								/** @var ArrayCollection $group */
								return $group->map(function ($group) {
										/** @var StatusGroup $group */
										return [
											"id" => $group->getId(),
											"name" => $group->getName(),
											"color" => $group->getColor(),
											"children" => $group->getStatuses()->map(function ($status) {
													/** @var Status $status */
													return [
														"id" => $status->getId(),
														"name" => $status->getName(),
														"actions" => $status->getActions()
													];
											}),
										];
								});
						},
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						}
					]
				]);

				return $normalized;
		}

		public function supportsNormalization($data, string $format = null, array $context = [])
		{
				return $data instanceof Project;
		}
}