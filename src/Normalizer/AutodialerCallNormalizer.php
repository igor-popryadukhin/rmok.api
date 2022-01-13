<?php

namespace App\Normalizer;

use App\Entity\AutodialerCall;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCallNormalizer implements ContextAwareNormalizerInterface
{
    /**
     * @param             $data
     * @param string|null $format
     * @param array       $context
     *
     * @return bool
     */
    public function supportsNormalization($data, string $format = null, array $context = [])
    {
        return $data instanceof AutodialerCall;
    }

    /**
     * @param \App\Entity\AutodialerCall $object
     * @param string|null      $format
     * @param array            $context
     *
     * @return array
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        return [
            "id" => $object->getId(),
            "is_new" => $object->isNew(),
            "contact_name" => $object->getContact()->getFullName(),
            "contact" => [
                "id" => $object->getContact()->getId(),
                "first_name" => $object->getContact()->getFirstName(),
                "last_name" => $object->getContact()->getLastName(),
                "middle_name" => $object->getContact()->getMiddleName(),
                "full_name" => $object->getContact()->getFullName(),
                "tz" => $object->getContact()->getTimezone()?->getName()
            ],
            "last_status" => $object->getContact()->getLastStatus(),
            "is_calling" => $object->isIsCalling(),
            "progress" => $object->getProgress(),
            "attempts_left" => $object->getAttemptsLeft(),
            "last_call_at" => $object->getLastCallAt(),
            "next_call_at" => $object->getNextCallInAt(),
            "created_at" => $object->getCreatedAt(),
        ];
    }
}