<?php


namespace Src\Validator\PropertyValidator;


use Src\Exception\Http\BadRequestException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class PropertyValidator
 * @package Src\Validator\PropertyValidator
 */
class PropertyValidator
{

	private ValidatorInterface $validator;
	private TranslatorInterface $translator;

	/**
	 * RequestValidator constructor.
	 * @param ValidatorInterface $validator
	 */
	public function __construct(ValidatorInterface $validator, TranslatorInterface $translator)
	{
		$this->validator = $validator;
		$this->translator = $translator;
	}


	/**
	 * @param array|mixed $object
	 * @param string $classSchema
	 * @param array|null $groups
	 * @param bool $raiseException
	 * @return ConstraintViolationListInterface
	 * @throws BadRequestException
	 */
    public function validate($object, string $classSchema, array $groups = null, $raiseException = false)
    {
		$class = new $classSchema();
		$cb = new ConstraintBuilder();
		$class->build($cb);

		$assertGroups = null;
		if ($groups) {
			$assertGroups = new Assert\GroupSequence($groups);
		}
        $violations = $this->validator->validate($object,
            new Assert\Collection($cb->getConstraints()),
			$assertGroups
        );

        if ($raiseException and count($violations) > 0) {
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
	 * @param $object
	 * @param string $propertyName
	 * @param array|null $groups
	 * @param bool $raiseException
	 * @return ConstraintViolationListInterface
	 * @throws BadRequestException
	 */
	public function validateProperty($object, string $propertyName, $groups = null, $raiseException = false)
	{
		$assertGroups = null;
		if ($groups) {
			$assertGroups = new Assert\GroupSequence($groups);
		}
		$violations = $this->validator->validateProperty($object, $propertyName, $assertGroups);

		if ($raiseException and count($violations) > 0) {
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
}