<?php


namespace Src\Normalizer;

use DateTime;
use Src\Entity\ContactHistory;
use Src\Entity\Status;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class GroupNormalizer
 *
 * @package Src\Normalizer
 */

class ContactHistoryNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{

		/**
		 * @param ContactHistory $object
		 * @param string|null    $format
		 * @param array          $context
		 *
		 * @return array|null
		 */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
          "id"              		=> $object->getId(),
					"direction"       		=> $object->getDirection(),
					"status_result"    		=> $object->getStatusResult(),
					"status_color"     		=> $object->getStatusColor(),
					"comment"         		=> $object->getComment(),
					"originator"      		=> $object->getOriginator(),
					"cause"           		=> $object->getCause(),
					"audio_recording_id"	=> $object->getAudioRecordingId(),
					"type"            		=> $object->getType(),
					"target"          		=> $object->getTarget(),

          "call_start_time"   	=> $object->getCallStartTime(),
          "call_end_time"     	=> $object->getCallEndTime(),
          "session_start_time"	=> $object->getSessionStartTime(),
          "session_end_time"  	=> $object->getSessionEndTime(),
					"created_at" 					=> $object->getCreatedAt()
        ];

        $normalized["created_at"] = null;
        if ($object->getCreatedAt() instanceof DateTime){
            $normalized["created_at"] = $object->getCreatedAt()->getTimestamp();
        }

        if (in_array("status", $context) or key_exists("status", $context)) {
						$status = $object->getStatus();

						$normalized["status"] = null;
						if ($status instanceof Status){
								$normalized["status"]["id"] = $status->getId();
								$normalized["status"]["name"] = $status->getName();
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

        foreach ($keys as $key){
            if ($normalized[$key] instanceof DateTime) {
                $normalized[$key] = $normalized[$key]->getTimestamp();
            }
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
        return $data instanceof ContactHistory;
    }

		/**
		 * @return bool
		 */
		public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}
