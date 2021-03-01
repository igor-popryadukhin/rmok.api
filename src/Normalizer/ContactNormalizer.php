<?php


namespace Src\Normalizer;


use DateInterval;
use DateTime;
use DateTimeZone;
use Doctrine\ORM\PersistentCollection;
use Exception;
use Src\Entity\Contact;
use Src\Entity\ContactEmail;
use Src\Entity\ContactPhone;
use Src\Entity\Organization;
use Src\Entity\Project;
use Src\Entity\User;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class ContactNormalizer
 *
 * @package Src\Normalizer
 */
class ContactNormalizer implements ContextAwareNormalizerInterface
{
		private ?User $user;
		private Security $security;

		/**
		 * ProjectNormalizer constructor.
		 *
		 * @param Security $security
		 */
		public function __construct(Security $security)
		{
				$this->security = $security;
				$this->user = $security->getUser();
		}

		/**
		 * @param Contact $object
		 * @param string|null $format
		 * @param array $context
		 *
		 * @return array|null
		 * @throws Exception
		 */
		public function normalize($object, string $format = null, array $context = []): ?array
		{
				$contactDateTime = new DateTime();
				$contactDateTime = $contactDateTime->setTimezone(new DateTimeZone("Europe/London"));

				$utc_offset = $object->getUtcOffset();
				if ($utc_offset > 0) {
						$contactDateTime->add(new DateInterval(sprintf('PT%dH', $utc_offset)));
				} elseif ($utc_offset < 0) {
						$contactDateTime->sub(new DateInterval(sprintf('PT%dH', abs($utc_offset))));
				}

				$normalized = [
					"id" => $object->getId(),
					"first_name" => $object->getFirstName(),
					"last_name" => $object->getLastName(),
					"middle_name" => $object->getMiddleName(),
					"city" => $object->getCity(),
					"region" => $object->getRegion(),
					"address" => $object->getAddress(),
					"notes" => $object->getNotes(),
					"current_date_time" => $contactDateTime->getTimestamp(),
					"timezone_offset" => $utc_offset,
					"created_at" => $object->getCreatedAt(true),
				];

				$normalized["default_phone"] = null;
				if ($object->getDefaultPhone() instanceof ContactPhone) {
						$normalized["default_phone"] = [
							"id" => $object->getDefaultPhone()->getId(),
							"raw" => $object->getDefaultPhone()->getRaw(), // todo: Супер администратор не должен видеть телефоны
							"international" => $object->getDefaultPhone()->getInternational(), // todo: Супер администратор не должен видеть телефоны
							"label" => $object->getDefaultPhone()->getLabel(),
							"country_code" => $object->getDefaultPhone()->getCountryCode(),
							"country_calling_code" => $object->getDefaultPhone()->getCountryCallingCode()
						];
				}

				// Ответственный
				$normalized["responsible"] = null;
				if ($object->getResponsible() instanceof User) {
						$normalized["responsible"] = [
							"id" => $object->getResponsible()->getId(),
							"first_name" => $object->getResponsible()->getFirstName(),
							"last_name" => $object->getResponsible()->getLastName()
						];
				}

				// Только супер администратор видит организацию
				if ($this->user->getSuperAdmin()) {
						$normalized["organization"] = null;
						if ($object->getOrganization() instanceof Organization) {
								$normalized["organization"] = [
									"id" => $object->getOrganization()->getId(),
									"name" => $object->getOrganization()->getName()
								];
						}
				}

				// Проект
				$normalized["project"] = null;
				if ($object->getProject() instanceof Project) {
						$normalized["project"] = [
							"id" => $object->getProject()->getId(),
							"name" => $object->getProject()->getName()
						];
				}

				// Телефоны
				if (in_array("phones", $context)) {
						$normalized["phones"] = [];
						if ($object->getPhones() instanceof PersistentCollection) {
								$normalized["phones"] = $object->getPhones()->map(function ($element) {
										/** @var $element ContactPhone */
										return [
											"id" => $element->getId(),
											"raw" => $element->getRaw(), // todo: Супер администратор не должен видеть телефоны
											"international" => $element->getInternational(), // todo: Супер администратор не должен видеть телефоны
											"label" => $element->getLabel(),
											"country_code" => $element->getCountryCode(),
											"country_calling_code" => $element->getCountryCallingCode()
										];
								});
						}
				}

				// Адреса электронной почты
				if (in_array("emails", $context)) {
						$normalized["emails"] = [];
						if ($object->getEmails() instanceof PersistentCollection) {
								$normalized["emails"] = $object->getEmails()->map(function ($element) {
										/** @var $element ContactEmail */
										return [
											"id" => $element->getId(),
											"label" => $element->getLabel(),
											"value" => $element->getValue() // todo: Супер администратор не должен видеть EMail
										];
								});
						}
				}

				return $normalized;
		}

		public function supportsNormalization($data, string $format = null, array $context = []): bool
		{
				return $data instanceof Contact;
		}
}
