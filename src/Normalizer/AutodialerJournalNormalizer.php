<?php

namespace App\Normalizer;

use App\Entity\AutodialerJournal;
use DateTime;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerJournalNormalizer implements NormalizerInterface
{
    /**
     * @param $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof AutodialerJournal;
    }

    /**
     * @param AutodialerJournal $object
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        return [
            'id' => $object->getId(),
            'originator' => [
                'id' => $object->getOwner()->getId(),
                'first_name' => $object->getOwner()->getFirstName(),
                'last_name' => $object->getOwner()->getLastName(),
                'middle_name' => $object->getOwner()->getMiddleName(),
                'full_name' => $object->getOwner()->getFullName(),
                'abbreviation_name' => $object->getOwner()->getAbbreviation(),
            ],
            'action_text' => $object->getText(),
            'created_at' => $object->getCreatedAt()->format(DateTime::ATOM),
        ];
    }
}
