<?php


namespace App\Normalizer;


use App\Entity\Contact;
use App\Entity\ContactEmail;
use App\Entity\ContactHistory;
use App\Entity\ContactPhone;
use App\Entity\ContactTag;
use App\Entity\Project;
use App\Entity\Scenario;
use App\Entity\Status;
use App\Entity\StatusGroup;
use App\Entity\User;
use Doctrine\ORM\PersistentCollection;
use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 * Class ContactNormalizer
 *
 * @package App\Normalizer
 */
class ContactNormalizer implements ContextAwareNormalizerInterface
{
    use TraitNormalizer;

    private ?User $user;
    private Security $security;
    private LoggerInterface $logger;
    private ObjectNormalizer $normalizer;

    /**
     * ProjectNormalizer constructor.
     *
     * @param Security         $security
     * @param LoggerInterface  $logger
     * @param ObjectNormalizer $normalizer
     */
    public function __construct(Security $security, LoggerInterface $logger, ObjectNormalizer $normalizer)
    {
        $this->security = $security;
        $this->user = $security->getUser();
        $this->logger = $logger;
        $this->normalizer = $normalizer;
    }

    /**
     * @param Contact     $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     * @throws Exception
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            "id" => $object->getId(),
            "first_name" => $object->getFirstName(),
            "last_name" => $object->getLastName(),
            "middle_name" => $object->getMiddleName(),
            "contact_name" => $object->getFullName(),
            "full_name" => $object->getFullName(),
            "city" => $object->getCity(),
            "region" => $object->getRegion(),
            "address" => $object->getAddress(),
            "notes" => $object->getNotes(),
            "last_call_at" => $object->getLastCallAt(), // Последний звонок (unixtime)
            "created_at" => $object->getCreatedAt(),
            "tz" => $object->getTimezone()?->getName()
        ];

        // Номер телефона по умолчанию.
        if ($this->hasContextOption("default_phone", $context)) {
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
            } else {
                // Если не выбран по умолчанию, то выбираем первый из списка
                $phoneFirst = $object->getPhones()->first();
                if ($phoneFirst instanceof ContactPhone) {
                    $normalized["default_phone"] = [
                        "id" => $phoneFirst->getId(),
                        "raw" => $phoneFirst->getRaw(), // todo: Супер администратор не должен видеть телефоны
                        "international" => $phoneFirst->getInternational(), // todo: Супер администратор не должен видеть телефоны
                        "label" => $phoneFirst->getLabel(),
                        "country_code" => $phoneFirst->getCountryCode(),
                        "country_calling_code" => $phoneFirst->getCountryCallingCode()
                    ];
                }
            }
        }

        // Ответственный
        if (in_array("owner", $context) or key_exists("owner", $context)) {
            $normalized["owner"] = null;
            try {
                if ($object->getOwner() instanceof User) {
                    $normalized["owner"] = [
                        "id" => $object->getOwner()->getId(),
                        "first_name" => $object->getOwner()->getFirstName(),
                        "last_name" => $object->getOwner()->getLastName(),
                        "full_name" => $object->getOwner()->getFullName(),
                    ];
                }
            } catch (Exception $exception) {
                $normalized["owner"] = null;
            }
        }

        // Теги
        if (in_array("tags", $context) or key_exists("tags", $context)) {
            $normalized["tags"] = [];
            try {
                if ($object->getOwner() instanceof User) {
                    $normalized["tags"] = $object->getTags()->map(function (ContactTag $tag) {
                        return [
                            "id" => $tag->getId(),
                            "name" => $tag->getName(),
                            "color" => $tag->getColor()
                        ];
                    });
                }
            } catch (Exception $exception) {
                $this->logger->critical($exception->getMessage());
                $normalized["tags"] = [];
            }
        }

        // Проект
        if ($this->hasContextOption("project", $context)) {
            $normalized["project"] = null;
            if ($object->getProject() instanceof Project) {
                $normalized["project"] = [
                  "id" => $object->getProject()->getId(),
                  "name" => $object->getProject()->getName()
                ];

                if ($this->hasContextOption("scenario", $context["project"] ?? [])) {
                    $normalized["project"]["scenario"] = $object->getProject()->getScenario();
                }

                if ($this->hasContextOption("statuses", $context["project"] ?? [])) {
                    $normalized["project"]["statuses"] = $object->getProject()
                        ->getStatuses()
                        ->map(function (StatusGroup $sg) {
                            return [
                                "id" => $sg->getId(),
                                "name" => $sg->getName(),
                                "color" => $sg->getColor(),
                                "children" => $sg->getStatuses()
                                    ->map(function (Status $s) {
                                        return [
                                            "id" => $s->getId(),
                                            "name" => $s->getName(),
                                        ];
                                    }),
                            ];
                        });
                }
            }
        }

        // Сценарий
        if ($this->hasContextOption("scenario", $context)) {
            $normalized["scenario"] = null;
            if ($object->getScenario() instanceof Scenario) {
                $normalized["scenario"] = [
                  "id" => $object->getScenario()->getId(),
                  "name" => $object->getScenario()->getName(),
                  "content" => $object->getScenario()->getContent()
                ];
            }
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

        // Дата последнего звонка
        if (in_array("last_used_at", $context)) {
            $normalized["last_used_at"] = null;
            if ($object->getHistory() instanceof PersistentCollection) {
                /** @var ContactHistory $lastHistory */
                $lastHistory = $object->getHistory()->last();
                if ($lastHistory instanceof ContactHistory) {
                    $normalized["last_used_at"] = $lastHistory->getCreatedAt(true);
                }
            }
        }

        // Последний установленный статус
        if (in_array("last_status", $context)) {
            $normalized["last_status"] = null;
            try {
                if ($object->getLastStatus() instanceof Status) {
                    $normalized["last_status"] = $object->getLastStatus();
                }
            } catch (Exception $exception) {
                $normalized["last_status"] = null;
            }
        }

        return $normalized;
    }


    /**
     * @param mixed       $data
     * @param string|null $format
     * @param array       $context
     *
     * @return bool
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Contact;
    }
}
