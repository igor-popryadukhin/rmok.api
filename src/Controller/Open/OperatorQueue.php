<?php


namespace App\Controller\Open;


use Doctrine\ORM\NonUniqueResultException;
use Exception;
use libphonenumber\PhoneNumberUtil;
use App\Classes\AbstractController;
use App\Entity\Contact;
use App\Entity\User;
use App\Entity\UserPBXConfig;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\UnprocessableEntity;
use App\Repository\ContactHistoryRepository;
use App\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Class OperatorQueue
 *
 * @package App\Controller\Open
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
     * @param Request                  $request
     * @param PropertyValidator        $propertyValidator
     * @param ContactHistoryRepository $contactHistoryRepository
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws NonUniqueResultException
     * @throws UnprocessableEntity
     */
    public function operatorsFree(
        Request $request,
        PropertyValidator $propertyValidator,
        ContactHistoryRepository $contactHistoryRepository
    ): JsonResponse
    {
        $propertyValidator->validate($request->request->all(), [
            "number_source" => [
                new Assert\NotBlank(),
                new Assert\Callback([
                    "callback" => function ($object, ExecutionContextInterface $context) {
                        if (!$this->ValidatePhoneNumber($object)) {
                            $context
                                ->buildViolation("Invalid number format")
                                ->addViolation();
                        }
                    }
                ])
            ]
        ]);

        $destinationNumbers = []; // Массив содержащий логины подключения к АТС

        // Получаю историю одного контакта
        $contactHistory = $contactHistoryRepository->findOneByTargetLast($request->get("number_source"));

        // Получаю контакт
        $contact = $contactHistory->getContact();
        if (!$contact instanceof Contact) {
            throw new UnprocessableEntity("The request could not be completed because the required data is missing.");
        }

        // Получаю ответственного контакта
        $responsible = $contact->getOwner();
        if (!$responsible instanceof User) {
            throw new UnprocessableEntity("The request could not be fulfilled due to the lack of a responsible person.");
        }

        // У ответственного наверняка есть конфигурация подключения к АТС
        $PBXConfig = $responsible->getPbxConfig();
        if (!$PBXConfig instanceof UserPBXConfig) {
            throw new UnprocessableEntity("The request could not be fulfilled due to the lack of configuration for connecting to the PBX.");
        }

        // todo: Допилить логику очереди.
        // На данный момент, переменная $destinationNumbers будет содержать всего один элемент массива
        // В будущем, бы должны возвращать более одного элемента
        $destinationNumbers[] = $PBXConfig->getLogin();

        return $this->json([
            "destination_numbers" => $destinationNumbers // ["1001", "1101", "1100", "1102", "1103", "1104"]
        ]);
    }

    /**
     * @param string $text
     * @param string $defaultRegion
     *
     * @return bool
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = "RU"): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }

    /**
     * @Route(
     *   path="/operators/test",
     *   methods={"GET"}
     * )
     * @return JsonResponse
     */
    public function test(): JsonResponse
    {
        return $this->json([
            "destination_numbers" => [1, 2, 3, 4] // ["1001", "1101", "1100", "1102", "1103", "1104"]
        ]);
    }
}