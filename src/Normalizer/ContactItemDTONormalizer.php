<?php


namespace Src\Normalizer;


use DateTime;
use Exception;
use Src\DTO\ContactItemDTO;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class ContactItemDTONormalizer
 *
 * @package Src\Normalizer
 */
class ContactItemDTONormalizer implements ContextAwareNormalizerInterface
{

    /**
     * @param ContactItemDTO $object
     * @param string|null    $format
     * @param array          $context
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
            "contact_name" => trim(join(" ", [$object->getFirstName(), $object->getLastName(), $object->getMiddleName()])),
            "full_name" => trim(join(" ", [$object->getFirstName(), $object->getLastName(), $object->getMiddleName()])),
            "owner" => [
                "id" => $object->getOwnerId(),
                "first_name" => $object->getOwnerFirstName(),
                "last_name" => $object->getOwnerLastName(),
                "middle_name" => $object->getOwnerMiddleName(),
                "full_name" => trim(join(" ", [$object->getOwnerFirstName(), $object->getOwnerLastName(), $object->getOwnerMiddleName()])),
            ],
            "tz" => $object->getTimezone() ?? "Europe/Moscow",
        ];

        if (empty($normalized["contact_name"])) {
            $normalized["contact_name"] = "Без имени";
        }

        if (empty($normalized["full_name"])) {
            $normalized["full_name"] = "Без имени";
        }

        $normalized["project"] = null;
        if ($object->getProjectId() ?? $object->getProjectName()) {
            $normalized["project"]["id"] = $object->getProjectId();
            $normalized["project"]["name"] = $object->getProjectName();
        }

        $normalized["last_status"] = null;
        if ($object->getLastStatusId()) {
            $normalized["last_status"]["id"] = $object->getLastStatusId();
            $normalized["last_status"]["name"] = $object->getLastStatusName();
            $normalized["last_status"]["color"] = $object->getLastStatusColor();
        }

//        else {
//            // Несуществующий статус
//            $normalized["last_status"]["id"] = 0;
//            $normalized["last_status"]["name"] = "Новый";
//            $normalized["last_status"]["color"] = "#4a99f5";
//        }

        $normalized["last_call_at"] = null;
        if ($object->getLastCallAt() instanceof DateTime) {
            $normalized["last_call_at"] = $object->getLastCallAt()->getTimestamp();
        }

        $normalized["created_at"] = null;
        if ($object->getCreatedAt() instanceof DateTime) {
            $normalized["created_at"] = $object->getCreatedAt()->getTimestamp();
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
        return $data instanceof ContactItemDTO;
    }
}
