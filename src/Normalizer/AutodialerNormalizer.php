<?php

namespace App\Normalizer;

use App\Entity\Autodialer;
use App\Entity\AutodialerCallResultProcessingRule;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerNormalizer implements ContextAwareNormalizerInterface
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
        return $data instanceof Autodialer;
    }

    /**
     * @param Autodialer  $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        return [
            "id" => $object->getProject()->getId(),
            "name" => $object->getProject()->getName(),
            "status" => $object->getStatus(),
            "mode" => $object->getMode(),
            "repeat_call_settings" => $object->getCallsProcessingrules()
                ->map(function (AutodialerCallResultProcessingRule $e) {
                return [
                    "id" => $e->getId(),
                    "action" => $e->getAction(),
                    "attempts" => $e->getAttempts(),
                    "interval" => $e->getInterval(),
                    "status_code" => $e->getSystemStatusCode()->getCode(),
                    "status_name" => $e->getSystemStatusCode()->getName(),
                ];
            }),
        ];
    }
}