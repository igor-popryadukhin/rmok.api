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
	 * @param array|mixed $input
	 * @param string $classSchema
	 * @param bool $raiseException
	 * @return ConstraintViolationListInterface
	 * @throws BadRequestException
	 */
    public function validate($input, string $classSchema, $raiseException = false)
    {
		$class = new $classSchema();
		$cb = new ConstraintBuilder();
		$class->build($cb);

        $violations = $this->validator->validate($input,
            new Assert\Collection($cb->getConstraints())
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
}