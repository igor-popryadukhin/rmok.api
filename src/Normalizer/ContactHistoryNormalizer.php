<?php


namespace Src\Normalizer;

use DateTime;
use Exception;
use Src\Entity as Entity;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class GroupNormalizer
 *
 * @package Src\Normalizer
 */
class ContactHistoryNormalizer implements ContextAwareNormalizerInterface
{

    /**
     *  Контекст
     */
    private array $context;

    /**
     * @param Entity\ContactHistory $object
     * @param string|null    $format
     * @param array          $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $this->context = $context;

        $normalized = [
            "id" => $object->getId(),
            "direction" => $object->getDirection(),
            "status_result" => $object->getStatusResult(),
            "status_color" => $object->getStatusColor(),
            "comment" => $object->getComment(),
            "originator" => $object->getOriginator(),
            "cause" => $object->getCause(),
            "audio_recording_id" => $object->getAudioRecordingId(),
            "type" => $object->getType(),
            "target" => $object->getTarget(),
            "call_start_time" => $object->getCallStartTime(),
            "call_end_time" => $object->getCallEndTime(),
            "session_start_time" => $object->getSessionStartTime(),
            "session_end_time" => $object->getSessionEndTime(),
            "created_at" => $object->getCreatedAt()
        ];


        // Создатель исторической записи
//        $normalized["creator"] = null;
//        try {
//            if ($object->getCreator() instanceof Entity\User) {
//                $normalized["creator"]["id"] = $object->getCreator()->getId();
//                $normalized["creator"]["first_name"] = $object->getCreator()->getFirstName();
//                $normalized["creator"]["last_name"] = $object->getCreator()->getLastName();
//                $normalized["creator"]["middle_name"] = $object->getCreator()->getMiddleName();
//                $normalized["creator"]["is_deleted"] = $object->getCreator()->isDeletedAt();
//            }
//        } catch (Exception $exception) {
//            $normalized["creator"] = null;
//        }

        $normalized["owner"] = null;
        try {
            $owner = $object->getOwner();
            if ($owner instanceof Entity\User) {
                $normalized["owner"]["id"] = $owner->getId();
                $normalized["owner"]["first_name"] = $owner->getFirstName();
                $normalized["owner"]["last_name"] = $owner->getLastName();
                $normalized["owner"]["middle_name"] = $owner->getMiddleName();
                $normalized["owner"]["full_name"] = $owner->getFullName();
            }
        } catch (Exception $exception) {
            $normalized["owner"] = null;
        }

        if ($this->hasContextOption("status")) {
            $status = $object->getStatus();

            $normalized["status"] = null;
            try {
                if ($status instanceof Entity\Status) {
                    $normalized["status"]["id"] = $status->getId();
                    $normalized["status"]["name"] = $status->getName();
                    $normalized["status"]["color"] = $status->getGroup()->getColor();
                }
            } catch (Exception $exception) {
                $normalized["status"] = null;
            }
        }

        if ($this->hasContextOption("contact")) {
            $contact = $object->getContact();

            $normalized["contact"] = null;
            if ($contact instanceof Entity\Contact) {
                $normalized["contact"]["id"] = $contact->getId();
                $normalized["contact"]["owner_id"] = $contact->getOwner()->getId();
                $normalized["contact"]["first_name"] = $contact->getFirstName();
                $normalized["contact"]["last_name"] = $contact->getLastName();
                $normalized["contact"]["middle_name"] = $contact->getMiddleName();
                $normalized["contact"]["name"] = $contact->getFullName();
                $normalized["contact"]["full_name"] = $contact->getFullName();
                $normalized["contact"]["city"] = $contact->getCity();
            }
        }

        // Проект
        if ($this->hasContextOption("project")) {
            $project = $object->getProject();

            $normalized["project"] = null;
            try {
                if ($project instanceof Entity\Project) {
                    $normalized["project"]["id"] = $project->getId();
                    $normalized["project"]["name"] = $project->getName();
                    $normalized["project"]["description"] = $project->getDescription();
                    $normalized["project"]["statuses"] = $project->getStatuses()
                        ->map(function (Entity\StatusGroup $statusGroup) {
                            return [
                                "id" => $statusGroup->getId(),
                                "name" => $statusGroup->getName(),
                                "color" => $statusGroup->getColor(),
                                "children" => $statusGroup->getStatuses(),
                            ];
                        });
                }
            } catch (Exception $exception) {
                $normalized["contact"] = null;
            }
        }

        // converting to timestamp
        $keys = [
            "call_start_time",
            "call_end_time",
            "session_start_time",
            "session_end_time",
            "created_at"
        ];

        foreach ($keys as $key) {
            if ($normalized[$key] instanceof DateTime) {
                $normalized[$key] = $normalized[$key]->getTimestamp();
            }
        }

        $normalized["call_duration"] = (int)$normalized["call_end_time"] - (int)$normalized["call_start_time"];

        $normalized["session_duration"] = (int)$normalized["session_end_time"] - (int)$normalized["session_start_time"];

        return $normalized;
    }

    /**
     * Проверка опции/параметра в контексте
     *
     * @param string $name
     *
     * @return bool
     */
    private function hasContextOption(string $name): bool
    {
        return in_array($name, $this->context) || array_key_exists($name, $this->context);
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
        return $data instanceof Entity\ContactHistory;
    }
}
