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

        if (in_array("contact", $context) or key_exists("contact", $context)) {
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

                    if (isset($context["contact"])) {
                        if (is_array($context["contact"])) {
                            if (in_array("last_status", $context["contact"])) {
                                $normalized["contact"]["last_status"] = null;
                                if ($object->getContact() instanceof Contact) {
                                    $lastHistory = $object->getContact()->getHistory()->last();

                                    $lastStatus = null;
                                    if ($lastHistory instanceof ContactHistory) {
                                        $lastStatus = $lastHistory->getStatus();
                                    }

                                    if ($lastStatus instanceof Status) {
                                        $normalized["contact"]["last_status"] = $lastStatus;
                                    }
                                }
                            }
                        }
                    }
                } catch (Exception $exception) {
                    $normalized["contact"] = null;
                }
            }
        }

        if (in_array("performer", $context)) {
            $normalized["performer"] = null;
            if ($object->getPerformer() instanceof User) {
                try {
                    $normalized["performer"] = [
                        "id" => $object->getPerformer()->getId(),
                        "first_name" => $object->getPerformer()->getFirstName(),
                        "last_name" => $object->getPerformer()->getLastName(),
                        "middle_name" => $object->getPerformer()->getMiddleName()
                    ];
                } catch (Exception $exception) {
                    $normalized["performer"] = null;
                }
            }
        }

        if (in_array("author", $context)) {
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
