<?php


namespace Src\Controller\Open;


use Exception;
use libphonenumber\PhoneNumberUtil;
use Src\Classes\AbstractController;
use Src\Exception\Http\BadRequestException;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Class OperatorQueue
 *
 * @package Src\Controller\Open
 */
class OperatorQueue extends AbstractController
{
		/**
		 * Asterisk запрашивает свободных операторов, для того, что бы перенаправить звонок нужному оператору
		 *
		 * @Route(
		 *   path="/operators/free",
		 *   methods={"POST"}
		 * )
		 * @param Request $request
		 * @param PropertyValidator $propertyValidator
		 *
		 * @return JsonResponse
		 * @throws BadRequestException
		 */
		public function operatorsFree(
			Request $request,
			PropertyValidator $propertyValidator
		): JsonResponse
		{
				$propertyValidator->validate($request->request->all(), [
					"number_source" => [
						new Assert\NotBlank(),
						new Assert\Callback([
							"callback" => function ($object, ExecutionContextInterface $context)
							{
									if (!$this->ValidatePhoneNumber($object)) {
											$context
												->buildViolation("Invalid number format")
												->addViolation();
									}
							}
						])
					]
				], null, true);

				return $this->json([
					"destination_numbers" => ["1001", "1101", "1100", "1102", "1103", "1104"]
				]);
		}


		/**
		 * @param string $text
		 * @param string $defaultRegion
		 *
		 * @return bool
		 */
		private function ValidatePhoneNumber(string $text, $defaultRegion = "RU"): bool {
				$util = PhoneNumberUtil::getInstance();
				try {
						return $util->isValidNumber($util->parse($text, $defaultRegion));
				} catch (Exception $exception) {
						return false;
				}
		}
}