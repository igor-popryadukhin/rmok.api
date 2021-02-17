<?php


namespace Src\Normalizer;


use Doctrine\ORM\PersistentCollection;
use Src\Entity\Permission;
use Src\Entity\UserRole;
use Src\Security\Voter\VoterInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class RoleNormalizer
 *
 * @package Src\Normalizer
 */
class RoleNormalizer implements ContextAwareNormalizerInterface
{

		private ObjectNormalizer $normalizer;
		private ParameterBagInterface $params;
		private TranslatorInterface $translator;

		/**
		 * RoleNormalizer constructor.
		 *
		 * @param ObjectNormalizer $normalizer
		 * @param ParameterBagInterface $params
		 * @param TranslatorInterface $translator
		 */
		public function __construct(ObjectNormalizer $normalizer, ParameterBagInterface $params, TranslatorInterface $translator)
		{
				$this->normalizer = $normalizer;
				$this->params = $params;
				$this->translator = $translator;
		}

		public function normalize($object, string $format = null, array $context = [])
		{

				// Базовые аттрибуты, они всегда будут.
				$attributes = [
					"id",
					"name"
				];

				// Добавляю дполнительные аттрибуты если таковые имеются.
				if (array_key_exists(AbstractNormalizer::ATTRIBUTES, $context)) {
						$attributes = array_merge($attributes, $context[AbstractNormalizer::ATTRIBUTES]);
				}

				$normalized =  $this->normalizer->normalize($object, $format, [
					AbstractNormalizer::ATTRIBUTES => $attributes,
					AbstractNormalizer::CALLBACKS => [
						"permissions" => function ($inner) {
								if ($inner instanceof PersistentCollection) {
										return $inner->map(function ($inner) {
												return $inner->getName();
										});
								}
								return $inner;
						},
					]
				]);

				if (isset($normalized['permissions'])) {
						$stack = [];
						foreach ($this->params->get("app.voters") as $item) {

								$attributes = [];
								foreach ($item::getPermissions() as $permission) {
										$attributes[] = [
											"title" => $this->translator->trans($permission),
											"name" => $permission,
											"granted" => in_array($permission, $normalized['permissions'])
										];
								}

								/** @var $item VoterInterface */
								$stack[] = [
									"title" => $this->translator->trans($item::getName()),
									"permissions" => $attributes
								];
						}

						$normalized['permissions'] = $stack;
				}

				return $normalized;
		}

		public function supportsNormalization($data, string $format = null, array $context = [])
		{
				return $data instanceof UserRole;
		}
}