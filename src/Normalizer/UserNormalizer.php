<?php


namespace Src\Normalizer;


use DateTime;
use Src\Entity\User;
use Src\Entity\UserRole;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 * Class UserNormalizer
 *
 * @package Src\Normalizer
 */
class UserNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{

		private ObjectNormalizer $normalizer;

		/**
		 * RoleNormalizer constructor.
		 *
		 * @param ObjectNormalizer $normalizer
		 */
		public function __construct(ObjectNormalizer $normalizer)
		{
				$this->normalizer = $normalizer;
		}

		public function normalize($object, string $format = null, array $context = [])
		{

				$attributes = [
					"id",
					"firstName",
					"lastName",
					"middleName",
					"userpic",
					"login",
					"email",
					"phone",
					"project" => [
						"id",
						"name",
						"createdAt"
					],
					"role",
					"superAdmin",
					"status",
					"contactsCount",
					"createdAt",
				];

				$role_permissions = false;
				if (in_array("role_permissions", $context)) {
						$role_permissions = true;
				}

				$normalized = $this->normalizer->normalize($object, $format, [
					AbstractNormalizer::ATTRIBUTES => [
						"id",
						"firstName",
						"lastName",
						"middleName",
						"userpic",
						"login",
						"email",
						"phone",
						"project" => [
							"id",
							"name",
							"createdAt"
						],
						"role",
						"superAdmin",
						"status",
						"contactsCount",
						"createdAt",
					],
					AbstractNormalizer::CALLBACKS => [
						"createdAt" => function ($inner) {
								if ($inner instanceof DateTime) {
										return $inner->getTimestamp();
								}
								return $inner;
						},

						"role" => function ($inner) use ($role_permissions) {
								if ($inner instanceof UserRole) {
										if ($role_permissions) {
												return [
													"id" => $inner->getId(),
													"name" => $inner->getName(),
													"permissions" => $inner->getPermissions()->map(function ($inner) {
															return $inner->getName();
													}),
												];
										} else {
												return [
													"id" => $inner->getId(),
													"name" => $inner->getName(),
												];
										}
								}
								return $inner;
						},

					]
				]);

				return $normalized;
		}

		public function supportsNormalization($data, string $format = null, array $context = [])
		{
				return $data instanceof User;
		}

		public function hasCacheableSupportsMethod(): bool
		{
				return true;
		}
}