<?php


namespace Src\Normalizer;


/**
 * Trait TraitNormalizer
 *
 * @package Src\Normalizer
 */
trait TraitNormalizer
{
    /**
     * @param string $name
     * @param        $context
     *
     * @return bool
     */
    private function hasContextOption(string $name, array $context): bool
    {
        return in_array($name, $context) || array_key_exists($name, $context);
    }
}