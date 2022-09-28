<?php

namespace App\Normalizer;

use App\DBAL\TaskStateType;
use App\Entity\Contact;
use App\Entity\ContactHistory;
use App\Entity\Status;
use App\Entity\Task;
use App\Entity\User;
use DateTime;
use Exception;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class TaskNormalizer.
 */
class TaskNormalizer implements NormalizerInterface
{
    /**
     * @param Task $object
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        $normalized = [
            'id' => $object->getId(),
            'type' => $object->getType(),
            'planned_for' => $object->getPlannedFor(),
            'description' => $object->getDescription(),
            'state' => $object->getState(),
            'created_at' => $object->getCreatedAt(),
            'updated_at' => $object->getUpdatedAt(),
        ];

        if ($object->getContact() instanceof Contact) {
            try {
                $normalized['contact'] = [
                    'id' => $object->getContact()->getId(),
                    'first_name' => $object->getContact()->getFirstName(),
                    'last_name' => $object->getContact()->getLastName(),
                    'middle_name' => $object->getContact()->getMiddleName(),
                    'city' => $object->getContact()->getCity(),
                    'created_at' => $object->getContact()->getCreatedAt(),
                ];

                $normalized['contact']['last_status'] = null;
                $lastHistory = $object->getContact()->getHistory()->last();
                $lastStatus = null;
                if ($lastHistory instanceof ContactHistory) {
                    $lastStatus = $lastHistory->getStatus();
                }

                if ($lastStatus instanceof Status) {
                    $normalized['contact']['last_status'] = $lastStatus;
                }
            } catch (Exception $exception) {
                $normalized['contact'] = null;
            }
        }

        $normalized['owner'] = null;
        if ($object->getOwner() instanceof User) {
            try {
                $normalized['owner'] = [
                    'id' => $object->getOwner()->getId(),
                    'first_name' => $object->getOwner()->getFirstName(),
                    'last_name' => $object->getOwner()->getLastName(),
                    'middle_name' => $object->getOwner()->getMiddleName(),
                ];
            } catch (Exception $exception) {
                $normalized['owner'] = null;
            }
        }

        $normalized['author'] = null;
        try {
            if ($object->getAuthor() instanceof User) {
                $normalized['author'] = [
                    'id' => $object->getAuthor()->getId(),
                    'first_name' => $object->getAuthor()->getFirstName(),
                    'last_name' => $object->getAuthor()->getLastName(),
                    'middle_name' => $object->getAuthor()->getMiddleName(),
                ];
            }
        } catch (Exception $exception) {
            $normalized['author'] = null;
        }

        $dateTime = new DateTime();

        // Постобработка
        $normalized['expired'] = false;

        if ($normalized['planned_for'] < $dateTime->getTimestamp() and TaskStateType::PENDING === $normalized['state']) {
            $normalized['expired'] = true;
        }

        return $normalized;
    }

    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Task;
    }
}
