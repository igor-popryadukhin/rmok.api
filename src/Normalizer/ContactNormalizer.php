<?php


namespace Src\Normalizer;


use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\PersistentCollection;
use Exception;
use Psr\Log\LoggerInterface;
use Src\Entity\Contact;
use Src\Entity\ContactEmail;
use Src\Entity\ContactHistory;
use Src\Entity\ContactPhone;
use Src\Entity\ContactTag;
use Src\Entity\Organization;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Entity\StatusGroup;
use Src\Entity\User;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use function Aws\map;

/**
 * Class ContactNormalizer
 *
 * @package Src\Normalizer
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
            "city" => $object->getCity(),
            "region" => $object->getRegion(),
            "address" => $object->getAddress(),
            "notes" => $object->getNotes(),
            "last_call_at" => $object->getLastCallAt(true), // Последний звонок (unixtime)
            "created_at" => $object->getCreatedAt(true),
            "tz" => "Europe/Moscow" // Default
        ];

        // Номер телефона по умолчанию.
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

        // Ответственный
        if (in_array("responsible", $context) or key_exists("responsible", $context)) {
            $normalized["responsible"] = null;
            try {
                if ($object->getOwner() instanceof User) {
                    $normalized["responsible"] = [
                        "id" => $object->getOwner()->getId(),
                        "first_name" => $object->getOwner()->getFirstName(),
                        "last_name" => $object->getOwner()->getLastName()
                    ];
                }
            } catch (Exception $exception) {
                $this->logger->critical($exception->getMessage());
                $normalized["responsible"] = null;
            }
        }

        // Теги
        if (in_array("tags", $context) or key_exists("responsible", $context)) {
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

        // Только супер администратор видит организацию
        if ($this->user->isSuperAdmin()) {
            if (in_array("organization", $context) or key_exists("organization", $context)) {
                $normalized["organization"] = null;
                if ($object->getOrganization() instanceof Organization) {
                    $normalized["organization"] = [
                        "id" => $object->getOrganization()->getId(),
                        "name" => $object->getOrganization()->getName()
                    ];
                }
            }
        }

        // Проект
        if ($this->hasContextOption("project", $context)) {
            $normalized["project"] = null;
            try {
                if ($object->getProject() instanceof Project) {

                    $attributes = [
                        "id",
                        "name",
                        "description",
                        "createdAt",
                    ];

                    if ($this->hasContextOption("statuses", $context["project"] ?? [])) {
                        $attributes = array_merge($attributes, ["statuses"]);
                    }

                    $normalized["project"] = $this->normalizer->normalize($object->getProject(), null, [
                        AbstractNormalizer::ATTRIBUTES => $attributes,
                        AbstractNormalizer::CALLBACKS => [
                            "statuses" => function ($inner) use ($context) {
                                if ($inner instanceof PersistentCollection) {
                                    return array_map(function (StatusGroup $statusGroup) {
                                        return [
                                            "id" => $statusGroup->getId(),
                                            "name" => $statusGroup->getName(),
                                            "color" => $statusGroup->getColor(),
                                            "children" => array_map(function (Status $s) {
                                                return [
                                                    "id" => $s->getId(),
                                                    "name" => $s->getName(),
                                                ];
                                            }, $statusGroup->getStatuses()->toArray())
                                        ];
                                    }, $inner->toArray());
                                }

                                return [];
                            }
                        ]
                    ]);
                }
            } catch (Exception $exception) {
                $this->logger->critical($exception->getMessage());
                $normalized["project"] = null;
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
            $normalized[" last_used_at"] = null;
            if ($object->getHistory() instanceof PersistentCollection) {
                /** @var ContactHistory $lastHistory */
                $lastHistory = $object->getHistory()->last();
                if ($lastHistory instanceof ContactHistory) {
                    $normalized[" last_used_at"] = $lastHistory->getCreatedAt(true);
                }
            }
        }

        // Последний установленный статус
        if (in_array("last_status", $context)) {
            $normalized["last_status"] = null;
            if ($object->getLastStatus() instanceof Status) {
                $normalized["last_status"] = $object->getLastStatus();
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
