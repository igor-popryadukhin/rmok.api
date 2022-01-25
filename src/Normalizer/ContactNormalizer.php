<?php


namespace App\Normalizer;


use App\Entity as Entity;
use Exception;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactNormalizer implements ContextAwareNormalizerInterface
{
    use TraitNormalizer;

    /**
     * @param Entity\Contact     $object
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

        // Ответственный
        if (in_array("owner", $context) or key_exists("owner", $context)) {
            $normalized["owner"] = null;
            if ($object->getOwner() instanceof Entity\User) {
                $normalized["owner"] = [
                    "id" => $object->getOwner()->getId(),
                    "first_name" => $object->getOwner()->getFirstName(),
                    "last_name" => $object->getOwner()->getLastName(),
                    "full_name" => $object->getOwner()->getFullName(),
                ];
            }
        }

        // Теги
        if (in_array("tags", $context) or key_exists("tags", $context)) {
            $normalized["tags"] = $object->getTags()->map(function (Entity\ContactTag $tag) {
                return [
                    "id" => $tag->getId(),
                    "name" => $tag->getName(),
                    "color" => $tag->getColor()
                ];
            });
        }

        // Проект
        if ($this->hasContextOption("project", $context)) {
            $normalized["project"] = null;
            if ($object->getProject() instanceof Entity\Project) {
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
                        ->map(function (Entity\StatusGroup $sg) {
                            return [
                                "id" => $sg->getId(),
                                "name" => $sg->getName(),
                                "color" => $sg->getColor(),
                                "children" => $sg->getStatuses()
                                    ->map(function (Entity\Status $s) {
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

        // Контактные данные
        if (in_array("contact_details", $context)) {
            $normalized["contact_details"] = $object->getContactDetails()
                ->map(function (Entity\ContactDetails $element) {
                    return [
                        "id" => $element->getId(),
                        "value" => $element->getValue(),
                        "type" => $element->getType(),
                        "label" => $element->getLabel()
                    ];
                });
        }

        // Номер по умолчанию
        if (in_array("contact_details_default", $context)) {
            if ($object->getContactDetailsDefault() instanceof Entity\ContactDetails) {
                $normalized["contact_details_default"] = [
                    "id" => $object->getContactDetailsDefault()->getId(),
                    "value" => $object->getContactDetailsDefault()->getValue(),
                    "type" => $object->getContactDetailsDefault()->getType(),
                    "label" => $object->getContactDetailsDefault()->getLabel()
                ];
            }
        }

        // Последний установленный статус
        if (in_array("last_status", $context)) {
            $normalized["last_status"] = null;
            if ($object->getLastStatus() instanceof Entity\Status) {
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
        return $data instanceof Entity\Contact;
    }
}
