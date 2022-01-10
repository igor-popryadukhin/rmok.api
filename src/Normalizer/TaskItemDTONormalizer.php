<?php

namespace App\Normalizer;

use DateTime;
use App\DTO\TaskItemDTO;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 *
 */
class TaskItemDTONormalizer implements ContextAwareNormalizerInterface
{


    /**
     * @param TaskItemDTO $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = [])
    {
        $normalized = [
            "id" => $object->getId(),
            "state" => $object->getState(),
            "type" => $object->getType(),
            "owner" => [
                "id" => $object->getOwnerId(),
                "first_name" => $object->getOwnerFirstName(),
                "last_name" => $object->getOwnerLastName(),
                "middle_name" => $object->getOwnerMiddleName(),
                "full_name" => trim(join(" ", [$object->getOwnerFirstName(), $object->getOwnerLastName(), $object->getOwnerMiddleName()])),
            ],
            "author" => [
                "id" => $object->getAuthorId(),
                "first_name" => $object->getAuthorFirstName(),
                "last_name" => $object->getAuthorLastName(),
                "middle_name" => $object->getAuthorMiddleName(),
                "full_name" => trim(join(" ", [$object->getAuthorFirstName(), $object->getAuthorLastName(), $object->getAuthorMiddleName()])),
            ],
            "description" => $object->getDescription(),
            "created_at" => $object->getCreatedAt(),
        ];

        $normalized["contact"] = null;
        if ($object->getContactId() > 0) {
            $normalized["contact"] = [
                "id" => $object->getContactId(),
                "first_name" => $object->getContactFirstName(),
                "last_name" => $object->getContactLastName(),
                "middle_name" => $object->getContactMiddleName(),
                "full_name" => $object->getContactFullName(),
            ];

            $normalized["contact"]["status"] = null;
            if ($object->getContactStatusId() > 0) {
                $normalized["contact"]["status"] = [
                    "id" => $object->getContactStatusId(),
                    "name" => $object->getContactStatusName(),
                    "color" => $object->getContactStatusColor()
                ];
            }
        }

        if  ($object->getPlannedFor() instanceof DateTime) {
            $normalized["planned_for"] = $object->getPlannedFor();
        }

        if  ($object->getCreatedAt() instanceof DateTime) {
            $normalized["created_at"] = $object->getCreatedAt();
        }

        return $normalized;
    }

    /**
     * @param             $data
     * @param string|null $format
     * @param array       $context
     *
     * @return bool
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof TaskItemDTO;
    }
}