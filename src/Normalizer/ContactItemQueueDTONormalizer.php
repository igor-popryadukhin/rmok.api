<?php


namespace App\Normalizer;


use App\DTO\ContactItemQueueDTO;
use DateTime;
use Exception;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class ContactItemQueueDTONormalizer
 *
 * @package App\Normalizer
 */
class ContactItemQueueDTONormalizer implements ContextAwareNormalizerInterface
{

    /**
     * @param ContactItemQueueDTO $object
     * @param string|null         $format
     * @param array               $context
     *
     * @return array|null
     * @throws Exception
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            "id" => $object->getId(),
            "name" => $object->getName(),
            "tz" => $object->getTimezone()->getName(),
            "weight" => $object->getWeight(),
            "color" => $object->getColor(),
            "icon" => $object->getIcon(),
        ];

        if (empty($normalized["name"])) {
            $normalized["name"] = "Без имени";
        }

        if (empty($normalized["name"])) {
            $normalized["name"] = "Без имени";
        }

        $normalized["last_status"] = null;
        if ($object->getStatusId()) {
            $normalized["last_status"]["id"] = $object->getStatusId();
            $normalized["last_status"]["name"] = $object->getStatusName();
            $normalized["last_status"]["color"] = $object->getStatusColor();
        }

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
        return $data instanceof ContactItemQueueDTO;
    }
}
