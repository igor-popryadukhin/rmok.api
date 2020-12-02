<?php


namespace Src\Service;


use Src\Exception\Http\BadRequestException;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class RequestValidator
 * @package Src\Service
 */
class RequestValidator
{

	private ValidatorInterface $validator;
	private array $constraints;
	private array $groups = [
		"Default",
		"custom"
	];
	private TranslatorInterface $translator;

	/**
	 * RequestValidator constructor.
	 * @param ValidatorInterface $validator
	 * @param TranslatorInterface $translator
	 */
	public function __construct(ValidatorInterface $validator, TranslatorInterface $translator)
	{
		$this->validator = $validator;
		$this->translator = $translator;
	}

	/**
	 * @param InputBag|ParameterBag $input
	 * @param bool $raiseException
	 * @throws BadRequestException
	 */
	public function validate($input, $raiseException = false)
	{
		$violations = $this->validator->validate($input->all(),
			new Assert\Collection($this->constraints),
			new Assert\GroupSequence($this->groups)
		);

		if ($raiseException && count($violations) > 0) {
			$errors = [];
			foreach ($violations as $violation) {
				$errors[] = [
					"property_name" => $violation->getPropertyPath(),
					"message" => $violation->getMessage()
				];
			}
			throw new BadRequestException(
				$this->translator->trans("Bad request."),
				"bad_request",
				$errors
			);
		}
		return $violations;
	}

	/**
	 * @param string $name
	 * @param $constraint
	 */
	public function addConstraint(string $name, $constraint)
	{
		$this->constraints[$name] = $constraint;
	}

	/**
	 * @param array $groups
	 */
	public function setGroups(array $groups): void
	{
		$this->groups = $groups;
	}
}