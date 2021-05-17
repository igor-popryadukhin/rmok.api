<?php


namespace Src\Validator\PropertyValidator;

/**
 * Interface ConstraintInterface
 *
 * @package Src\Validator\PropertyValidator
 */
interface ConstraintInterface
{
    public function build(ConstraintBuilder $builder, $options = null);
}