<?php

namespace App\Normalizer;

use App\Entity\AutodialerCall;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCallNormalizer implements NormalizerInterface
{
    /**
     * @param $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof AutodialerCall;
    }

    /**
     * @param \App\Entity\AutodialerCall $object
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        return [
            'id' => $object->getId(),
            'contact_name' => $object->getContact()->getFullName(),
            'contact' => [
                'id' => $object->getContact()->getId(),
                'first_name' => $object->getContact()->getFirstName(),
                'last_name' => $object->getContact()->getLastName(),
                'middle_name' => $object->getContact()->getMiddleName(),
                'full_name' => $object->getContact()->getFullName(),
                'tz' => $object->getContact()->getTimezone()?->getName(),
            ],
            'last_status' => $object->getContact()->getLastStatus(),
            'is_calling' => $object->isIsCalling(),
            'progress' => $object->getProgress(),
            'attempts_left' => $object->getAttemptsLeft(),
            'last_call_at' => $object->getLastCallAt(),
            'next_call_at' => $object->getNextCallInAt(),
            'created_at' => $object->getCreatedAt(),
        ];
    }
}
