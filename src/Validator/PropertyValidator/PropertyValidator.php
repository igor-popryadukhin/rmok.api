<?php


namespace Src\Validator\PropertyValidator;


use Src\Exception\Http\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class PropertyValidator
 *
 * @package Src\Validator\PropertyValidator
 */
class PropertyValidator
{

		private ValidatorInterface $validator;
		private TranslatorInterface $translator;
		private ?Request $request;

		/**
		 * RequestValidator constructor.
		 *
		 * @param ValidatorInterface $validator
		 * @param TranslatorInterface $translator
		 * @param RequestStack $requestStack
		 */
		public function __construct(ValidatorInterface $validator, TranslatorInterface $translator, RequestStack $requestStack)
		{
				$this->request = $requestStack->getCurrentRequest();
				$this->validator = $validator;
				$this->translator = $translator;
		}


		/**
		 * @param array|mixed $object
		 * @param string|array $constraints Имя класса реализующего ConstraintInterface или массив constraints
		 * @param array|null $groups
		 * @param bool $raiseException
		 * @param string|null $message Строка сообщения, которая будет добавлена при генерации исключения.
		 *
		 * @return ConstraintViolationListInterface
		 * @throws BadRequestException
		 */
		public function validate($object, $constraints, array $groups = null, $raiseException = false, ?string $message = null): ConstraintViolationListInterface
		{
				$assertGroups = null;
				if ($groups) {
						$assertGroups = new Assert\GroupSequence($groups);
				}

				if (is_array($constraints)) {
						$violations = $this->validator->validate($object,
							new Assert\Collection($constraints),
							$assertGroups
						);
				} else {
						$class = new $constraints();
						$cb = new ConstraintBuilder();
						$class->build($cb);

						$violations = $this->validator->validate($object,
							new Assert\Collection($cb->getConstraints()),
							$assertGroups
						);
				}

				if ($raiseException and count($violations) > 0) {
						$errors = [];
						foreach ($violations as $violation) {
								$errors[] = [
									"property_name" => $violation->getPropertyPath(),
									"value" => $violation->getInvalidValue(),
									"message" => $violation->getMessage(),
									"code" => $violation->getCode()
								];
						}
						throw new BadRequestException(
							$this->translator->trans($message ?? "Bad request.", [], null, $this->request->getLocale()),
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
		 *
		 * @return ConstraintViolationListInterface
		 * @throws BadRequestException
		 */
		public function validateProperty($object, string $propertyName, $groups = null, $raiseException = false): ConstraintViolationListInterface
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

		/**
		 * @param $object
		 * @param null $constraints
		 * @param array|null $groups
		 * @param false $raiseException
		 * @param string|null $message
		 *
		 * @return ConstraintViolationListInterface
		 * @throws BadRequestException
		 */
		public function validateEntity($object, $constraints = null, array $groups = null, $raiseException = false, ?string $message = null): ConstraintViolationListInterface
		{
				$violations = $this->validator->validate($object, $constraints, $groups);

				if ($raiseException and count($violations) > 0) {
						$errors = [];
						foreach ($violations as $violation) {
								$errors[] = [
									"property_name" => $violation->getPropertyPath(),
									"value" => $violation->getInvalidValue(),
									"message" => $violation->getMessage(),
									"code" => $violation->getCode()
								];
						}
						throw new BadRequestException(
							$this->translator->trans($message ?? "Bad request.", [], null, $this->request->getLocale()),
							"bad_request",
							$errors
						);
				}
				return $violations;
		}

}