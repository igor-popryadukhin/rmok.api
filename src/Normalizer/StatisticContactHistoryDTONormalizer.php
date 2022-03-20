<?php

namespace App\Normalizer;

use App\DTO\StatisticContactHistoryDTO;
use DateTime;
use DateTimeZone;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * StatisticContactHistoryDTONormalizer
 */
class StatisticContactHistoryDTONormalizer implements ContextAwareNormalizerInterface
{


    /**
     * @param StatisticContactHistoryDTO $object
     * @param string|null                $format
     * @param array                      $context
     *
     * @return array|null
     * @throws \Exception
     */
    public function normalize($object, string $format = null, array $context = [])
    {
        $normalized = [
            "id" => $object->getId(),
            "owner" => [
                "id" => $object->getOwnerId(),
                "first_name" => $object->getOwnerFirstName(),
                "last_name" => $object->getOwnerLastName(),
                "middle_name" => $object->getOwnerMiddleName(),
                "full_name" => trim(join(" ", [
                    $object->getOwnerLastName(),
                    $object->getOwnerFirstName(),
                    $object->getOwnerMiddleName()
                ])),
            ],
            "call_duration" => $object->getCallDuration(),
            "session_duration" => $object->getSessionDuration(),
            "listens_beeps" => $object->getListensBeeps(),
            "audio_recording_id" => $object->getAudioRecordingId(),
            "comment" => $object->getComment()
        ];

        $normalized["status"] = null;
        if ($object->getStatusId() > 0) {
            $normalized["status"] = [
                "id" => $object->getStatusId(),
                "name" => $object->getStatusName(),
                "color" => $object->getStatusColor()
            ];
        }

        $normalized["created_at"] = null;
        if ($object->getCreatedAt()) {
            if ($object->getCreatedAt() instanceof DateTime) {
                $normalized["created_at"] = $object->getCreatedAt()->getTimestamp();
            } else {
                $normalized["created_at"] = (new DateTime($object->getCreatedAt(), new DateTimeZone("utc")))
                    ->getTimestamp();
            }
        }

        $normalized["contact"] = null;
        if ($object->getContactId() > 0) {
            $normalized["contact"] = [
                "id" => $object->getContactId(),
                "first_name" => $object->getContactFirstName(),
                "last_name" => $object->getContactLastName(),
                "middle_name" => $object->getContactMiddleName(),
                "full_name" => trim(join(" ", [
                    $object->getContactLastName(),
                    $object->getContactFirstName(),
                    $object->getContactMiddleName()
                ])),
            ];

            if (empty($normalized["contact"]["full_name"])) {
                $normalized["contact"]["full_name"] = "Без имени";
            }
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
        return $data instanceof StatisticContactHistoryDTO;
    }
}