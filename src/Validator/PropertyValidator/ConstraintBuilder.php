<?php


namespace Src\Validator\PropertyValidator;


use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;

/**
 * Class ConstraintBuilder
 * @package Src\Validator\RequestValidator
 */
class ConstraintBuilder
{
	private array $constraints = [];
	private PropertyAccessor $propertyAccess;

	public function __construct()
	{
		$this->propertyAccess = PropertyAccess::createPropertyAccessor();
	}

	/**
	 * @param string $name
	 * @param array $constraint
	 * @return ConstraintBuilder
	 */
	public function add(string $name, array $constraint)
	{
		$this->propertyAccess->setValue($this->constraints, "[$name]", $constraint);
		return $this;
	}

	/**
	 * @return array
	 */
	public function getConstraints(): array
	{
		return $this->constraints;
	}
}