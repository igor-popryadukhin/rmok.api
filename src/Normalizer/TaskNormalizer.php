<?php


namespace Src\Normalizer;


use DateTime;
use Exception;
use Src\DBAL\TaskStateType;
use Src\Entity\Contact;
use Src\Entity\ContactHistory;
use Src\Entity\Status;
use Src\Entity\Task;
use Src\Entity\User;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class TaskNormalizer
 *
 * @package Src\Normalizer
 */
class TaskNormalizer implements ContextAwareNormalizerInterface
{

    /**
     * @param Task        $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        $normalized = [
            "id" => $object->getId(),
            "type" => $object->getType(),
            "planned_for" => $object->getPlannedFor(true),
            "description" => $object->getDescription(),
            "state" => $object->getState(),
            "created_at" => $object->getCreatedAt(true),
            "updated_at" => $object->getUpdatedAt(true)
        ];

        if ($object->getContact() instanceof Contact) {
            try {
                $normalized["contact"] = [
                    "id" => $object->getContact()->getId(),
                    "first_name" => $object->getContact()->getFirstName(),
                    "last_name" => $object->getContact()->getLastName(),
                    "middle_name" => $object->getContact()->getMiddleName(),
                    "city" => $object->getContact()->getCity(),
                    "created_at" => $object->getContact()->getCreatedAt(true),
                ];

                $normalized["contact"]["last_status"] = null;
                $lastHistory = $object->getContact()->getHistory()->last();
                $lastStatus = null;
                if ($lastHistory instanceof ContactHistory) {
                    $lastStatus = $lastHistory->getStatus();
                }

                if ($lastStatus instanceof Status) {
                    $normalized["contact"]["last_status"] = $lastStatus;
                }
            } catch (Exception $exception) {
                $normalized["contact"] = null;
            }
        }

        $normalized["owner"] = null;
        if ($object->getOwner() instanceof User) {
            try {
                $normalized["owner"] = [
                    "id" => $object->getOwner()->getId(),
                    "first_name" => $object->getOwner()->getFirstName(),
                    "last_name" => $object->getOwner()->getLastName(),
                    "middle_name" => $object->getOwner()->getMiddleName()
                ];
            } catch (Exception $exception) {
                $normalized["owner"] = null;
            }
        }

        $normalized["author"] = null;
        try {
            if ($object->getAuthor() instanceof User) {
                $normalized["author"] = [
                    "id" => $object->getAuthor()->getId(),
                    "first_name" => $object->getAuthor()->getFirstName(),
                    "last_name" => $object->getAuthor()->getLastName(),
                    "middle_name" => $object->getAuthor()->getMiddleName()
                ];
            }
        } catch (Exception $exception) {
            $normalized["author"] = null;
        }

        $dateTime = new DateTime();

        // Постобработка
        $normalized["expired"] = false;

        if ($normalized["planned_for"] < $dateTime->getTimestamp() and $normalized["state"] === TaskStateType::PENDING) {
            $normalized["expired"] = true;
        }

        return $normalized;
    }

    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Task;
    }
}
