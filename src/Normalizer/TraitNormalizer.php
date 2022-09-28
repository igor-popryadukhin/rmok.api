<?php

namespace App\Normalizer;

/**
 * Trait TraitNormalizer.
 */
trait TraitNormalizer
{
    /**
     * @param $context
     */
    private function hasContextOption(string $name, array $context): bool
    {
        return in_array($name, $context) || array_key_exists($name, $context);
    }
}
